<footer class="footer">
    @php
        $defaultPhone = \Illuminate\Support\Facades\Cache::remember('default_telephone_v1', 3600, function () {
            return App\Model\Telephone::first();
        });
    @endphp
    @if(isset($laptop) && $laptop && \Request::route() && \Request::route()->getName() == 'laptop.laptop.detail')
    <div id="icon-fixed-right">
      <a rel="nofollow" href="{{ ($laptop->telephone && $laptop->telephone->facebook) ? $laptop->telephone->facebook : optional($defaultPhone)->facebook }}" target="_blank" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
      <a rel="nofollow" href="https://www.youtube.com/channel/UCITFELOVKungrvSflKZjl-Q" target="_blank" aria-label="Youtube"><i class="icons fab fa-youtube"></i></a>
      <a rel="nofollow" href="https://m.me/laptop143hamnghi/" target="_blank" aria-label="Messenger"><i class="icons fab fa-facebook-messenger"></i></a>
      <a rel="nofollow" href="https://zalo.me/{{ ($laptop->telephone && $laptop->telephone->zalo) ? $laptop->telephone->zalo : optional($defaultPhone)->zalo }}" target="_blank" class="zalo-icon" aria-label="Zalo"><img alt="Zalo" src="/templates/laptopre/assets/images/fillcolor.svg" width="22" height="22"></a>
    </div>
    @else
    <div id="icon-fixed-right">
      <a href="https://www.facebook.com/laptop143hamnghi/" rel="nofollow" target="_blank" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
      <a href="https://www.youtube.com/channel/UCITFELOVKungrvSflKZjl-Q" rel="nofollow" target="_blank" aria-label="Youtube"><i class="icons fab fa-youtube"></i></a>
      <a href="https://m.me/laptop143hamnghi/" rel="nofollow" target="_blank" aria-label="Messenger"><i class="icons fab fa-facebook-messenger"></i></a>
      <a href="https://zalo.me/1414521354870825817" rel="nofollow" target="_blank" class="zalo-icon" aria-label="Zalo"><img alt="Zalo" src="/templates/laptopre/assets/images/fillcolor.svg" width="22" height="22"></a>
    </div>
    @endif

    <div class="container p-0">

        {{-- KHỐI 1: HỆ THỐNG SHOWROOM THANH HƯƠNG (4 CHI NHÁNH) --}}
        <div class="thanhhuong-showrooms border-box-radius">
            <h3 class="thanhhuong-showrooms__title">{{ ui('footer.branch_title', 'Hệ thống showroom') }}</h3>

            <div class="thanhhuong-tabs">
                <div class="thanhhuong-tabs__content">
                    <div class="thanhhuong-branch active" id="branch-1">
                        <div class="thanhhuong-branch__head">
                            <span class="thanhhuong-branch__num">1</span>
                            <span class="thanhhuong-branch__name">{{ ui('footer.branch_1_name', 'Thanh Hương - Hàm Nghi') }}</span>
                            <i class="fa fa-chevron-down thanhhuong-branch__arrow"></i>
                        </div>
                        <div class="thanhhuong-branch__body">
                            <p class="thanhhuong-branch__row"><i class="fa fa-map-marker-alt"></i><span>{{ ui('footer.branch_1_address', 'Số 143 Hàm Nghi, phường Thanh Khê, Thành phố Đà Nẵng') }}</span></p>
                            <p class="thanhhuong-branch__row"><i class="fa fa-map"></i><a rel="nofollow" href="https://maps.app.goo.gl/ufhiqwYW8k3eZnNJA" onclick="return gtag_report_conversion('https://maps.app.goo.gl/ufhiqwYW8k3eZnNJA', 'AW-1005301592/VsRfCKz4n7YDENjert8D');" target="_blank" class="thanhhuong-branch__link">{{ ui('footer.view_map', 'Xem bản đồ đường đi') }}</a></p>
                            <p class="thanhhuong-branch__row">
                                <i class="fa fa-phone"></i>
                                <strong>Tel: 
                                    <a class="text-danger" href="tel:0949121368" onclick="return gtag_report_conversion('tel:0949121368', 'AW-1005301592/pZevCL_G7oAaENjert8D');">
                                        0949 121 368
                                    </a>
                                </strong>
                            </p>
                                               
                            <p class="thanhhuong-branch__row"><i class="fa fa-envelope"></i><a href="mailto:sale@laptopre.vn" class="text-danger">sale@laptopre.vn</a></p>
                            <div class="thanhhuong-branch__schedule">
                                <i class="fa fa-clock"></i>
                                <span><strong>{{ ui('footer.mon_sat', 'T2 - T7:') }}</strong> 8:00 - 20:00<br> <strong>{{ ui('footer.sunday', 'CN:') }}</strong> 8:00 - 17:30 ({{ ui('footer.lunch_break', 'nghỉ trưa 12:00 - 13:30') }})</span>
                            </div>
                            <div class="thanhhuong-branch__amenities">
                                <span class="amenity-item"><i class="fa fa-parking"></i> {{ ui('footer.parking', 'Chỗ đỗ xe') }}</span>
                                <span class="amenity-item"><i class="fa fa-wifi"></i> {{ ui('footer.free_wifi', 'Wifi miễn phí') }}</span>
                                <span class="amenity-item"><i class="fa fa-coffee"></i> {{ ui('footer.free_drinks', 'Nước uống miễn phí') }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="thanhhuong-branch" id="branch-2">
                        <div class="thanhhuong-branch__head">
                            <span class="thanhhuong-branch__num">2</span>
                            <span class="thanhhuong-branch__name">{{ ui('footer.branch_2_name', 'Thanh Hương - Thái Thị Bôi') }}</span>
                            <i class="fa fa-chevron-down thanhhuong-branch__arrow"></i>
                        </div>
                        <div class="thanhhuong-branch__body">
                            <p class="thanhhuong-branch__row"><i class="fa fa-map-marker-alt"></i><span>{{ ui('footer.branch_2_address', 'Số 24 Thái Thị Bôi, phường Thanh Khê, Thành phố Đà Nẵng') }}</span></p>
                            <p class="thanhhuong-branch__row"><i class="fa fa-map"></i><a rel="nofollow" target="_blank" href="https://maps.app.goo.gl/ufhiqwYW8k3eZnNJA" onclick="return gtag_report_conversion('https://maps.app.goo.gl/ufhiqwYW8k3eZnNJA', 'AW-1005301592/VsRfCKz4n7YDENjert8D');" class="thanhhuong-branch__link">{{ ui('footer.view_map', 'Xem bản đồ đường đi') }}</a></p>
                            <p class="thanhhuong-branch__row"><i class="fa fa-phone"></i><strong>Tel: <a class="text-danger" href="tel:0968886363" onclick="return gtag_report_conversion('tel:0968886363', 'AW-1005301592/zDNMCOaW6YAaENjert8D');">096 888 63 63</a></strong></p>
                            <p class="thanhhuong-branch__row"><i class="fa fa-envelope"></i><a href="mailto:sale@laptopre.vn" class="text-danger">sale@laptopre.vn</a></p>
                            <div class="thanhhuong-branch__schedule">
                                <i class="fa fa-clock"></i>
                                <span><strong>{{ ui('footer.mon_sat', 'T2 - T7:') }}</strong> 8:00 - 20:00<br> <strong>{{ ui('footer.sunday', 'CN:') }}</strong> 8:00 - 17:30 ({{ ui('footer.lunch_break', 'nghỉ trưa 12:00 - 13:30') }})</span>
                            </div>
                            <div class="thanhhuong-branch__amenities">
                                <span class="amenity-item"><i class="fa fa-parking"></i> {{ ui('footer.parking', 'Chỗ đỗ xe') }}</span>
                                <span class="amenity-item"><i class="fa fa-wifi"></i> {{ ui('footer.free_wifi', 'Wifi miễn phí') }}</span>
                                <span class="amenity-item"><i class="fa fa-coffee"></i> {{ ui('footer.free_drinks', 'Nước uống miễn phí') }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="thanhhuong-branch" id="branch-3">
                        <div class="thanhhuong-branch__head">
                            <span class="thanhhuong-branch__num">3</span>
                            <span class="thanhhuong-branch__name">{{ ui('footer.branch_3_name', 'Thanh Hương - Hà Nội') }}</span>
                            <i class="fa fa-chevron-down thanhhuong-branch__arrow"></i>
                        </div>
                        <div class="thanhhuong-branch__body">
                            <p class="thanhhuong-branch__row"><i class="fa fa-map-marker-alt"></i><span>{{ ui('footer.branch_3_address', 'Số 22 ngõ 178 Thái Hà, phường Đống Đa, Thành phố Hà Nội') }}</span></p>
                            <p class="thanhhuong-branch__row"><i class="fa fa-map"></i><a rel="nofollow" target="_blank" href="https://maps.app.goo.gl/ufhiqwYW8k3eZnNJA" onclick="return gtag_report_conversion('https://maps.app.goo.gl/ufhiqwYW8k3eZnNJA', 'AW-1005301592/VsRfCKz4n7YDENjert8D');" class="thanhhuong-branch__link">{{ ui('footer.view_map', 'Xem bản đồ đường đi') }}</a></p>
                            <p class="thanhhuong-branch__row">
                                <i class="fa fa-phone"></i>
                                <strong>Tel: 
                                    <a class="text-danger" href="tel:0969936777" onclick="return gtag_report_conversion('tel:0969936777', 'AW-1005301592/3NvHCLzG7oAaENjert8D');">
                                        096 993 6777
                                    </a>
                                </strong>
                            </p>
                            <p class="thanhhuong-branch__row"><i class="fa fa-envelope"></i><a href="mailto:sale@laptopre.vn" class="text-danger">sale@laptopre.vn</a></p>
                            <div class="thanhhuong-branch__schedule">
                                <i class="fa fa-clock"></i>
                                <span><strong>{{ ui('footer.mon_sat', 'T2 - T7:') }}</strong> 8:00 - 20:00<br> <strong>{{ ui('footer.sunday', 'CN:') }}</strong> 8:00 - 17:30 ({{ ui('footer.lunch_break', 'nghỉ trưa 12:00 - 13:30') }})</span>
                            </div>
                            <div class="thanhhuong-branch__amenities">
                                <span class="amenity-item"><i class="fa fa-parking"></i> {{ ui('footer.parking', 'Chỗ đỗ xe') }}</span>
                                <span class="amenity-item"><i class="fa fa-wifi"></i> {{ ui('footer.free_wifi', 'Wifi miễn phí') }}</span>
                                <span class="amenity-item"><i class="fa fa-coffee"></i> {{ ui('footer.free_drinks', 'Nước uống miễn phí') }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="thanhhuong-branch" id="branch-4">
                        <div class="thanhhuong-branch__head">
                            <span class="thanhhuong-branch__num">4</span>
                            <span class="thanhhuong-branch__name">{{ ui('footer.branch_4_name', 'Thanh Hương - TP.HCM') }}</span>
                            <i class="fa fa-chevron-down thanhhuong-branch__arrow"></i>
                        </div>
                        <div class="thanhhuong-branch__body">
                            <p class="thanhhuong-branch__row"><i class="fa fa-map-marker-alt"></i><span>{{ ui('footer.branch_4_address', 'Số 51, đường A4, phường Bảy Hiền, TP.HCM') }}</span></p>
                            <p class="thanhhuong-branch__row"><i class="fa fa-map"></i><a rel="nofollow" href="https://maps.app.goo.gl/ufhiqwYW8k3eZnNJA" target="_blank" onclick="return gtag_report_conversion('https://maps.app.goo.gl/ufhiqwYW8k3eZnNJA', 'AW-1005301592/VsRfCKz4n7YDENjert8D');" class="thanhhuong-branch__link">{{ ui('footer.view_map', 'Xem bản đồ đường đi') }}</a></p>
                            <p class="thanhhuong-branch__row"><i class="fa fa-phone"></i><strong>Tel: <a class="text-danger" href="tel:0345674889">0345 674 889</a></strong></p>
                            <p class="thanhhuong-branch__row"><i class="fa fa-envelope"></i><a href="mailto:sale@laptopre.vn" class="text-danger">sale@laptopre.vn</a></p>
                            <div class="thanhhuong-branch__schedule">
                                <i class="fa fa-clock"></i>
                                <span><strong>{{ ui('footer.mon_sat', 'T2 - T7:') }}</strong> 8:00 - 20:00 <br><strong>{{ ui('footer.sunday', 'CN:') }}</strong> 8:00 - 17:30 ({{ ui('footer.lunch_break', 'nghỉ trưa 12:00 - 13:30') }})</span>
                            </div>
                            <div class="thanhhuong-branch__amenities">
                                <span class="amenity-item"><i class="fa fa-parking"></i> {{ ui('footer.parking', 'Chỗ đỗ xe') }}</span>
                                <span class="amenity-item"><i class="fa fa-wifi"></i> {{ ui('footer.free_wifi', 'Wifi miễn phí') }}</span>
                                <span class="amenity-item"><i class="fa fa-coffee"></i> {{ ui('footer.free_drinks', 'Nước uống miễn phí') }}</span>
                            </div>
                        </div>
                    </div>         
                </div>
            </div>
        </div>

        <div class="footer-wrapper border-box-radius p-0-sm">
            <div class="footer-content">

                <div class="footer-col footer-col--brand">
                    <img src="/templates/laptopre/assets/images/logo-thanh-huong-xanh-new.webp" alt="Logo Thanh Hương" class="footer-logo" width="180" height="39" loading="lazy" decoding="async">
                    <div class="footer-contact">
                        <h4>{{ ui('footer.hotline_title', 'Tổng đài') }}</h4>
                        <p>{{ ui('footer.sales_hotline', 'Mua hàng') }}: <strong>096 888 63 63</strong></p>
                        <p>{{ ui('footer.complaints_hotline', 'Khiếu nại') }}: <strong>096 888 63 63</strong></p>
                    </div>
                    <div class="footer-payment">
                        <h4>{{ ui('footer.payment_methods', 'Phương thức thanh toán') }}</h4>
                        <div class="payment-list">
                            <img src="/templates/laptopre/assets/images/logo.webp" alt="VNPay" width="90" height="30" loading="lazy" decoding="async">
                        </div>
                    </div>
                    <h4 class="mt-3">{{ ui('footer.connect_title', 'Kết nối với chúng tôi') }}</h4>
                    <div class="social">
                        <a target="_blank" rel="nofollow" href="https://web.facebook.com/laptop143hamnghi"><img src="/templates/laptopre/assets/images/facebook.webp" alt="Facebook" class="social-logo" width="32" height="32" loading="lazy" decoding="async"></a>
                        <a target="_blank" rel="nofollow" href="https://www.youtube.com/@thanhhuongtechnology"><img src="/templates/laptopre/assets/images/youtube.webp" alt="Youtube" class="social-logo" width="32" height="32" loading="lazy" decoding="async"></a>
                        <a target="_blank" rel="nofollow" href="https://www.tiktok.com/@laptopre.vn_laptopzin.vn"><img src="/templates/laptopre/assets/images/tiktok.webp" alt="Tiktok" class="social-logo" width="32" height="32" loading="lazy" decoding="async"></a>
                        <a target="_blank" rel="nofollow" href="https://zalo.me/1414521354870825817"><img src="/templates/laptopre/assets/images/zalo.webp" alt="Zalo" class="social-logo" width="32" height="32" loading="lazy" decoding="async"></a>
                    </div>
                </div>
                <div class="footer-col">
                    <h4>{{ ui('footer.about_title', 'Giới thiệu Thanh Hương Technology') }}</h4>
                    <ul class="footer-list">
                        <li><a href="{{ locale_url('/cau-hoi-thuong-gap/14-loi-ich-mua-laptop-tai-thanh-huong') }}">{{ ui('footer.about_us_benefits', 'Về chúng tôi (14 lợi ích vượt trội)') }}</a></li>
                        <li><a href="{{ locale_url('/cau-hoi-thuong-gap/chi-nhanh-cac-cua-hang-thanh-huong') }}">{{ ui('footer.contact_branches', 'Thông tin liên hệ & Chi nhánh') }}</a></li>
                        <li><a href="{{ locale_url('/tin-tuc/tuyen-dung.html') }}">{{ ui('footer.careers', 'Thông tin tuyển dụng') }}</a></li>
                        <li><a href="{{ locale_url('/tin-tuc') }}">{{ ui('footer.tech_news', 'Tin tức công nghệ') }}</a></li>
                    </ul>
                    <div class="footer-promo-block">
                        <h4 class="mt-3">{{ ui('footer.promo_title', 'Thông tin khuyến mại') }}</h4>
                        <ul class="footer-list">
                            <li><a href="{{ locale_url('/khuyen-mai#fs-xmas-deals') }}">{{ ui('footer.xmas_sale', 'Sale Giáng Sinh - Giảm đến 1 triệu') }}</a></li>
                            <li><a href="{{ locale_url('/cau-hoi-thuong-gap/chuong-trinh-chao-he-sale-ruc-ro-ap-dung-cho-toan-bo-nganh-hang-tai-laptoprevn') }}">{{ ui('footer.summer_sale', 'Chương trình Chào Hè - Sale Rực Rỡ') }}</a></li>
                            <li><a href="{{ locale_url('/cau-hoi-thuong-gap/dac-quyen-tro-gia-danh-rieng-cho-hoc-sinh-sinh-vien-nganh-giao-duc') }}">{{ ui('footer.student_privilege', 'Đặc quyền trợ giá HS-SV & Giáo dục') }}</a></li>
                            <li><a href="{{ locale_url('/cau-hoi-thuong-gap/chinh-sach-dac-quyen-cho-thanh-vien-vip-uu-dai-len-toi-1-300-000-vnd-va-tich-diem-thanh-vien-thanh-huong-technology') }}">{{ ui('footer.vip_member', 'Chính sách Thành viên VIP & Tích điểm') }}</a></li>
                        </ul>
                    </div>
                    
                </div>

                <div class="footer-col">
                    <h4>{{ ui('footer.support_title', 'Hỗ trợ khách hàng') }}</h4>
                    <ul class="footer-list">
                        <li><a href="{{ locale_url('/lich-su-mua-hang') }}">{{ ui('footer.order_lookup', 'Tra cứu đơn hàng') }}</a></li>
                        <li><a href="{{ locale_url('/cau-hoi-thuong-gap/phan-biet-laptop-moi-chinh-hang-moi-nhap-khau-va-laptop-cu') }}">{{ ui('footer.buying_guide', 'Hướng dẫn chọn & Phân biệt laptop') }}</a></li>
                        <li><a href="{{ locale_url('/cau-hoi-thuong-gap/chinh-sach-thanh-toan') }}">{{ ui('footer.payment_policy', 'Hướng dẫn thanh toán') }}</a></li>
                        <li><a href="{{ locale_url('/cau-hoi-thuong-gap/tra-gop-100-gia-tri-san-pham-qua-to-chuc-tin-dung-hd-saison-fe-mcredit') }}">{{ ui('footer.installment_guide', 'Hướng dẫn mua trả góp 100%') }}</a></li>
                        <li><a href="{{ locale_url('/cau-hoi-thuong-gap/dich-vu-ve-sinh-va-cai-dat') }}">{{ ui('footer.free_maintenance', 'Bảo dưỡng, vệ sinh & cài đặt miễn phí') }}</a></li>
                        <li><a href="{{ locale_url('/cau-hoi-thuong-gap/dich-vu-sua-chua-laptop-uy-tin-tai-wincarevn-thanh-huong-technology') }}">{{ ui('footer.repair_service', 'Dịch vụ sửa chữa laptop uy tín') }}</a></li>
                        <li><a href="{{ locale_url('/cau-hoi-thuong-gap/dich-vu-nang-cap-doi-may') }}">{{ ui('footer.upgrade_tradein', 'Dịch vụ nâng cấp & đổi máy') }}</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h4>{{ ui('footer.policy_title', 'Chính sách chung') }}</h4>
                    <ul class="footer-list">
                        <li><a href="{{ locale_url('/cau-hoi-thuong-gap') }}">{{ ui('header.faq_policy', 'Chính sách & FAQ') }}</a></li>
                        <li><a href="{{ locale_url('/cau-hoi-thuong-gap/dieu-kien-giao-dich-chung') }}">{{ ui('footer.general_terms', 'Điều kiện giao dịch chung') }}</a></li>
                        <li><a href="{{ locale_url('/cau-hoi-thuong-gap/chinh-sach-doi-tra-bao-hanh-ap-dung-laptop-moi-100-chinh-hang') }}">{{ ui('footer.warranty_new', 'Bảo hành & Đổi trả (Sản phẩm mới)') }}</a></li>
                        <li><a href="{{ locale_url('/cau-hoi-thuong-gap/Cac-goi-bao-hanh-va-chinh-sach-bao-hanh-laptop-cu') }}">{{ ui('footer.warranty_used', 'Bảo hành & Đổi trả (Laptop cũ)') }}</a></li>
                        <li><a href="{{ locale_url('/ban-hang-doanh-nghiep') }}">{{ ui('footer.b2b_policy', 'Chính sách cho Doanh nghiệp (B2B)') }}</a></li>
                        <li><a href="{{ locale_url('/cau-hoi-thuong-gap/chinh-sach-bao-mat-quen-rieng-tu') }}">{{ ui('footer.privacy_policy', 'Bảo mật thông tin khách hàng') }}</a></li>
                        <li><a href="{{ locale_url('/cau-hoi-thuong-gap/free-ship-cod-nhan-hang-thanh-toan') }}">{{ ui('footer.shipping_policy', 'Chính sách giao hàng & Vận chuyển') }}</a></li>
                        <li><a href="{{ locale_url('/cau-hoi-thuong-gap/thu-cu-doi-moi-toi-ngay-laptoprevn-thu-mua-laptop') }}">{{ ui('footer.trade_in_policy', 'Chính sách Thu cũ đổi mới') }}</a></li>
                    </ul>
                </div>
                <button type="button" class="btn-footer-toggle" id="btnFooterToggle">
                    <span>{{ ui('common.view_more', 'Xem thêm') }}</span> <i class="fas fa-chevron-down"></i>
                </button>
            </div>

            <div class="footer-divider"></div>

            <div class="footer-bottom">
                <div class="copyright">
                    © Thanh Hương Technology Co., Ltd <br>
                    {{ ui('footer.business_license', 'GPĐKKD số 0401944862 Cấp ngày 20/12/2018 do sở KH & ĐT TP.Đà Nẵng.') }}<br>
                    {{ ui('footer.hq_address', 'Địa chỉ: 28 Lê Trọng Tấn, Phường Cẩm Lệ, Thành phố Đà Nẵng.') }} {{ ui('footer.phone_label', 'Điện thoại:') }} <a href="tel:0931978999" onclick="return gtag_report_conversion('tel:0931978999', 'AW-1005301592/EtHhCLnG7oAaENjert8D');">0931 978 999</a><br>
                    Email: <a href="mailto:thanhhuong@laptopre.vn">thanhhuong@laptopre.vn</a>
                </div>
                <div class="footer-badges">
                    <a rel="nofollow" href="http://online.gov.vn/Home/WebDetails/27388?AspxAutoDetectCookieSupport=1"><img src="/templates/laptopre/assets/images/bo-cong-thuong.webp" alt="{{ ui('footer.moit_verified', 'Bộ Công Thương') }}" width="130" height="20" loading="lazy" decoding="async"></a>
                    <a rel="nofollow" href="https://www.dmca.com/compliance/laptopre.vn"><img src="/templates/laptopre/assets/images/dmca.webp" alt="DMCA" width="100" height="29" loading="lazy" decoding="async"></a>
                </div>
            </div>
        </div>
    </div>
</footer>

<script>
    function gtag_report_conversion(url, sendToId) {
        if (typeof window.__thLoadTrackingNow === 'function') {
            window.__thLoadTrackingNow();
        }
        var callback = function () {
            if (typeof(url) != 'undefined') {
                // window.open(url, '_blank');
            }
        };
        if (typeof gtag === 'function') {
            gtag('event', 'conversion', {
                'send_to': sendToId,
                'event_callback': callback
            });
        }
        return true;
    }
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnToggle = document.getElementById('btnFooterToggle');
    if (btnToggle) {
        btnToggle.addEventListener('click', function() {
            const colsToToggle = document.querySelectorAll('.footer-content .footer-col:nth-child(3), .footer-content .footer-col:nth-child(4), .footer-content .footer-promo-block');
            const textSpan = this.querySelector('span');
            
            this.classList.toggle('is-expanded');
            
            if (this.classList.contains('is-expanded')) {
                colsToToggle.forEach(col => col.classList.add('show-on-mobile'));
                textSpan.textContent = @json(ui('footer.collapse', 'Rút gọn'));
            } else {
                colsToToggle.forEach(col => col.classList.remove('show-on-mobile'));
                textSpan.textContent = @json(ui('common.view_more', 'Xem thêm'));
                
                const footerContent = document.querySelector('.footer-content');
                if (footerContent) {
                    window.scrollTo({ top: footerContent.offsetTop, behavior: 'smooth' });
                }
            }
        });
    }

    if (window.innerWidth < 768) {
        const heads = document.querySelectorAll('.thanhhuong-branch__head');
        heads.forEach(function(head) {
            head.addEventListener('click', function() {
                const branch = this.closest('.thanhhuong-branch');
                const isOpen = branch.classList.contains('open');
                document.querySelectorAll('.thanhhuong-branch').forEach(b => b.classList.remove('open'));
                if (!isOpen) branch.classList.add('open');
            });
        });

        const tabs = document.querySelectorAll('.thanhhuong-tab-item button');
        const branches = document.querySelectorAll('.thanhhuong-branch');
        tabs.forEach(function(btn) {
            btn.addEventListener('click', function() {
                const target = this.getAttribute('data-tab');
                tabs.forEach(b => b.parentElement.classList.remove('active'));
                branches.forEach(b => b.classList.remove('active'));
                this.parentElement.classList.add('active');
                const el = document.getElementById(target);
                if (el) el.classList.add('active');
            });
        });
    } else {
        document.querySelectorAll('.thanhhuong-branch').forEach(b => b.classList.add('active'));
    }
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date().toISOString().split('T')[0];
    let trackingData = {};
    try {
        trackingData = JSON.parse(localStorage.getItem('my_site_tracking_v2')) || {};
    } catch (e) {
        trackingData = {};
    }
    if (trackingData.date !== today) {
        trackingData = { date: today, visited: false, clicked_any: false, chat_clicked: false, fb_clicked: false };
    }
    function sendTrackingAjax(type) {
        let isFirstClick = false;
        if (type !== 'visit' && !trackingData.clicked_any) { isFirstClick = true; trackingData.clicked_any = true; }
        $.ajax({
            url: '/tracking', type: 'POST',
            data: { type: type, is_first_click: isFirstClick ? 1 : 0, _token: $('meta[name="csrf-token"]').attr('content') },
            success: function(res) {},
            error: function(err) {}
        });
        try {
            localStorage.setItem('my_site_tracking_v2', JSON.stringify(trackingData));
        } catch (e) {}
    }
    if (!trackingData.visited) { trackingData.visited = true; sendTrackingAjax('visit'); }
    document.addEventListener('click', function (e) {
        try {
            let type = null;
            let link = e.target.closest('a');
            if (link) {
                let href = link.getAttribute('href') || '';
                if (href.includes('zalo.me') || href.includes('m.me') || href.includes('facebook.com') || href.includes('messenger')) {
                    if (!trackingData.fb_clicked) { type = 'fb_clicks'; trackingData.fb_clicked = true; }
                }
            }
            let chatBtn = e.target.closest('.chat-button');
            let chatInput = e.target.closest('.message-input--input');
            if (chatBtn || chatInput) {
                if (!trackingData.chat_clicked) { type = 'chat_clicks'; trackingData.chat_clicked = true; }
            }
            if (type) { sendTrackingAjax(type); }
        } catch (error) { console.error("Lỗi script Tracking:", error); }
    }, true);
});
</script>

<script>
/* Master Recommendation Behavior Collector v3 (Multi-topic counts: Brand, Price, Need, Sale, PC/Monitor/Charger) */
(function () {
    var STORAGE_KEY = 'th_rec_profile_v3';
    var MAX_AGE_MS = 7 * 24 * 3600 * 1000; // 7 ngày

    function emptyProfile() {
        return {
            ts: Date.now(),
            last_url: '',
            last_hit_ts: 0,
            brand_counts: {},
            need_counts: {},
            price_counts: {},
            other_cats: {},
            prices: [],
            price_slug: '',
            sale_views: 0,
            pc_price: 0,
            mon_price: 0,
            acc_kw: '',
            cpu_tier: '',
            ram_gb: 0,
            ssd_gb: 0,
            viewed_ids: []
        };
    }

    function loadProfile() {
        try {
            var raw = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
            if (!raw || typeof raw !== 'object' || (Date.now() - (raw.ts || 0)) > MAX_AGE_MS) {
                return emptyProfile();
            }
            var base = emptyProfile();
            Object.keys(base).forEach(function (k) {
                if (raw[k] !== undefined && raw[k] !== null) base[k] = raw[k];
            });
            if (raw.has_dgpu === 0 || raw.has_dgpu === 1) base.has_dgpu = raw.has_dgpu;
            return base;
        } catch (e) {
            return emptyProfile();
        }
    }

    function saveProfile(p) {
        p.ts = Date.now();
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(p)); } catch (e) {}
    }

    function incCount(map, key, step) {
        if (!key) return;
        var k = String(key).toLowerCase().trim();
        if (!k) return;
        map[k] = Math.min(30, (parseInt(map[k], 10) || 0) + (step || 1));
    }

    function inferPriceBucket(price) {
        var p = Number(price) || 0;
        if (p <= 3000000) return '';
        if (p < 10000000) return 'duoi-10-trieu';
        if (p < 15000000) return 'tu-10-15-trieu';
        if (p <= 20500000) return 'tu-15-20-trieu';
        if (p <= 25500000) return 'tu-20-25-trieu';
        if (p <= 30500000) return 'tu-25-30-trieu';
        return 'tren-30-trieu';
    }

    function detectAccKeyword(str) {
        var s = String(str || '').toLowerCase();
        if (!s) return '';
        if (/(sạc|xạc|\bsac\b|\bxac\b|adapter|củ sạc)/i.test(s)) return 'sac';
        if (/(chuột|\bchuot\b|mouse)/i.test(s)) return 'chuot';
        if (/(bàn phím|ban-phim|keyboard)/i.test(s)) return 'ban-phim';
        if (/(tai nghe|tai-nghe|headset)/i.test(s)) return 'tai-nghe';
        if (/(balo|túi|tui-chong-soc)/i.test(s)) return 'balo';
        if (/(\bram\b|ddr4|ddr5)/i.test(s)) return 'ram';
        if (/(\bssd\b|nvme|o-cung)/i.test(s)) return 'ssd';
        if (/(máy in|may-in)/i.test(s)) return 'may-in';
        return '';
    }

    function encodeCountMap(map, maxEntries) {
        var keys = Object.keys(map || {})
            .filter(function (k) { return (parseInt(map[k], 10) || 0) > 0; })
            .sort(function (a, b) { return (map[b] || 0) - (map[a] || 0); })
            .slice(0, maxEntries || 4);
        return keys.map(function (k) { return k + ':' + parseInt(map[k], 10); }).join(',');
    }

    function topKeys(map, maxEntries) {
        return Object.keys(map || {})
            .filter(function (k) { return (parseInt(map[k], 10) || 0) > 0; })
            .sort(function (a, b) { return (map[b] || 0) - (map[a] || 0); })
            .slice(0, maxEntries || 3);
    }

    function collectFromCurrentPage() {
        var p = loadProfile();
        var fullUrl = (window.location.pathname || '/') + (window.location.search || '');
        if (p.last_url === fullUrl && (Date.now() - (p.last_hit_ts || 0)) < 12000) {
            return; // Chặn đếm lặp khi F5 nhanh cùng 1 URL
        }

        var changed = false;
        var path = (window.location.pathname || '/').toLowerCase().replace(/^\/en(\/|$)/, '/');
        var qs = new URLSearchParams(window.location.search || '');

        // 1. Tín hiệu trực tiếp từ trang Chi tiết sản phẩm (window.TH_PAGE_REC_SIGNAL)
        if (window.TH_PAGE_REC_SIGNAL && typeof window.TH_PAGE_REC_SIGNAL === 'object') {
            var sig = window.TH_PAGE_REC_SIGNAL;
            var sType = String(sig.type || 'laptop').toLowerCase();
            if (sig.id) {
                p.viewed_ids = [sig.id].concat(p.viewed_ids.filter(function (x) { return x !== sig.id; })).slice(0, 16);
                changed = true;
            }
            if (sig.is_sale) {
                p.sale_views = Math.min(30, (p.sale_views || 0) + 1);
                changed = true;
            }
            if (sType === 'laptop') {
                if (sig.brand) { incCount(p.brand_counts, sig.brand, 1); changed = true; }
                if (sig.price && sig.price > 3000000) {
                    p.prices = [sig.price].concat(p.prices).slice(0, 5);
                    var bSlug = inferPriceBucket(sig.price);
                    if (bSlug) {
                        incCount(p.price_counts, bSlug, 1);
                        p.price_slug = bSlug;
                    }
                    changed = true;
                }
                if (Array.isArray(sig.needs) && sig.needs.length) {
                    sig.needs.forEach(function (n) { incCount(p.need_counts, n, 1); });
                    changed = true;
                }
                if (sig.cpu_tier) { p.cpu_tier = sig.cpu_tier; changed = true; }
                if (sig.ram_gb) { p.ram_gb = sig.ram_gb; changed = true; }
                if (sig.ssd_gb) { p.ssd_gb = sig.ssd_gb; changed = true; }
                if (sig.has_dgpu === 0 || sig.has_dgpu === 1) { p.has_dgpu = sig.has_dgpu; changed = true; }
            } else if (sType === 'may-ban') {
                incCount(p.other_cats, 'pc', 1);
                if (sig.price > 2000000) p.pc_price = sig.price;
                if (sig.cpu_tier) p.cpu_tier = sig.cpu_tier;
                if (sig.ram_gb) p.ram_gb = sig.ram_gb;
                changed = true;
            } else if (sType === 'man-hinh-may-tinh') {
                incCount(p.other_cats, 'monitor', 1);
                if (sig.price > 1000000) p.mon_price = sig.price;
                changed = true;
            } else if (['phu-kien', 'linh-kien-laptop', 'linh-kien-pc', 'thiet-bi-van-phong'].indexOf(sType) !== -1) {
                incCount(p.other_cats, 'acc', 1);
                var kw = detectAccKeyword((sig.title || '') + ' ' + path);
                if (kw) p.acc_kw = kw;
                changed = true;
            }
        }

        // 2. Tín hiệu từ các trang Sale / Khuyến mãi
        if (path === '/khuyen-mai' || path === '/back-to-school' || path.indexOf('/sale-') === 0 || qs.get('flash-sale') === '1' || qs.get('sap-xep-theo') === 'giam-gia') {
            p.sale_views = Math.min(30, (p.sale_views || 0) + 1);
            changed = true;
        }

        // 3. Tín hiệu từ URL Danh mục Hãng / Nhu cầu / Khoảng giá / Ngành hàng khác
        var knownBrands = ['dell', 'asus', 'lenovo', 'hp', 'acer', 'msi', 'gigabyte', 'macbook', 'microsoft-surface', 'lg-gram'];
        var mBrand = path.match(/^\/laptop-([a-z0-9\-]+?)(?:-cu)?$/);
        if (mBrand && knownBrands.indexOf(mBrand[1]) !== -1) {
            incCount(p.brand_counts, mBrand[1], 1);
            changed = true;
        }
        if (qs.get('hang-san-xuat')) {
            incCount(p.brand_counts, qs.get('hang-san-xuat'), 1);
            changed = true;
        }

        if (path === '/laptop-business' || path.indexOf('doanh-nghiep') !== -1) {
            incCount(p.need_counts, 'business', 1); changed = true;
        } else if (path === '/laptop-gaming') {
            incCount(p.need_counts, 'gaming', 1); changed = true;
        } else if (path === '/laptop-workstation') {
            incCount(p.need_counts, 'creator', 1); changed = true;
        } else if (path.indexOf('/may-ban') === 0) {
            incCount(p.other_cats, 'pc', 1); changed = true;
        } else if (path.indexOf('/man-hinh-may-tinh') === 0) {
            incCount(p.other_cats, 'monitor', 1); changed = true;
        } else if (path.indexOf('/phu-kien') === 0 || path.indexOf('/linh-kien-laptop') === 0 || path.indexOf('/linh-kien-pc') === 0 || path.indexOf('/thiet-bi-van-phong') === 0) {
            incCount(p.other_cats, 'acc', 1);
            var uKw = detectAccKeyword(decodeURIComponent(fullUrl));
            if (uKw) p.acc_kw = uKw;
            changed = true;
        }

        // Tín hiệu từ ô tìm kiếm (/tim-kiem?title=sac+dell...)
        if (path === '/tim-kiem' && (qs.get('title') || qs.get('name'))) {
            var searchText = (qs.get('title') || qs.get('name') || '').toLowerCase();
            var sKw = detectAccKeyword(searchText);
            if (sKw) {
                incCount(p.other_cats, 'acc', 1);
                p.acc_kw = sKw;
                changed = true;
            }
            knownBrands.forEach(function (kb) {
                if (searchText.indexOf(kb.replace('-', ' ')) !== -1 || searchText.indexOf(kb) !== -1) {
                    incCount(p.brand_counts, kb, 1);
                    changed = true;
                }
            });
        }

        if (qs.get('nhu-cau')) {
            incCount(p.need_counts, qs.get('nhu-cau'), 1);
            changed = true;
        }
        if (qs.get('muc-gia')) {
            var mg = qs.get('muc-gia').toLowerCase().trim();
            incCount(p.price_counts, mg, 1);
            p.price_slug = mg;
            changed = true;
        }

        if (changed) {
            p.last_url = fullUrl;
            p.last_hit_ts = Date.now();
            saveProfile(p);
        }
    }

    window.THRecProfile = {
        getQuery: function () {
            var p = loadProfile();
            var brands = topKeys(p.brand_counts, 4);
            var needs = topKeys(p.need_counts, 3);
            var priceTop = topKeys(p.price_counts, 3);
            var otherTop = topKeys(p.other_cats, 3);
            var targetPrice = 0;
            if (p.prices.length) {
                var sum = p.prices.reduce(function (acc, v) { return acc + v; }, 0);
                targetPrice = Math.round(sum / p.prices.length);
            }
            var hasSignal = brands.length > 0 || needs.length > 0 || priceTop.length > 0 || !!p.price_slug || targetPrice > 0 || (p.sale_views || 0) > 0 || otherTop.length > 0 || !!p.cpu_tier || !!p.ram_gb || p.viewed_ids.length > 0;
            if (!hasSignal) return null;
            var out = {
                brands: brands.join(','),
                brand_counts: encodeCountMap(p.brand_counts, 4),
                needs: needs.join(','),
                need_counts: encodeCountMap(p.need_counts, 3),
                price_slug: priceTop[0] || p.price_slug || '',
                price_counts: encodeCountMap(p.price_counts, 3),
                target_price: targetPrice || 0,
                sale_views: p.sale_views || 0,
                other_cats: encodeCountMap(p.other_cats, 3),
                pc_price: p.pc_price || 0,
                mon_price: p.mon_price || 0,
                acc_kw: p.acc_kw || '',
                cpu_tier: p.cpu_tier || '',
                ram_gb: p.ram_gb || 0,
                ssd_gb: p.ssd_gb || 0,
                limit: 18,
                viewed_ids: p.viewed_ids.slice(0, 16).join(',')
            };
            if (p.has_dgpu === 0 || p.has_dgpu === 1) {
                out.has_dgpu = p.has_dgpu;
            }
            return out;
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', collectFromCurrentPage);
    } else {
        collectFromCurrentPage();
    }
})();
</script>

