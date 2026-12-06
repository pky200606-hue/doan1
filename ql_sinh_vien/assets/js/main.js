/* assets/js/main.js - Tương tác giao diện (JavaScript thuần, không dùng thư viện) */
(function () {
    'use strict';

    var $ = function (s, r) { return (r || document).querySelector(s); };
    var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

    /* 1. Menu trượt trên điện thoại / máy tính bảng */
    var nutMenu = $('#nutMenu');
    var lopPhu = $('#lopPhu');
    if (nutMenu) {
        nutMenu.addEventListener('click', function () { document.body.classList.toggle('menu-mo'); });
    }
    if (lopPhu) {
        lopPhu.addEventListener('click', function () { document.body.classList.remove('menu-mo'); });
    }

    /* 2. Thông báo: bấm X để đóng, thông báo thành công tự ẩn sau 6 giây */
    $$('.thong-bao').forEach(function (tb) {
        var nut = $('.dong-tb', tb);
        var an = function () {
            tb.style.transition = 'opacity .3s';
            tb.style.opacity = '0';
            setTimeout(function () { tb.remove(); }, 300);
        };
        if (nut) { nut.addEventListener('click', an); }
        if (tb.classList.contains('thong-bao-thanh_cong')) { setTimeout(an, 6000); }
    });

    /* 3. Hộp thoại xác nhận cho form có thuộc tính data-xac-nhan (xóa, khóa tài khoản...) */
    var hop = $('#hopXacNhan');
    if (hop) {
        var noiDung = $('#mdNoiDung');
        var btnDongY = $('#mdDongY');
        var btnHuy = $('#mdHuy');
        var formCho = null;
        var phanTuTruoc = null;

        var moHop = function (form) {
            formCho = form;
            phanTuTruoc = document.activeElement;
            noiDung.textContent = form.getAttribute('data-xac-nhan');
            var laChinh = form.getAttribute('data-kieu') === 'chinh';
            btnDongY.className = 'btn ' + (laChinh ? 'btn-chinh' : 'btn-nguy-hiem');
            btnDongY.textContent = form.getAttribute('data-nut') || 'Đồng ý xóa';
            hop.hidden = false;
            document.body.classList.add('khoa-cuon');
            btnHuy.focus();
        };
        var dongHop = function () {
            hop.hidden = true;
            document.body.classList.remove('khoa-cuon');
            formCho = null;
            if (phanTuTruoc && phanTuTruoc.focus) { phanTuTruoc.focus(); }
        };

        $$('form[data-xac-nhan]').forEach(function (form) {
            form.addEventListener('submit', function (ev) {
                ev.preventDefault();
                moHop(form);
            });
        });
        btnDongY.addEventListener('click', function () {
            if (formCho) { var f = formCho; hop.hidden = true; document.body.classList.remove('khoa-cuon'); f.submit(); }
        });
        btnHuy.addEventListener('click', dongHop);
        hop.addEventListener('click', function (ev) { if (ev.target === hop) { dongHop(); } });
        document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && !hop.hidden) { dongHop(); } });
    }

    /* 4. Trang đăng nhập: chuyển tab Sinh viên / Quản lý */
    var tabs = $$('.tab-dt');
    if (tabs.length) {
        var oDoiTuong = $('#doiTuong');
        var nhanTen = $('#nhanTen');
        var oTen = $('#tenDangNhap');
        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                tabs.forEach(function (t) { t.classList.remove('dang-chon'); });
                tab.classList.add('dang-chon');
                oDoiTuong.value = tab.getAttribute('data-dt');
                nhanTen.textContent = tab.getAttribute('data-nhan');
                oTen.placeholder = tab.getAttribute('data-goi-y');
                oTen.focus();
            });
        });
    }

    /* 5. Hiện / ẩn mật khẩu */
    var nutHienMk = $('#hienMatKhau');
    if (nutHienMk) {
        nutHienMk.addEventListener('click', function () {
            var o = $('#matKhau');
            o.type = o.type === 'password' ? 'text' : 'password';
            o.focus();
        });
    }

    /* 6. Ô nhập mã (MSSV, mã khoa, mã lớp...) tự động viết hoa */
    $$('[data-viet-hoa]').forEach(function (o) {
        o.addEventListener('input', function () {
            var s = o.selectionStart, e = o.selectionEnd;
            o.value = o.value.toUpperCase();
            try { o.setSelectionRange(s, e); } catch (err) { /* bỏ qua */ }
        });
    });

    /* 7. Form tài khoản: chỉ hiện ô "Sinh viên liên kết" khi vai trò là Sinh viên,
          và tự điền tên đăng nhập = MSSV khi chọn sinh viên */
    var chonVaiTro = $('#f_vai_tro');
    var khoiSv = $('#khoiSinhVien');
    if (chonVaiTro && khoiSv) {
        var capNhat = function () { khoiSv.hidden = chonVaiTro.value !== 'SinhVien'; };
        chonVaiTro.addEventListener('change', capNhat);
        capNhat();
    }
    var chonSv = $('[data-dien-ten]');
    if (chonSv) {
        chonSv.addEventListener('change', function () {
            var o = document.getElementById(chonSv.getAttribute('data-dien-ten'));
            if (o && !o.value && chonSv.value) { o.value = chonSv.value; }
        });
    }

    /* 8. Form thêm sinh viên: MSSV tự sinh theo lớp sinh hoạt (giá trị dự kiến do máy chủ cấp sẵn trong data-mssv) */
    var formSv = $('form[data-mssv]');
    if (formSv) {
        var dsMssv = {};
        try { dsMssv = JSON.parse(formSv.getAttribute('data-mssv')) || {}; } catch (err) { /* bỏ qua */ }
        var chonLop = $('#f_ma_lop', formSv);
        var oMssv = $('#f_ma_sinh_vien', formSv);
        if (chonLop && oMssv) {
            var capNhatMssv = function () { oMssv.value = dsMssv[chonLop.value] || ''; };
            chonLop.addEventListener('change', capNhatMssv);
            capNhatMssv();
        }
    }
})();
