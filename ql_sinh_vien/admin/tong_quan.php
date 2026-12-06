<?php
require_once '../config/ket_noi.php';
require_once '../includes/ham.php';
require_once '../includes/xac_thuc.php';
require_once '../includes/giao_dien.php';

$goc = '../';
$nd  = yeu_cau_admin($conn, $goc);

/* ---------- Số liệu thống kê ---------- */
$dem = function (string $bang) use ($conn): int {
    return (int)lay_gia_tri($conn, "SELECT COUNT(*) FROM $bang"); // tên bảng cố định trong mã nguồn
};
$so_sv = $dem('sinh_vien WHERE da_xoa = 0');
$so_lieu = [
    ['Sinh viên', $so_sv, 'users', 'sinh_vien.php'],
    ['Khoa', $dem('khoa'), 'building', 'khoa.php'],
    ['Bộ môn', $dem('bo_mon'), 'layers', 'bo_mon.php'],
    ['Ngành đào tạo', $dem('nganh'), 'book', 'nganh.php'],
    ['Lớp sinh hoạt', $dem('lop'), 'grid', 'lop.php'],
    ['Tài khoản', $dem('tai_khoan'), 'key', 'tai_khoan.php'],
];

// Theo trạng thái học tập (đảm bảo đủ 4 trạng thái, kể cả = 0)
$theo_tt = array_fill_keys(TRANG_THAI_HOC_TAP, 0);
foreach (lay_nhieu($conn, 'SELECT trang_thai_hoc_tap AS nhan, COUNT(*) AS so FROM sinh_vien WHERE da_xoa = 0 GROUP BY trang_thai_hoc_tap') as $r) {
    $theo_tt[$r['nhan']] = (int)$r['so'];
}
$theo_gt = ['Nam' => 0, 'Nữ' => 0];
foreach (lay_nhieu($conn, 'SELECT gioi_tinh AS nhan, COUNT(*) AS so FROM sinh_vien WHERE da_xoa = 0 GROUP BY gioi_tinh') as $r) {
    $theo_gt[$r['nhan']] = (int)$r['so'];
}
$theo_nganh = lay_nhieu(
    $conn,
    'SELECT n.ten_nganh AS nhan, COUNT(sv.ma_sinh_vien) AS so
     FROM nganh n
     LEFT JOIN lop l ON l.ma_nganh = n.ma_nganh
     LEFT JOIN sinh_vien sv ON sv.ma_lop = l.ma_lop AND sv.da_xoa = 0
     GROUP BY n.ma_nganh, n.ten_nganh ORDER BY so DESC, n.ten_nganh'
);
$theo_lop = lay_nhieu(
    $conn,
    'SELECT CONCAT(l.ma_lop, \' - \', l.ten_lop) AS nhan, COUNT(sv.ma_sinh_vien) AS so
     FROM lop l LEFT JOIN sinh_vien sv ON sv.ma_lop = l.ma_lop AND sv.da_xoa = 0
     GROUP BY l.ma_lop, l.ten_lop ORDER BY so DESC, l.ma_lop LIMIT 6'
);

// Vẽ một dãy thanh tỷ lệ bằng CSS thuần
function thanh_ty_le(array $du_lieu, string $mau = '', array $mau_rieng = []): string
{
    if (!$du_lieu) {
        return '<p class="trong">Chưa có dữ liệu.</p>';
    }
    $max = max(1, max(array_map('intval', array_column($du_lieu, 'so'))));
    $h = '<ul class="thanh-ty-le">';
    foreach ($du_lieu as $r) {
        $pt  = round($r['so'] / $max * 100);
        $cls = $mau_rieng[$r['nhan']] ?? $mau;
        $h .= '<li><div class="tt-dong"><span>' . e($r['nhan']) . '</span><b>' . (int)$r['so'] . '</b></div>'
            . '<div class="tt-nen"><div class="tt-cot ' . e($cls) . '" style="width:' . $pt . '%"></div></div></li>';
    }
    return $h . '</ul>';
}
$ds_tt = [];
foreach ($theo_tt as $k => $v) {
    $ds_tt[] = ['nhan' => $k, 'so' => $v];
}
$ds_gt = [];
foreach ($theo_gt as $k => $v) {
    $ds_gt[] = ['nhan' => $k, 'so' => $v];
}

$thu = ['Chủ nhật', 'Thứ hai', 'Thứ ba', 'Thứ tư', 'Thứ năm', 'Thứ sáu', 'Thứ bảy'][(int)date('w')];

bat_dau_trang('Tổng quan', $goc, 'tong_quan', $nd);
?>
<section class="chao-mung">
    <div>
        <h2>Xin chào, <?= e($nd['ho_ten']) ?>!</h2>
        <p>Chào mừng bạn đến với hệ thống quản lý thông tin sinh viên · <?= $thu ?>, <?= date('d/m/Y') ?></p>
    </div>
    <a href="sinh_vien.php?act=them" class="btn btn-vang"><?= icon('plus', 18) ?> Thêm sinh viên</a>
</section>

<div class="luoi-so-lieu">
    <?php foreach ($so_lieu as [$nhan, $so, $ic, $url]) { ?>
        <a class="so-lieu" href="<?= $url ?>">
            <span class="so-lieu-icon"><?= icon($ic, 24) ?></span>
            <div><b><?= $so ?></b><small><?= e($nhan) ?></small></div>
        </a>
    <?php } ?>
</div>

<div class="luoi-2-cot">
    <section class="the">
        <div class="the-dau"><?= icon('cap', 19) ?><h3>Sinh viên theo trạng thái học tập</h3></div>
        <div class="the-than">
            <?= thanh_ty_le($ds_tt, 'xanh', ['Đang học' => 'luc', 'Bảo lưu' => 'vang', 'Tốt nghiệp' => 'xanh', 'Buộc thôi học' => 'do']) ?>
        </div>
    </section>
    <section class="the">
        <div class="the-dau"><?= icon('users', 19) ?><h3>Sinh viên theo giới tính</h3></div>
        <div class="the-than">
            <?= thanh_ty_le($ds_gt, 'xanh', ['Nam' => 'xanh', 'Nữ' => 'vang']) ?>
        </div>
    </section>
    <section class="the">
        <div class="the-dau"><?= icon('book', 19) ?><h3>Sinh viên theo ngành đào tạo</h3></div>
        <div class="the-than"><?= thanh_ty_le($theo_nganh, 'xanh') ?></div>
    </section>
    <section class="the">
        <div class="the-dau"><?= icon('grid', 19) ?><h3>Sĩ số các lớp (top 6)</h3></div>
        <div class="the-than"><?= thanh_ty_le($theo_lop, 'luc') ?></div>
    </section>
</div>
<?php ket_thuc_trang($goc); ?>
