
(function () {
    'use strict';

    var LS_KEY_SBD = 'b2s_sbd';
    var LS_KEY_DIEM = 'b2s_diem_tb';

    function formatMoney(num) {
        return Math.round(num).toLocaleString('vi-VN') + '₫'; // Đã fix chuẩn ₫
    }

    function parsePrice(text) {
        if (!text) return 0;
        var num = text.replace(/[^\d]/g, '');
        return parseInt(num) || 0;
    }

    function xepHangUuDai(diemTB) {
        if (diemTB < 5) return { percent: 3, cap: 500000 };
        if (diemTB < 6) return { percent: 4, cap: 600000 };
        if (diemTB < 7) return { percent: 5, cap: 700000 };
        if (diemTB < 8) return { percent: 5.5, cap: 800000 };
        if (diemTB < 9) return { percent: 6, cap: 900000 };
        return { percent: 7, cap: 1000000 };
    }

    function tinhGiamGia(gia, thongTin) {
        return Math.round(Math.min(gia * thongTin.percent / 100, thongTin.cap));
    }

    window.tinhToanTruGiaNgayLapTuc = function() {
        var sbd = localStorage.getItem(LS_KEY_SBD) || '';
        var diemDaLuu = localStorage.getItem(LS_KEY_DIEM);
        var thongTin = null;
        
        // Nếu có điểm lưu ở LocalStorage thì quy đổi ra phần trăm
        if (diemDaLuu && !isNaN(parseFloat(diemDaLuu))) {
            thongTin = xepHangUuDai(parseFloat(diemDaLuu));
        }

        // Gán value cho input ẩn gửi đi Server
        var sbdInput = document.getElementById('b2s_sbd_input');
        var diemInput = document.getElementById('b2s_diem_input');
        if (sbdInput) sbdInput.value = sbd;
        if (diemInput) diemInput.value = diemDaLuu || '';

        var cartItems = document.querySelectorAll('.th-cart-item');
        var totalDiscount = 0;
        var isFixedHssv = false; // Cờ nhận diện Trợ giá Fix cứng

        cartItems.forEach(function (item) {
            var promoId = item.getAttribute('data-promo-id') || '';

            // Bỏ qua nếu mã này không chứa chữ "hssv"
            if (promoId.indexOf('hssv') === -1) return; 

            var priceEl = item.querySelector('.price-current');
            if (!priceEl) return;

            var gia = parsePrice(priceEl.textContent);
            if (gia <= 0) return;

            var qtyInput = item.querySelector('.input-qty');
            var qty = qtyInput ? parseInt(qtyInput.value) || 1 : 1;
            var giamGiaItem = 0;

            // TRƯỜNG HỢP 1: Bắt Trợ giá Fix cứng (Ví dụ mã: "hssv_fixed_600000")
            if (promoId.indexOf('hssv_fixed_') !== -1) {
                var fixedAmt = parseInt(promoId.replace('hssv_fixed_', '')) || 0;
                giamGiaItem = fixedAmt * qty;
                isFixedHssv = true;
            } 
            // TRƯỜNG HỢP 2: Đổi điểm HSSV bằng LocalStorage
            else if (promoId.indexOf('hssv_') !== -1 && thongTin) {
                giamGiaItem = tinhGiamGia(gia, thongTin) * qty;
            }

            totalDiscount += giamGiaItem;
            item.setAttribute('data-b2s-discount', giamGiaItem);
        });

        // Gán tổng giảm cho input ẩn để PHP lưu DB
        var discountInput = document.getElementById('b2s_discount_input');
        if (discountInput) discountInput.value = totalDiscount;

        // ====================================================================
        // XỬ LÝ GIAO DIỆN BẢNG "THÔNG TIN ĐƠN HÀNG" BÊN TAY PHẢI
        // ====================================================================
        var hssvRow = document.getElementById('b2s-hssv-discount-row');
        var hssvAmount = document.getElementById('b2s-hssv-amount');
        var totalFinal = document.getElementById('total-card-final'); 
        var promoCard = document.getElementById('th-promo-card');
        var promoUl = document.getElementById('th-promo-list-ul');

        if (hssvRow) {
            if (totalDiscount > 0) {
                // Tương tác mở khối hiển thị HSSV lên
                hssvRow.style.display = 'flex';
                if (hssvAmount) hssvAmount.textContent = '-' + formatMoney(totalDiscount);

                // TRỪ TIỀN VÀ CẬP NHẬT TỔNG CỘNG
                if (totalFinal) {
                    var baseTotal = parseFloat(totalFinal.getAttribute('data-total')) || 0;
                    var newTotal = baseTotal - totalDiscount;
                    totalFinal.textContent = formatMoney(Math.max(0, newTotal));
                }

                // IN RA TIÊU ĐỀ KHUYẾN MÃI CHO CHUẨN XÁC
                if (promoCard && promoUl) {
                    promoCard.style.display = 'block'; 
                    var b2sLi = document.getElementById('b2s-promo-item-li');
                    var b2sHtml = '';
                    
                    if (isFixedHssv) {
                        b2sHtml = '<i class="fas fa-graduation-cap text-success"></i> <div><strong>Trợ giá HSSV & Giáo viên:</strong> <span style="color:#d70018; font-weight:600;">Giảm trực tiếp ' + formatMoney(totalDiscount) + '</span></div>';
                    } else {
                        b2sHtml = '<i class="fas fa-graduation-cap text-success"></i> <div><strong>Ưu đãi Đổi Điểm HSSV:</strong> <span style="color:#d70018; font-weight:600;">SBD ' + sbd + ' được giảm đến ' + formatMoney(totalDiscount) + '</span></div>';
                    }
                    
                    if (!b2sLi) {
                        b2sLi = document.createElement('li');
                        b2sLi.id = 'b2s-promo-item-li';
                        b2sLi.className = 'mb-2';
                        b2sLi.innerHTML = b2sHtml;
                        promoUl.appendChild(b2sLi);
                    } else {
                        b2sLi.innerHTML = b2sHtml;
                    }
                }
                
            } else {
                // Nếu không có ưu đãi HSSV nào thì ẩn và reset tiền
                hssvRow.style.display = 'none';

                if (totalFinal) {
                    var baseTotal = parseFloat(totalFinal.getAttribute('data-total')) || 0;
                    totalFinal.textContent = formatMoney(baseTotal);
                }

                var b2sLiToRemove = document.getElementById('b2s-promo-item-li');
                if (b2sLiToRemove) b2sLiToRemove.remove(); 
            }
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', tinhToanTruGiaNgayLapTuc);
    } else {
        tinhToanTruGiaNgayLapTuc();
    }

    // Vẫn hỗ trợ tính năng đổi SBD realtime nếu mở 2 tab
    window.addEventListener('storage', function (e) {
        if (e.key === LS_KEY_DIEM || e.key === LS_KEY_SBD) {
            setTimeout(tinhToanTruGiaNgayLapTuc, 100);
        }
    });

})();