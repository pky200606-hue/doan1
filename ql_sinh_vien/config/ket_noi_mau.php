
<?php
// Cấu hình kết nối MySQL mẫu
$servername = "localhost:3306";
$username   = "ten_nguoi_dung";
$password   = "mat_khau";
$dbname     = "ql_sinh_vien";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $ex) {
    die("Kết nối thất bại.");
}
