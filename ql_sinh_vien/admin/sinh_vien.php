<?php
require_once '../config/ket_noi.php';
require_once '../includes/ham.php';
require_once '../includes/xac_thuc.php';
require_once '../includes/giao_dien.php';

$goc = '../';
$nd  = yeu_cau_admin($conn, $goc);

$cac_truong = ['ma_sinh_vien', 'ho_va_ten', 'ngay_sinh', 'gioi_tinh', 'dan_toc', 'que_quan', 'quoc_tich', 'so_cmnd_cccd',
    'noi_cap_cccd', 'noi_vao_doan', 'ngay_vao_dang', 'so_tai_khoan_ngan_hang', 'dia_chi_thuong_tru', 'so_dien_thoai',
    'email', 'trang_thai_hoc_tap', 'ma_lop'];
$do_dai_toi_da = ['ho_va_ten' => 100, 'dan_toc' => 50, 'que_quan' => 200, 'quoc_tich' => 50, 'so_cmnd_cccd' => 20,
    'noi_cap_cccd' => 100, 'noi_vao_doan' => 100, 'so_tai_khoan_ngan_hang' => 30, 'dia_chi_thuong_tru' => 200,
    'so_dien_thoai' => 15, 'email' => 100];

/* ---------- Tự sinh MSSV ----------
   Quy tắc: MSSV = mã lớp sinh hoạt + 3 chữ số thứ tự tăng dần (001, 002, ...).
   Ví dụ: lớp HTTT24 -> HTTT24001, HTTT24002, ...
   Tính cả sinh viên đã xóa (xóa mềm) vì MSSV của họ vẫn còn trong CSDL, tránh cấp lại số cũ.
   Trả về null nếu lớp đã dùng hết 999 số. $khoa = true: khóa dòng (dùng trong giao dịch) để
   hai admin thêm cùng lúc không bị trùng MSSV. */
function mssv_ke_tiep(mysqli $conn, string $ma_lop, bool $khoa = false): ?string
{
    $ds = lay_nhieu($conn, 'SELECT ma_sinh_vien FROM sinh_vien WHERE ma_sinh_vien LIKE ?' . ($khoa ? ' FOR UPDATE' : ''), 's', [$ma_lop . '%']);
    $mau = '/^' . preg_quote($ma_lop, '/') . '(\d{3})$/';
    $lon_nhat = 0;
    foreach ($ds as $r) {
        if (preg_match($mau, $r['ma_sinh_vien'], $m)) {
            $lon_nhat = max($lon_nhat, (int)$m[1]);
        }
    }
    return $lon_nhat >= 999 ? null : $ma_lop . str_pad((string)($lon_nhat + 1), 3, '0', STR_PAD_LEFT);
}

