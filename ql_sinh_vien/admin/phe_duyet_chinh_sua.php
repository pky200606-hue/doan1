<?php
require_once '../config/ket_noi.php';
require_once '../includes/ham.php';
require_once '../includes/xac_thuc.php';
require_once '../includes/giao_dien.php';
$goc = '../';
$nd = yeu_cau_admin($conn, $goc);
$loi = '';
$id_mo = 0; // yêu cầu cần mở sẵn khi xử lý bị lỗi
// Các thông tin KHÔNG được phép chỉnh sửa thông qua yêu cầu chỉnh sửa.
$truong_khoa = ['ho_va_ten'=>'Họ và tên','so_cmnd_cccd'=>'Số CMND/CCCD','ma_sinh_vien'=>'MSSV','ma_lop'=>'Lớp','nganh'=>'Ngành','bo_mon'=>'Bộ môn'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    kiem_tra_csrf();
    $id = (int)($_POST['ma_yeu_cau'] ?? 0);
    $hanh_dong = (string)($_POST['hanh_dong'] ?? '');
    $ly_do = trim((string)($_POST['ly_do_tu_choi'] ?? ''));
    $conn->begin_transaction();
    try {
        $yc = lay_mot($conn, "SELECT * FROM yeu_cau_chinh_sua WHERE ma_yeu_cau = ? AND trang_thai = 'Cho duyet' FOR UPDATE", 'i', [$id]);
        if (!$yc) throw new RuntimeException('Yêu cầu không tồn tại hoặc đã được xử lý.');
        if ($hanh_dong === 'tu_choi') {
            if ($ly_do === '') throw new RuntimeException('Vui lòng nhập lý do không chấp nhận yêu cầu.');
            thuc_thi($conn, "UPDATE yeu_cau_chinh_sua SET trang_thai='Tu choi', ly_do_tu_choi=?, ma_admin_xu_ly=?, ngay_xu_ly=NOW() WHERE ma_yeu_cau=? AND trang_thai='Cho duyet'", 'sii', [$ly_do, (int)$nd['ma_tai_khoan'], $id]);
            $conn->commit();
            dat_thong_bao('thanh_cong', 'Đã từ chối yêu cầu và lưu lý do phản hồi cho sinh viên.');
        } elseif ($hanh_dong === 'chap_nhan') {
            $moi = json_decode($yc['thong_tin_moi'], true);
            $cu = json_decode($yc['thong_tin_cu'], true) ?: [];
            // Chỉ các cột dưới đây được cập nhật. Họ tên, CMND/CCCD, MSSV, lớp, ngành, bộ môn không nằm trong danh sách nên không bao giờ bị thay đổi.
            $cot_hop_le = ['ngay_sinh','gioi_tinh','dan_toc','que_quan','quoc_tich','noi_cap_cccd','noi_vao_doan','ngay_vao_dang','so_tai_khoan_ngan_hang','dia_chi_thuong_tru','so_dien_thoai','email'];
            if (!is_array($moi)) throw new RuntimeException('Dữ liệu yêu cầu không hợp lệ.');
            $co_thay_doi_hop_le = false;
            foreach ($cot_hop_le as $cot) { if ((string)($cu[$cot] ?? '') !== (string)($moi[$cot] ?? '')) { $co_thay_doi_hop_le = true; break; } }
            if (!$co_thay_doi_hop_le) throw new RuntimeException('Yêu cầu này không có thông tin nào được phép chỉnh sửa. Vui lòng chọn "Không chấp nhận" và nhập lý do.');
            $bi_chan = [];
            foreach ($truong_khoa as $cot => $nhan) { if ((string)($cu[$cot] ?? '') !== (string)($moi[$cot] ?? '')) $bi_chan[] = $nhan; }
            $set = [];
            $ts = [];
            foreach ($cot_hop_le as $cot) { $set[] = "$cot = ?"; $ts[] = $moi[$cot] ?? null; }
            $ts[] = $yc['ma_sinh_vien'];
            thuc_thi($conn, 'UPDATE sinh_vien SET ' . implode(', ', $set) . ' WHERE ma_sinh_vien = ? AND da_xoa = 0', str_repeat('s', count($cot_hop_le)+1), $ts);
            thuc_thi($conn, "UPDATE yeu_cau_chinh_sua SET trang_thai='Da duyet', ma_admin_xu_ly=?, ngay_xu_ly=NOW() WHERE ma_yeu_cau=? AND trang_thai='Cho duyet'", 'ii', [(int)$nd['ma_tai_khoan'], $id]);
            $conn->commit();
            dat_thong_bao('thanh_cong', 'Đã chấp nhận yêu cầu và cập nhật hồ sơ sinh viên.' . ($bi_chan ? ' Các thông tin không được phép chỉnh sửa (' . implode(', ', $bi_chan) . ') đã được bỏ qua.' : ''));
        } else throw new RuntimeException('Thao tác không hợp lệ.');
    } catch (Throwable $ex) {
        $conn->rollback();
        $id_mo = $id;
        $loi = $ex instanceof mysqli_sql_exception && (int)$ex->getCode() === 1062
            ? 'Không thể duyệt vì số CMND/CCCD hoặc email bị trùng với hồ sơ khác.'
            : $ex->getMessage();
    }
}
$ds = lay_nhieu($conn,
 "SELECT yc.*, sv.ho_va_ten, sv.ma_lop FROM yeu_cau_chinh_sua yc JOIN sinh_vien sv ON sv.ma_sinh_vien=yc.ma_sinh_vien WHERE yc.trang_thai='Cho duyet' ORDER BY yc.ngay_gui ASC");
