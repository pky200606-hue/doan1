<?php
require_once '../config/ket_noi.php';
require_once '../includes/ham.php';
require_once '../includes/xac_thuc.php';
require_once '../includes/giao_dien.php';

$goc = '../';
$nd = yeu_cau_sinh_vien($conn, $goc);
$ma_sv = (string)($nd['ma_sinh_vien'] ?? '');
$sv = $ma_sv !== '' ? lay_mot($conn, 'SELECT * FROM sinh_vien WHERE ma_sinh_vien = ? AND da_xoa = 0', 's', [$ma_sv]) : null;
$truong = [
    'ho_va_ten' => 'Họ và tên', 'ngay_sinh' => 'Ngày sinh', 'gioi_tinh' => 'Giới tính',
    'dan_toc' => 'Dân tộc', 'que_quan' => 'Quê quán', 'quoc_tich' => 'Quốc tịch',
    'so_cmnd_cccd' => 'Số CMND/CCCD', 'noi_cap_cccd' => 'Nơi cấp CMND/CCCD',
    'noi_vao_doan' => 'Nơi vào Đoàn', 'ngay_vao_dang' => 'Ngày vào Đảng',
    'so_tai_khoan_ngan_hang' => 'Số tài khoản ngân hàng', 'dia_chi_thuong_tru' => 'Địa chỉ thường trú',
    'so_dien_thoai' => 'Số điện thoại', 'email' => 'Email'
];
// Họ tên và CMND/CCCD không được phép chỉnh sửa (MSSV, lớp, ngành, bộ môn không có trong biểu mẫu).
$truong_khoa = ['ho_va_ten', 'so_cmnd_cccd'];
$loi = [];
if (!$sv) {
    dat_thong_bao('loi', 'Không tìm thấy hồ sơ sinh viên được liên kết với tài khoản.');
    chuyen_huong('ho_so.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    kiem_tra_csrf();
    $dang_cho = lay_mot($conn, "SELECT ma_yeu_cau FROM yeu_cau_chinh_sua WHERE ma_sinh_vien = ? AND trang_thai = 'Cho duyet' LIMIT 1", 's', [$ma_sv]);
    if ($dang_cho) {
        $loi['_chung'] = 'Bạn đang có một yêu cầu chờ duyệt. Vui lòng đợi Admin xử lý trước khi gửi yêu cầu mới.';
    } else {
        $moi = [];
        foreach ($truong as $cot => $nhan) {
            // Trường bị khóa: luôn giữ nguyên giá trị hiện tại, bỏ qua dữ liệu gửi lên.
            $v = in_array($cot, $truong_khoa, true) ? trim((string)($sv[$cot] ?? '')) : trim((string)($_POST[$cot] ?? ''));
            $moi[$cot] = $v === '' ? null : $v;
        }
        if ($moi['ho_va_ten'] === null || mb_strlen($moi['ho_va_ten']) > 100) $loi['ho_va_ten'] = 'Họ tên không được để trống và tối đa 100 ký tự.';
        if (!$moi['ngay_sinh'] || !ngay_hop_le((string)$moi['ngay_sinh']) || $moi['ngay_sinh'] > date('Y-m-d')) $loi['ngay_sinh'] = 'Ngày sinh không hợp lệ.';
        if (!in_array($moi['gioi_tinh'], ['Nam', 'Nữ'], true)) $loi['gioi_tinh'] = 'Vui lòng chọn giới tính hợp lệ.';
        if ($moi['so_cmnd_cccd'] === null || mb_strlen($moi['so_cmnd_cccd']) > 20) $loi['so_cmnd_cccd'] = 'Số CMND/CCCD không hợp lệ.';
        if ($moi['email'] !== null && (!filter_var($moi['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($moi['email']) > 100)) $loi['email'] = 'Email không hợp lệ.';
        if ($moi['so_dien_thoai'] !== null && mb_strlen($moi['so_dien_thoai']) > 15) $loi['so_dien_thoai'] = 'Số điện thoại tối đa 15 ký tự.';
        if ($moi['ngay_vao_dang'] !== null && (!ngay_hop_le((string)$moi['ngay_vao_dang']) || $moi['ngay_vao_dang'] > date('Y-m-d'))) $loi['ngay_vao_dang'] = 'Ngày vào Đảng không hợp lệ.';
        foreach ($moi as $cot => $v) {
            $gioi_han = ['dan_toc'=>50,'que_quan'=>200,'quoc_tich'=>50,'noi_cap_cccd'=>100,'noi_vao_doan'=>100,'so_tai_khoan_ngan_hang'=>30,'dia_chi_thuong_tru'=>200][$cot] ?? 0;
            if ($gioi_han && $v !== null && mb_strlen($v) > $gioi_han) $loi[$cot] = $truong[$cot] . ' vượt quá ' . $gioi_han . ' ký tự.';
        }
        $cu = [];
        $thay_doi = [];
        foreach ($truong as $cot => $nhan) {
            $gia_tri_cu = $sv[$cot] ?? null;
            $gia_tri_moi = $moi[$cot] ?? null;
            $cu[$cot] = $gia_tri_cu;
            if ((string)($gia_tri_cu ?? '') !== (string)($gia_tri_moi ?? '')) $thay_doi[$cot] = true;
        }
        if (!$thay_doi && !$loi) $loi['_chung'] = 'Bạn chưa thay đổi thông tin nào.';
        if (!$loi) {
            try {
                thuc_thi($conn,
                    "INSERT INTO yeu_cau_chinh_sua (ma_sinh_vien, thong_tin_cu, thong_tin_moi, trang_thai, ngay_gui) VALUES (?, ?, ?, 'Cho duyet', NOW())",
                    'sss', [$ma_sv, json_encode($cu, JSON_UNESCAPED_UNICODE), json_encode($moi, JSON_UNESCAPED_UNICODE)]
                );
                dat_thong_bao('thanh_cong', 'Đã gửi yêu cầu chỉnh sửa. Thông tin hiện tại chỉ thay đổi sau khi Admin phê duyệt.');
                chuyen_huong('yeu_cau_chinh_sua.php');
            } catch (mysqli_sql_exception $ex) {
                $loi['_chung'] = (int)$ex->getCode() === 1062 ? 'Số CMND/CCCD hoặc email đã được sử dụng bởi hồ sơ khác.' : 'Không thể gửi yêu cầu. Vui lòng thử lại.';
            }
        }
    }
}
$ds_yeu_cau = lay_nhieu($conn, 'SELECT * FROM yeu_cau_chinh_sua WHERE ma_sinh_vien = ? ORDER BY ngay_gui DESC', 's', [$ma_sv]);
$gia_tri_form = $sv;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($moi)) $gia_tri_form = array_merge($sv, $moi);

bat_dau_trang('Yêu cầu chỉnh sửa hồ sơ', $goc, 'yeu_cau_sua', $nd);
dau_muc('Gửi yêu cầu chỉnh sửa', 'Nhập thông tin mới. Hồ sơ chính thức chỉ được cập nhật sau khi Admin chấp nhận.');
if ($loi) echo '<div class="thong-bao thong-bao-loi"><span>' . e(implode(' ', $loi)) . '</span></div>';
$co_cho = false;
foreach ($ds_yeu_cau as $r) if ($r['trang_thai'] === 'Cho duyet') $co_cho = true;
if ($co_cho) echo '<div class="thong-bao thong-bao-canh_bao"><span>Bạn đang có yêu cầu chờ duyệt. Vui lòng đợi Admin xử lý trước khi gửi yêu cầu mới.</span></div>';
?>
<section class="the">
 <div class="the-dau"><h3>Thông tin đề nghị thay đổi</h3></div>
 <form method="post" class="the-than">
  <?= csrf_input() ?>
  <div class="luoi-form">
   <?php foreach ($truong as $cot => $nhan) { $v = $gia_tri_form[$cot] ?? ''; ?>
    <div class="nhom">
     <label for="<?= e($cot) ?>"><?= e($nhan) ?><?= in_array($cot, ['ho_va_ten','ngay_sinh','gioi_tinh','so_cmnd_cccd'], true) ? ' *' : '' ?><?= in_array($cot, $truong_khoa, true) ? ' (không thể chỉnh sửa)' : '' ?></label>
     <?php if ($cot === 'gioi_tinh') { ?>
      <select id="gioi_tinh" name="gioi_tinh"><option value="">-- Chọn giới tính --</option><option value="Nam"<?= $v==='Nam'?' selected':'' ?>>Nam</option><option value="Nữ"<?= $v==='Nữ'?' selected':'' ?>>Nữ</option></select>
     <?php } else { $type = in_array($cot, ['ngay_sinh','ngay_vao_dang'], true) ? 'date' : ($cot === 'email' ? 'email' : ($cot === 'so_dien_thoai' ? 'tel' : 'text')); ?>
      <input id="<?= e($cot) ?>" name="<?= e($cot) ?>" type="<?= $type ?>" value="<?= e($v) ?>" <?= in_array($cot, $truong_khoa, true) ? 'readonly style="background:#f1f3f7;cursor:not-allowed"' : '' ?> <?= $cot==='ho_va_ten'?'maxlength="100" required':'' ?> <?= $cot==='ngay_sinh'?'required max="'.date('Y-m-d').'"':'' ?> <?= $cot==='so_cmnd_cccd'?'maxlength="20" required':'' ?> <?= $cot==='email'?'maxlength="100"':'' ?> <?= $cot==='ngay_vao_dang'?'max="'.date('Y-m-d').'"':'' ?>>
     <?php } ?>
    </div>
   <?php } ?>
  </div>
  <div class="hang-nut" style="margin-top:20px">
   <button type="submit" class="btn btn-chinh" <?= $co_cho ? 'disabled' : '' ?>>Gửi yêu cầu cho Admin</button>
   <a href="ho_so.php" class="btn btn-vien">Quay lại hồ sơ</a>
  </div>
 </form>
</section>
<section class="the">
 <div class="the-dau"><h3>Lịch sử yêu cầu của tôi</h3></div>
 <div class="bang-boc"><table class="bang"><thead><tr><th>Ngày gửi</th><th>Trạng thái</th><th>Phản hồi của Admin</th></tr></thead><tbody>
 <?php if (!$ds_yeu_cau) { ?><tr><td colspan="3" class="rong">Bạn chưa gửi yêu cầu chỉnh sửa nào.</td></tr><?php } else foreach ($ds_yeu_cau as $r) { ?>
  <tr><td><?= e(date('d/m/Y H:i', strtotime($r['ngay_gui']))) ?></td><td><?= e($r['trang_thai']==='Cho duyet'?'Chờ duyệt':($r['trang_thai']==='Da duyet'?'Đã chấp nhận':'Không chấp nhận')) ?></td><td><?= $r['ly_do_tu_choi'] ? e($r['ly_do_tu_choi']) : '—' ?></td></tr>
 <?php } ?>
 </tbody></table></div>
</section>
<?php ket_thuc_trang($goc); ?>
