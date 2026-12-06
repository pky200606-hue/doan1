<?php
/**
 * includes/ham.php
 * Các hàm dùng chung cho toàn hệ thống (session, bảo mật, truy vấn, hiển thị).
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
date_default_timezone_set('Asia/Ho_Chi_Minh');

/* ---------- Hằng số cấu hình ---------- */
const TEN_TRUONG         = 'Trường Đại học Kỹ thuật - Công nghệ Cần Thơ';
const TEN_HE_THONG       = 'Quản lý thông tin sinh viên';
const MAT_KHAU_MAC_DINH  = 'Sv@123456';   // mật khẩu khi hệ thống tự tạo tài khoản cho sinh viên mới
const THOI_GIAN_PHIEN    = 1800;          // tự đăng xuất sau 30 phút không hoạt động
const SO_DONG_MOI_TRANG  = 10;
const TRANG_THAI_HOC_TAP = ['Đang học', 'Bảo lưu', 'Tốt nghiệp', 'Buộc thôi học'];

/* ---------- Tiện ích hiển thị ---------- */

// Chống XSS: luôn dùng e() khi in dữ liệu ra HTML
function e($s): string
{
    return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8');
}

function ngay_vn(?string $d): string
{
    if (!$d || $d === '0000-00-00') {
        return '—';
    }
    $t = strtotime($d);
    return $t ? date('d/m/Y', $t) : '—';
}

function ngay_hop_le(string $d): bool
{
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}