/* ---------- Kiểm tra dữ liệu nhập (phía máy chủ) ---------- */
function kiem_tra_sinh_vien(mysqli $conn, array $f, string $hd, array $ds_lop, array $do_dai_toi_da): array
{
    $loi = [];
    $homnay = date('Y-m-d');

    if ($f['ho_va_ten'] === '') {
        $loi['ho_va_ten'] = 'Vui lòng nhập họ và tên.';
    }
    if ($f['ngay_sinh'] === '') {
        $loi['ngay_sinh'] = 'Vui lòng chọn ngày sinh.';
    } elseif (!ngay_hop_le($f['ngay_sinh']) || $f['ngay_sinh'] > $homnay || $f['ngay_sinh'] < '1950-01-01') {
        $loi['ngay_sinh'] = 'Ngày sinh không hợp lệ.';
    }
    if (!in_array($f['gioi_tinh'], ['Nam', 'Nữ'], true)) {
        $loi['gioi_tinh'] = 'Vui lòng chọn giới tính.';
    }

    $ma_hien_tai = $hd === 'sua' ? $f['ma_sinh_vien'] : '';
    if ($f['so_cmnd_cccd'] === '') {
        $loi['so_cmnd_cccd'] = 'Vui lòng nhập số CMND/CCCD.';
    } elseif (!preg_match('/^(\d{9}|\d{12})$/', $f['so_cmnd_cccd'])) {
        $loi['so_cmnd_cccd'] = 'Số CMND gồm 9 chữ số hoặc CCCD gồm 12 chữ số.';
    } elseif (lay_mot($conn, 'SELECT 1 FROM sinh_vien WHERE so_cmnd_cccd = ? AND ma_sinh_vien <> ?', 'ss', [$f['so_cmnd_cccd'], $ma_hien_tai])) {
        $loi['so_cmnd_cccd'] = 'Số CMND/CCCD này đã được dùng cho sinh viên khác.';
    }

    if ($f['email'] !== '') {
        if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) {
            $loi['email'] = 'Email không hợp lệ.';
        } elseif (lay_mot($conn, 'SELECT 1 FROM sinh_vien WHERE email = ? AND ma_sinh_vien <> ?', 'ss', [$f['email'], $ma_hien_tai])) {
            $loi['email'] = 'Email này đã được dùng cho sinh viên khác.';
        }
    }
    if ($f['so_dien_thoai'] !== '' && !preg_match('/^0\d{9,10}$/', $f['so_dien_thoai'])) {
        $loi['so_dien_thoai'] = 'Số điện thoại phải bắt đầu bằng 0 và có 10–11 chữ số.';
    }
    if ($f['so_tai_khoan_ngan_hang'] !== '' && !preg_match('/^\d{6,30}$/', $f['so_tai_khoan_ngan_hang'])) {
        $loi['so_tai_khoan_ngan_hang'] = 'Số tài khoản chỉ gồm chữ số (6–30 chữ số).';
    }

    if ($f['ngay_vao_dang'] !== '') {
        if (!ngay_hop_le($f['ngay_vao_dang']) || $f['ngay_vao_dang'] > $homnay) {
            $loi['ngay_vao_dang'] = 'Ngày vào Đảng không hợp lệ.';
        } elseif (!isset($loi['ngay_sinh']) && $f['ngay_sinh'] !== '') {
            $kc = (new DateTime($f['ngay_sinh']))->diff(new DateTime($f['ngay_vao_dang']));
            if ($kc->invert || $kc->y < 18) {
                $loi['ngay_vao_dang'] = 'Ngày vào Đảng phải từ khi đủ 18 tuổi trở lên.';
            }
        }
    }

    if (!in_array($f['trang_thai_hoc_tap'], TRANG_THAI_HOC_TAP, true)) {
        $loi['trang_thai_hoc_tap'] = 'Trạng thái học tập không hợp lệ.';
    }
    if ($f['ma_lop'] === '' || !isset($ds_lop[$f['ma_lop']])) {
        $loi['ma_lop'] = 'Vui lòng chọn lớp sinh hoạt.';
    } elseif ($hd === 'them' && mssv_ke_tiep($conn, $f['ma_lop']) === null) {
        $loi['ma_lop'] = 'Lớp này đã đủ 999 sinh viên, không thể tạo thêm MSSV.';
    }
    foreach ($do_dai_toi_da as $k => $max) {
        if (!isset($loi[$k]) && mb_strlen($f[$k]) > $max) {
            $loi[$k] = "Tối đa $max ký tự.";
        }
    }
    return $loi;
}

/* ---------- Dữ liệu dùng chung ---------- */
$act    = in_array($_GET['act'] ?? 'ds', ['ds', 'xem', 'them', 'sua', 'xuat'], true) ? ($_GET['act'] ?? 'ds') : 'ds';
$ma_sua = trim((string)($_GET['ma'] ?? ''));

$ds_lop = [];
foreach (lay_nhieu($conn, 'SELECT ma_lop, ten_lop FROM lop ORDER BY khoa_hoc DESC, ma_lop') as $r) {
    $ds_lop[$r['ma_lop']] = $r['ma_lop'] . ' - ' . $r['ten_lop'];
}

$f = array_fill_keys($cac_truong, '');
$f['quoc_tich'] = 'Việt Nam';
$f['trang_thai_hoc_tap'] = 'Đang học';
$tao_tk = true;
$loi = [];

$la_post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($la_post) {
    kiem_tra_csrf();
}
$hd = $la_post ? ($_POST['hanh_dong'] ?? '') : '';
if ($hd === 'them' || $hd === 'sua') {
    $act = $hd;
}

