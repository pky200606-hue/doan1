<?php
// Trang gốc: điều hướng theo trạng thái đăng nhập
require_once 'includes/ham.php';
require_once 'includes/xac_thuc.php';

$nd = $_SESSION['nguoi_dung'] ?? null;
chuyen_huong($nd ? trang_chu_theo_vai_tro($nd['vai_tro'], '') : 'dang_nhap.php');
