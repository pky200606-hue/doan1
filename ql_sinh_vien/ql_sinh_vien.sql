-- ============================================================
--  CƠ SỞ DỮ LIỆU : ql_sinh_vien  (MySQL / MariaDB)
--  Đề tài        : Xây dựng website quản lý sinh viên
--  Trường        : Đại học Kỹ thuật - Công nghệ Cần Thơ (CTUT)
--  LƯU Ý         : file này XÓA bảng cũ rồi tạo lại -> chỉ dùng khi muốn làm mới toàn bộ.
--  Cách dùng     : phpMyAdmin -> tab "Nhập" (Import) -> chọn file này
--                  (hoặc mở tab SQL, dán toàn bộ nội dung rồi bấm Thực hiện)
-- ============================================================

CREATE DATABASE IF NOT EXISTS ql_sinh_vien
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE ql_sinh_vien;
SET NAMES utf8mb4;

-- Xóa bảng cũ (nếu có) theo thứ tự từ bảng con -> bảng cha
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS yeu_cau_chinh_sua;
DROP TABLE IF EXISTS tai_khoan;
DROP TABLE IF EXISTS sinh_vien;
DROP TABLE IF EXISTS lop;
DROP TABLE IF EXISTS nganh;
DROP TABLE IF EXISTS bo_mon;
DROP TABLE IF EXISTS khoa;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- 1. KHOA : danh mục khoa đào tạo
-- ------------------------------------------------------------
CREATE TABLE khoa (
    ma_khoa        VARCHAR(20)  NOT NULL,
    ten_khoa       VARCHAR(100) NOT NULL,
    email          VARCHAR(100) NULL,
    so_dien_thoai  VARCHAR(15)  NULL,
    PRIMARY KEY (ma_khoa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. BO_MON : bộ môn trực thuộc khoa
-- ------------------------------------------------------------
CREATE TABLE bo_mon (
    ma_bo_mon   VARCHAR(10)  NOT NULL,
    ten_bo_mon  VARCHAR(100) NOT NULL,
    ma_khoa     VARCHAR(20)  NOT NULL,
    PRIMARY KEY (ma_bo_mon),
    CONSTRAINT fk_bomon_khoa FOREIGN KEY (ma_khoa) REFERENCES khoa (ma_khoa)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. NGANH : ngành đào tạo trực thuộc bộ môn
-- ------------------------------------------------------------
CREATE TABLE nganh (
    ma_nganh    VARCHAR(10)  NOT NULL,
    ten_nganh   VARCHAR(100) NOT NULL,
    ma_bo_mon   VARCHAR(10)  NOT NULL,
    PRIMARY KEY (ma_nganh),
    CONSTRAINT fk_nganh_bomon FOREIGN KEY (ma_bo_mon) REFERENCES bo_mon (ma_bo_mon)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. LOP : lớp sinh hoạt trực thuộc ngành
-- ------------------------------------------------------------
CREATE TABLE lop (
    ma_lop     VARCHAR(10)  NOT NULL,
    ten_lop    VARCHAR(100) NOT NULL,
    khoa_hoc   VARCHAR(10)  NOT NULL,
    ma_nganh   VARCHAR(10)  NOT NULL,
    PRIMARY KEY (ma_lop),
    CONSTRAINT fk_lop_nganh FOREIGN KEY (ma_nganh) REFERENCES nganh (ma_nganh)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. SINH_VIEN : hồ sơ lý lịch sinh viên
-- ------------------------------------------------------------
CREATE TABLE sinh_vien (
    ma_sinh_vien            VARCHAR(15)  NOT NULL,
    ho_va_ten               VARCHAR(100) NOT NULL,
    ngay_sinh               DATE         NOT NULL,
    gioi_tinh               VARCHAR(10)  NOT NULL,
    dan_toc                 VARCHAR(50)  NULL,
    que_quan                VARCHAR(200) NULL,
    quoc_tich               VARCHAR(50)  NULL DEFAULT 'Việt Nam',
    so_cmnd_cccd            VARCHAR(20)  NOT NULL,
    noi_cap_cccd            VARCHAR(100) NULL,
    noi_vao_doan            VARCHAR(100) NULL,
    ngay_vao_dang           DATE         NULL,
    so_tai_khoan_ngan_hang  VARCHAR(30)  NULL,
    dia_chi_thuong_tru      VARCHAR(200) NULL,
    so_dien_thoai           VARCHAR(15)  NULL,
    email                   VARCHAR(100) NULL,
    trang_thai_hoc_tap      VARCHAR(30)  NOT NULL DEFAULT 'Đang học',
    ma_lop                  VARCHAR(10)  NOT NULL,
    da_xoa                  TINYINT(1)   NOT NULL DEFAULT 0,   -- 0: đang hiển thị, 1: đã ẩn (xóa mềm)
    PRIMARY KEY (ma_sinh_vien),
    UNIQUE KEY uq_sv_cccd  (so_cmnd_cccd),
    UNIQUE KEY uq_sv_email (email),
    CONSTRAINT ck_sv_trang_thai CHECK (trang_thai_hoc_tap IN ('Đang học', 'Bảo lưu', 'Tốt nghiệp', 'Buộc thôi học')),
    CONSTRAINT fk_sv_lop FOREIGN KEY (ma_lop) REFERENCES lop (ma_lop)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. TAI_KHOAN : đăng nhập và phân quyền (Admin / SinhVien)
--    Xóa sinh viên -> tự động xóa tài khoản liên kết (CASCADE)
-- ------------------------------------------------------------
CREATE TABLE tai_khoan (
    ma_tai_khoan   INT          NOT NULL AUTO_INCREMENT,
    ten_dang_nhap  VARCHAR(50)  NOT NULL,
    mat_khau       VARCHAR(255) NOT NULL,
    vai_tro        VARCHAR(30)  NOT NULL,
    trang_thai     TINYINT(1)   NOT NULL DEFAULT 1,
    ma_sinh_vien   VARCHAR(15)  NULL,
    PRIMARY KEY (ma_tai_khoan),
    UNIQUE KEY uq_tk_ten_dang_nhap (ten_dang_nhap),
    UNIQUE KEY uq_tk_ma_sinh_vien  (ma_sinh_vien),
    CONSTRAINT ck_tk_vai_tro CHECK (vai_tro IN ('Admin', 'SinhVien')),
    CONSTRAINT fk_tk_sinhvien FOREIGN KEY (ma_sinh_vien) REFERENCES sinh_vien (ma_sinh_vien)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



-- ------------------------------------------------------------
-- 7. YEU_CAU_CHINH_SUA : yêu cầu sinh viên cập nhật hồ sơ, Admin xét duyệt
-- ------------------------------------------------------------
CREATE TABLE yeu_cau_chinh_sua (
    ma_yeu_cau       INT NOT NULL AUTO_INCREMENT,
    ma_sinh_vien     VARCHAR(15) NOT NULL,
    thong_tin_cu     LONGTEXT NOT NULL,
    thong_tin_moi    LONGTEXT NOT NULL,
    trang_thai       VARCHAR(20) NOT NULL DEFAULT 'Cho duyet',
    ly_do_tu_choi    VARCHAR(1000) NULL,
    ma_admin_xu_ly   INT NULL,
    ngay_gui         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_xu_ly       DATETIME NULL,
    PRIMARY KEY (ma_yeu_cau),
    KEY idx_yc_sinh_vien (ma_sinh_vien),
    KEY idx_yc_trang_thai (trang_thai),
    CONSTRAINT fk_yc_sinh_vien FOREIGN KEY (ma_sinh_vien) REFERENCES sinh_vien(ma_sinh_vien) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_yc_admin FOREIGN KEY (ma_admin_xu_ly) REFERENCES tai_khoan(ma_tai_khoan) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT ck_yc_trang_thai CHECK (trang_thai IN ('Cho duyet', 'Da duyet', 'Tu choi'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  DỮ LIỆU MẪU (có thể xóa khi triển khai thật)
-- ============================================================

INSERT INTO khoa (ma_khoa, ten_khoa, email, so_dien_thoai) VALUES
('CNTT', 'Khoa Công nghệ thông tin',          'cntt@example.edu.vn', '02923000001'),
('KT',   'Khoa Kinh tế - Quản trị kinh doanh', 'kinhte@example.edu.vn', '02923000002'),
('DDT',  'Khoa Điện - Điện tử',               'dien@example.edu.vn', '02923000003');

INSERT INTO bo_mon (ma_bo_mon, ten_bo_mon, ma_khoa) VALUES
('HTTT', 'Bộ môn Hệ thống thông tin',   'CNTT'),
('KTPM', 'Bộ môn Kỹ thuật phần mềm',    'CNTT'),
('MMT',  'Bộ môn Mạng máy tính',        'CNTT'),
('QTKD', 'Bộ môn Quản trị kinh doanh',  'KT'),
('KTDT', 'Bộ môn Kỹ thuật điện tử',     'DDT');

INSERT INTO nganh (ma_nganh, ten_nganh, ma_bo_mon) VALUES
('7480104', 'Hệ thống thông tin',                      'HTTT'),
('7480103', 'Kỹ thuật phần mềm',                       'KTPM'),
('7480102', 'Mạng máy tính và truyền thông dữ liệu',   'MMT'),
('7340101', 'Quản trị kinh doanh',                     'QTKD'),
('7520207', 'Kỹ thuật điện tử - viễn thông',           'KTDT');

INSERT INTO lop (ma_lop, ten_lop, khoa_hoc, ma_nganh) VALUES
('HTTT2411', 'Hệ thống thông tin - Khóa 2024',    '2024-2029', '7480104'),
('HTTT2311', 'Hệ thống thông tin - Khóa 2023',    '2023-2028', '7480104'),
('HTTT2111', 'Hệ thống thông tin - Khóa 2021',    '2021-2025', '7480104'),
('KTPM2411', 'Kỹ thuật phần mềm - Khóa 2024',     '2024-2029', '7480103'),
('MMT2411',  'Mạng máy tính - Khóa 2024',         '2024-2029', '7480102'),
('QTKD2411', 'Quản trị kinh doanh - Khóa 2024',   '2024-2029', '7340101');

INSERT INTO sinh_vien
(ma_sinh_vien, ho_va_ten, ngay_sinh, gioi_tinh, dan_toc, que_quan, quoc_tich, so_cmnd_cccd, noi_cap_cccd, noi_vao_doan, ngay_vao_dang, so_tai_khoan_ngan_hang, dia_chi_thuong_tru, so_dien_thoai, email, trang_thai_hoc_tap, ma_lop) VALUES
('HTTT2411001', 'Nguyễn Thị Ngọc Hân',   '2006-02-18', 'Nữ',  'Kinh',  'Quận Ninh Kiều, TP. Cần Thơ', 'Việt Nam', '092306001001', 'Cục Cảnh sát QLHC về TTXH', 'Trường THPT Châu Văn Liêm', NULL, '1010000001', '25 Đường 3/2, P. Xuân Khánh, Q. Ninh Kiều, TP. Cần Thơ', '0900000001', 'httt2411001@sv.example.edu.vn', 'Đang học',      'HTTT2411'),
('HTTT2411002', 'Trần Minh Khôi',        '2006-07-05', 'Nam', 'Kinh',  'TP. Vĩnh Long, Vĩnh Long',     'Việt Nam', '086206001002', 'Cục Cảnh sát QLHC về TTXH', 'Trường THPT Nguyễn Thông',   NULL, '1010000002', '12 Phạm Thái Bường, P. 4, TP. Vĩnh Long',                 '0900000002', 'httt2411002@sv.example.edu.vn', 'Đang học',      'HTTT2411'),
('HTTT2411003', 'Lê Quốc Bảo',           '2005-11-23', 'Nam', 'Kinh',  'TP. Sóc Trăng, Sóc Trăng',     'Việt Nam', '094205001003', 'Cục Cảnh sát QLHC về TTXH', 'Trường THPT Hoàng Diệu',     NULL, NULL,         'Ấp Mỹ Phước, xã Mỹ Xuyên, huyện Mỹ Xuyên, Sóc Trăng',    '0900000003', 'httt2411003@sv.example.edu.vn', 'Bảo lưu',       'HTTT2411'),
('HTTT2411004', 'Phạm Thị Thanh Trúc',   '2006-04-09', 'Nữ',  'Kinh',  'TP. Vị Thanh, Hậu Giang',      'Việt Nam', '093306001004', 'Cục Cảnh sát QLHC về TTXH', 'Trường THPT Chiêm Thành Tấn', NULL, '1010000004', '88 Trần Hưng Đạo, P. 1, TP. Vị Thanh, Hậu Giang',        '0900000004', 'httt2411004@sv.example.edu.vn', 'Đang học',      'HTTT2411'),
('KTPM2411001', 'Võ Anh Tuấn',           '2006-01-30', 'Nam', 'Kinh',  'Long Xuyên, An Giang',         'Việt Nam', '089206001005', 'Cục Cảnh sát QLHC về TTXH', 'Trường THPT Thoại Ngọc Hầu', NULL, '1010000005', '45 Lý Thái Tổ, P. Mỹ Bình, TP. Long Xuyên, An Giang',   '0900000005', 'ktpm2411001@sv.example.edu.vn', 'Đang học',      'KTPM2411'),
('KTPM2411002', 'Đặng Hồng Nhung',       '2006-09-12', 'Nữ',  'Kinh',  'TP. Cao Lãnh, Đồng Tháp',      'Việt Nam', '087306001006', 'Cục Cảnh sát QLHC về TTXH', 'Trường THPT Thủ Khoa Nghĩa', NULL, '1010000006', '17 Nguyễn Huệ, P. 2, TP. Cao Lãnh, Đồng Tháp',          '0900000006', 'ktpm2411002@sv.example.edu.vn', 'Đang học',      'KTPM2411'),
('KTPM2411003', 'Huỳnh Gia Huy',         '2005-12-01', 'Nam', 'Khmer', 'Càng Long, Trà Vinh',          'Việt Nam', '084205001007', 'Cục Cảnh sát QLHC về TTXH', 'Trường THPT Càng Long',      NULL, NULL,         'Ấp Đại Thôn, xã Đại Phúc, huyện Càng Long, Trà Vinh',    '0900000007', 'ktpm2411003@sv.example.edu.vn', 'Đang học',      'KTPM2411'),
('MMT2411001',  'Bùi Thanh Tâm',         '2006-06-21', 'Nữ',  'Kinh',  'TP. Rạch Giá, Kiên Giang',     'Việt Nam', '091306001008', 'Cục Cảnh sát QLHC về TTXH', 'Trường THPT Nguyễn Trung Trực', NULL, '1010000008', '9 Nguyễn Công Trứ, P. Vĩnh Thanh, TP. Rạch Giá, Kiên Giang', '0900000008', 'mmt2411001@sv.example.edu.vn',  'Đang học',      'MMT2411'),
('MMT2411002',  'Lâm Thành Đạt',         '2006-03-03', 'Nam', 'Hoa',   'TP. Cà Mau, Cà Mau',           'Việt Nam', '096206001009', 'Cục Cảnh sát QLHC về TTXH', 'Trường THPT Phan Ngọc Hiển', NULL, '1010000009', '31 Lý Thường Kiệt, P. 5, TP. Cà Mau, Cà Mau',            '0900000009', 'mmt2411002@sv.example.edu.vn',  'Đang học',      'MMT2411'),
('QTKD2411001', 'Ngô Khánh Vy',          '2006-08-27', 'Nữ',  'Kinh',  'TP. Bạc Liêu, Bạc Liêu',       'Việt Nam', '095306001010', 'Cục Cảnh sát QLHC về TTXH', 'Trường THPT Bạc Liêu',      NULL, '1010000010', '102 Hoàng Văn Thụ, P. 1, TP. Bạc Liêu, Bạc Liêu',         '0900000010', 'qtkd2411001@sv.example.edu.vn', 'Đang học',      'QTKD2411'),
('HTTT2311001', 'Phan Minh Nhật',        '2005-05-15', 'Nam', 'Kinh',  'Quận Cái Răng, TP. Cần Thơ',   'Việt Nam', '092205001011', 'Cục Cảnh sát QLHC về TTXH', 'Trường THPT Nguyễn Việt Hồng', '2025-05-19', '1010000011', '64 Võ Nguyên Giáp, P. Lê Bình, Q. Cái Răng, TP. Cần Thơ', '0900000011', 'httt2311001@sv.example.edu.vn', 'Đang học',      'HTTT2311'),
('HTTT2111001', 'Trương Thị Cẩm Tú',     '2003-10-10', 'Nữ',  'Kinh',  'TP. Mỹ Tho, Tiền Giang',       'Việt Nam', '082303001012', 'Cục Cảnh sát QLHC về TTXH', 'Trường THPT Nguyễn Đình Chiểu', '2023-03-26', '1010000012', '5 Hùng Vương, P. 1, TP. Mỹ Tho, Tiền Giang',           '0900000012', 'httt2111001@sv.example.edu.vn', 'Tốt nghiệp',    'HTTT2111'),
('HTTT2111002', 'Lương Văn Hậu',         '2003-02-14', 'Nam', 'Kinh',  'TP. Bến Tre, Bến Tre',         'Việt Nam', '083203001013', 'Cục Cảnh sát QLHC về TTXH', 'Trường THPT Chuyên Bến Tre', NULL, NULL,         '73 Đồng Khởi, P. Phú Tân, TP. Bến Tre, Bến Tre',         '0900000013', 'httt2111002@sv.example.edu.vn', 'Buộc thôi học', 'HTTT2111');

-- Tài khoản mẫu
--   Quản lý (Admin) : admin        / Admin@123
--   Sinh viên       : <MSSV>       / Sv@123456   (ví dụ HTTT2411001)
--   Tài khoản HTTT2111002 đang ở trạng thái KHÓA (trang_thai = 0) để minh họa.
INSERT INTO tai_khoan (ten_dang_nhap, mat_khau, vai_tro, trang_thai, ma_sinh_vien) VALUES
('admin',       '$2y$10$rffGiJ.oXS5LWIMegb2d4.5zG9KOl0x3pCotyabCKk04dvr/PGHpS', 'Admin',    1, NULL),
('HTTT2411001', '$2y$10$leLfeqQY1ckhylEvXIoFCO0k0VEvZm7GVMYp0M46J2SaeiyVjew.y',    'SinhVien', 1, 'HTTT2411001'),
('HTTT2411002', '$2y$10$leLfeqQY1ckhylEvXIoFCO0k0VEvZm7GVMYp0M46J2SaeiyVjew.y',    'SinhVien', 1, 'HTTT2411002'),
('KTPM2411001', '$2y$10$leLfeqQY1ckhylEvXIoFCO0k0VEvZm7GVMYp0M46J2SaeiyVjew.y',    'SinhVien', 1, 'KTPM2411001'),
('MMT2411001',  '$2y$10$leLfeqQY1ckhylEvXIoFCO0k0VEvZm7GVMYp0M46J2SaeiyVjew.y',    'SinhVien', 1, 'MMT2411001'),
('QTKD2411001', '$2y$10$leLfeqQY1ckhylEvXIoFCO0k0VEvZm7GVMYp0M46J2SaeiyVjew.y',    'SinhVien', 1, 'QTKD2411001'),
('HTTT2111002', '$2y$10$leLfeqQY1ckhylEvXIoFCO0k0VEvZm7GVMYp0M46J2SaeiyVjew.y',    'SinhVien', 0, 'HTTT2111002');
