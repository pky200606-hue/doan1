<?php
require_once '../config/ket_noi.php';
require_once '../includes/ham.php';
require_once '../includes/xac_thuc.php';
require_once '../includes/giao_dien.php';

$goc = '../';
$nd  = yeu_cau_admin($conn, $goc);

/* ---------- Tự sinh mã lớp ----------
   Quy tắc: chữ cái đầu của mỗi từ trong tên lớp (viết hoa) + 2 số cuối của năm.
   Ví dụ: "Hệ thống thông tin 2024" -> HTTT24 */
function tao_ma_lop($ten_lop, $khoa_hoc)
{
    // Đổi chữ có dấu ở đầu từ thành chữ không dấu (VD: Đ -> D, Ô -> O)
    $nhom = ['A' => 'ÁÀẠẢÃÂẤẦẬẨẪĂẮẰẶẲẴ', 'E' => 'ÉÈẸẺẼÊẾỀỆỂỄ', 'I' => 'ÍÌỊỈĨ',
             'O' => 'ÓÒỌỎÕÔỐỒỘỔỖƠỚỜỢỞỠ', 'U' => 'ÚÙỤỦŨƯỨỪỰỬỮ', 'Y' => 'ÝỲỴỶỸ', 'D' => 'Đ'];

    $ma = '';
    foreach (explode(' ', trim($ten_lop)) as $tu) {      // tách tên lớp thành từng từ
        $c = mb_strtoupper(mb_substr($tu, 0, 1));         // lấy chữ cái đầu, viết hoa
        // bỏ qua số, dấu "-" và chữ "Khóa" (chỉ lấy chữ cái)
        if (!preg_match('/^\p{L}$/u', $c) || mb_strtolower($tu) === 'khóa') {
            continue;
        }
        foreach ($nhom as $chu_goc => $cac_chu) {
            if (mb_strpos($cac_chu, $c) !== false) {
                $c = $chu_goc;
            }
        }
        $ma .= $c;
    }

    // Năm: lấy số năm 4 chữ số trong tên lớp; nếu không có thì lấy 2 số cuối của khóa học (hoặc năm đầu)
    if (preg_match('/\d{4}/', $ten_lop, $m)) {
        $nam = substr($m[0], 2);
    } elseif (preg_match('/^\d{4}/', $khoa_hoc, $m)) {
        $nam = substr($m[0], 2);
    } else {
        $nam = '';
    }
    return $ma === '' ? '' : $ma . $nam;
}

$act    = in_array($_GET['act'] ?? 'ds', ['ds', 'them', 'sua'], true) ? ($_GET['act'] ?? 'ds') : 'ds';
$ma_sua = trim((string)($_GET['ma'] ?? ''));
$f      = ['ma_lop' => '', 'ten_lop' => '', 'khoa_hoc' => '', 'ma_nganh' => ''];
$loi    = [];

// Danh sách ngành cho ô chọn
$ds_nganh = [];
foreach (lay_nhieu($conn, 'SELECT ma_nganh, ten_nganh FROM nganh ORDER BY ten_nganh') as $r) {
    $ds_nganh[$r['ma_nganh']] = $r['ma_nganh'] . ' - ' . $r['ten_nganh'];
}

// Danh sách khóa học cho combobox (2020 - 2040)
$ds_khoa_hoc = [];
for ($nam = 2020; $nam <= 2040; $nam++) {
    $ds_khoa_hoc[(string)$nam] = (string)$nam;
}

$la_post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($la_post) {
    kiem_tra_csrf();
}
$hd = $la_post ? ($_POST['hanh_dong'] ?? '') : '';
if ($hd === 'them' || $hd === 'sua') {
    $act = $hd;
}

/* ---------- Nạp dữ liệu khi sửa ---------- */
if ($act === 'sua') {
    $hien_co = lay_mot($conn, 'SELECT * FROM lop WHERE ma_lop = ?', 's', [$ma_sua]);
    if (!$hien_co) {
        dat_thong_bao('loi', 'Không tìm thấy lớp cần sửa.');
        chuyen_huong('lop.php');
    }
    if (!$la_post) {
        $f = array_intersect_key($hien_co, $f);
    }
    if ($hien_co['khoa_hoc'] !== '' && !isset($ds_khoa_hoc[$hien_co['khoa_hoc']])) {
        $ds_khoa_hoc = [$hien_co['khoa_hoc'] => $hien_co['khoa_hoc']] + $ds_khoa_hoc;
    }
}

/* ---------- Xử lý XÓA ---------- */
if ($hd === 'xoa') {
    try {
        $n = thuc_thi($conn, 'DELETE FROM lop WHERE ma_lop = ?', 's', [(string)($_POST['ma'] ?? '')]);
        dat_thong_bao($n ? 'thanh_cong' : 'canh_bao', $n ? 'Đã xóa lớp sinh hoạt.' : 'Không tìm thấy lớp cần xóa.');
    } catch (mysqli_sql_exception $ex) {
        dat_thong_bao('loi', (int)$ex->getCode() === 1451
            ? 'Không thể xóa lớp này vì vẫn còn sinh viên đang thuộc lớp. Hãy chuyển hoặc xóa sinh viên trước.'
            : 'Có lỗi xảy ra khi xóa dữ liệu.');
    }
    chuyen_huong(lien_ket_ds());
}