function chuyen_huong(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// Chuỗi rỗng -> NULL (để lưu NULL vào CSDL cho các cột không bắt buộc)
function hoac_null($v)
{
    $v = is_string($v) ? trim($v) : $v;
    return ($v === '' || $v === null) ? null : $v;
}

// Chuỗi dùng cho LIKE (có escape ký tự đặc biệt % và _)
function like(string $s): string
{
    return '%' . addcslashes($s, '%_\\') . '%';
}

// Chữ cái đầu của tên để làm ảnh đại diện (VD: "Nguyễn Văn An" -> "NA")
function chu_cai_dau(string $ten): string
{
    $t = preg_split('/\s+/u', trim($ten), -1, PREG_SPLIT_NO_EMPTY);
    if (!$t) {
        return '?';
    }
    $a = mb_substr($t[0], 0, 1);
    $b = count($t) > 1 ? mb_substr(end($t), 0, 1) : '';
    return mb_strtoupper($a . $b);
}

function nhan_trang_thai(string $tt): string
{
    $map = ['Đang học' => 'ok', 'Bảo lưu' => 'warn', 'Tốt nghiệp' => 'info', 'Buộc thôi học' => 'err'];
    return '<span class="nhan nhan-' . ($map[$tt] ?? 'xam') . '">' . e($tt) . '</span>';
}

/* ---------- Thông báo (flash message) ---------- */

function dat_thong_bao(string $loai, string $noi_dung): void
{
    $_SESSION['thong_bao'][] = ['loai' => $loai, 'nd' => $noi_dung];
}

function hien_thong_bao(): void
{
    $ds = $_SESSION['thong_bao'] ?? [];
    unset($_SESSION['thong_bao']);
    $ic = ['thanh_cong' => 'check', 'loi' => 'alert', 'canh_bao' => 'alert', 'thong_tin' => 'info'];
    foreach ($ds as $tb) {
        $loai = isset($ic[$tb['loai']]) ? $tb['loai'] : 'thong_tin';
        echo '<div class="thong-bao thong-bao-' . $loai . '" role="alert">' . icon($ic[$loai], 19)
            . '<span>' . e($tb['nd']) . '</span>'
            . '<button type="button" class="dong-tb" aria-label="Đóng">' . icon('x', 16) . '</button></div>';
    }
}

/* ---------- Bảo mật: CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_input(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function kiem_tra_csrf(): void
{
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(419);
        die('Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng tải lại trang và thử lại.');
    }
}

/* ---------- Truy vấn CSDL (câu lệnh chuẩn bị sẵn - chống SQL Injection) ---------- */

function chay_truy_van(mysqli $conn, string $sql, string $kieu = '', array $ts = []): mysqli_stmt
{
    $stmt = $conn->prepare($sql);
    if ($kieu !== '') {
        $stmt->bind_param($kieu, ...$ts);
    }
    $stmt->execute();
    return $stmt;
}

function lay_nhieu(mysqli $conn, string $sql, string $kieu = '', array $ts = []): array
{
    $stmt = chay_truy_van($conn, $sql, $kieu, $ts);
    $kq = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $kq;
}

function lay_mot(mysqli $conn, string $sql, string $kieu = '', array $ts = []): ?array
{
    $kq = lay_nhieu($conn, $sql, $kieu, $ts);
    return $kq[0] ?? null;
}

function lay_gia_tri(mysqli $conn, string $sql, string $kieu = '', array $ts = [])
{
    $r = lay_mot($conn, $sql, $kieu, $ts);
    return $r ? reset($r) : null;
}

// Thực thi INSERT / UPDATE / DELETE, trả về số dòng bị ảnh hưởng
function thuc_thi(mysqli $conn, string $sql, string $kieu = '', array $ts = []): int
{
    $stmt = chay_truy_van($conn, $sql, $kieu, $ts);
    $n = $stmt->affected_rows;
    $stmt->close();
    return $n;
}

// Hồ sơ đầy đủ của 1 sinh viên kèm Lớp -> Ngành -> Bộ môn -> Khoa
function lay_ho_so(mysqli $conn, string $ma): ?array
{
    return lay_mot(
        $conn,
        'SELECT sv.*, l.ten_lop, l.khoa_hoc, n.ma_nganh, n.ten_nganh, bm.ma_bo_mon, bm.ten_bo_mon, k.ma_khoa, k.ten_khoa
         FROM sinh_vien sv
         JOIN lop l     ON l.ma_lop = sv.ma_lop
         JOIN nganh n   ON n.ma_nganh = l.ma_nganh
         JOIN bo_mon bm ON bm.ma_bo_mon = n.ma_bo_mon
         JOIN khoa k    ON k.ma_khoa = bm.ma_khoa
         WHERE sv.ma_sinh_vien = ? AND sv.da_xoa = 0',
        's',
        [$ma]
    );
}

/* ---------- Phân trang & đường dẫn ---------- */

function tinh_phan_trang(int $tong, int $moi_trang = SO_DONG_MOI_TRANG): array
{
    $so_trang = max(1, (int)ceil($tong / $moi_trang));
    $trang = min(max((int)($_GET['trang'] ?? 1), 1), $so_trang);
    return [
        'tong' => $tong, 'trang' => $trang, 'so_trang' => $so_trang,
        'moi_trang' => $moi_trang, 'offset' => ($trang - 1) * $moi_trang,
    ];
}

// Tạo query string mới từ $_GET hiện tại (giữ nguyên bộ lọc), null/'' = bỏ tham số
function url_voi(array $thay_doi = []): string
{
    $q = array_merge($_GET, $thay_doi);
    $q = array_filter($q, function ($v) {
        return $v !== '' && $v !== null;
    });
    return $q ? '?' . http_build_query($q) : '?';
}

// Quay về danh sách của trang hiện tại (giữ bộ lọc)
function lien_ket_ds(): string
{
    return basename($_SERVER['SCRIPT_NAME']) . url_voi(['act' => null, 'ma' => null]);
}

function hien_phan_trang(array $pt): void
{
    if ($pt['tong'] === 0) {
        return;
    }
    $tu  = $pt['offset'] + 1;
    $den = min($pt['offset'] + $pt['moi_trang'], $pt['tong']);
    echo '<div class="phan-trang"><span class="thong-ke">Hiển thị ' . $tu . '–' . $den . ' / ' . $pt['tong'] . ' bản ghi</span>';
    if ($pt['so_trang'] > 1) {
        $t = $pt['trang'];
        $n = $pt['so_trang'];
        $lk = function ($so, $nhan) {
            return '<a href="' . e(url_voi(['trang' => $so])) . '">' . $nhan . '</a>';
        };
        echo '<nav aria-label="Phân trang">';
        if ($t > 1) {
            echo $lk($t - 1, '‹ Trước');
        }
        for ($i = max(1, $t - 2); $i <= min($n, $t + 2); $i++) {
            echo $i === $t ? '<span class="hien-tai">' . $i . '</span>' : $lk($i, $i);
        }
        if ($t < $n) {
            echo $lk($t + 1, 'Sau ›');
        }
        echo '</nav>';
    }
    echo '</div>';
}

/* ---------- Thành phần giao diện dùng lại ---------- */

// Biểu tượng SVG (kiểu feather icons)
function icon(string $ten, int $kich_thuoc = 20): string
{
    static $d = [
        'home'     => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'users'    => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user'     => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'building' => '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01M12 6h.01M16 6h.01M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01"/>',
        'layers'   => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
        'book'     => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
        'grid'     => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'key'      => '<circle cx="8" cy="15" r="4"/><path d="M10.85 12.15L19 4"/><path d="M18 5l3 3"/><path d="M15 8l3 3"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'plus'     => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'edit'     => '<path d="M17 3a2.83 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/>',
        'trash'    => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
        'eye'      => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'search'   => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'menu'     => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        'lock'     => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'unlock'   => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/>',
        'printer'  => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'back'     => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
        'x'        => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'check'    => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
        'alert'    => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
        'info'     => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
        'cap'      => '<path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
        'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'id'       => '<rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8" cy="12" r="2"/><path d="M14 10h4M14 14h4"/>',
        'flag'     => '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/>',
    ];
    return '<svg class="icon" width="' . $kich_thuoc . '" height="' . $kich_thuoc . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($d[$ten] ?? '') . '</svg>';
}

// Nút xóa (form POST + hộp thoại xác nhận)
function form_xoa(string $ma, string $thong_diep, string $ten_truong = 'ma'): string
{
    return '<form method="post" class="form-dong" data-xac-nhan="' . e($thong_diep) . '">' . csrf_input()
        . '<input type="hidden" name="hanh_dong" value="xoa">'
        . '<input type="hidden" name="' . e($ten_truong) . '" value="' . e($ma) . '">'
        . '<button type="submit" class="nut-icon xoa" title="Xóa" aria-label="Xóa">' . icon('trash', 17) . '</button></form>';
}

// Ô nhập liệu (input) kèm nhãn + thông báo lỗi
function o_nhap(string $ten, string $nhan, $gia_tri, array $loi = [], array $o = []): string
{
    $o += ['type' => 'text', 'bat_buoc' => false, 'maxlength' => null, 'readonly' => false,
           'placeholder' => '', 'cot' => '', 'goi_y' => '', 'them' => ''];
    $id = 'f_' . $ten;
    $h  = '<div class="nhom ' . e($o['cot']) . (isset($loi[$ten]) ? ' co-loi' : '') . '">';
    $h .= '<label for="' . $id . '">' . e($nhan) . ($o['bat_buoc'] ? ' <span class="bat-buoc">*</span>' : '') . '</label>';
    $h .= '<input type="' . e($o['type']) . '" id="' . $id . '" name="' . e($ten) . '" value="' . e($gia_tri) . '"';
    if ($o['maxlength']) {
        $h .= ' maxlength="' . (int)$o['maxlength'] . '"';
    }
    if ($o['placeholder'] !== '') {
        $h .= ' placeholder="' . e($o['placeholder']) . '"';
    }
    if ($o['readonly']) {
        $h .= ' readonly';
    } elseif ($o['bat_buoc']) {
        $h .= ' required';
    }
    $h .= ' ' . $o['them'] . '>';
    if ($o['goi_y'] !== '') {
        $h .= '<small class="goi-y">' . e($o['goi_y']) . '</small>';
    }
    if (isset($loi[$ten])) {
        $h .= '<small class="thong-loi">' . e($loi[$ten]) . '</small>';
    }
    return $h . '</div>';
}

// Ô chọn (select). $lua_chon: [giá trị => nhãn hiển thị]
function o_chon(string $ten, string $nhan, $gia_tri, array $lua_chon, array $loi = [], array $o = []): string
{
    $o += ['bat_buoc' => false, 'cot' => '', 'goi_y' => '', 'them' => '', 'chon_mau' => '-- Chọn --'];
    $id = 'f_' . $ten;
    $h  = '<div class="nhom ' . e($o['cot']) . (isset($loi[$ten]) ? ' co-loi' : '') . '">';
    $h .= '<label for="' . $id . '">' . e($nhan) . ($o['bat_buoc'] ? ' <span class="bat-buoc">*</span>' : '') . '</label>';
    $h .= '<select id="' . $id . '" name="' . e($ten) . '"' . ($o['bat_buoc'] ? ' required' : '') . ' ' . $o['them'] . '>';
    if ($o['chon_mau'] !== null) {
        $h .= '<option value="">' . e($o['chon_mau']) . '</option>';
    }
    foreach ($lua_chon as $k => $v) {
        $h .= '<option value="' . e($k) . '"' . ((string)$k === (string)$gia_tri ? ' selected' : '') . '>' . e($v) . '</option>';
    }
    $h .= '</select>';
    if ($o['goi_y'] !== '') {
        $h .= '<small class="goi-y">' . e($o['goi_y']) . '</small>';
    }
    if (isset($loi[$ten])) {
        $h .= '<small class="thong-loi">' . e($loi[$ten]) . '</small>';
    }
    return $h . '</div>';
}
