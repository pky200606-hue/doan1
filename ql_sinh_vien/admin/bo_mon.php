<?php
require_once '../config/ket_noi.php';
require_once '../includes/ham.php';
require_once '../includes/xac_thuc.php';
require_once '../includes/giao_dien.php';

$goc = '../';
$nd  = yeu_cau_admin($conn, $goc);

$act    = in_array($_GET['act'] ?? 'ds', ['ds', 'them', 'sua'], true) ? ($_GET['act'] ?? 'ds') : 'ds';
$ma_sua = trim((string)($_GET['ma'] ?? ''));
$f      = ['ma_bo_mon' => '', 'ten_bo_mon' => '', 'ma_khoa' => ''];
$loi    = [];

// Danh sách khoa cho ô chọn
$ds_khoa = [];
foreach (lay_nhieu($conn, 'SELECT ma_khoa, ten_khoa FROM khoa ORDER BY ten_khoa') as $r) {
    $ds_khoa[$r['ma_khoa']] = $r['ma_khoa'] . ' - ' . $r['ten_khoa'];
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
    $hien_co = lay_mot($conn, 'SELECT * FROM bo_mon WHERE ma_bo_mon = ?', 's', [$ma_sua]);
    if (!$hien_co) {
        dat_thong_bao('loi', 'Không tìm thấy bộ môn cần sửa.');
        chuyen_huong('bo_mon.php');
    }
    if (!$la_post) {
        $f = array_intersect_key($hien_co, $f);
    }
}

/* ---------- Xử lý XÓA ---------- */
if ($hd === 'xoa') {
    try {
        $n = thuc_thi($conn, 'DELETE FROM bo_mon WHERE ma_bo_mon = ?', 's', [(string)($_POST['ma'] ?? '')]);
        dat_thong_bao($n ? 'thanh_cong' : 'canh_bao', $n ? 'Đã xóa bộ môn.' : 'Không tìm thấy bộ môn cần xóa.');
    } catch (mysqli_sql_exception $ex) {
        dat_thong_bao('loi', (int)$ex->getCode() === 1451
            ? 'Không thể xóa bộ môn này vì vẫn còn ngành đào tạo trực thuộc.'
            : 'Có lỗi xảy ra khi xóa dữ liệu.');
    }
    chuyen_huong(lien_ket_ds());
}

/* ---------- Xử lý THÊM / SỬA ---------- */
if ($hd === 'them' || $hd === 'sua') {
    foreach ($f as $k => $_) {
        $f[$k] = trim((string)($_POST[$k] ?? ''));
    }
    if ($hd === 'sua') {
        $f['ma_bo_mon'] = $ma_sua;
    } else {
        $f['ma_bo_mon'] = strtoupper($f['ma_bo_mon']);
        if ($f['ma_bo_mon'] === '') {
            $loi['ma_bo_mon'] = 'Vui lòng nhập mã bộ môn.';
        } elseif (!preg_match('/^[A-Z0-9_-]{1,10}$/', $f['ma_bo_mon'])) {
            $loi['ma_bo_mon'] = 'Mã bộ môn chỉ gồm chữ không dấu, số, gạch ngang/gạch dưới (tối đa 10 ký tự).';
        } elseif (lay_mot($conn, 'SELECT 1 FROM bo_mon WHERE ma_bo_mon = ?', 's', [$f['ma_bo_mon']])) {
            $loi['ma_bo_mon'] = 'Mã bộ môn đã tồn tại.';
        }
    }
    if ($f['ten_bo_mon'] === '') {
        $loi['ten_bo_mon'] = 'Vui lòng nhập tên bộ môn.';
    } elseif (mb_strlen($f['ten_bo_mon']) > 100) {
        $loi['ten_bo_mon'] = 'Tên bộ môn tối đa 100 ký tự.';
    }
    if ($f['ma_khoa'] === '' || !isset($ds_khoa[$f['ma_khoa']])) {
        $loi['ma_khoa'] = 'Vui lòng chọn khoa chủ quản.';
    }

    if (!$loi) {
        try {
            if ($hd === 'them') {
                thuc_thi($conn, 'INSERT INTO bo_mon (ma_bo_mon, ten_bo_mon, ma_khoa) VALUES (?, ?, ?)', 'sss',
                    [$f['ma_bo_mon'], $f['ten_bo_mon'], $f['ma_khoa']]);
                dat_thong_bao('thanh_cong', 'Đã thêm bộ môn "' . $f['ten_bo_mon'] . '".');
            } else {
                thuc_thi($conn, 'UPDATE bo_mon SET ten_bo_mon = ?, ma_khoa = ? WHERE ma_bo_mon = ?', 'sss',
                    [$f['ten_bo_mon'], $f['ma_khoa'], $f['ma_bo_mon']]);
                dat_thong_bao('thanh_cong', 'Đã cập nhật bộ môn "' . $f['ten_bo_mon'] . '".');
            }
            chuyen_huong('bo_mon.php');
        } catch (mysqli_sql_exception $ex) {
            $loi['_chung'] = (int)$ex->getCode() === 1062 ? 'Mã bộ môn đã tồn tại.' : 'Không thể lưu dữ liệu. Vui lòng thử lại.';
        }
    }
}