/* ---------- Nạp dữ liệu khi sửa / xem ---------- */
if ($act === 'sua') {
   $hien_co = lay_mot($conn, 'SELECT * FROM sinh_vien WHERE ma_sinh_vien = ? AND da_xoa = 0', 's', [$ma_sua]);
    if (!$hien_co) {
        dat_thong_bao('loi', 'Không tìm thấy sinh viên cần sửa.');
        chuyen_huong('sinh_vien.php');
    }
    if (!$la_post) {
        foreach ($cac_truong as $k) {
            $f[$k] = (string)($hien_co[$k] ?? '');
        }
    }
}
if ($act === 'xem') {
    $sv = lay_ho_so($conn, $ma_sua);
    if (!$sv) {
        dat_thong_bao('loi', 'Không tìm thấy sinh viên.');
        chuyen_huong('sinh_vien.php');
    }
}

/* ---------- Xử lý XÓA ---------- */
if ($hd === 'xoa') {
    try {
        $ma_xoa = (string)($_POST['ma'] ?? '');
        $n = thuc_thi($conn, 'UPDATE sinh_vien SET da_xoa = 1 WHERE ma_sinh_vien = ? AND da_xoa = 0', 's', [$ma_xoa]);
        if ($n) {
            // khóa luôn tài khoản đăng nhập của sinh viên này
            thuc_thi($conn, 'UPDATE tai_khoan SET trang_thai = 0 WHERE ma_sinh_vien = ?', 's', [$ma_xoa]);
        }
        dat_thong_bao($n ? 'thanh_cong' : 'canh_bao', $n
            ? 'Đã xóa sinh viên khỏi danh sách (dữ liệu vẫn được lưu trong CSDL).'
            : 'Không tìm thấy sinh viên cần xóa.');
    } catch (mysqli_sql_exception $ex) {
        dat_thong_bao('loi', 'Không thể xóa sinh viên này do có lỗi dữ liệu.');
    }
    chuyen_huong(lien_ket_ds());
}

