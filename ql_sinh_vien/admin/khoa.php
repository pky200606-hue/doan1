<?php
require_once '../config/ket_noi.php';
require_once '../includes/ham.php';
require_once '../includes/xac_thuc.php';
require_once '../includes/giao_dien.php';

$goc = '../';
$nd  = yeu_cau_admin($conn, $goc);

$act    = in_array($_GET['act'] ?? 'ds', ['ds', 'them', 'sua'], true) ? ($_GET['act'] ?? 'ds') : 'ds';
$ma_sua = trim((string)($_GET['ma'] ?? ''));
$f      = ['ma_khoa' => '', 'ten_khoa' => '', 'email' => '', 'so_dien_thoai' => ''];
$loi    = [];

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
    $hien_co = lay_mot($conn, 'SELECT * FROM khoa WHERE ma_khoa = ?', 's', [$ma_sua]);
    if (!$hien_co) {
        dat_thong_bao('loi', 'Không tìm thấy khoa cần sửa.');
        chuyen_huong('khoa.php');
    }
    if (!$la_post) {
        $f = array_intersect_key($hien_co, $f);
    }
}

/* ---------- Xử lý XÓA ---------- */
if ($hd === 'xoa') {
    try {
        $n = thuc_thi($conn, 'DELETE FROM khoa WHERE ma_khoa = ?', 's', [(string)($_POST['ma'] ?? '')]);
        dat_thong_bao($n ? 'thanh_cong' : 'canh_bao', $n ? 'Đã xóa khoa.' : 'Không tìm thấy khoa cần xóa.');
    } catch (mysqli_sql_exception $ex) {
        dat_thong_bao('loi', (int)$ex->getCode() === 1451
            ? 'Không thể xóa khoa này vì vẫn còn bộ môn trực thuộc. Hãy xóa hoặc chuyển các bộ môn trước.'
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
        $f['ma_khoa'] = $ma_sua; // khóa chính không cho đổi
    } else {
        $f['ma_khoa'] = strtoupper($f['ma_khoa']);
        if ($f['ma_khoa'] === '') {
            $loi['ma_khoa'] = 'Vui lòng nhập mã khoa.';
        } elseif (!preg_match('/^[A-Z0-9_-]{1,20}$/', $f['ma_khoa'])) {
            $loi['ma_khoa'] = 'Mã khoa chỉ gồm chữ không dấu, số, gạch ngang/gạch dưới (tối đa 20 ký tự).';
        } elseif (lay_mot($conn, 'SELECT 1 FROM khoa WHERE ma_khoa = ?', 's', [$f['ma_khoa']])) {
            $loi['ma_khoa'] = 'Mã khoa đã tồn tại.';
        }
    }
    if ($f['ten_khoa'] === '') {
        $loi['ten_khoa'] = 'Vui lòng nhập tên khoa.';
    } elseif (mb_strlen($f['ten_khoa']) > 100) {
        $loi['ten_khoa'] = 'Tên khoa tối đa 100 ký tự.';
    }
    if ($f['email'] !== '' && (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($f['email']) > 100)) {
        $loi['email'] = 'Email không hợp lệ.';
    }
    if ($f['so_dien_thoai'] !== '' && !preg_match('/^0\d{8,10}$/', $f['so_dien_thoai'])) {
        $loi['so_dien_thoai'] = 'Số điện thoại phải bắt đầu bằng 0 và có 9–11 chữ số.';
    }

    if (!$loi) {
        try {
            if ($hd === 'them') {
                thuc_thi($conn, 'INSERT INTO khoa (ma_khoa, ten_khoa, email, so_dien_thoai) VALUES (?, ?, ?, ?)', 'ssss',
                    [$f['ma_khoa'], $f['ten_khoa'], hoac_null($f['email']), hoac_null($f['so_dien_thoai'])]);
                dat_thong_bao('thanh_cong', 'Đã thêm khoa "' . $f['ten_khoa'] . '".');
            } else {
                thuc_thi($conn, 'UPDATE khoa SET ten_khoa = ?, email = ?, so_dien_thoai = ? WHERE ma_khoa = ?', 'ssss',
                    [$f['ten_khoa'], hoac_null($f['email']), hoac_null($f['so_dien_thoai']), $f['ma_khoa']]);
                dat_thong_bao('thanh_cong', 'Đã cập nhật thông tin khoa "' . $f['ten_khoa'] . '".');
            }
            chuyen_huong('khoa.php');
        } catch (mysqli_sql_exception $ex) {
            $loi['_chung'] = (int)$ex->getCode() === 1062 ? 'Mã khoa đã tồn tại.' : 'Không thể lưu dữ liệu. Vui lòng thử lại.';
        }
    }
}

/* ---------- Dữ liệu danh sách ---------- */
if ($act === 'ds') {
    $q = trim((string)($_GET['q'] ?? ''));
    $where = '';
    $kieu = '';
    $ts = [];
    if ($q !== '') {
        $where = 'WHERE k.ma_khoa LIKE ? OR k.ten_khoa LIKE ? OR k.email LIKE ?';
        $kieu = 'sss';
        $ts = [like($q), like($q), like($q)];
    }
    $tong = (int)lay_gia_tri($conn, "SELECT COUNT(*) FROM khoa k $where", $kieu, $ts);
    $pt   = tinh_phan_trang($tong);
    $ds   = lay_nhieu(
        $conn,
        "SELECT k.*, (SELECT COUNT(*) FROM bo_mon b WHERE b.ma_khoa = k.ma_khoa) AS so_bo_mon
         FROM khoa k $where ORDER BY k.ma_khoa LIMIT ? OFFSET ?",
        $kieu . 'ii',
        array_merge($ts, [$pt['moi_trang'], $pt['offset']])
    );
}

/* ---------- Giao diện ---------- */
bat_dau_trang('Quản lý khoa', $goc, 'khoa', $nd);

if ($act === 'ds') {
    dau_muc('Danh sách khoa', 'Cấp tổ chức đào tạo cao nhất của trường.',
        '<a href="?act=them" class="btn btn-chinh">' . icon('plus', 18) . ' Thêm khoa</a>');
    ?>
    <form method="get" class="thanh-loc">
        <div class="o-tim"><?= icon('search', 18) ?>
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo mã khoa, tên khoa, email...">
        </div>
        <button type="submit" class="btn btn-chinh">Tìm kiếm</button>
        <?php if ($q !== '') { ?><a href="khoa.php" class="btn btn-vien">Đặt lại</a><?php } ?>
    </form>

    <section class="the">
        <div class="bang-boc">
            <table class="bang">
                <thead><tr>
                    <th>Mã khoa</th><th>Tên khoa</th><th>Email</th><th>Số điện thoại</th><th class="so">Số bộ môn</th><th class="thao-tac">Thao tác</th>
                </tr></thead>
                <tbody>
                <?php if (!$ds) { ?>
                    <tr><td colspan="6" class="rong">Không có khoa nào phù hợp.</td></tr>
                <?php } foreach ($ds as $r) { ?>
                    <tr>
                        <td><b><?= e($r['ma_khoa']) ?></b></td>
                        <td><?= e($r['ten_khoa']) ?></td>
                        <td><?= e($r['email'] ?: '—') ?></td>
                        <td><?= e($r['so_dien_thoai'] ?: '—') ?></td>
                        <td class="so"><?= (int)$r['so_bo_mon'] ?></td>
                        <td class="thao-tac">
                            <a class="nut-icon sua" href="?act=sua&amp;ma=<?= urlencode($r['ma_khoa']) ?>" title="Sửa" aria-label="Sửa"><?= icon('edit', 17) ?></a>
                            <?= form_xoa($r['ma_khoa'], 'Bạn có chắc chắn muốn xóa khoa "' . $r['ten_khoa'] . '"? Thao tác này không thể hoàn tác.') ?>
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
    dau_muc($la_them ? 'Thêm khoa mới' : 'Sửa thông tin khoa', 'Các trường có dấu (*) là bắt buộc.',
        '<a href="khoa.php" class="btn btn-vien">' . icon('back', 18) . ' Quay lại</a>');
    ?>
    <section class="the">
        <form method="post" class="the-than" novalidate>
            <?= csrf_input() ?>
            <input type="hidden" name="hanh_dong" value="<?= $la_them ? 'them' : 'sua' ?>">
            <?php if (isset($loi['_chung'])) { ?>
                <div class="thong-bao thong-bao-loi"><?= icon('alert', 19) ?><span><?= e($loi['_chung']) ?></span></div>
            <?php } ?>
            <div class="luoi-form">
                <?= o_nhap('ma_khoa', 'Mã khoa', $f['ma_khoa'], $loi, ['bat_buoc' => true, 'maxlength' => 20, 'readonly' => !$la_them,
                    'placeholder' => 'VD: CNTT', 'goi_y' => $la_them ? 'Mã khoa không thể thay đổi sau khi tạo.' : 'Mã khoa không thể thay đổi.', 'them' => 'data-viet-hoa']) ?>
                <?= o_nhap('ten_khoa', 'Tên khoa', $f['ten_khoa'], $loi, ['bat_buoc' => true, 'maxlength' => 100, 'placeholder' => 'VD: Khoa Công nghệ thông tin', 'cot' => 'rong-doi']) ?>
                <?= o_nhap('email', 'Email văn phòng khoa', $f['email'], $loi, ['type' => 'email', 'maxlength' => 100, 'placeholder' => 'vanphong@example.edu.vn']) ?>
                <?= o_nhap('so_dien_thoai', 'Số điện thoại', $f['so_dien_thoai'], $loi, ['type' => 'tel', 'maxlength' => 15, 'placeholder' => 'VD: 02923000001']) ?>
            </div>
            <div class="hang-nut">
                <button type="submit" class="btn btn-chinh"><?= icon('check', 18) ?> <?= $la_them ? 'Thêm khoa' : 'Lưu thay đổi' ?></button>
                <a href="khoa.php" class="btn btn-vien">Hủy bỏ</a>
            </div>
        </form>
    </section>
    <?php
}
ket_thuc_trang($goc);
