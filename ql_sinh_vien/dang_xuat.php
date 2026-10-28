<?php
require_once 'includes/ham.php';
require_once 'includes/xac_thuc.php';

// Đăng xuất: hủy toàn bộ dữ liệu phiên làm việc rồi quay về trang đăng nhập
ket_thuc_phien('thanh_cong', 'Bạn đã đăng xuất thành công.');
chuyen_huong('dang_nhap.php');
