<?php
require_once '../config/ket_noi.php';
require_once '../includes/ham.php';
require_once '../includes/xac_thuc.php';
require_once '../includes/giao_dien.php';

$goc = '../';
$nd  = yeu_cau_admin($conn, $goc);

$act    = in_array($_GET['act'] ?? 'ds', ['ds', 'them', 'sua'], true) ? ($_GET['act'] ?? 'ds') : 'ds';
$ma_sua = trim((string)($_GET['ma'] ?? ''));
$f      = ['ma_nganh' => '', 'ten_nganh' => '', 'ma_bo_mon' => ''];
$loi    = [];

// Danh sách bộ môn (kèm khoa) cho ô chọn
$ds_bo_mon = [];
foreach (lay_nhieu($conn, 'SELECT b.ma_bo_mon, b.ten_bo_mon, k.ma_khoa FROM bo_mon b JOIN khoa k ON k.ma_khoa = b.ma_khoa ORDER BY k.ma_khoa, b.ten_bo_mon') as $r) {
    $ds_bo_mon[$r['ma_bo_mon']] = $r['ma_bo_mon'] . ' - ' . $r['ten_bo_mon'] . ' (Khoa ' . $r['ma_khoa'] . ')';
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
    $hien_co = lay_mot($conn, 'SELECT * FROM nganh WHERE ma_nganh = ?', 's', [$ma_sua]);
    if (!$hien_co) {
        dat_thong_bao('loi', 'Không tìm thấy ngành cần sửa.');
        chuyen_huong('nganh.php');
    }
    if (!$la_post) {
        $f = array_intersect_key($hien_co, $f);
    }
}

