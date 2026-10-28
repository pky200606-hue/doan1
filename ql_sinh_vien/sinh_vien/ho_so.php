<?php
require_once '../config/ket_noi.php';
require_once '../includes/ham.php';
require_once '../includes/xac_thuc.php';
require_once '../includes/giao_dien.php';

$goc = '../';
$nd  = yeu_cau_sinh_vien($conn, $goc);

// Sinh viên chỉ xem được hồ sơ gắn với CHÍNH tài khoản của mình.
// Mã sinh viên lấy từ phiên đăng nhập trên máy chủ, tuyệt đối không nhận từ URL/biểu mẫu.
$sv = $nd['ma_sinh_vien'] ? lay_ho_so($conn, $nd['ma_sinh_vien']) : null;

bat_dau_trang('Hồ sơ cá nhân', $goc, 'ho_so', $nd);

if (!$sv) {
    dau_muc('Hồ sơ cá nhân');
    echo '<div class="thong-bao thong-bao-canh_bao">' . icon('alert', 19)
        . '<span>Tài khoản của bạn chưa được liên kết với hồ sơ sinh viên. Vui lòng liên hệ bộ phận quản lý để được hỗ trợ.</span></div>';
} else {
    dau_muc('Hồ sơ cá nhân', 'Thông tin do nhà trường lưu trữ. Bạn chỉ có quyền xem.',
        '<button type="button" class="btn btn-vien" onclick="window.print()">' . icon('printer', 18) . ' In hồ sơ</button>');
    echo ho_so_dau($sv);
    echo ho_so_chi_tiet($sv);
    echo '<div class="thong-bao thong-bao-thong_tin an-khi-in">' . icon('info', 19)
        . '<span>Nếu phát hiện thông tin chưa chính xác, vui lòng liên hệ bộ phận quản lý của Khoa để được điều chỉnh.</span></div>';
}
ket_thuc_trang($goc);
