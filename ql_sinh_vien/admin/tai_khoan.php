<?php
require_once '../config/ket_noi.php';
require_once '../includes/ham.php';
require_once '../includes/xac_thuc.php';
require_once '../includes/giao_dien.php';

$goc = '../';
$nd  = yeu_cau_admin($conn, $goc);

const NHAN_VAI_TRO = ['Admin' => 'Quản lý (Admin)', 'SinhVien' => 'Sinh viên'];

$act   = in_array($_GET['act'] ?? 'ds', ['ds', 'them', 'sua'], true) ? ($_GET['act'] ?? 'ds') : 'ds';
$id_sua = (int)($_GET['ma'] ?? 0);
$f     = ['ten_dang_nhap' => '', 'vai_tro' => 'SinhVien', 'ma_sinh_vien' => '', 'trang_thai' => '1'];
$loi   = [];
$la_minh = false; // đang sửa chính tài khoản của mình?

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
    $hien_co = lay_mot($conn, 'SELECT * FROM tai_khoan WHERE ma_tai_khoan = ?', 'i', [$id_sua]);
    if (!$hien_co) {
        dat_thong_bao('loi', 'Không tìm thấy tài khoản cần sửa.');
        chuyen_huong('tai_khoan.php');
    }
    $la_minh = (int)$hien_co['ma_tai_khoan'] === (int)$nd['ma_tai_khoan'];
    if (!$la_post) {
        $f = [
            'ten_dang_nhap' => $hien_co['ten_dang_nhap'], 'vai_tro' => $hien_co['vai_tro'],
            'ma_sinh_vien' => (string)$hien_co['ma_sinh_vien'], 'trang_thai' => (string)(int)$hien_co['trang_thai'],
        ];
    }
}

// Sinh viên có thể gán tài khoản: chưa có tài khoản, hoặc đang là chủ tài khoản này
$ds_sv = [];
foreach (lay_nhieu(
    $conn,
    'SELECT sv.ma_sinh_vien, sv.ho_va_ten, sv.ma_lop FROM sinh_vien sv
     WHERE sv.ma_sinh_vien NOT IN (SELECT ma_sinh_vien FROM tai_khoan WHERE ma_sinh_vien IS NOT NULL AND ma_tai_khoan <> ?)
     ORDER BY sv.ma_lop, sv.ma_sinh_vien',
    'i',
    [$act === 'sua' ? $id_sua : 0]
) as $r) {
    $ds_sv[$r['ma_sinh_vien']] = $r['ma_sinh_vien'] . ' - ' . $r['ho_va_ten'] . ' (' . $r['ma_lop'] . ')';
}

/* ---------- Xử lý XÓA / KHÓA / MỞ KHÓA ---------- */
if ($hd === 'xoa' || $hd === 'doi_trang_thai') {
    $id = (int)($_POST['ma'] ?? 0);
    if ($id === (int)$nd['ma_tai_khoan']) {
        dat_thong_bao('loi', $hd === 'xoa' ? 'Bạn không thể xóa tài khoản đang đăng nhập.' : 'Bạn không thể khóa tài khoản đang đăng nhập.');
    } else {
        try {
            if ($hd === 'xoa') {
                $n = thuc_thi($conn, 'DELETE FROM tai_khoan WHERE ma_tai_khoan = ?', 'i', [$id]);
                dat_thong_bao($n ? 'thanh_cong' : 'canh_bao', $n ? 'Đã xóa tài khoản.' : 'Không tìm thấy tài khoản cần xóa.');
            } else {
                $n = thuc_thi($conn, 'UPDATE tai_khoan SET trang_thai = 1 - trang_thai WHERE ma_tai_khoan = ?', 'i', [$id]);
                dat_thong_bao($n ? 'thanh_cong' : 'canh_bao', $n ? 'Đã thay đổi trạng thái tài khoản.' : 'Không tìm thấy tài khoản.');
            }
        } catch (mysqli_sql_exception $ex) {
            dat_thong_bao('loi', 'Có lỗi xảy ra khi cập nhật dữ liệu.');
        }
    }
    chuyen_huong(lien_ket_ds());
}