/* ---------- Xử lý XÓA ---------- */
if ($hd === 'xoa') {
    try {
        $n = thuc_thi($conn, 'DELETE FROM nganh WHERE ma_nganh = ?', 's', [(string)($_POST['ma'] ?? '')]);
        dat_thong_bao($n ? 'thanh_cong' : 'canh_bao', $n ? 'Đã xóa ngành đào tạo.' : 'Không tìm thấy ngành cần xóa.');
    } catch (mysqli_sql_exception $ex) {
        dat_thong_bao('loi', (int)$ex->getCode() === 1451
            ? 'Không thể xóa ngành này vì vẫn còn lớp sinh hoạt thuộc ngành.'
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
        $f['ma_nganh'] = $ma_sua;
    } else {
        $f['ma_nganh'] = strtoupper($f['ma_nganh']);
        if ($f['ma_nganh'] === '') {
            $loi['ma_nganh'] = 'Vui lòng nhập mã ngành.';
        } elseif (!preg_match('/^[A-Z0-9_-]{1,10}$/', $f['ma_nganh'])) {
            $loi['ma_nganh'] = 'Mã ngành chỉ gồm chữ không dấu, số, gạch ngang/gạch dưới (tối đa 10 ký tự).';
        } elseif (lay_mot($conn, 'SELECT 1 FROM nganh WHERE ma_nganh = ?', 's', [$f['ma_nganh']])) {
            $loi['ma_nganh'] = 'Mã ngành đã tồn tại.';
        }
    }
    if ($f['ten_nganh'] === '') {
        $loi['ten_nganh'] = 'Vui lòng nhập tên ngành.';
    } elseif (mb_strlen($f['ten_nganh']) > 100) {
        $loi['ten_nganh'] = 'Tên ngành tối đa 100 ký tự.';
    }
    if ($f['ma_bo_mon'] === '' || !isset($ds_bo_mon[$f['ma_bo_mon']])) {
        $loi['ma_bo_mon'] = 'Vui lòng chọn bộ môn phụ trách.';
    }

    if (!$loi) {
        try {
            if ($hd === 'them') {
                thuc_thi($conn, 'INSERT INTO nganh (ma_nganh, ten_nganh, ma_bo_mon) VALUES (?, ?, ?)', 'sss',
                    [$f['ma_nganh'], $f['ten_nganh'], $f['ma_bo_mon']]);
                dat_thong_bao('thanh_cong', 'Đã thêm ngành "' . $f['ten_nganh'] . '".');
            } else {
                thuc_thi($conn, 'UPDATE nganh SET ten_nganh = ?, ma_bo_mon = ? WHERE ma_nganh = ?', 'sss',
                    [$f['ten_nganh'], $f['ma_bo_mon'], $f['ma_nganh']]);
                dat_thong_bao('thanh_cong', 'Đã cập nhật ngành "' . $f['ten_nganh'] . '".');
            }
            chuyen_huong('nganh.php');
        } catch (mysqli_sql_exception $ex) {
            $loi['_chung'] = (int)$ex->getCode() === 1062 ? 'Mã ngành đã tồn tại.' : 'Không thể lưu dữ liệu. Vui lòng thử lại.';
        }
    }
}

/* ---------- Dữ liệu danh sách ---------- */
if ($act === 'ds') {
    $q  = trim((string)($_GET['q'] ?? ''));
    $bm = trim((string)($_GET['bo_mon'] ?? ''));
    $dk = [];
    $kieu = '';
    $ts = [];
    if ($q !== '') {
        $dk[] = '(n.ma_nganh LIKE ? OR n.ten_nganh LIKE ?)';
        $kieu .= 'ss';
        array_push($ts, like($q), like($q));
    }
    if ($bm !== '') {
        $dk[] = 'n.ma_bo_mon = ?';
        $kieu .= 's';
        $ts[] = $bm;
    }
    $where = $dk ? 'WHERE ' . implode(' AND ', $dk) : '';
    $tong = (int)lay_gia_tri($conn, "SELECT COUNT(*) FROM nganh n $where", $kieu, $ts);
    $pt   = tinh_phan_trang($tong);
    $ds   = lay_nhieu(
        $conn,
        "SELECT n.*, b.ten_bo_mon, k.ten_khoa, (SELECT COUNT(*) FROM lop l WHERE l.ma_nganh = n.ma_nganh) AS so_lop
         FROM nganh n
         JOIN bo_mon b ON b.ma_bo_mon = n.ma_bo_mon
         JOIN khoa k ON k.ma_khoa = b.ma_khoa
         $where ORDER BY n.ma_nganh LIMIT ? OFFSET ?",
        $kieu . 'ii',
        array_merge($ts, [$pt['moi_trang'], $pt['offset']])
    );
}

/* ---------- Giao diện ---------- */
bat_dau_trang('Quản lý ngành', $goc, 'nganh', $nd);

if ($act === 'ds') {
    dau_muc('Danh sách ngành đào tạo', 'Ngành đào tạo trực thuộc bộ môn.',
        '<a href="?act=them" class="btn btn-chinh">' . icon('plus', 18) . ' Thêm ngành</a>');
    ?>
    <form method="get" class="thanh-loc">
        <div class="o-tim"><?= icon('search', 18) ?>
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo mã hoặc tên ngành...">
        </div>
        <select name="bo_mon" aria-label="Lọc theo bộ môn">
            <option value="">Tất cả bộ môn</option>
            <?php foreach ($ds_bo_mon as $ma => $ten) { ?>
                <option value="<?= e($ma) ?>"<?= (string)$ma === $bm ? ' selected' : '' ?>><?= e($ten) ?></option>
            <?php } ?>
        </select>
        <button type="submit" class="btn btn-chinh">Tìm kiếm</button>
        <?php if ($q !== '' || $bm !== '') { ?><a href="nganh.php" class="btn btn-vien">Đặt lại</a><?php } ?>
    </form>

    <section class="the">
        <div class="bang-boc">
            <table class="bang">
                <thead><tr>
                    <th>Mã ngành</th><th>Tên ngành</th><th>Bộ môn</th><th>Khoa</th><th class="so">Số lớp</th><th class="thao-tac">Thao tác</th>
                </tr></thead>
                <tbody>
                <?php if (!$ds) { ?>
                    <tr><td colspan="6" class="rong">Không có ngành nào phù hợp.</td></tr>
                <?php } foreach ($ds as $r) { ?>
                    <tr>
                        <td><b><?= e($r['ma_nganh']) ?></b></td>
                        <td><?= e($r['ten_nganh']) ?></td>
                        <td><?= e($r['ten_bo_mon']) ?></td>
                        <td><?= e($r['ten_khoa']) ?></td>
                        <td class="so"><?= (int)$r['so_lop'] ?></td>
                        <td class="thao-tac">
                            <a class="nut-icon sua" href="?act=sua&amp;ma=<?= urlencode($r['ma_nganh']) ?>" title="Sửa" aria-label="Sửa"><?= icon('edit', 17) ?></a>
                            <?= form_xoa($r['ma_nganh'], 'Bạn có chắc chắn muốn xóa ngành "' . $r['ten_nganh'] . '"? Thao tác này không thể hoàn tác.') ?>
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
    dau_muc($la_them ? 'Thêm ngành mới' : 'Sửa thông tin ngành', 'Các trường có dấu (*) là bắt buộc.',
        '<a href="nganh.php" class="btn btn-vien">' . icon('back', 18) . ' Quay lại</a>');
    ?>
    <section class="the">
        <form method="post" class="the-than" novalidate>
            <?= csrf_input() ?>
            <input type="hidden" name="hanh_dong" value="<?= $la_them ? 'them' : 'sua' ?>">
            <?php if (!$ds_bo_mon) { ?>
                <div class="thong-bao thong-bao-canh_bao"><?= icon('alert', 19) ?><span>Chưa có bộ môn nào. Hãy <a href="bo_mon.php?act=them">thêm bộ môn</a> trước khi tạo ngành.</span></div>
            <?php } ?>
            <?php if (isset($loi['_chung'])) { ?>
                <div class="thong-bao thong-bao-loi"><?= icon('alert', 19) ?><span><?= e($loi['_chung']) ?></span></div>
            <?php } ?>
            <div class="luoi-form">
                <?= o_nhap('ma_nganh', 'Mã ngành', $f['ma_nganh'], $loi, ['bat_buoc' => true, 'maxlength' => 10, 'readonly' => !$la_them,
                    'placeholder' => 'VD: 7480104', 'goi_y' => 'Mã ngành không thể thay đổi sau khi tạo.', 'them' => 'data-viet-hoa']) ?>
                <?= o_nhap('ten_nganh', 'Tên ngành', $f['ten_nganh'], $loi, ['bat_buoc' => true, 'maxlength' => 100, 'placeholder' => 'VD: Hệ thống thông tin']) ?>
                <?= o_chon('ma_bo_mon', 'Bộ môn phụ trách', $f['ma_bo_mon'], $ds_bo_mon, $loi, ['bat_buoc' => true, 'cot' => 'rong-doi']) ?>
            </div>
            <div class="hang-nut">
                <button type="submit" class="btn btn-chinh"><?= icon('check', 18) ?> <?= $la_them ? 'Thêm ngành' : 'Lưu thay đổi' ?></button>
                <a href="nganh.php" class="btn btn-vien">Hủy bỏ</a>
            </div>
        </form>
    </section>
    <?php
}
ket_thuc_trang($goc);
