<?php
/**
 * includes/giao_dien.php
 * Khung giao diện dùng chung cho các trang sau khi đăng nhập.
 */

function bat_dau_trang(string $tieu_de, string $goc, string $muc, array $nd): void
{
    $la_admin = $nd['vai_tro'] === 'Admin';

    // [mã mục, nhãn, biểu tượng, đường dẫn]  - chuỗi đơn = tiêu đề nhóm menu
    $menu = $la_admin ? [
        ['tong_quan', 'Tổng quan', 'home', 'admin/tong_quan.php'],
        'Quản lý đào tạo',
        ['khoa', 'Khoa', 'building', 'admin/khoa.php'],
        ['bo_mon', 'Bộ môn', 'layers', 'admin/bo_mon.php'],
        ['nganh', 'Ngành', 'book', 'admin/nganh.php'],
        ['lop', 'Lớp', 'grid', 'admin/lop.php'],
        'Người học',
        ['sinh_vien', 'Sinh viên', 'users', 'admin/sinh_vien.php'],
        ['phe_duyet', 'Phê duyệt chỉnh sửa', 'edit', 'admin/phe_duyet_chinh_sua.php'],
        'Hệ thống',
        ['tai_khoan', 'Tài khoản', 'key', 'admin/tai_khoan.php'],
    ] : [
        'Cổng thông tin',
        ['ho_so', 'Hồ sơ cá nhân', 'user', 'sinh_vien/ho_so.php'],
        ['yeu_cau_sua', 'Yêu cầu chỉnh sửa', 'edit', 'sinh_vien/yeu_cau_chinh_sua.php'],
    ];
    ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($tieu_de) ?> | <?= e(TEN_HE_THONG) ?> - CTUT</title>
    <link rel="icon" type="image/png" href="<?= $goc ?>assets/img/favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $goc ?>assets/css/style.css">
</head>
<body>
<div class="khung">
    <aside class="thanh-ben" id="thanhBen">
        <div class="thuong-hieu">
            <span class="logo-tron"><img src="<?= $goc ?>assets/img/logo.png" alt="Logo CTUT"></span>
            <div>
                <b>CTUT</b>
                <small>Đại học Kỹ thuật - Công nghệ Cần Thơ</small>
            </div>
        </div>
        <nav class="menu" aria-label="Menu chính">
            <?php foreach ($menu as $m) {
                if (is_string($m)) {
                    echo '<div class="nhom-menu">' . e($m) . '</div>';
                    continue;
                }
                [$ma, $nhan, $ic, $url] = $m;
                echo '<a href="' . $goc . $url . '"' . ($muc === $ma ? ' class="dang-chon" aria-current="page"' : '') . '>'
                    . icon($ic, 19) . '<span>' . e($nhan) . '</span></a>';
            } ?>
        </nav>
        <div class="chan-ben">
            <a href="<?= $goc ?>dang_xuat.php" class="nut-dang-xuat"><?= icon('logout', 19) ?><span>Đăng xuất</span></a>
        </div>
    </aside>
    <div class="lop-phu" id="lopPhu"></div>

    <div class="phan-chinh">
        <header class="thanh-tren">
            <button type="button" class="nut-menu" id="nutMenu" aria-label="Mở menu"><?= icon('menu', 22) ?></button>
            <h1 class="tieu-de-trang"><?= e($tieu_de) ?></h1>
            <div class="nguoi-dung">
                <span class="avatar"><?= e(chu_cai_dau($nd['ho_ten'])) ?></span>
                <div class="thong-tin-nd">
                    <b><?= e($nd['ho_ten']) ?></b>
                    <small><?= $la_admin ? 'Quản lý (Admin)' : 'Sinh viên · ' . e($nd['ten_dang_nhap']) ?></small>
                </div>
            </div>
        </header>
        <main class="noi-dung">
            <?php hien_thong_bao(); ?>
    <?php
}

function ket_thuc_trang(string $goc): void
{
    ?>
        </main>
        <footer class="chan-trang">
            © <?= date('Y') ?> <?= e(TEN_TRUONG) ?> · Khoa Công nghệ thông tin
        </footer>
    </div>
</div>

<!-- Hộp thoại xác nhận (dùng cho các thao tác xóa) -->
<div class="modal" id="hopXacNhan" hidden>
    <div class="modal-hop" role="dialog" aria-modal="true" aria-labelledby="mdTieuDe">
        <div class="modal-icon"><?= icon('alert', 28) ?></div>
        <h3 id="mdTieuDe">Xác nhận thao tác</h3>
        <p id="mdNoiDung"></p>
        <div class="modal-nut">
            <button type="button" class="btn btn-vien" id="mdHuy">Hủy bỏ</button>
            <button type="button" class="btn btn-nguy-hiem" id="mdDongY">Đồng ý</button>
        </div>
    </div>
</div>
<script src="<?= $goc ?>assets/js/main.js"></script>
</body>
</html>
    <?php
}