/* ---------- Xử lý THÊM / SỬA ---------- */
if ($hd === 'them' || $hd === 'sua') {
    foreach ($cac_truong as $k) {
        $f[$k] = trim((string)($_POST[$k] ?? ''));
    }
    $tao_tk = isset($_POST['tao_tai_khoan']);
    $f['ma_sinh_vien'] = $hd === 'sua' ? $ma_sua : ''; // thêm mới: MSSV được tự sinh theo lớp, bỏ qua dữ liệu gửi lên

    $loi = kiem_tra_sinh_vien($conn, $f, $hd, $ds_lop, $do_dai_toi_da);

    if (!$loi) {
        $gia_tri = [
            $f['ho_va_ten'], $f['ngay_sinh'], $f['gioi_tinh'], hoac_null($f['dan_toc']), hoac_null($f['que_quan']),
            $f['quoc_tich'] !== '' ? $f['quoc_tich'] : 'Việt Nam', $f['so_cmnd_cccd'], hoac_null($f['noi_cap_cccd']),
            hoac_null($f['noi_vao_doan']), hoac_null($f['ngay_vao_dang']), hoac_null($f['so_tai_khoan_ngan_hang']),
            hoac_null($f['dia_chi_thuong_tru']), hoac_null($f['so_dien_thoai']), hoac_null($f['email']),
            $f['trang_thai_hoc_tap'], $f['ma_lop'],
        ];
        try {
            if ($hd === 'them') {
                $conn->begin_transaction();
                $mssv = mssv_ke_tiep($conn, $f['ma_lop'], true);
                if ($mssv === null) {
                    throw new RuntimeException('Lớp này đã đủ 999 sinh viên, không thể tạo thêm MSSV.');
                }
                $f['ma_sinh_vien'] = $mssv;
                thuc_thi(
                    $conn,
                    'INSERT INTO sinh_vien (ma_sinh_vien, ho_va_ten, ngay_sinh, gioi_tinh, dan_toc, que_quan, quoc_tich, so_cmnd_cccd,
                        noi_cap_cccd, noi_vao_doan, ngay_vao_dang, so_tai_khoan_ngan_hang, dia_chi_thuong_tru, so_dien_thoai, email,
                        trang_thai_hoc_tap, ma_lop)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    str_repeat('s', 17),
                    array_merge([$f['ma_sinh_vien']], $gia_tri)
                );
                // Tự tạo tài khoản đăng nhập cho sinh viên (tên đăng nhập = MSSV)
                $da_tao_tk = false;
                if ($tao_tk && !lay_mot($conn, 'SELECT 1 FROM tai_khoan WHERE ten_dang_nhap = ?', 's', [$f['ma_sinh_vien']])) {
                    thuc_thi(
                        $conn,
                        "INSERT INTO tai_khoan (ten_dang_nhap, mat_khau, vai_tro, trang_thai, ma_sinh_vien) VALUES (?, ?, 'SinhVien', 1, ?)",
                        'sss',
                        [$f['ma_sinh_vien'], password_hash(MAT_KHAU_MAC_DINH, PASSWORD_DEFAULT), $f['ma_sinh_vien']]
                    );
                    $da_tao_tk = true;
                }
                $conn->commit();
                dat_thong_bao('thanh_cong', 'Đã thêm sinh viên ' . $f['ho_va_ten'] . ' (' . $f['ma_sinh_vien'] . ').'
                    . ($da_tao_tk ? ' Tài khoản đăng nhập: tên đăng nhập là MSSV, mật khẩu mặc định "' . MAT_KHAU_MAC_DINH . '".' : ''));
            } else {
                thuc_thi(
                    $conn,
                    'UPDATE sinh_vien SET ho_va_ten=?, ngay_sinh=?, gioi_tinh=?, dan_toc=?, que_quan=?, quoc_tich=?, so_cmnd_cccd=?,
                        noi_cap_cccd=?, noi_vao_doan=?, ngay_vao_dang=?, so_tai_khoan_ngan_hang=?, dia_chi_thuong_tru=?,
                        so_dien_thoai=?, email=?, trang_thai_hoc_tap=?, ma_lop=?
                     WHERE ma_sinh_vien = ?',
                    str_repeat('s', 17),
                    array_merge($gia_tri, [$f['ma_sinh_vien']])
                );
                dat_thong_bao('thanh_cong', 'Đã cập nhật hồ sơ sinh viên ' . $f['ho_va_ten'] . ' (' . $f['ma_sinh_vien'] . ').');
            }
            chuyen_huong('sinh_vien.php');
        } catch (mysqli_sql_exception $ex) {
            if ($hd === 'them') {
                $conn->rollback();
            }
            $loi['_chung'] = (int)$ex->getCode() === 1062
                ? 'Dữ liệu bị trùng (MSSV, số CMND/CCCD hoặc email đã tồn tại).'
                : 'Không thể lưu dữ liệu. Vui lòng thử lại.';
        } catch (RuntimeException $ex) {
            $conn->rollback();
            $loi['_chung'] = $ex->getMessage();
        }
    }
}