/* ---------- Xử lý THÊM / SỬA ---------- */
if ($hd === 'them' || $hd === 'sua') {
    foreach ($f as $k => $_) {
        $f[$k] = trim((string)($_POST[$k] ?? ''));
    }
    $f['ma_lop'] = $hd === 'sua' ? $ma_sua : ''; // lớp mới: mã được tự tạo ở bên dưới
    if ($f['ten_lop'] === '') {
        $loi['ten_lop'] = 'Vui lòng nhập tên lớp.';
    } elseif (mb_strlen($f['ten_lop']) > 100) {
        $loi['ten_lop'] = 'Tên lớp tối đa 100 ký tự.';
    }
    if ($f['khoa_hoc'] === '' || !isset($ds_khoa_hoc[$f['khoa_hoc']])) {
        $loi['khoa_hoc'] = 'Vui lòng chọn khóa học.';
    }
    if ($f['ma_nganh'] === '' || !isset($ds_nganh[$f['ma_nganh']])) {
        $loi['ma_nganh'] = 'Vui lòng chọn ngành đào tạo.';
    }
    if ($hd === 'them' && !isset($loi['ten_lop']) && !isset($loi['khoa_hoc'])) {
        $f['ma_lop'] = tao_ma_lop($f['ten_lop'], $f['khoa_hoc']);
        if ($f['ma_lop'] === '' || strlen($f['ma_lop']) > 10) {
            $loi['ten_lop'] = 'Không tạo được mã lớp hợp lệ (tối đa 10 ký tự). Hãy rút gọn tên lớp.';
        } elseif (lay_mot($conn, 'SELECT 1 FROM lop WHERE ma_lop = ?', 's', [$f['ma_lop']])) {
            $loi['ten_lop'] = 'Mã lớp ' . $f['ma_lop'] . ' đã tồn tại. Hãy đổi tên lớp.';
        }
    }

    if (!$loi) {
        try {
            if ($hd === 'them') {
                thuc_thi($conn, 'INSERT INTO lop (ma_lop, ten_lop, khoa_hoc, ma_nganh) VALUES (?, ?, ?, ?)', 'ssss',
                    [$f['ma_lop'], $f['ten_lop'], $f['khoa_hoc'], $f['ma_nganh']]);
                dat_thong_bao('thanh_cong', 'Đã thêm lớp "' . $f['ten_lop'] . '" với mã lớp ' . $f['ma_lop'] . '.');
            } else {
                thuc_thi($conn, 'UPDATE lop SET ten_lop = ?, khoa_hoc = ?, ma_nganh = ? WHERE ma_lop = ?', 'ssss',
                    [$f['ten_lop'], $f['khoa_hoc'], $f['ma_nganh'], $f['ma_lop']]);
                dat_thong_bao('thanh_cong', 'Đã cập nhật lớp "' . $f['ten_lop'] . '".');
            }
            chuyen_huong('lop.php');
        } catch (mysqli_sql_exception $ex) {
            $loi['_chung'] = (int)$ex->getCode() === 1062 ? 'Mã lớp đã tồn tại.' : 'Không thể lưu dữ liệu. Vui lòng thử lại.';
        }
    }
}

/* ---------- Dữ liệu danh sách ---------- */
if ($act === 'ds') {
    $q      = trim((string)($_GET['q'] ?? ''));
    $nganh  = trim((string)($_GET['nganh'] ?? ''));
    $dk = [];
    $kieu = '';
    $ts = [];
    if ($q !== '') {
        $dk[] = '(l.ma_lop LIKE ? OR l.ten_lop LIKE ? OR l.khoa_hoc LIKE ?)';
        $kieu .= 'sss';
        array_push($ts, like($q), like($q), like($q));
    }
    if ($nganh !== '') {
        $dk[] = 'l.ma_nganh = ?';
        $kieu .= 's';
        $ts[] = $nganh;
    }
    $where = $dk ? 'WHERE ' . implode(' AND ', $dk) : '';
    $tong = (int)lay_gia_tri($conn, "SELECT COUNT(*) FROM lop l $where", $kieu, $ts);
    $pt   = tinh_phan_trang($tong);
    $ds   = lay_nhieu(
        $conn,
        "SELECT l.*, n.ten_nganh, (SELECT COUNT(*) FROM sinh_vien sv WHERE sv.ma_lop = l.ma_lop AND sv.da_xoa = 0) AS si_so
         FROM lop l JOIN nganh n ON n.ma_nganh = l.ma_nganh
         $where ORDER BY l.khoa_hoc DESC, l.ma_lop LIMIT ? OFFSET ?",
        $kieu . 'ii',
        array_merge($ts, [$pt['moi_trang'], $pt['offset']])
    );
}

/* ---------- Giao diện ---------- */
bat_dau_trang('Quản lý lớp', $goc, 'lop', $nd);

