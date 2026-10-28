<?php
///// Kết nối CSDL (MySQL - sử dụng mysqli)
$servername = "localhost";
$port       = 3306;             // cổng MySQL (XAMPP mặc định 3306)
$username   = "root";           // để tên username
$password   = "110999";         // để password (đổi theo máy của bạn)
$dbname     = "ql_sinh_vien";   // tên CSDL

// Báo lỗi dạng ngoại lệ để bắt bằng try/catch (không in lỗi kỹ thuật ra màn hình)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($servername, $username, $password, $dbname, $port); // sử dụng mysqli
    $conn->set_charset("utf8mb4"); // hiển thị đúng tiếng Việt
} catch (mysqli_sql_exception $ex) {
    http_response_code(500);
    die("<div style='font-family:Arial,sans-serif;max-width:560px;margin:80px auto;padding:24px;border:1px solid #f1b5b0;border-radius:10px;background:#fdecea;color:#7a1f18'>
            <h3 style='margin-top:0'>Kết nối cơ sở dữ liệu thất bại</h3>
            <p>Vui lòng kiểm tra: MySQL trong XAMPP đã bật chưa, đã nhập file <b>database/ql_sinh_vien.sql</b> chưa,
            và thông tin tài khoản trong <b>config/ket_noi.php</b> có đúng không.</p>
         </div>");
}
