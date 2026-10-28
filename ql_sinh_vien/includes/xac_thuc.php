<?php
/**
 * includes/xac_thuc.php
 * Kiểm tra đăng nhập và phân quyền Ở PHÍA MÁY CHỦ cho từng trang.
 * (Không chỉ ẩn/hiện nút trên giao diện - mọi trang đều tự kiểm tra quyền.)
 */

function trang_chu_theo_vai_tro(string $vai_tro, string $goc): string
{
    return $goc . ($vai_tro === 'Admin' ? 'admin/tong_quan.php' : 'sinh_vien/ho_so.php');
}

// Xóa phiên đăng nhập nhưng vẫn giữ được thông báo hiển thị ở trang đăng nhập
function ket_thuc_phien(string $loai, string $noi_dung): void
{
    $_SESSION = [];
    session_regenerate_id(true);
    dat_thong_bao($loai, $noi_dung);
}

function yeu_cau_dang_nhap(mysqli $conn, string $goc): array
{
    // Không cho trình duyệt lưu cache trang đã đăng nhập (tránh bấm Back sau khi đăng xuất)
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');

    $nd = $_SESSION['nguoi_dung'] ?? null;
    if (!$nd) {
        chuyen_huong($goc . 'dang_nhap.php');
    }

    // Hết thời gian hoạt động
    if (time() - ($_SESSION['hoat_dong_cuoi'] ?? 0) > THOI_GIAN_PHIEN) {
        ket_thuc_phien('canh_bao', 'Phiên làm việc đã hết hạn do không hoạt động. Vui lòng đăng nhập lại.');
        chuyen_huong($goc . 'dang_nhap.php');
    }
    $_SESSION['hoat_dong_cuoi'] = time();

    // Kiểm tra lại tài khoản trong CSDL: bị khóa/xóa/đổi quyền thì có hiệu lực ngay
    $tk = lay_mot(
        $conn,
        'SELECT vai_tro, trang_thai, ma_sinh_vien FROM tai_khoan WHERE ma_tai_khoan = ?',
        'i',
        [(int)$nd['ma_tai_khoan']]
    );
    if (!$tk || !(int)$tk['trang_thai']) {
        ket_thuc_phien('loi', 'Tài khoản của bạn đã bị khóa hoặc không còn tồn tại.');
        chuyen_huong($goc . 'dang_nhap.php');
    }
    $nd['vai_tro'] = $tk['vai_tro'];
    $nd['ma_sinh_vien'] = $tk['ma_sinh_vien'];
    $_SESSION['nguoi_dung'] = $nd;
    return $nd;
}

function yeu_cau_admin(mysqli $conn, string $goc): array
{
    $nd = yeu_cau_dang_nhap($conn, $goc);
    if ($nd['vai_tro'] !== 'Admin') {
        dat_thong_bao('loi', 'Bạn không có quyền truy cập chức năng quản lý.');
        chuyen_huong(trang_chu_theo_vai_tro($nd['vai_tro'], $goc));
    }
    return $nd;
}

function yeu_cau_sinh_vien(mysqli $conn, string $goc): array
{
    $nd = yeu_cau_dang_nhap($conn, $goc);
    if ($nd['vai_tro'] !== 'SinhVien') {
        chuyen_huong(trang_chu_theo_vai_tro($nd['vai_tro'], $goc));
    }
    return $nd;
}