if ($act === 'ds') {
    dau_muc('Danh sách lớp sinh hoạt', 'Lớp sinh hoạt theo khóa, là đơn vị trực tiếp để gom nhóm sinh viên.',
        '<a href="?act=them" class="btn btn-chinh">' . icon('plus', 18) . ' Thêm lớp</a>');
    ?>
    <form method="get" class="thanh-loc">
        <div class="o-tim"><?= icon('search', 18) ?>
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo mã lớp, tên lớp, khóa học...">
        </div>
        <select name="nganh" aria-label="Lọc theo ngành">
            <option value="">Tất cả ngành</option>
            <?php foreach ($ds_nganh as $ma => $ten) { ?>
                <option value="<?= e($ma) ?>"<?= (string)$ma === $nganh ? ' selected' : '' ?>><?= e($ten) ?></option>
            <?php } ?>
        </select>
        <button type="submit" class="btn btn-chinh">Tìm kiếm</button>
        <?php if ($q !== '' || $nganh !== '') { ?><a href="lop.php" class="btn btn-vien">Đặt lại</a><?php } ?>
    </form>

    <section class="the">
        <div class="bang-boc">
            <table class="bang">
                <thead><tr>
                    <th>Mã lớp</th><th>Tên lớp</th><th>Khóa học</th><th>Ngành</th><th class="so">Sĩ số</th><th class="thao-tac">Thao tác</th>
                </tr></thead>
                <tbody>
                <?php if (!$ds) { ?>
                    <tr><td colspan="6" class="rong">Không có lớp nào phù hợp.</td></tr>
                <?php } foreach ($ds as $r) { ?>
                    <tr>
                        <td><b><?= e($r['ma_lop']) ?></b></td>
                        <td><?= e($r['ten_lop']) ?></td>
                        <td><?= e($r['khoa_hoc']) ?></td>
                        <td><?= e($r['ten_nganh']) ?></td>
                        <td class="so"><a href="sinh_vien.php?lop=<?= urlencode($r['ma_lop']) ?>" title="Xem sinh viên của lớp"><?= (int)$r['si_so'] ?></a></td>
                        <td class="thao-tac">
                            <a class="nut-icon sua" href="?act=sua&amp;ma=<?= urlencode($r['ma_lop']) ?>" title="Sửa" aria-label="Sửa"><?= icon('edit', 17) ?></a>
                            <?= form_xoa($r['ma_lop'], 'Bạn có chắc chắn muốn xóa lớp "' . $r['ten_lop'] . '"? Thao tác này không thể hoàn tác.') ?>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php hien_phan_trang($pt); ?>
    </section>
    <?php
} else {
    $la_them = $act === 'them';
    dau_muc($la_them ? 'Thêm lớp mới' : 'Sửa thông tin lớp', 'Các trường có dấu (*) là bắt buộc.',
        '<a href="lop.php" class="btn btn-vien">' . icon('back', 18) . ' Quay lại</a>');
    ?>
    <section class="the">
        <form method="post" class="the-than" novalidate>
            <?= csrf_input() ?>
            <input type="hidden" name="hanh_dong" value="<?= $la_them ? 'them' : 'sua' ?>">
            <?php if (!$ds_nganh) { ?>
                <div class="thong-bao thong-bao-canh_bao"><?= icon('alert', 19) ?><span>Chưa có ngành nào. Hãy <a href="nganh.php?act=them">thêm ngành</a> trước khi tạo lớp.</span></div>
            <?php } ?>
            <?php if (isset($loi['_chung'])) { ?>
                <div class="thong-bao thong-bao-loi"><?= icon('alert', 19) ?><span><?= e($loi['_chung']) ?></span></div>
            <?php } ?>
            <div class="luoi-form">
                <?= o_nhap('ma_lop', 'Mã lớp (tự động)', $f['ma_lop'], $loi, ['readonly' => true, 'maxlength' => 10,
                    'placeholder' => 'Tự tạo khi lưu', 'goi_y' => $la_them
                        ? ''
                        : 'Mã lớp không thể thay đổi.']) ?>
                <?= o_chon('khoa_hoc', 'Khóa học', $f['khoa_hoc'], $ds_khoa_hoc, $loi, ['bat_buoc' => true, 'chon_mau' => '-- Chọn khóa học --']) ?>
                <?= o_nhap('ten_lop', 'Tên lớp', $f['ten_lop'], $loi, ['bat_buoc' => true, 'maxlength' => 100, 'placeholder' => 'VD: Hệ thống thông tin - Khóa 2024', 'cot' => 'rong-doi']) ?>
                <?= o_chon('ma_nganh', 'Ngành đào tạo', $f['ma_nganh'], $ds_nganh, $loi, ['bat_buoc' => true, 'cot' => 'rong-doi']) ?>
            </div>
            <div class="hang-nut">
                <button type="submit" class="btn btn-chinh"><?= icon('check', 18) ?> <?= $la_them ? 'Thêm lớp' : 'Lưu thay đổi' ?></button>
                <a href="lop.php" class="btn btn-vien">Hủy bỏ</a>
            </div>
        </form>
    </section>
    <?php
}
ket_thuc_trang($goc);