/* ---------- Xử lý THÊM / SỬA ---------- */
if ($hd === 'them' || $hd === 'sua') {
    $f['ten_dang_nhap'] = trim((string)($_POST['ten_dang_nhap'] ?? ''));
    $mat_khau = (string)($_POST['mat_khau'] ?? '');
    if ($la_minh) {
        // Không cho tự đổi quyền / tự khóa mình để tránh mất quyền quản trị
        $f['vai_tro']      = $hien_co['vai_tro'];
        $f['trang_thai']   = (string)(int)$hien_co['trang_thai'];
        $f['ma_sinh_vien'] = (string)$hien_co['ma_sinh_vien'];
    } else {
        $f['vai_tro']      = (string)($_POST['vai_tro'] ?? '');
        $f['trang_thai']   = (string)($_POST['trang_thai'] ?? '');
        $f['ma_sinh_vien'] = trim((string)($_POST['ma_sinh_vien'] ?? ''));
    }

    if ($f['ten_dang_nhap'] === '') {
        $loi['ten_dang_nhap'] = 'Vui lòng nhập tên đăng nhập.';
    } elseif (!preg_match('/^[A-Za-z0-9_.@-]{3,50}$/', $f['ten_dang_nhap'])) {
        $loi['ten_dang_nhap'] = 'Tên đăng nhập gồm 3–50 ký tự: chữ không dấu, số, và các ký tự . _ @ -';
    } elseif (lay_mot($conn, 'SELECT 1 FROM tai_khoan WHERE ten_dang_nhap = ? AND ma_tai_khoan <> ?', 'si',
        [$f['ten_dang_nhap'], $hd === 'sua' ? $id_sua : 0])) {
        $loi['ten_dang_nhap'] = 'Tên đăng nhập đã tồn tại.';
    }
    if ($hd === 'them' && $mat_khau === '') {
        $loi['mat_khau'] = 'Vui lòng nhập mật khẩu.';
    } elseif ($mat_khau !== '' && (mb_strlen($mat_khau) < 6 || strlen($mat_khau) > 72)) {
        $loi['mat_khau'] = 'Mật khẩu phải từ 6 đến 72 ký tự.';
    }
    if (!isset(NHAN_VAI_TRO[$f['vai_tro']])) {
        $loi['vai_tro'] = 'Vui lòng chọn vai trò.';
    } elseif ($f['vai_tro'] === 'SinhVien') {
        if ($f['ma_sinh_vien'] === '' || !isset($ds_sv[$f['ma_sinh_vien']])) {
            $loi['ma_sinh_vien'] = 'Vui lòng chọn sinh viên (chưa có tài khoản) để liên kết.';
        }
    } else {
        $f['ma_sinh_vien'] = ''; // Admin không gắn với hồ sơ sinh viên
    }
    if (!in_array($f['trang_thai'], ['0', '1'], true)) {
        $loi['trang_thai'] = 'Trạng thái không hợp lệ.';
    }

    if (!$loi) {
        try {
            $ma_sv = hoac_null($f['ma_sinh_vien']);
            if ($hd === 'them') {
                thuc_thi($conn, 'INSERT INTO tai_khoan (ten_dang_nhap, mat_khau, vai_tro, trang_thai, ma_sinh_vien) VALUES (?, ?, ?, ?, ?)', 'sssis',
                    [$f['ten_dang_nhap'], password_hash($mat_khau, PASSWORD_DEFAULT), $f['vai_tro'], (int)$f['trang_thai'], $ma_sv]);
                dat_thong_bao('thanh_cong', 'Đã thêm tài khoản "' . $f['ten_dang_nhap'] . '".');
            } else {
                if ($mat_khau !== '') {
                    thuc_thi($conn, 'UPDATE tai_khoan SET ten_dang_nhap = ?, mat_khau = ?, vai_tro = ?, trang_thai = ?, ma_sinh_vien = ? WHERE ma_tai_khoan = ?', 'sssisi',
                        [$f['ten_dang_nhap'], password_hash($mat_khau, PASSWORD_DEFAULT), $f['vai_tro'], (int)$f['trang_thai'], $ma_sv, $id_sua]);
                } else {
                    thuc_thi($conn, 'UPDATE tai_khoan SET ten_dang_nhap = ?, vai_tro = ?, trang_thai = ?, ma_sinh_vien = ? WHERE ma_tai_khoan = ?', 'ssisi',
                        [$f['ten_dang_nhap'], $f['vai_tro'], (int)$f['trang_thai'], $ma_sv, $id_sua]);
                }
                dat_thong_bao('thanh_cong', 'Đã cập nhật tài khoản "' . $f['ten_dang_nhap'] . '".'
                    . ($la_minh ? ' Nếu bạn vừa đổi tên đăng nhập hoặc mật khẩu của chính mình, lần đăng nhập sau hãy dùng thông tin mới.' : ''));
            }
            chuyen_huong('tai_khoan.php');
        } catch (mysqli_sql_exception $ex) {
            $loi['_chung'] = (int)$ex->getCode() === 1062
                ? 'Tên đăng nhập hoặc sinh viên liên kết đã có tài khoản khác.'
                : 'Không thể lưu dữ liệu. Vui lòng thử lại.';
        }
    }
}