// Tiêu đề mục + mô tả + vùng nút thao tác (HTML tin cậy do lập trình viên truyền vào)
function dau_muc(string $tieu_de, string $mo_ta = '', string $hanh_dong = ''): void
{
    echo '<div class="dau-muc"><div><h2>' . e($tieu_de) . '</h2>' . ($mo_ta !== '' ? '<p>' . e($mo_ta) . '</p>' : '') . '</div>'
        . ($hanh_dong !== '' ? '<div class="hanh-dong">' . $hanh_dong . '</div>' : '') . '</div>';
}

// Khối tiêu đề hồ sơ (ảnh đại diện chữ cái + tên + MSSV + trạng thái)
function ho_so_dau(array $sv): string
{
    return '<section class="the ho-so-dau">'
        . '<span class="avatar lon">' . e(chu_cai_dau($sv['ho_va_ten'])) . '</span>'
        . '<div class="ho-so-ten"><h2>' . e($sv['ho_va_ten']) . '</h2>'
        . '<p>MSSV: <b>' . e($sv['ma_sinh_vien']) . '</b> &nbsp;·&nbsp; Lớp: <b>' . e($sv['ma_lop']) . '</b> &nbsp;·&nbsp; ' . e($sv['ten_nganh']) . '</p></div>'
        . '<div class="ho-so-tt">' . nhan_trang_thai($sv['trang_thai_hoc_tap']) . '</div></section>';
}

// Chi tiết hồ sơ sinh viên (chỉ xem) - dùng chung cho Admin và Sinh viên
function ho_so_chi_tiet(array $sv): string
{
    $hang = function (string $nhan, $gt, bool $html = false): string {
        $hien = ($gt === null || $gt === '') ? '<span class="trong">Chưa cập nhật</span>' : ($html ? $gt : e($gt));
        return '<div><dt>' . e($nhan) . '</dt><dd>' . $hien . '</dd></div>';
    };
    $khoi = function (string $tieu_de, string $ic, string $noi_dung): string {
        return '<section class="the khoi"><div class="the-dau">' . icon($ic, 19) . '<h3>' . e($tieu_de) . '</h3></div>'
            . '<dl class="luoi-thong-tin">' . $noi_dung . '</dl></section>';
    };

    $h  = '<div class="luoi-khoi">';
    $h .= $khoi('Thông tin cá nhân', 'user',
        $hang('Họ và tên', $sv['ho_va_ten']) . $hang('Mã số sinh viên', $sv['ma_sinh_vien'])
        . $hang('Ngày sinh', $sv['ngay_sinh'] ? ngay_vn($sv['ngay_sinh']) : null) . $hang('Giới tính', $sv['gioi_tinh'])
        . $hang('Dân tộc', $sv['dan_toc']) . $hang('Quốc tịch', $sv['quoc_tich'])
        . $hang('Quê quán', $sv['que_quan']) . $hang('Địa chỉ thường trú', $sv['dia_chi_thuong_tru']));
    $h .= $khoi('Giấy tờ & liên hệ', 'id',
        $hang('Số CMND/CCCD', $sv['so_cmnd_cccd']) . $hang('Nơi cấp', $sv['noi_cap_cccd'])
        . $hang('Số điện thoại', $sv['so_dien_thoai']) . $hang('Email', $sv['email'])
        . $hang('Số tài khoản ngân hàng', $sv['so_tai_khoan_ngan_hang']));
    $h .= $khoi('Đoàn - Đảng', 'flag',
        $hang('Nơi vào Đoàn', $sv['noi_vao_doan'])
        . $hang('Ngày vào Đảng', $sv['ngay_vao_dang'] ? ngay_vn($sv['ngay_vao_dang']) : null));
    $h .= $khoi('Thông tin học vụ', 'cap',
        $hang('Khoa', $sv['ten_khoa']) . $hang('Bộ môn', $sv['ten_bo_mon'])
        . $hang('Ngành đào tạo', $sv['ten_nganh'] . ' (' . $sv['ma_nganh'] . ')')
        . $hang('Lớp sinh hoạt', $sv['ma_lop'] . ' - ' . $sv['ten_lop']) . $hang('Khóa học', $sv['khoa_hoc'])
        . $hang('Trạng thái học tập', nhan_trang_thai($sv['trang_thai_hoc_tap']), true));
    return $h . '</div>';
}