<script>
    window.thAuthI18n = {
        locale: @json(current_locale()),
        invalidPhone: @json(ui('header.auth_invalid_phone', 'Vui lòng nhập đúng số điện thoại')),
        invalidOtp: @json(ui('header.auth_invalid_otp', 'Vui lòng nhập đủ 6 số OTP')),
        sending: @json(ui('header.auth_sending', 'Đang gửi...')),
        verifying: @json(ui('header.auth_verifying', 'Đang xác thực...')),
        signingIn: @json(ui('common.processing', 'Đang xử lý...')),
        success: @json(ui('common.success', 'Thành công')),
        errorGeneric: @json(ui('common.error_try_again', 'Có lỗi xảy ra, vui lòng thử lại sau!')),
        tooMany: @json(current_locale() === 'en' ? 'Too many requests. Please wait a moment and try again.' : 'Bạn thao tác quá nhanh, vui lòng thử lại sau ít phút.'),
        missingPw: @json(current_locale() === 'en' ? 'Please enter your phone number and password.' : 'Vui lòng nhập số điện thoại và mật khẩu.'),
        resendLabel: @json(ui('account.resend_otp', 'Gửi lại mã OTP')),
        resendWaitTpl: @json(ui('account.resend_otp_wait', 'Gửi lại sau :s giây')),
        linkTitle: @json(ui('header.auth_link_title', 'Hoàn tất liên kết tài khoản')),
        linkDesc: @json(ui('header.auth_link_desc', 'Vui lòng xác thực Số điện thoại để hoàn tất liên kết tài khoản Google của bạn.'))
    };

    let currentAuthPhone = '';
    let authOtpTimer = null;

    function showAuthModalAlert(msg, type) {
        var box = document.getElementById('authModalAlert');
        if (!box) return;
        box.className = 'th-auth-feedback is-' + (type || 'error');
        var icon = type === 'success' ? 'fa-check-circle' : (type === 'warning' ? 'fa-exclamation-triangle' : 'fa-exclamation-circle');
        box.innerHTML = '<i class="fas ' + icon + '"></i><span></span>';
        box.querySelector('span').textContent = msg;
        box.style.display = 'flex';
    }

    function clearAuthModalAlert() {
        var box = document.getElementById('authModalAlert');
        if (box) {
            box.style.display = 'none';
            box.innerHTML = '';
        }
    }

    function startModalResendTimer(seconds) {
        var btn = document.getElementById('btn-resend-otp');
        var txt = document.getElementById('resend-otp-text');
        if (!btn || !txt) return;
        if (authOtpTimer) clearInterval(authOtpTimer);

        var left = parseInt(seconds, 10) || 60;
        btn.disabled = true;
        txt.textContent = window.thAuthI18n.resendWaitTpl.replace(':s', left);

        authOtpTimer = setInterval(function () {
            left -= 1;
            if (left <= 0) {
                clearInterval(authOtpTimer);
                authOtpTimer = null;
                btn.disabled = false;
                txt.textContent = window.thAuthI18n.resendLabel;
            } else {
                txt.textContent = window.thAuthI18n.resendWaitTpl.replace(':s', left);
            }
        }, 1000);
    }

    function backToPhone() {
        clearAuthModalAlert();
        $('#step-otp').hide();
        $('#step-phone').fadeIn(150);
        $('#login_otp').val('');
    }

    $(document).ready(function() {
        var T = window.thAuthI18n;
        var csrfToken = function() {
            return $('meta[name="csrf-token"]').attr('content');
        };

        @if(session('require_phone_verification'))
            $('#zaloAuthModal').modal('show');
            $('#auth-modal-title').text(T.linkTitle);
            showAuthModalAlert(T.linkDesc, 'warning');
        @endif

        $(document).on('click', '#btn-zalo-oauth', function() {
            var $btn = $(this);
            if ($btn.data('loading')) return;
            $btn.data('loading', true).css('pointer-events', 'none');
            var $label = $btn.find('span').last();
            if ($label.length) {
                $label.html('<i class="fas fa-spinner fa-spin mr-1"></i> ' + (T.locale === 'en' ? 'Connecting to Zalo...' : 'Đang chuyển tới Zalo...'));
            }
        });

        // Only digits for OTP field (Google link fallback)
        $('#login_otp').on('input', function() {
            this.value = this.value.replace(/\D/g, '').slice(0, 6);
            clearAuthModalAlert();
        });
        $('#login_phone').on('input', clearAuthModalAlert);

        $('#zaloAuthModal').on('hidden.bs.modal', function () {
            clearAuthModalAlert();
        });

        @if(session('require_phone_verification'))
        function requestModalOtp(phone, btn, originalHtml, isResend) {
            var digits = phone.replace(/\D/g, '');
            if (digits.length < 9) {
                showAuthModalAlert(T.invalidPhone, 'error');
                return;
            }
            clearAuthModalAlert();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> ' + T.sending);

            $.ajax({
                url: '{{ route("ajax.send_zalo_otp") }}',
                type: 'POST',
                data: { _token: csrfToken(), phone: phone, locale: T.locale },
                success: function(res) {
                    btn.prop('disabled', false).html(originalHtml);
                    if (res.success) {
                        currentAuthPhone = phone;
                        $('#display_phone').text(phone);
                        if (!isResend) {
                            $('#step-phone').hide();
                            $('#step-otp').fadeIn(150);
                        }
                        $('#login_otp').val('').focus();
                        startModalResendTimer(res.cooldown || 60);
                        showAuthModalAlert(res.message, 'success');
                    } else {
                        showAuthModalAlert(res.message || T.errorGeneric, 'error');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html(originalHtml);
                    showAuthModalAlert(xhr.status === 429 ? T.tooMany : T.errorGeneric, 'error');
                }
            });
        }

        $('#form-send-otp').on('submit', function(e) {
            e.preventDefault();
            var phone = $('#login_phone').val().trim();
            var btn = $('#btn-send-otp');
            requestModalOtp(phone, btn, btn.html(), false);
        });

        $('#btn-resend-otp').on('click', function() {
            if (this.disabled) return;
            var phone = currentAuthPhone || $('#login_phone').val().trim();
            var btn = $(this);
            requestModalOtp(phone, btn, btn.html(), true);
        });

        $('#form-verify-otp').on('submit', function(e) {
            e.preventDefault();
            var phone = currentAuthPhone || $('#login_phone').val().trim();
            var name = ($('#login_name').val() || '').trim();
            var otp = $('#login_otp').val().replace(/\D/g, '');
            var btn = $('#btn-verify-otp');
            var originalText = btn.html();

            if (otp.length !== 6) {
                showAuthModalAlert(T.invalidOtp, 'error');
                $('#login_otp').focus();
                return;
            }
            clearAuthModalAlert();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> ' + T.verifying);

            $.ajax({
                url: '{{ route("ajax.verify_zalo_otp") }}',
                type: 'POST',
                data: { _token: csrfToken(), phone: phone, otp: otp, name: name, locale: T.locale },
                success: function(res) {
                    if (res.success) {
                        showAuthModalAlert(res.message || T.success, 'success');
                        btn.html('<i class="fas fa-check mr-1"></i> ' + T.success);
                        setTimeout(function() { window.location.reload(); }, 450);
                    } else {
                        showAuthModalAlert(res.message || T.errorGeneric, 'error');
                        btn.prop('disabled', false).html(originalText);
                    }
                },
                error: function(xhr) {
                    showAuthModalAlert(xhr.status === 429 ? T.tooMany : T.errorGeneric, 'error');
                    btn.prop('disabled', false).html(originalText);
                }
            });
        });
        @endif
    });
</script>

<script>
(function() {
    var C = {
        currencyUnit: @json(ui('common.currency_unit', '₫')),
        installment0: @json(ui('common.installment_0', 'Trả góp 0%')),
        discountOff: @json(ui('product.discount_off', 'Giảm')),
        hssvExtraDiscount: @json(ui('product.hssv_extra_discount', (function_exists('current_locale') && current_locale() === 'en') ? 'Subsidy' : 'Trợ giá')),
        inStock: @json(ui('common.in_stock', 'Còn hàng')),
        outOfStock: @json(ui('common.out_of_stock', 'Hết hàng')),
        comingSoon: @json(ui('product.coming_soon', 'Hàng sắp về')),
        callUs: @json(ui('product.call_us', 'Vui lòng gọi')),
        tempOutOfStock: @json(ui('product.temp_out_of_stock', 'Tạm hết hàng')),
        gift: @json(mb_strtoupper(ui('common.gift', 'Quà tặng'))),
        promotion: @json(mb_strtoupper(ui('common.promotion', 'Khuyến mãi'))),
        configsCount: @json(mb_strtoupper(ui('common.configs_count', 'Cấu hình'))),
        contactPrice: @json(ui('common.contact_price', 'Liên hệ'))
    };
    var numFmt = (typeof Intl !== 'undefined' && Intl.NumberFormat) ? new Intl.NumberFormat('vi-VN') : null;

    function esc(v) {
        return String(v == null ? '' : v)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function fmtNum(val) {
        var rounded = Math.round(val);
        return numFmt ? numFmt.format(rounded) : String(rounded);
    }

    function fmtMoney(val) {
        return fmtNum(val) + C.currencyUnit;
    }

    window.thBuildProductCard = function(p, opts) {
        opts = opts || {};

        var price = Number(p.price) || 0;
        var proPrice = Number(p.pro_price) || 0;
        if (proPrice <= 0 && price > 0) proPrice = price;
        if (price < proPrice) price = proPrice;
        var discountAmount = Math.max(0, price - proPrice);

        var rawPic = (p.picture || '').toString().trim();
        var imgSrc = rawPic
            ? (rawPic.indexOf('http') === 0 || rawPic.indexOf('/') === 0 ? rawPic : '/upload/' + rawPic.replace(/^\/+/, ''))
            : '/templates/laptopre/assets/images/logo-thanh-huong-xanh-new.webp';

        var badgesHtml = '';
        var eventText = (p.event || '').toString().trim();
        if (eventText) {
            badgesHtml += '<span class="product-badge badge-danger">' + esc(eventText) + '</span>';
        }
        badgesHtml += '<span class="product-badge badge-category">' + esc(C.installment0) + '</span>';
        if (discountAmount > 0) {
            badgesHtml += '<span class="product-badge badge-orange">' + esc(C.discountOff) + ' ' + esc(fmtMoney(discountAmount)) + '</span>';
        }

        var st = p.status != null ? Number(p.status) : 1;
        var stockHtml = '';
        if (st !== 1 || opts.showInStock !== false) {
            var pill = '';
            if (st === 1) pill = '<span class="status-pill in-stock"><i class="fas fa-check-circle"></i> ' + esc(C.inStock) + '</span>';
            else if (st === 0) pill = '<span class="status-pill out-of-stock"><i class="fas fa-times-circle"></i> ' + esc(C.outOfStock) + '</span>';
            else if (st === 2) pill = '<span class="status-pill coming-soon"><i class="fas fa-truck"></i> ' + esc(C.comingSoon) + '</span>';
            else if (st === 3) pill = '<span class="status-pill call-us"><i class="fas fa-phone-alt"></i> ' + esc(C.callUs) + '</span>';
            else if (st === 4) pill = '<span class="status-pill temp-out-of-stock"><i class="fas fa-hourglass-half"></i> ' + esc(C.tempOutOfStock) + '</span>';
            if (pill) stockHtml = '<div class="th-pcard-stock">' + pill + '</div>';
        }

        var specsHtml = '';
        if (opts.showSpecs !== false && Array.isArray(p.specs) && p.specs.length > 0) {
            var specItems = p.specs.filter(function(s) { return String(s || '').trim() !== ''; })
                .slice(0, 3)
                .map(function(s) { return '<span class="spec-badge">' + esc(s) + '</span>'; }).join('');
            if (specItems) specsHtml = '<div class="product-specs">' + specItems + '</div>';
        }

        var giftCnt = Number(p.giftCount) || 0;
        var promoCnt = Number(p.promoCount) || 0;
        var cfgCnt = Number(p.configCount) || 0;
        var promosHtml = '';
        if (giftCnt > 0 || promoCnt > 0 || cfgCnt > 1) {
            promosHtml = '<div class="product-promotions">'
                + (giftCnt > 0 ? '<div class="promo-badge"><i class="fas fa-gift"></i><span>' + giftCnt + ' <span class="badge">' + esc(C.gift) + '</span></span></div>' : '')
                + (promoCnt > 0 ? '<div class="promo-badge"><i class="fas fa-bullhorn"></i><span>' + promoCnt + ' <span class="badge">' + esc(C.promotion) + '</span></span></div>' : '')
                + (cfgCnt > 1 ? '<div class="promo-badge"><i class="fas fa-layer-group"></i><span>' + cfgCnt + ' <span class="badge">' + esc(C.configsCount) + '</span></span></div>' : '')
                + '</div>';
        }

        var tagRowHtml = '<div class="th-tgdd-tagrow"><span class="th-tgdd-chip is-installment">' + esc(C.installment0) + '</span></div>';

        var hssvDiscount = Number(p.hssv_discount) || 0;
        var showHssvTag = hssvDiscount > 0 && proPrice > hssvDiscount;
        // Đã gỡ nhãn "Trợ giá xxx.xxxđ" toàn site, vẫn giữ nguyên finalPrice sau khi trừ mã giảm giá
        var hssvHtml = '';

        var pct = (price > 0 && discountAmount > 0) ? Math.round((discountAmount / price) * 100) : 0;
        var finalPrice = showHssvTag ? Math.max(0, proPrice - hssvDiscount) : proPrice;
        var hasStrike = proPrice > 0 && (showHssvTag || discountAmount > 0) && price > finalPrice;
        var priceHtml = '<div class="product-price th-tgdd-price">';
        if (proPrice > 0) {
            priceHtml += '<span class="th-pcard-final-price">' + esc(fmtMoney(finalPrice)) + '</span>';
            if (hasStrike) {
                priceHtml += '<span class="th-tgdd-oldrow"><span class="price-current is-strike">' + esc(fmtMoney(price)) + '</span>'
                    + (pct > 0 ? '<span class="th-tgdd-pct">-' + pct + '%</span>' : '')
                    + '</span>';
            }
        } else {
            priceHtml += '<span class="price-current">' + esc(C.contactPrice) + '</span>';
        }
        priceHtml += '</div>';

        var revCnt = Number(p.count_review) || 0;
        var ratingHtml = revCnt > 0
            ? '<div class="product-rating"><i class="fa fa-star"></i><span>' + (Number(p.point_review) || 5).toFixed(1) + ' (' + revCnt + ')</span></div>'
            : '';

        var detailUrl = esc(p.url || '#');
        var prodName = esc(p.name || '');

        return '<div class="product-card js-product-item">'
            + '<a href="' + detailUrl + '" class="product-image-wrapper">'
            + '<img src="' + esc(imgSrc) + '" alt="' + prodName + '" class="product-card-img" width="260" height="200" loading="lazy" decoding="async">'
            + '<div class="product-badges">' + badgesHtml + '</div>'
            + '</a>'
            + '<div class="product-details">'
            + tagRowHtml
            + '<h3 class="product-name"><a href="' + detailUrl + '">' + prodName + '</a></h3>'
            + stockHtml + specsHtml + promosHtml + hssvHtml + priceHtml + ratingHtml
            + '</div></div>';
    };
})();
</script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/lazysizes/5.3.2/lazysizes.min.js" defer></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/lazysizes/5.3.2/plugins/unveilhooks/ls.unveilhooks.min.js" defer></script>
@if(!request()->is('/', 'en', 'vi'))
<script src="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.1.0/jquery.magnific-popup.min.js" defer></script>
@endif
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js" defer></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js" defer></script>
<script>
function loadSubizWidget() {
    if (window.__thSubizLoaded) return;
    if (typeof window.__thTrackingAllowed === 'function' && !window.__thTrackingAllowed()) return;
    window.__thSubizLoaded = true;
    !function(s,u,b,i,z){var o,t,r,y;s[i]||(s._sbzaccid=z,s[i]=function(){s[i].q.push(arguments)},s[i].q=[],s[i]("setAccount",z),r=["widget.subiz.net","storage.googleapis"+(t=".com"),"app.sbz.workers.dev",i+"a"+(o=function(k,t){var n=t<=6?5:o(k,t-1)+o(k,t-3);return k!==t?n:n.toString(32)})(20,20)+t,i+"b"+o(30,30)+t,i+"c"+o(40,40)+t],(y=function(k){var t,n;s._subiz_init_2094850928430||r[k]&&(t=u.createElement(b),n=u.getElementsByTagName(b)[0],t.async=1,t.src="https://"+r[k]+"/sbz/app.js?accid="+z,n.parentNode.insertBefore(t,n),setTimeout(y,2e3,k+1))})(0))}(window,document,"script","subiz","acsgthsmyicfsmyrnjup");
}

function loadTrackingScripts(withSubiz) {
    if (typeof window.__thTrackingAllowed === 'function' && !window.__thTrackingAllowed()) return;
    var d = document, firstJs = d.getElementsByTagName('script')[0];
    function injectScript(src) {
        var sc = d.createElement('script');
        sc.async = true;
        sc.src = src;
        firstJs.parentNode.insertBefore(sc, firstJs);
    }

    // 1. Google Ads gtag + Google Tag Manager
    injectScript('https://www.googletagmanager.com/gtag/js?id=AW-1005301592');
    injectScript('https://www.googletagmanager.com/gtm.js?id=GTM-N58F22L');

    // 2. TikTok Pixel
    var ttSdk = (window.ttq && window.ttq._deferredSdkId) || 'DBU2C1JC77UB463C4FCG';
    if (!window.__ttqNetworkLoaded) {
        window.__ttqNetworkLoaded = true;
        injectScript('https://analytics.tiktok.com/i18n/pixel/events.js?sdkid=' + encodeURIComponent(ttSdk) + '&lib=ttq');
    }

    // 3. Meta / Facebook Pixel
    !function(f, b, e, v, n, t, s) {
        if (f.fbq) return; n = f.fbq = function() { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); }; if (!f._fbq) f._fbq = n; n.push = n; n.loaded = !0; n.version = '2.0'; n.queue = []; t = b.createElement(e); t.async = !0; t.src = v; s = b.getElementsByTagName(e)[0]; s.parentNode.insertBefore(t, s);
    }(window, document, 'script', 'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', '2177242716050701');
    fbq('track', 'PageView');

    // 4. Subiz chat widget (ưu tiên khi có tương tác thật)
    if (withSubiz) {
        loadSubizWidget();
    }
}

var isTrackingLoaded = false;
var thMouseMoveCount = 0;
var thPageStartMs = Date.now ? Date.now() : +new Date();
var loadScriptsOnInteraction = window.__thLoadTrackingNow = function(fromInteraction) {
    if (typeof window.__thTrackingAllowed === 'function' && !window.__thTrackingAllowed()) {
        return;
    }
    var isReal = (fromInteraction !== false);
    if (!isTrackingLoaded) {
        isTrackingLoaded = true;
        loadTrackingScripts(isReal);
        ['pointerdown', 'scroll', 'mousemove', 'touchstart', 'click', 'keydown'].forEach(function(evt) {
            window.removeEventListener(evt, onUserInteract);
        });
    } else if (isReal) {
        loadSubizWidget();
    }
};
function onUserInteract(e) {
    if (e && e.isTrusted === false) return;
    var type = e ? e.type : '';
    // Chặn Direct bot gọi scrollTo hoặc move chuột 1 nhịp tức thì <300ms để xả hits rác GA4
    if (!window.__thHasAttribution) {
        if (type === 'mousemove') {
            thMouseMoveCount++;
            if (thMouseMoveCount < 2) return;
        }
        if (type === 'scroll') {
            var y = window.pageYOffset || document.documentElement.scrollTop || 0;
            var elapsed = (Date.now ? Date.now() : +new Date()) - thPageStartMs;
            if (y < 40 || elapsed < 400) return;
        }
    }
    loadScriptsOnInteraction(true);
}
if (!window.__thTrackingAllowed || window.__thTrackingAllowed()) {
    ['pointerdown', 'scroll', 'mousemove', 'touchstart', 'click', 'keydown'].forEach(function(evt) {
        window.addEventListener(evt, onUserInteract, { passive: true });
    });
    // Chỉ tự nạp trễ khi có nguồn giới thiệu/quảng cáo/giỏ hàng (tránh Direct bot 1-5s tự bắn GA4)
    if (window.__thHasAttribution) {
        setTimeout(function() { loadScriptsOnInteraction(false); }, 4500);
        setTimeout(loadSubizWidget, 6000);
    }
}
</script>
@yield('footer')

@section('js-footer')
@show
@if((session('error') || session('success')) && !request()->is('tai-khoan*', '*/tai-khoan*', 'lich-su-mua-hang', '*/lich-su-mua-hang', 'lien-he', '*/lien-he'))
    @php
        $flashIsError = session()->has('error');
        $flashMsg     = $flashIsError ? session('error') : session('success');
    @endphp
    <div id="thGlobalFlashToast" role="alert" style="position:fixed;top:76px;right:16px;z-index:1060;max-width:420px;background:{{ $flashIsError ? '#FEF2F2' : '#ECFDF5' }};color:{{ $flashIsError ? '#991B1B' : '#065F46' }};border:1px solid {{ $flashIsError ? '#FECACA' : '#A7F3D0' }};border-left:4px solid {{ $flashIsError ? '#DC2626' : '#059669' }};border-radius:10px;padding:12px 14px;box-shadow:0 12px 30px rgba(15,23,42,.16);display:flex;align-items:flex-start;gap:10px;font-size:13.5px;line-height:1.45;">
        <i class="fas {{ $flashIsError ? 'fa-exclamation-circle' : 'fa-check-circle' }}" style="margin-top:2px;flex-shrink:0;font-size:15px;"></i>
        <div style="flex:1;word-break:break-word;">{{ $flashMsg }}</div>
        <button type="button" onclick="var el=document.getElementById('thGlobalFlashToast');if(el)el.remove();" aria-label="{{ ui('common.close', 'Đóng') }}" style="background:none;border:0;color:inherit;font-size:18px;line-height:1;padding:0 2px;cursor:pointer;opacity:.7;">&times;</button>
    </div>
    <script>
        setTimeout(function() {
            var el = document.getElementById('thGlobalFlashToast');
            if (el) el.style.opacity = '0';
            setTimeout(function() { if (el && el.parentNode) el.parentNode.removeChild(el); }, 300);
        }, {{ $flashIsError ? 9000 : 5000 }});
    </script>
@endif
@if((session('missing_phone_alert') || (session()->has('current_customer_id') && !session()->has('current_customer_phone'))) && !request()->is('tai-khoan*', '*/tai-khoan*'))
    @php
        $isFreshMissingPhone = (bool) session('missing_phone_alert');
        $isEnPhoneBanner = function_exists('current_locale') && current_locale() === 'en';
    @endphp
    <div id="thMissingPhoneToast" role="alert" style="position:fixed;{{ (session('error') || session('success')) ? 'top:138px;' : 'top:76px;' }}right:16px;z-index:1062;max-width:430px;background:#FEF2F2;color:#991B1B;border:1px solid #FECACA;border-left:4px solid #DC2626;border-radius:10px;padding:12px 14px;box-shadow:0 12px 30px rgba(220,38,38,.18);display:flex;align-items:flex-start;gap:10px;font-size:13.5px;line-height:1.45;">
        <i class="fas fa-exclamation-triangle" style="margin-top:2px;flex-shrink:0;font-size:16px;color:#DC2626;"></i>
        <div style="flex:1;min-width:0;">
            <strong style="display:block;color:#991B1B;margin-bottom:2px;">
                {{ $isEnPhoneBanner ? 'Phone number missing!' : 'Chưa cập nhật số điện thoại!' }}
            </strong>
            <div style="color:#7F1D1D;margin-bottom:8px;">
                {{ $isEnPhoneBanner
                    ? 'Please update your phone number right away for order confirmations & faster checkout.'
                    : 'Vui lòng cập nhật số điện thoại ngay để đồng bộ đơn hàng và nhận thông báo nhanh nhất.' }}
            </div>
            <a href="{{ locale_url('/tai-khoan/thay-doi-thong-tin') }}#phone-input" style="display:inline-flex;align-items:center;gap:6px;background:#DC2626;color:#fff;font-size:12.5px;font-weight:700;padding:5px 12px;border-radius:6px;text-decoration:none;">
                <i class="fas fa-phone-alt"></i> {{ $isEnPhoneBanner ? 'Update phone now' : 'Cập nhật SĐT ngay' }}
            </a>
        </div>
        <button type="button" onclick="try{sessionStorage.setItem('th_hide_phone_toast','1');}catch(e){}var el=document.getElementById('thMissingPhoneToast');if(el)el.remove();" aria-label="{{ ui('common.close', 'Đóng') }}" style="background:none;border:0;color:#991B1B;font-size:18px;line-height:1;padding:0 2px;cursor:pointer;opacity:.75;">&times;</button>
    </div>
    @if(!$isFreshMissingPhone)
    <script>
        try {
            if (sessionStorage.getItem('th_hide_phone_toast') === '1') {
                var tEl = document.getElementById('thMissingPhoneToast');
                if (tEl) tEl.remove();
            }
        } catch (e) {}
    </script>
    @endif
@endif
{{-- HIỆU ỨNG TUYẾT RƠI LỄ HỘI TOÀN TRANG CHUẨN THẾ GIỚI DI ĐỘNG (PRE-RENDERED SPRITES · IDLE START · MƯỢT 60FPS · TỐI ƯU CPU/PIN) --}}
<canvas id="thSiteSnowCanvas" aria-hidden="true" style="position:fixed;top:0;left:0;width:100vw;height:100vh;pointer-events:none;z-index:9990;"></canvas>
<script>
(function () {
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var canvas = document.getElementById('thSiteSnowCanvas');
    if (!canvas || !canvas.getContext) return;
    var ctx = canvas.getContext('2d');
    var vw = 0, vh = 0, dpr = 1, flakes = [], rafId = 0, running = false;
    var crystalSprite = null, dotSprite = null;

    function buildSprites() {
        crystalSprite = document.createElement('canvas');
        crystalSprite.width = 32;
        crystalSprite.height = 32;
        var cCtx = crystalSprite.getContext('2d');
        cCtx.translate(16, 16);
        cCtx.shadowColor = 'rgba(27, 122, 216, 0.42)';
        cCtx.shadowBlur = 4;
        cCtx.strokeStyle = '#ffffff';
        cCtx.lineWidth = 2.1;
        cCtx.lineCap = 'round';
        var r = 10;
        for (var i = 0; i < 6; i++) {
            cCtx.beginPath();
            cCtx.moveTo(0, 0);
            cCtx.lineTo(0, -r);
            var b = r * 0.58;
            cCtx.moveTo(0, -b);
            cCtx.lineTo(-r * 0.26, -b - r * 0.22);
            cCtx.moveTo(0, -b);
            cCtx.lineTo(r * 0.26, -b - r * 0.22);
            cCtx.stroke();
            cCtx.rotate(Math.PI / 3);
        }

        dotSprite = document.createElement('canvas');
        dotSprite.width = 20;
        dotSprite.height = 20;
        var dCtx = dotSprite.getContext('2d');
        dCtx.shadowColor = 'rgba(27, 122, 216, 0.38)';
        dCtx.shadowBlur = 3.5;
        dCtx.fillStyle = '#ffffff';
        dCtx.beginPath();
        dCtx.arc(10, 10, 5, 0, Math.PI * 2);
        dCtx.fill();
    }

    function resize() {
        vw = window.innerWidth || document.documentElement.clientWidth || 390;
        vh = window.innerHeight || document.documentElement.clientHeight || 800;
        dpr = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.round(vw * dpr);
        canvas.height = Math.round(vh * dpr);
        canvas.style.width = vw + 'px';
        canvas.style.height = vh + 'px';
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }

    function makeFlake(initRandomY) {
        var isCrystal = Math.random() < 0.34;
        var r = isCrystal ? (3.2 + Math.random() * 2.8) : (1.4 + Math.random() * 1.9);
        return {
            x: Math.random() * vw,
            y: initRandomY ? (Math.random() * vh) : (-14 - Math.random() * 40),
            r: r,
            vy: 0.5 + Math.random() * 0.85,
            swayAmp: 0.3 + Math.random() * 0.55,
            swaySpd: 0.008 + Math.random() * 0.014,
            phase: Math.random() * Math.PI * 2,
            rot: Math.random() * Math.PI * 2,
            vRot: (Math.random() - 0.5) * 0.012,
            alpha: isCrystal ? (0.62 + Math.random() * 0.24) : (0.58 + Math.random() * 0.26),
            crystal: isCrystal
        };
    }

    function init() {
        buildSprites();
        resize();
        var count = vw < 768 ? 28 : 48;
        flakes = [];
        for (var i = 0; i < count; i++) {
            flakes.push(makeFlake(true));
        }
    }

    function frame() {
        if (!running || document.hidden) {
            running = false;
            return;
        }
        ctx.clearRect(0, 0, vw, vh);
        for (var i = 0; i < flakes.length; i++) {
            var f = flakes[i];
            f.phase += f.swaySpd;
            f.x += Math.sin(f.phase) * f.swayAmp;
            f.y += f.vy;
            if (f.y > vh + 16) {
                flakes[i] = makeFlake(false);
                continue;
            }
            if (f.x < -16) f.x = vw + 12;
            if (f.x > vw + 16) f.x = -12;

            ctx.globalAlpha = f.alpha;
            if (f.crystal) {
                f.rot += f.vRot;
                var sz = f.r * 3.1;
                ctx.save();
                ctx.translate(f.x, f.y);
                ctx.rotate(f.rot);
                ctx.drawImage(crystalSprite, -sz * 0.5, -sz * 0.5, sz, sz);
                ctx.restore();
            } else {
                var dsz = f.r * 3.8;
                ctx.drawImage(dotSprite, f.x - dsz * 0.5, f.y - dsz * 0.5, dsz, dsz);
            }
        }
        ctx.globalAlpha = 1;
        rafId = requestAnimationFrame(frame);
    }

    function startLoop() {
        if (running || document.hidden) return;
        running = true;
        rafId = requestAnimationFrame(frame);
    }

    function bootSnow() {
        init();
        window.addEventListener('resize', resize, { passive: true });
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                running = false;
                if (rafId) cancelAnimationFrame(rafId);
            } else {
                startLoop();
            }
        });
        startLoop();
    }

    function scheduleBoot() {
        if (window.requestIdleCallback) {
            window.requestIdleCallback(bootSnow, { timeout: 1200 });
        } else {
            setTimeout(bootSnow, 350);
        }
    }

    if (document.readyState === 'complete') {
        scheduleBoot();
    } else {
        window.addEventListener('load', scheduleBoot, { once: true });
    }
})();
</script>
</body>
</html>