/* ---------- Dữ liệu danh sách ---------- */
if ($act === 'ds') {
    $q  = trim((string)($_GET['q'] ?? ''));
    $vt = trim((string)($_GET['vai_tro'] ?? ''));
    $tt = trim((string)($_GET['tt'] ?? ''));
    $dk = [];
    $kieu = '';
    $ts = [];
    if ($q !== '') {
        $dk[] = '(tk.ten_dang_nhap LIKE ? OR sv.ho_va_ten LIKE ?)';
        $kieu .= 'ss';
        array_push($ts, like($q), like($q));
    }
    if (isset(NHAN_VAI_TRO[$vt])) {
        $dk[] = 'tk.vai_tro = ?';
        $kieu .= 's';
        $ts[] = $vt;
    }
    if ($tt === '0' || $tt === '1') {
        $dk[] = 'tk.trang_thai = ?';
        $kieu .= 'i';
        $ts[] = (int)$tt;
    }
    $where = $dk ? 'WHERE ' . implode(' AND ', $dk) : '';
    $tu_bang = 'FROM tai_khoan tk LEFT JOIN sinh_vien sv ON sv.ma_sinh_vien = tk.ma_sinh_vien';
    $tong = (int)lay_gia_tri($conn, "SELECT COUNT(*) $tu_bang $where", $kieu, $ts);
    $pt   = tinh_phan_trang($tong);
    $ds   = lay_nhieu(
        $conn,
        "SELECT tk.*, sv.ho_va_ten, sv.ma_lop $tu_bang $where ORDER BY tk.vai_tro, tk.ten_dang_nhap LIMIT ? OFFSET ?",
        $kieu . 'ii',
        array_merge($ts, [$pt['moi_trang'], $pt['offset']])
    );
}

/* ---------- Giao diện ---------- */
bat_dau_trang('Quản lý tài khoản', $goc, 'tai_khoan', $nd);