/* ---------- Dữ liệu danh sách ---------- */
if ($act === 'ds') {
    $q    = trim((string)($_GET['q'] ?? ''));
    $khoa = trim((string)($_GET['khoa'] ?? ''));
    $dk = [];
    $kieu = '';
    $ts = [];
    if ($q !== '') {
        $dk[] = '(b.ma_bo_mon LIKE ? OR b.ten_bo_mon LIKE ?)';
        $kieu .= 'ss';
        array_push($ts, like($q), like($q));
    }
    if ($khoa !== '') {
        $dk[] = 'b.ma_khoa = ?';
        $kieu .= 's';
        $ts[] = $khoa;
    }
    $where = $dk ? 'WHERE ' . implode(' AND ', $dk) : '';
    $tong = (int)lay_gia_tri($conn, "SELECT COUNT(*) FROM bo_mon b $where", $kieu, $ts);
    $pt   = tinh_phan_trang($tong);
    $ds   = lay_nhieu(
        $conn,
        "SELECT b.*, k.ten_khoa, (SELECT COUNT(*) FROM nganh n WHERE n.ma_bo_mon = b.ma_bo_mon) AS so_nganh
         FROM bo_mon b JOIN khoa k ON k.ma_khoa = b.ma_khoa
         $where ORDER BY b.ma_khoa, b.ma_bo_mon LIMIT ? OFFSET ?",
        $kieu . 'ii',
        array_merge($ts, [$pt['moi_trang'], $pt['offset']])
    );
}

/* ---------- Giao diện ---------- */
bat_dau_trang('Quản lý bộ môn', $goc, 'bo_mon', $nd);

