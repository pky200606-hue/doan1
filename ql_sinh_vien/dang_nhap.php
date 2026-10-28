<?php
require_once 'config/ket_noi.php';
require_once 'includes/ham.php';
require_once 'includes/xac_thuc.php';

$goc = '';

// Đã đăng nhập rồi thì vào thẳng trang của mình
if (!empty($_SESSION['nguoi_dung'])) {
    chuyen_huong(trang_chu_theo_vai_tro($_SESSION['nguoi_dung']['vai_tro'], $goc));
}

$loi = '';
$ten = '';
$doi_tuong = (($_POST['doi_tuong'] ?? $_GET['dt'] ?? 'SinhVien') === 'Admin') ? 'Admin' : 'SinhVien';

const SO_LAN_SAI_TOI_DA = 5;
const THOI_GIAN_KHOA_GIAY = 60;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    kiem_tra_csrf();
    $ten = trim((string)($_POST['ten_dang_nhap'] ?? ''));
    $mk  = (string)($_POST['mat_khau'] ?? '');

    // Hạn chế dò mật khẩu: sai quá 5 lần thì tạm khóa 60 giây
    $khoa_den = $_SESSION['dn_khoa_den'] ?? 0;
    if ($khoa_den > time()) {
        $loi = 'Bạn nhập sai quá nhiều lần. Vui lòng thử lại sau ' . ($khoa_den - time()) . ' giây.';
    } elseif ($ten === '' || $mk === '') {
        $loi = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.';
    } else {
        $tk = lay_mot(
            $conn,
            'SELECT tk.*, sv.ho_va_ten
             FROM tai_khoan tk
             LEFT JOIN sinh_vien sv ON sv.ma_sinh_vien = tk.ma_sinh_vien
             WHERE tk.ten_dang_nhap = ?',
            's',
            [$ten]
        );

        if (!$tk || !password_verify($mk, $tk['mat_khau'])) {
            $_SESSION['dn_sai'] = ($_SESSION['dn_sai'] ?? 0) + 1;
            if ($_SESSION['dn_sai'] >= SO_LAN_SAI_TOI_DA) {
                $_SESSION['dn_sai'] = 0;
                $_SESSION['dn_khoa_den'] = time() + THOI_GIAN_KHOA_GIAY;
            }
            $loi = 'Tên đăng nhập hoặc mật khẩu không đúng.';
        } elseif (!(int)$tk['trang_thai']) {
            $loi = 'Tài khoản đã bị khóa. Vui lòng liên hệ bộ phận quản lý để được hỗ trợ.';
        } elseif (($doi_tuong === 'Admin') !== ($tk['vai_tro'] === 'Admin')) {
            $loi = $doi_tuong === 'Admin'
                ? 'Đây là tài khoản sinh viên. Vui lòng chọn tab "Sinh viên" để đăng nhập.'
                : 'Đây là tài khoản quản lý. Vui lòng chọn tab "Quản lý" để đăng nhập.';
        } else {
            // Đăng nhập thành công
            session_regenerate_id(true); // chống tấn công cố định phiên (session fixation)
            $_SESSION['dn_sai'] = 0;
            $_SESSION['dn_khoa_den'] = 0;
            $_SESSION['nguoi_dung'] = [
                'ma_tai_khoan'  => (int)$tk['ma_tai_khoan'],
                'ten_dang_nhap' => $tk['ten_dang_nhap'],
                'vai_tro'       => $tk['vai_tro'],
                'ma_sinh_vien'  => $tk['ma_sinh_vien'],
                'ho_ten'        => $tk['vai_tro'] === 'Admin' ? 'Quản trị viên' : ($tk['ho_va_ten'] ?: $tk['ten_dang_nhap']),
            ];
            $_SESSION['hoat_dong_cuoi'] = time();
            chuyen_huong(trang_chu_theo_vai_tro($tk['vai_tro'], $goc));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập | <?= e(TEN_HE_THONG) ?> - CTUT</title>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="trang-dang-nhap">
<div class="dn-khung">

    <section class="dn-gioi-thieu">
        <div class="dn-gioi-thieu-noi-dung">
            <span class="logo-tron to"><img src="assets/img/logo.png" alt="Logo Trường Đại học Kỹ thuật - Công nghệ Cần Thơ"></span>
            <p class="dn-truong">TRƯỜNG ĐẠI HỌC</p>
            <h1>KỸ THUẬT - CÔNG NGHỆ CẦN THƠ</h1>
            <div class="dn-gach"></div>
            <p class="dn-ten-he-thong">Hệ thống quản lý thông tin sinh viên</p>
            <ul class="dn-tinh-nang">
                <li><?= icon('cap', 20) ?><span></span></li>
                <li><?= icon('users', 20) ?><span></span></li>
                <li><?= icon('shield', 20) ?><span></span></li>
            </ul>
        </div>
        <small class="dn-ban-quyen">© <?= date('Y') ?>CTUT</small>
    </section>

    <section class="dn-form">
        <div class="dn-the">
            <h2>Đăng nhập hệ thống</h2>
            <p class="phu">Chọn đối tượng sử dụng và nhập tài khoản đã được cấp.</p>

            <?php hien_thong_bao(); ?>
            <?php if ($loi !== '') { ?>
                <div class="thong-bao thong-bao-loi" role="alert"><?= icon('alert', 19) ?><span><?= e($loi) ?></span></div>
            <?php } ?>

            <div class="tab-doi-tuong" role="tablist">
                <button type="button" class="tab-dt<?= $doi_tuong === 'SinhVien' ? ' dang-chon' : '' ?>" data-dt="SinhVien" data-nhan="Mã số sinh viên" data-goi-y="Nhập MSSV, ví dụ HTTT2411001">
                    <?= icon('user', 18) ?> Sinh viên
                </button>
                <button type="button" class="tab-dt<?= $doi_tuong === 'Admin' ? ' dang-chon' : '' ?>" data-dt="Admin" data-nhan="Tên đăng nhập quản lý" data-goi-y="Nhập tên đăng nhập quản lý">
                    <?= icon('shield', 18) ?> Quản lý
                </button>
            </div>

            <form method="post" autocomplete="on" novalidate>
                <?= csrf_input() ?>
                <input type="hidden" name="doi_tuong" id="doiTuong" value="<?= e($doi_tuong) ?>">

                <div class="nhom">
                    <label for="tenDangNhap" id="nhanTen"><?= $doi_tuong === 'Admin' ? 'Tên đăng nhập quản lý' : 'Mã số sinh viên' ?></label>
                    <div class="o-icon"><?= icon('user', 18) ?>
                        <input type="text" id="tenDangNhap" name="ten_dang_nhap" value="<?= e($ten) ?>" maxlength="50"
                               placeholder="<?= $doi_tuong === 'Admin' ? 'Nhập tên đăng nhập quản lý' : 'Nhập MSSV, ví dụ HTTT2411001' ?>"
                               autocomplete="username" required autofocus>
                    </div>
                </div>

                <div class="nhom">
                    <label for="matKhau">Mật khẩu</label>
                    <div class="o-icon"><?= icon('lock', 18) ?>
                        <input type="password" id="matKhau" name="mat_khau" placeholder="Nhập mật khẩu" autocomplete="current-password" required>
                        <button type="button" class="hien-mk" id="hienMatKhau" aria-label="Hiện/ẩn mật khẩu"><?= icon('eye', 18) ?></button>
                    </div>
                </div>

                <button type="submit" class="btn btn-chinh btn-rong">Đăng nhập</button>
            </form>

            <p class="dn-luu-y"></p>
        </div>
    </section>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
