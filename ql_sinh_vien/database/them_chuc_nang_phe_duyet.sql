-- Chạy tập lệnh này nếu bạn ĐÃ có database ql_sinh_vien và không muốn import lại toàn bộ CSDL.
USE ql_sinh_vien;

CREATE TABLE IF NOT EXISTS yeu_cau_chinh_sua (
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
    CONSTRAINT fk_yc_sinh_vien FOREIGN KEY (ma_sinh_vien) REFERENCES sinh_vien(ma_sinh_vien)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_yc_admin FOREIGN KEY (ma_admin_xu_ly) REFERENCES tai_khoan(ma_tai_khoan)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT ck_yc_trang_thai CHECK (trang_thai IN ('Cho duyet', 'Da duyet', 'Tu choi'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