$lich_su = lay_nhieu($conn,
 "SELECT yc.*, sv.ho_va_ten FROM yeu_cau_chinh_sua yc JOIN sinh_vien sv ON sv.ma_sinh_vien=yc.ma_sinh_vien WHERE yc.trang_thai <> 'Cho duyet' ORDER BY yc.ngay_xu_ly DESC LIMIT 30");
$ten_truong = ['ngay_sinh'=>'Ngày sinh','gioi_tinh'=>'Giới tính','dan_toc'=>'Dân tộc','que_quan'=>'Quê quán','quoc_tich'=>'Quốc tịch','noi_cap_cccd'=>'Nơi cấp CMND/CCCD','noi_vao_doan'=>'Nơi vào Đoàn','ngay_vao_dang'=>'Ngày vào Đảng','so_tai_khoan_ngan_hang'=>'Số tài khoản ngân hàng','dia_chi_thuong_tru'=>'Địa chỉ thường trú','so_dien_thoai'=>'Số điện thoại','email'=>'Email'];
bat_dau_trang('Phê duyệt chỉnh sửa', $goc, 'phe_duyet', $nd);
dau_muc('Yêu cầu đang chờ duyệt', 'Kiểm tra thông tin cũ và mới trước khi quyết định.');
if ($loi) echo '<div class="thong-bao thong-bao-loi"><span>' . e($loi) . '</span></div>';
echo '<div class="thong-bao thong-bao-thong_tin"><span>Các thông tin sau <b>không được phép chỉnh sửa</b> qua yêu cầu: ' . e(implode(', ', $truong_khoa)) . '. Nếu yêu cầu có thay đổi các mục này, hệ thống sẽ bỏ qua khi chấp nhận.</span></div>';
if (!$ds) echo '<div class="thong-bao thong-bao-thong_tin"><span>Hiện không có yêu cầu chỉnh sửa nào đang chờ duyệt.</span></div>';
foreach ($ds as $yc) {
 $cu = json_decode($yc['thong_tin_cu'], true) ?: []; $moi = json_decode($yc['thong_tin_moi'], true) ?: [];
 $hang = ''; $so_hop_le = 0; $so_bi_chan = 0;
 foreach ($ten_truong as $cot=>$nhan) if ((string)($cu[$cot]??'') !== (string)($moi[$cot]??'')) { $so_hop_le++; $hang .= '<tr><td><b>'.e($nhan).'</b></td><td>'.e($cu[$cot]??'—').'</td><td><b>'.e($moi[$cot]??'—').'</b></td></tr>'; }
 foreach ($truong_khoa as $cot=>$nhan) if ((string)($cu[$cot]??'') !== (string)($moi[$cot]??'')) { $so_bi_chan++; $hang .= '<tr><td><b>'.e($nhan).'</b></td><td>'.e($cu[$cot]??'—').'</td><td><s>'.e($moi[$cot]??'—').'</s> <span class="nhan nhan-err">Không được phép chỉnh sửa</span></td></tr>'; }
 $co_hop_le = $so_hop_le > 0;
 // Mỗi yêu cầu được gộp gọn thành một dòng; bấm vào để xem chi tiết và xử lý.
 echo '<details class="the yc-gom" style="margin-bottom:18px"' . ((int)$yc['ma_yeu_cau'] === $id_mo ? ' open' : '') . '>';
 echo '<summary class="the-dau yc-tom-tat"><h3>' . e($yc['ho_va_ten']) . ' · ' . e($yc['ma_sinh_vien']) . '</h3><span class="nhan nhan-info">' . $so_hop_le . ' thay đổi</span>' . ($so_bi_chan ? '<span class="nhan nhan-err">' . $so_bi_chan . ' mục không được phép</span>' : '') . '<span class="goi-y">Gửi lúc ' . e(date('d/m/Y H:i', strtotime($yc['ngay_gui']))) . '</span></summary>';
 echo '<div class="bang-boc"><table class="bang"><thead><tr><th>Thông tin</th><th>Hiện tại</th><th>Đề nghị mới</th></tr></thead><tbody>' . $hang . '</tbody></table></div>';
 echo '<div class="the-than"><div class="luoi-form" style="align-items:end"><form method="post">'.csrf_input().'<input type="hidden" name="ma_yeu_cau" value="'.(int)$yc['ma_yeu_cau'].'"><input type="hidden" name="hanh_dong" value="chap_nhan"><button class="btn btn-chinh" type="submit"'.($co_hop_le ? '' : ' disabled title="Yêu cầu không có thông tin nào được phép chỉnh sửa"').'>Chấp nhận</button></form><form method="post">'.csrf_input().'<input type="hidden" name="ma_yeu_cau" value="'.(int)$yc['ma_yeu_cau'].'"><input type="hidden" name="hanh_dong" value="tu_choi"><div class="nhom"><label>Lý do không chấp nhận (bắt buộc)</label><textarea name="ly_do_tu_choi" rows="2" required maxlength="1000" placeholder="Nhập lý do để sinh viên biết và điều chỉnh..."></textarea></div><button class="btn btn-nguy-hiem" type="submit" style="margin-top:8px">Không chấp nhận</button></form></div></div></details>';
}
?>
<section class="the"><div class="the-dau"><h3>Lịch sử xử lý gần đây</h3></div><div class="bang-boc"><table class="bang"><thead><tr><th>Sinh viên</th><th>Ngày xử lý</th><th>Kết quả</th><th>Lý do từ chối</th></tr></thead><tbody>
<?php if (!$lich_su) { ?><tr><td colspan="4" class="rong">Chưa có yêu cầu được xử lý.</td></tr><?php } else foreach ($lich_su as $r) { ?><tr><td><?=e($r['ho_va_ten'])?> (<?=e($r['ma_sinh_vien'])?>)</td><td><?=e(ngay_vn(substr((string)$r['ngay_xu_ly'],0,10)))?></td><td><?=e($r['trang_thai']==='Da duyet'?'Đã chấp nhận':'Không chấp nhận')?></td><td><?=e($r['ly_do_tu_choi'] ?: '—')?></td></tr><?php } ?>
</tbody></table></div></section>
<?php ket_thuc_trang($goc); ?>