/* ---------- Dữ liệu danh sách / xuất CSV ---------- */
if ($act === 'ds' || $act === 'xuat') {
    $q     = trim((string)($_GET['q'] ?? ''));
    $lop   = trim((string)($_GET['lop'] ?? ''));
    $nganh = trim((string)($_GET['nganh'] ?? ''));
    $tt    = trim((string)($_GET['tt'] ?? ''));

    $dk = ['sv.da_xoa = 0'];
    $kieu = '';
    $ts = [];
    if ($q !== '') {
        $dk[] = '(sv.ma_sinh_vien LIKE ? OR sv.ho_va_ten LIKE ? OR sv.so_cmnd_cccd LIKE ? OR sv.email LIKE ? OR sv.so_dien_thoai LIKE ?)';
        $kieu .= 'sssss';
        array_push($ts, like($q), like($q), like($q), like($q), like($q));
    }
    if ($lop !== '') {
        $dk[] = 'sv.ma_lop = ?';
        $kieu .= 's';
        $ts[] = $lop;
    }
    if ($nganh !== '') {
        $dk[] = 'l.ma_nganh = ?';
        $kieu .= 's';
        $ts[] = $nganh;
    }
    if ($tt !== '') {
        $dk[] = 'sv.trang_thai_hoc_tap = ?';
        $kieu .= 's';
        $ts[] = $tt;
    }
    $where = $dk ? 'WHERE ' . implode(' AND ', $dk) : '';
    $tu_bang = 'FROM sinh_vien sv
                JOIN lop l ON l.ma_lop = sv.ma_lop
                JOIN nganh n ON n.ma_nganh = l.ma_nganh
                JOIN bo_mon bm ON bm.ma_bo_mon = n.ma_bo_mon
                JOIN khoa k ON k.ma_khoa = bm.ma_khoa';

    // Xuất toàn bộ kết quả lọc ra file CSV (mở được bằng Excel)
    if ($act === 'xuat') {
        $tat_ca = lay_nhieu(
            $conn,
            "SELECT sv.*, l.ten_lop, n.ten_nganh, bm.ten_bo_mon, k.ten_khoa $tu_bang $where ORDER BY sv.ma_lop, sv.ma_sinh_vien",
            $kieu,
            $ts
        );
        // Chặn "CSV injection" và giữ số 0 đầu cho các cột dạng số
        $an_toan = function ($v) {
            $v = (string)$v;
            return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
        };
        $dang_so = function ($v) {
            return ($v !== null && $v !== '' && ctype_digit((string)$v)) ? '="' . $v . '"' : (string)$v;
        };
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="danh_sach_sinh_vien_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // BOM để Excel hiển thị đúng tiếng Việt
        fputcsv($out, ['MSSV', 'Họ và tên', 'Ngày sinh', 'Giới tính', 'Dân tộc', 'Quê quán', 'Quốc tịch', 'Số CMND/CCCD', 'Nơi cấp',
            'Nơi vào Đoàn', 'Ngày vào Đảng', 'Số tài khoản NH', 'Địa chỉ thường trú', 'Số điện thoại', 'Email', 'Trạng thái',
            'Lớp', 'Tên lớp', 'Ngành', 'Bộ môn', 'Khoa'], ',', '"', '\\');
        foreach ($tat_ca as $r) {
            fputcsv($out, [
                $r['ma_sinh_vien'], $an_toan($r['ho_va_ten']), ngay_vn($r['ngay_sinh']), $r['gioi_tinh'], $an_toan($r['dan_toc']),
                $an_toan($r['que_quan']), $an_toan($r['quoc_tich']), $dang_so($r['so_cmnd_cccd']), $an_toan($r['noi_cap_cccd']),
                $an_toan($r['noi_vao_doan']), $r['ngay_vao_dang'] ? ngay_vn($r['ngay_vao_dang']) : '',
                $dang_so($r['so_tai_khoan_ngan_hang']), $an_toan($r['dia_chi_thuong_tru']), $dang_so($r['so_dien_thoai']),
                $an_toan($r['email']), $r['trang_thai_hoc_tap'], $r['ma_lop'], $r['ten_lop'], $r['ten_nganh'], $r['ten_bo_mon'], $r['ten_khoa'],
            ], ',', '"', '\\');
        }
        fclose($out);
        exit;
    }

    $tong = (int)lay_gia_tri($conn, "SELECT COUNT(*) $tu_bang $where", $kieu, $ts);
    $pt   = tinh_phan_trang($tong);
    $ds   = lay_nhieu(
        $conn,
        "SELECT sv.ma_sinh_vien, sv.ho_va_ten, sv.ngay_sinh, sv.gioi_tinh, sv.ma_lop, sv.trang_thai_hoc_tap, n.ten_nganh
         $tu_bang $where ORDER BY sv.ma_lop, sv.ma_sinh_vien LIMIT ? OFFSET ?",
        $kieu . 'ii',
        array_merge($ts, [$pt['moi_trang'], $pt['offset']])
    );
    $ds_nganh = [];
    foreach (lay_nhieu($conn, 'SELECT ma_nganh, ten_nganh FROM nganh ORDER BY ten_nganh') as $r) {
        $ds_nganh[$r['ma_nganh']] = $r['ten_nganh'];
    }
}

/* ---------- MSSV dự kiến của từng lớp (hiện ngay khi admin chọn lớp ở form thêm) ---------- */
$mssv_ke_tiep = [];
if ($act === 'them') {
    foreach ($ds_lop as $ma => $ten) {
        $mssv_ke_tiep[(string)$ma] = mssv_ke_tiep($conn, (string)$ma);
    }
}

/* ---------- Giao diện ---------- */
bat_dau_trang('Quản lý sinh viên', $goc, 'sinh_vien', $nd);