if ($act === 'ds') {
    dau_muc('Danh sách tài khoản', 'Tài khoản Quản lý (Admin) và Sinh viên đăng nhập hệ thống.',
        '<a href="?act=them" class="btn btn-chinh">' . icon('plus', 18) . ' Thêm tài khoản</a>');
    ?>
    <form method="get" class="thanh-loc">
        <div class="o-tim"><?= icon('search', 18) ?>
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo tên đăng nhập hoặc họ tên sinh viên...">
        </div>
        <select name="vai_tro" aria-label="Lọc theo vai trò">
            <option value="">Mọi vai trò</option>
            <?php foreach (NHAN_VAI_TRO as $k => $v) { ?>
                <option value="<?= e($k) ?>"<?= $k === $vt ? ' selected' : '' ?>><?= e($v) ?></option>
            <?php } ?>
        </select>
        <select name="tt" aria-label="Lọc theo trạng thái">
            <option value="">Mọi trạng thái</option>
            <option value="1"<?= $tt === '1' ? ' selected' : '' ?>>Đang kích hoạt</option>
            <option value="0"<?= $tt === '0' ? ' selected' : '' ?>>Đã khóa</option>
        </select>
        <button type="submit" class="btn btn-chinh">Tìm kiếm</button>
        <?php if ($q !== '' || $vt !== '' || $tt !== '') { ?><a href="tai_khoan.php" class="btn btn-vien">Đặt lại</a><?php } ?>
    </form>

    <section class="the">
        <div class="bang-boc">
            <table class="bang">
                <thead><tr>
                    <th>Tên đăng nhập</th><th>Vai trò</th><th>Sinh viên liên kết</th><th>Trạng thái</th><th class="thao-tac">Thao tác</th>
                </tr></thead>
                <tbody>
                <?php if (!$ds) { ?>
                    <tr><td colspan="5" class="rong">Không có tài khoản nào phù hợp.</td></tr>
                <?php } foreach ($ds as $r) {
                    $la_toi = (int)$r['ma_tai_khoan'] === (int)$nd['ma_tai_khoan']; ?>
                    <tr>
                        <td><b><?= e($r['ten_dang_nhap']) ?></b><?= $la_toi ? ' <span class="nhan nhan-xam">Bạn</span>' : '' ?></td>
                        <td><span class="nhan <?= $r['vai_tro'] === 'Admin' ? 'nhan-info' : 'nhan-xam' ?>"><?= e(NHAN_VAI_TRO[$r['vai_tro']] ?? $r['vai_tro']) ?></span></td>
                        <td><?= $r['ma_sinh_vien'] ? e($r['ho_va_ten']) . ' <span class="phu">(' . e($r['ma_sinh_vien']) . ' · ' . e($r['ma_lop']) . ')</span>' : '<span class="phu">—</span>' ?></td>
                        <td><?= (int)$r['trang_thai'] ? '<span class="nhan nhan-ok">Kích hoạt</span>' : '<span class="nhan nhan-err">Đã khóa</span>' ?></td>
                        <td class="thao-tac">
                            <a class="nut-icon sua" href="?act=sua&amp;ma=<?= (int)$r['ma_tai_khoan'] ?>" title="Sửa" aria-label="Sửa"><?= icon('edit', 17) ?></a>
                            <?php if (!$la_toi) { ?>
                                <form method="post" class="form-dong" data-xac-nhan="<?= e(((int)$r['trang_thai'] ? 'Khóa' : 'Mở khóa') . ' tài khoản "' . $r['ten_dang_nhap'] . '"?') ?>" data-nut="Đồng ý" data-kieu="chinh">
                                    <?= csrf_input() ?>
                                    <input type="hidden" name="hanh_dong" value="doi_trang_thai">
                                    <input type="hidden" name="ma" value="<?= (int)$r['ma_tai_khoan'] ?>">
                                    <button type="submit" class="nut-icon khoa" title="<?= (int)$r['trang_thai'] ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?>"
                                            aria-label="Khóa hoặc mở khóa"><?= icon((int)$r['trang_thai'] ? 'lock' : 'unlock', 17) ?></button>
                                </form>
                                <?= form_xoa((string)$r['ma_tai_khoan'], 'Bạn có chắc chắn muốn xóa tài khoản "' . $r['ten_dang_nhap'] . '"? Thao tác này không thể hoàn tác.') ?>
                            <?php } ?>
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
    dau_muc($la_them ? 'Thêm tài khoản mới' : 'Sửa tài khoản', 'Các trường có dấu (*) là bắt buộc.',
        '<a href="tai_khoan.php" class="btn btn-vien">' . icon('back', 18) . ' Quay lại</a>');
    $khoa_chon = $la_minh ? 'disabled' : '';
    ?>
    <section class="the">
        <form method="post" class="the-than" novalidate autocomplete="off">
            <?= csrf_input() ?>
            <input type="hidden" name="hanh_dong" value="<?= $la_them ? 'them' : 'sua' ?>">
            <?php if ($la_minh) { ?>
                <div class="thong-bao thong-bao-thong_tin"><?= icon('info', 19) ?><span>Đây là tài khoản của bạn nên không thể tự đổi vai trò hoặc tự khóa. Bạn vẫn có thể đổi tên đăng nhập và mật khẩu.</span></div>
            <?php } ?>
            <?php if (isset($loi['_chung'])) { ?>
                <div class="thong-bao thong-bao-loi"><?= icon('alert', 19) ?><span><?= e($loi['_chung']) ?></span></div>
            <?php } ?>
            <div class="luoi-form">
                <?= o_nhap('ten_dang_nhap', 'Tên đăng nhập', $f['ten_dang_nhap'], $loi, ['bat_buoc' => true, 'maxlength' => 50,
                    'placeholder' => 'Sinh viên nên dùng MSSV', 'them' => 'autocomplete="off"']) ?>
                <?= o_nhap('mat_khau', $la_them ? 'Mật khẩu' : 'Mật khẩu mới', '', $loi, ['type' => 'password', 'bat_buoc' => $la_them, 'maxlength' => 72,
                    'goi_y' => $la_them ? 'Tối thiểu 6 ký tự. Mật khẩu được mã hóa trước khi lưu.' : 'Để trống nếu không muốn đổi mật khẩu.', 'them' => 'autocomplete="new-password"']) ?>
                <?= o_chon('vai_tro', 'Vai trò', $f['vai_tro'], NHAN_VAI_TRO, $loi, ['bat_buoc' => true, 'chon_mau' => null, 'them' => $khoa_chon]) ?>
                <?= o_chon('trang_thai', 'Trạng thái', $f['trang_thai'], ['1' => 'Kích hoạt', '0' => 'Khóa'], $loi, ['bat_buoc' => true, 'chon_mau' => null, 'them' => $khoa_chon]) ?>
                <div class="rong-doi" id="khoiSinhVien">
                    <?= o_chon('ma_sinh_vien', 'Sinh viên liên kết', $f['ma_sinh_vien'], $ds_sv, $loi, [
                        'chon_mau' => '-- Chọn sinh viên --', 'them' => trim($khoa_chon . ' data-dien-ten="f_ten_dang_nhap"'),
                        'goi_y' => 'Chỉ hiển thị sinh viên chưa có tài khoản. Tài khoản Admin không cần liên kết.']) ?>
                </div>
            </div>
            <div class="hang-nut">
                <button type="submit" class="btn btn-chinh"><?= icon('check', 18) ?> <?= $la_them ? 'Thêm tài khoản' : 'Lưu thay đổi' ?></button>
                <a href="tai_khoan.php" class="btn btn-vien">Hủy bỏ</a>
            </div>
        </form>
    </section>
    <?php
}
ket_thuc_trang($goc);