if ($act === 'ds') {
    dau_muc('Danh sách bộ môn', 'Bộ môn trực thuộc khoa, phụ trách chuyên môn các ngành đào tạo.',
        '<a href="?act=them" class="btn btn-chinh">' . icon('plus', 18) . ' Thêm bộ môn</a>');
    ?>
    <form method="get" class="thanh-loc">
        <div class="o-tim"><?= icon('search', 18) ?>
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo mã hoặc tên bộ môn...">
        </div>
        <select name="khoa" aria-label="Lọc theo khoa">
            <option value="">Tất cả khoa</option>
            <?php foreach ($ds_khoa as $ma => $ten) { ?>
                <option value="<?= e($ma) ?>"<?= (string)$ma === $khoa ? ' selected' : '' ?>><?= e($ten) ?></option>
            <?php } ?>
        </select>
        <button type="submit" class="btn btn-chinh">Tìm kiếm</button>
        <?php if ($q !== '' || $khoa !== '') { ?><a href="bo_mon.php" class="btn btn-vien">Đặt lại</a><?php } ?>
    </form>

    <section class="the">
        <div class="bang-boc">
            <table class="bang">
                <thead><tr>
                    <th>Mã bộ môn</th><th>Tên bộ môn</th><th>Khoa chủ quản</th><th class="so">Số ngành</th><th class="thao-tac">Thao tác</th>
                </tr></thead>
                <tbody>
                <?php if (!$ds) { ?>
                    <tr><td colspan="5" class="rong">Không có bộ môn nào phù hợp.</td></tr>
                <?php } foreach ($ds as $r) { ?>
                    <tr>
                        <td><b><?= e($r['ma_bo_mon']) ?></b></td>
                        <td><?= e($r['ten_bo_mon']) ?></td>
                        <td><?= e($r['ten_khoa']) ?> <span class="phu">(<?= e($r['ma_khoa']) ?>)</span></td>
                        <td class="so"><?= (int)$r['so_nganh'] ?></td>
                        <td class="thao-tac">
                            <a class="nut-icon sua" href="?act=sua&amp;ma=<?= urlencode($r['ma_bo_mon']) ?>" title="Sửa" aria-label="Sửa"><?= icon('edit', 17) ?></a>
                            <?= form_xoa($r['ma_bo_mon'], 'Bạn có chắc chắn muốn xóa bộ môn "' . $r['ten_bo_mon'] . '"? Thao tác này không thể hoàn tác.') ?>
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
    dau_muc($la_them ? 'Thêm bộ môn mới' : 'Sửa thông tin bộ môn', 'Các trường có dấu (*) là bắt buộc.',
        '<a href="bo_mon.php" class="btn btn-vien">' . icon('back', 18) . ' Quay lại</a>');
    ?>
    <section class="the">
        <form method="post" class="the-than" novalidate>
            <?= csrf_input() ?>
            <input type="hidden" name="hanh_dong" value="<?= $la_them ? 'them' : 'sua' ?>">
            <?php if (!$ds_khoa) { ?>
                <div class="thong-bao thong-bao-canh_bao"><?= icon('alert', 19) ?><span>Chưa có khoa nào. Hãy <a href="khoa.php?act=them">thêm khoa</a> trước khi tạo bộ môn.</span></div>
            <?php } ?>
            <?php if (isset($loi['_chung'])) { ?>
                <div class="thong-bao thong-bao-loi"><?= icon('alert', 19) ?><span><?= e($loi['_chung']) ?></span></div>
            <?php } ?>
            <div class="luoi-form">
                <?= o_nhap('ma_bo_mon', 'Mã bộ môn', $f['ma_bo_mon'], $loi, ['bat_buoc' => true, 'maxlength' => 10, 'readonly' => !$la_them,
                    'placeholder' => 'VD: HTTT', 'goi_y' => 'Mã bộ môn không thể thay đổi sau khi tạo.', 'them' => 'data-viet-hoa']) ?>
                <?= o_nhap('ten_bo_mon', 'Tên bộ môn', $f['ten_bo_mon'], $loi, ['bat_buoc' => true, 'maxlength' => 100, 'placeholder' => 'VD: Bộ môn Hệ thống thông tin']) ?>
                <?= o_chon('ma_khoa', 'Khoa chủ quản', $f['ma_khoa'], $ds_khoa, $loi, ['bat_buoc' => true, 'cot' => 'rong-doi']) ?>
            </div>
            <div class="hang-nut">
                <button type="submit" class="btn btn-chinh"><?= icon('check', 18) ?> <?= $la_them ? 'Thêm bộ môn' : 'Lưu thay đổi' ?></button>
                <a href="bo_mon.php" class="btn btn-vien">Hủy bỏ</a>
            </div>
        </form>
    </section>
    <?php
}
ket_thuc_trang($goc);