if ($act === 'ds') {
    $co_loc = ($q !== '' || $lop !== '' || $nganh !== '' || $tt !== '');
    dau_muc('Danh sách sinh viên', 'Tra cứu theo MSSV, họ tên, CCCD, email, lớp, ngành hoặc trạng thái học tập.',
        '<a href="sinh_vien.php' . e(url_voi(['act' => 'xuat', 'trang' => null])) . '" class="btn btn-vien">' . icon('download', 18) . ' Xuất CSV</a>'
        . '<a href="?act=them" class="btn btn-chinh">' . icon('plus', 18) . ' Thêm sinh viên</a>');
    ?>
    <form method="get" class="thanh-loc">
        <div class="o-tim"><?= icon('search', 18) ?>
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo MSSV, họ tên, CCCD, email, SĐT...">
        </div>
        <select name="lop" aria-label="Lọc theo lớp">
            <option value="">Tất cả lớp</option>
            <?php foreach ($ds_lop as $ma => $ten) { ?>
                <option value="<?= e($ma) ?>"<?= (string)$ma === $lop ? ' selected' : '' ?>><?= e($ten) ?></option>
            <?php } ?>
        </select>
        <select name="nganh" aria-label="Lọc theo ngành">
            <option value="">Tất cả ngành</option>
            <?php foreach ($ds_nganh as $ma => $ten) { ?>
                <option value="<?= e($ma) ?>"<?= (string)$ma === $nganh ? ' selected' : '' ?>><?= e($ten) ?></option>
            <?php } ?>
        </select>
        <select name="tt" aria-label="Lọc theo trạng thái">
            <option value="">Mọi trạng thái</option>
            <?php foreach (TRANG_THAI_HOC_TAP as $t) { ?>
                <option value="<?= e($t) ?>"<?= $t === $tt ? ' selected' : '' ?>><?= e($t) ?></option>
            <?php } ?>
        </select>
        <button type="submit" class="btn btn-chinh">Tìm kiếm</button>
        <?php if ($co_loc) { ?><a href="sinh_vien.php" class="btn btn-vien">Đặt lại</a><?php } ?>
    </form>

    <section class="the">
        <div class="bang-boc">
            <table class="bang">
                <thead><tr>
                    <th>MSSV</th><th>Họ và tên</th><th>Ngày sinh</th><th>Giới tính</th><th>Lớp</th><th>Ngành</th><th>Trạng thái</th><th class="thao-tac">Thao tác</th>
                </tr></thead>
                <tbody>
                <?php if (!$ds) { ?>
                    <tr><td colspan="8" class="rong">Không tìm thấy sinh viên nào phù hợp.</td></tr>
                <?php } foreach ($ds as $r) { ?>
                    <tr>
                        <td><a href="?act=xem&amp;ma=<?= urlencode($r['ma_sinh_vien']) ?>"><b><?= e($r['ma_sinh_vien']) ?></b></a></td>
                        <td><?= e($r['ho_va_ten']) ?></td>
                        <td><?= ngay_vn($r['ngay_sinh']) ?></td>
                        <td><?= e($r['gioi_tinh']) ?></td>
                        <td><?= e($r['ma_lop']) ?></td>
                        <td><?= e($r['ten_nganh']) ?></td>
                        <td><?= nhan_trang_thai($r['trang_thai_hoc_tap']) ?></td>
                        <td class="thao-tac">
                            <a class="nut-icon xem" href="?act=xem&amp;ma=<?= urlencode($r['ma_sinh_vien']) ?>" title="Xem chi tiết" aria-label="Xem chi tiết"><?= icon('eye', 17) ?></a>
                            <a class="nut-icon sua" href="?act=sua&amp;ma=<?= urlencode($r['ma_sinh_vien']) ?>" title="Sửa" aria-label="Sửa"><?= icon('edit', 17) ?></a>
                            <?= form_xoa($r['ma_sinh_vien'], 'Bạn có chắc chắn muốn xóa sinh viên "' . $r['ho_va_ten'] . '" (' . $r['ma_sinh_vien'] . ') khỏi danh sách? Tài khoản đăng nhập của sinh viên này cũng sẽ bị khóa.') ?>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php hien_phan_trang($pt); ?>
    </section>
    <?php
} elseif ($act === 'xem') {
    dau_muc('Hồ sơ sinh viên', 'Thông tin chi tiết của sinh viên.',
        '<a href="sinh_vien.php" class="btn btn-vien">' . icon('back', 18) . ' Quay lại</a>'
        . '<a href="?act=sua&amp;ma=' . urlencode($sv['ma_sinh_vien']) . '" class="btn btn-chinh">' . icon('edit', 18) . ' Sửa hồ sơ</a>');
    echo ho_so_dau($sv);
    echo ho_so_chi_tiet($sv);
} else {
    $la_them = $act === 'them';
    dau_muc($la_them ? 'Thêm sinh viên mới' : 'Sửa hồ sơ sinh viên', 'Các trường có dấu (*) là bắt buộc.',
        '<a href="sinh_vien.php" class="btn btn-vien">' . icon('back', 18) . ' Quay lại</a>');
    ?>
    <form method="post" novalidate<?= $la_them ? ' data-mssv="' . e(json_encode($mssv_ke_tiep, JSON_FORCE_OBJECT)) . '"' : '' ?>>
        <?= csrf_input() ?>
        <input type="hidden" name="hanh_dong" value="<?= $la_them ? 'them' : 'sua' ?>">
        <datalist id="dsDanToc"><option value="Kinh"><option value="Khmer"><option value="Hoa"><option value="Chăm"><option value="Tày"><option value="Mường"><option value="Nùng"></datalist>

        <?php if (!$ds_lop) { ?>
            <div class="thong-bao thong-bao-canh_bao"><?= icon('alert', 19) ?><span>Chưa có lớp nào. Hãy <a href="lop.php?act=them">thêm lớp</a> trước khi thêm sinh viên.</span></div>
        <?php } ?>
        <?php if (isset($loi['_chung'])) { ?>
            <div class="thong-bao thong-bao-loi"><?= icon('alert', 19) ?><span><?= e($loi['_chung']) ?></span></div>
        <?php } elseif ($loi) { ?>
            <div class="thong-bao thong-bao-loi"><?= icon('alert', 19) ?><span>Vui lòng kiểm tra lại các trường được đánh dấu đỏ bên dưới.</span></div>
        <?php } ?>

        <section class="the">
            <div class="the-dau"><?= icon('user', 19) ?><h3>Thông tin cá nhân</h3></div>
            <div class="the-than luoi-form">
                <?php $mssv_hien = $la_them ? (string)($mssv_ke_tiep[$f['ma_lop']] ?? '') : $f['ma_sinh_vien']; ?>
                <?= o_nhap('ma_sinh_vien', 'Mã số sinh viên (MSSV)', $mssv_hien, $loi, ['maxlength' => 15, 'readonly' => true,
                    'placeholder' => $la_them ? 'Tự động tạo khi chọn lớp sinh hoạt' : '',
                    'goi_y' => $la_them
                        ? 'MSSV tự sinh = mã lớp + 3 số thứ tự tăng dần. Hãy chọn lớp ở mục "Thông tin học vụ" bên dưới; MSSV chính thức được cấp khi lưu.'
                        : 'MSSV không thể thay đổi sau khi tạo.']) ?>
                <?= o_nhap('ho_va_ten', 'Họ và tên', $f['ho_va_ten'], $loi, ['bat_buoc' => true, 'maxlength' => 100, 'placeholder' => 'VD: Nguyễn Văn An']) ?>
                <?= o_nhap('ngay_sinh', 'Ngày sinh', $f['ngay_sinh'], $loi, ['type' => 'date', 'bat_buoc' => true, 'them' => 'max="' . date('Y-m-d') . '"']) ?>
                <?= o_chon('gioi_tinh', 'Giới tính', $f['gioi_tinh'], ['Nam' => 'Nam', 'Nữ' => 'Nữ'], $loi, ['bat_buoc' => true]) ?>
                <?= o_nhap('dan_toc', 'Dân tộc', $f['dan_toc'], $loi, ['maxlength' => 50, 'placeholder' => 'VD: Kinh', 'them' => 'list="dsDanToc"']) ?>
                <?= o_nhap('quoc_tich', 'Quốc tịch', $f['quoc_tich'], $loi, ['maxlength' => 50]) ?>
                <?= o_nhap('que_quan', 'Quê quán', $f['que_quan'], $loi, ['maxlength' => 200, 'placeholder' => 'Xã/phường, quận/huyện, tỉnh/thành', 'cot' => 'rong-doi']) ?>
                <?= o_nhap('dia_chi_thuong_tru', 'Địa chỉ thường trú', $f['dia_chi_thuong_tru'], $loi, ['maxlength' => 200, 'cot' => 'rong-doi']) ?>
            </div>
        </section>

        <section class="the">
            <div class="the-dau"><?= icon('id', 19) ?><h3>Giấy tờ & liên hệ</h3></div>
            <div class="the-than luoi-form">
                <?= o_nhap('so_cmnd_cccd', 'Số CMND/CCCD', $f['so_cmnd_cccd'], $loi, ['bat_buoc' => true, 'maxlength' => 20, 'placeholder' => '9 hoặc 12 chữ số', 'them' => 'inputmode="numeric"']) ?>
                <?= o_nhap('noi_cap_cccd', 'Nơi cấp CMND/CCCD', $f['noi_cap_cccd'], $loi, ['maxlength' => 100, 'placeholder' => 'VD: Cục Cảnh sát QLHC về TTXH']) ?>
                <?= o_nhap('so_dien_thoai', 'Số điện thoại', $f['so_dien_thoai'], $loi, ['type' => 'tel', 'maxlength' => 15, 'placeholder' => 'VD: 0912345678']) ?>
                <?= o_nhap('email', 'Email sinh viên', $f['email'], $loi, ['type' => 'email', 'maxlength' => 100, 'placeholder' => 'ten@example.com']) ?>
                <?= o_nhap('so_tai_khoan_ngan_hang', 'Số tài khoản ngân hàng', $f['so_tai_khoan_ngan_hang'], $loi, ['maxlength' => 30, 'them' => 'inputmode="numeric"', 'cot' => 'rong-doi']) ?>
            </div>
        </section>

        <section class="the">
            <div class="the-dau"><?= icon('flag', 19) ?><h3>Đoàn - Đảng</h3></div>
            <div class="the-than luoi-form">
                <?= o_nhap('noi_vao_doan', 'Nơi vào Đoàn', $f['noi_vao_doan'], $loi, ['maxlength' => 100, 'placeholder' => 'VD: Trường THPT ...']) ?>
                <?= o_nhap('ngay_vao_dang', 'Ngày vào Đảng (nếu có)', $f['ngay_vao_dang'], $loi, ['type' => 'date', 'them' => 'max="' . date('Y-m-d') . '"', 'goi_y' => 'Để trống nếu chưa vào Đảng.']) ?>
            </div>
        </section>

        <section class="the">
            <div class="the-dau"><?= icon('cap', 19) ?><h3>Thông tin học vụ</h3></div>
            <div class="the-than luoi-form">
                <?= o_chon('ma_lop', 'Lớp sinh hoạt', $f['ma_lop'], $ds_lop, $loi, ['bat_buoc' => true, 'cot' => 'rong-doi']) ?>
                <?= o_chon('trang_thai_hoc_tap', 'Trạng thái học tập', $f['trang_thai_hoc_tap'], array_combine(TRANG_THAI_HOC_TAP, TRANG_THAI_HOC_TAP), $loi, ['bat_buoc' => true, 'chon_mau' => null]) ?>
                <?php if ($la_them) { ?>
                    <div class="nhom rong-ba">
                        <label class="o-tich">
                            <input type="checkbox" name="tao_tai_khoan" value="1"<?= $tao_tk ? ' checked' : '' ?>>
                            <span>Tự động tạo tài khoản đăng nhập cho sinh viên
                                <small class="goi-y">Tên đăng nhập là MSSV, mật khẩu mặc định <b><?= e(MAT_KHAU_MAC_DINH) ?></b>.</small></span>
                        </label>
                    </div>
                <?php } ?>
            </div>
        </section>

        <div class="hang-nut">
            <button type="submit" class="btn btn-chinh"><?= icon('check', 18) ?> <?= $la_them ? 'Thêm sinh viên' : 'Lưu thay đổi' ?></button>
            <a href="sinh_vien.php" class="btn btn-vien">Hủy bỏ</a>
        </div>
    </form>
    <?php
}
ket_thuc_trang($goc);
