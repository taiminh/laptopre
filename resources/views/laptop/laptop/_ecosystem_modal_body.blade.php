@php $isEcoEn = function_exists('current_locale') && current_locale() === 'en'; @endphp
<!-- HERO SECTION -->
<div class="th-prm-hero">
    <div>
        <div class="th-prm-hero-badge"><i class="fas fa-crown"></i> {{ ui('product.eco_badge', 'Gói dịch vụ cao cấp') }}</div>
        <h2 class="th-prm-title">{{ ui('product.eco_h1_1', 'Đặc Quyền An Tâm.') }}<br><span>{{ ui('product.eco_h1_2', 'Bảo Vệ Trọn Đời.') }}</span></h2>
        <p>{{ $isEcoEn ? 'At LaptopRe.vn, you do more than buy a tech device. Beyond warranty coverage, we deliver a comprehensive shield protecting your rights and finances.' : 'Tại LaptopRe.vn, bạn không chỉ mua một thiết bị công nghệ. Hơn cả bảo hành, chúng tôi mang đến lá chắn bảo vệ toàn diện quyền lợi và tài chính của bạn.' }}</p>
        <a href="#khampha_trucot" class="th-prm-hero-btn" onclick="event.preventDefault(); var el = document.getElementById('khampha_trucot'); if (el) el.scrollIntoView({behavior: 'smooth'});">
            {{ ui('product.eco_explore_3', 'Khám phá 3 Trụ Cột') }} <i class="fas fa-arrow-down"></i>
        </a>
    </div>
    <div class="th-prm-hero-img-wrap">
        <div class="th-prm-hero-img-bg"></div>
        <img loading="lazy" src="https://images.unsplash.com/photo-1498050108023-c5249f4df085?q=80&w=2072&auto=format&fit=crop" alt="Workspace" class="th-prm-hero-img">
        <div class="th-prm-floating-badge">
            <div class="icon-box" style="width: 40px; height: 40px; border-radius: 50%; background: #dcfce7; color: #16a34a; display: flex; align-items: center; justify-content: center; font-size: 20px;"><i class="fas fa-check"></i></div>
            <div>
                <span style="font-size: 12px; color: #6b7280; display: block; font-weight: 500;">{{ ui('product.eco_commit', 'Cam kết') }}</span>
                <strong style="font-size: 14px; color: #0A0F1A; display: block; font-weight: 700;">{{ ui('product.eco_support_100', 'Hỗ trợ 100%') }}</strong>
            </div>
        </div>
    </div>
</div>
<!-- TRỤ CỘT 1 -->
<section id="khampha_trucot" class="th-prm-section">
    <div class="ml-2">
        <div class="th-prm-section-label" style="color: #0055FF;">{{ ui('product.eco_pillar_1', 'Trụ cột 01') }}</div>
        <h2 class="th-prm-section-title">{{ ui('product.eco_p1_title', 'Bảo Vệ & Hậu Mãi Toàn Diện') }}</h2>
    </div>
    <div class="th-prm-grid-3">
        <div class="th-prm-card">
            <div class="th-prm-card-icon"><i class="fas fa-shield-virus"></i></div>
            @if($isEcoEn)
                <h4>Risk sharing up to <span style="color:#0055FF">3,000,000 VND</span></h4>
                <p>A solid financial safety net. We subsidize up to 50% of repair or replacement costs for accidental drops, liquid spills, or electrical damage.</p>
            @else
                <h4>San sẻ rủi ro lên đến <span style="color:#0055FF">3.000.000đ</span></h4>
                <p>Lá chắn tài chính vững chắc. Chúng tôi tài trợ đến 50% chi phí sửa chữa/thay thế đối với sự cố rơi vỡ, vô nước, chập cháy... Rủi ro của bạn, chúng tôi cùng gánh vác.</p>
            @endif
            <a target="_blank" href="{{ locale_url('/cau-hoi-thuong-gap/dac-quyen-chia-se-rui-ro-bao-ve-thiet-bi-khoi-su-co-roi-vo-vao-nuoc-chay-no') }}" class="th-prm-card-link">{{ ui('common.view_details', 'Xem chi tiết') }} <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="th-prm-card">
            <div class="th-prm-card-icon"><i class="fas fa-compress-arrows-alt"></i></div>
            @if($isEcoEn)
                <h4>Superior warranty, transparent returns</h4>
                <p>Replacement warranty up to 3 years with 1-for-1 replacement privilege during the first 12 months, plus transparent trade-in inspection &amp; valuation.</p>
            @else
                <h4>Bảo hành vượt trội, đổi trả minh bạch</h4>
                <p>Bảo hành đổi mới lên tới 3 năm. Đặc quyền "Hư gì đổi nấy" trong 12 tháng đầu. Hỗ trợ thu cũ đổi mới với quy trình kiểm định, định giá công khai minh bạch.</p>
            @endif
            <a target="_blank" href="{{ locale_url($warrantyLink ?? '/cau-hoi-thuong-gap/huong-dan-va-tra-cuu-bao-hanh') }}" class="th-prm-card-link">{{ ui('common.view_details', 'Xem chi tiết') }} <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="th-prm-card">
            <div class="th-prm-card-icon"><i class="fas fa-headset"></i></div>
            @if($isEcoEn)
                <h4>Lifetime technical companionship</h4>
                <p>100% free lifetime services: software installation, scheduled cleaning/thermal maintenance, and troubleshooting support.</p>
            @else
                <h4>Đồng hành kỹ thuật trọn đời</h4>
                <p>Miễn phí 100% dịch vụ: Cài đặt phần mềm, vệ sinh định kỳ và hỗ trợ khắc phục sự cố kỹ thuật trong suốt vòng đời sử dụng sản phẩm.</p>
            @endif
            <a target="_blank" href="{{ locale_url('/cau-hoi-thuong-gap/dich-vu-va-hau-mai') }}" class="th-prm-card-link">{{ ui('common.view_details', 'Xem chi tiết') }} <i class="fas fa-arrow-right"></i></a>
        </div>
    </div>
</section>
<!-- TRỤ CỘT 2: BENTO GRID -->
<section class="th-prm-section">
    <div class="ml-2" style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:30px; flex-wrap: wrap; gap:10px;">
        <div>
            <div class="th-prm-section-label" style="color: #0055FF;">{{ ui('product.eco_pillar_2', 'Trụ cột 02') }}</div>
            <h2 class="th-prm-section-title" style="margin-bottom:0;">{{ ui('product.eco_p2_title', 'Tiêu Chuẩn Giá & Mua Sắm') }}</h2>
        </div>
        <p style="color: #6b7280; font-size: 14px; max-width: 350px; margin:0;">{{ $isEcoEn ? 'Optimizing value and delivering complete peace of mind at every touchpoint.' : 'Tối ưu chi phí và mang lại trải nghiệm mua sắm an tâm tuyệt đối trên từng điểm chạm.' }}</p>
    </div>
    <div class="th-prm-bento">
        <div class="th-prm-bento-block th-prm-bento-dark column-3">
            <i class="fas fa-balance-scale bg-icon"></i>
            <div>
                <div class="icon-circle" style="background:rgb(10, 15, 26);"><i class="fas fa-search-dollar"></i></div>
                <h4 style="color:#fff">{{ $isEcoEn ? 'In-store price verification' : 'Đồng kiểm giá tại cửa hàng' }}</h4>
                <p>{{ $isEcoEn ? 'Verify and compare pricing transparently right at purchase time to guarantee the smartest buying decision.' : 'Hỗ trợ tra cứu, đồng kiểm và so sánh giá trực tiếp tại thời điểm mua, đảm bảo quyết định chi tiêu luôn tối ưu nhất.' }}</p>
            </div>
            <a target="_blank" href="{{ locale_url('/cau-hoi-thuong-gap/re-hon-hoan-tien') }}" class="th-prm-card-link">{{ ui('common.view_details', 'Xem chi tiết') }} <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="th-prm-bento-block column-3">
            <div>
                <div class="icon-circle"><i class="fas fa-bolt"></i></div>
                <h4>{{ $isEcoEn ? 'Real-time Brand Subsidies' : 'Trợ giá Real-time từ Hãng' }}</h4>
                <p>{{ $isEcoEn ? 'Strategic partner of Lenovo, Asus, MSI and more. Real-time pricing sync and early access to exclusive manufacturer rebates.' : 'Đối tác chiến lược cấp cao của Lenovo, Asus, MSI... Đồng bộ giá theo thời gian thực, tiếp cận sớm nhất các ưu đãi sâu từ nhà sản xuất.' }}</p>
            </div>
            <a target="_blank" href="{{ locale_url('/cau-hoi-thuong-gap/chinh-sach-hang-chinh-hang') }}" class="th-prm-card-link">{{ ui('common.view_details', 'Xem chi tiết') }} <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="th-prm-bento-block column-2">
            <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                <div class="icon-circle" style="margin:0;"><i class="fas fa-certificate"></i></div>
                <h4 style="margin:0;">{{ $isEcoEn ? '100% Brand New Authentic' : 'Mới 100% Chính hãng' }}</h4>
            </div>
            <p style="font-size: 13px;">{{ $isEcoEn ? 'Absolute commitment to factory-sealed authentic quality and official manufacturer warranty rights.' : 'Cam kết tuyệt đối về chất lượng và quyền lợi khách hàng với sản phẩm mới tinh nguyên seal.' }}</p>
            <a target="_blank" href="{{ locale_url('/cau-hoi-thuong-gap/chinh-sach-hang-chinh-hang') }}" class="th-prm-card-link" style="font-size: 13px;">{{ ui('common.details', 'Chi tiết') }}</a>
        </div>
        <div class="th-prm-bento-block column-2">
            <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                <div class="icon-circle" style="margin:0;"><i class="fas fa-truck-pickup"></i></div>
                <h4 style="margin:0;">{{ $isEcoEn ? 'Nationwide Delivery & COD' : 'Giao hàng & COD Toàn Quốc' }}</h4>
            </div>
            <p style="font-size: 13px;">{{ $isEcoEn ? 'Free shipping for Laptops, PCs, and orders over 20,000,000 VND. For other orders, COD shipping fee depends on the express courier.' : 'Miễn phí vận chuyển cho Laptop, PC và các đơn hàng có giá trị trên 20.000.000đ. Đơn hàng còn lại phí ship COD tùy thuộc vào đơn vị vận chuyển (chuyển phát nhanh).' }}</p>
            <a target="_blank" href="{{ locale_url('/cau-hoi-thuong-gap/chinh-sach-giao-hang') }}" class="th-prm-card-link" style="font-size: 13px;">{{ ui('common.details', 'Chi tiết') }}</a>
        </div>
        <div class="th-prm-bento-block column-2">
            <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                <div class="icon-circle" style="margin:0;"><i class="fas fa-user-tie"></i></div>
                <h4 style="margin:0;">{{ $isEcoEn ? 'Expert Consultation' : 'Tư vấn chuyên sâu' }}</h4>
            </div>
            <p style="font-size: 13px;">{{ $isEcoEn ? 'Tailored hardware recommendations and practical promotions to maximize your tech investment.' : 'Phân tích đúng nhu cầu, cung cấp khuyến mãi thiết thực để tối ưu khoản đầu tư công nghệ.' }}</p>
            <a target="_blank" href="{{ locale_url('/cau-hoi-thuong-gap/chi-nhanh-cac-cua-hang-thanh-huong') }}" class="th-prm-card-link" style="font-size: 13px;">{{ ui('common.details', 'Chi tiết') }}</a>
        </div>
    </div>
</section>
<!-- TRỤ CỘT 3: ROW LIST -->
<section class="th-prm-section" style="border-top: 1px solid #f3f4f6;">
    <div class="th-prm-row-layout">
        <div class="ml-2">
            <div class="th-prm-section-label" style="color: #0055FF;">{{ ui('product.eco_pillar_3', 'Trụ cột 03') }}</div>
            <h2 class="th-prm-section-title" style="margin-bottom:16px;">{{ ui('product.eco_p3_title', 'Chính Sách Chuyên Biệt') }}</h2>
            <p style="color:#8292A6; font-size:14px; line-height:1.6;">{{ $isEcoEn ? 'Tailored privileges crafted to reward loyal members and serve specialized customer groups.' : 'Những đặc quyền được tinh chỉnh riêng biệt nhằm vinh danh sự gắn kết và phục vụ các nhóm khách hàng đặc thù.' }}</p>
        </div>
        <div>
            <div class="th-prm-row-item">
                <div class="th-prm-row-left">
                    <div class="th-prm-row-icon"><i class="fas fa-crown"></i></div>
                    <div>
                        <h4>{{ $isEcoEn ? 'VIP Loyalty Members' : 'Khách hàng thân thiết' }}</h4>
                        <p>{{ $isEcoEn ? 'Buy more, save more with reward points, direct member discounts, and exclusive appreciation gifts.' : 'Mua càng nhiều, giá càng tốt. Tích lũy điểm, chiết khấu trực tiếp và quà tặng tri ân định kỳ.' }}</p>
                    </div>
                </div>
                <a target="_blank" href="{{ locale_url('/cau-hoi-thuong-gap/chinh-sach-dac-quyen-cho-thanh-vien-vip-uu-dai-len-toi-1-300-000-vnd-va-tich-diem-thanh-vien-thanh-huong-technology') }}" class="th-prm-row-btn"><i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="th-prm-row-item">
                <div class="th-prm-row-left">
                    <div class="th-prm-row-icon"><i class="fas fa-building"></i></div>
                    <div>
                        <h4>{{ $isEcoEn ? 'Enterprise Solutions (B2B)' : 'Giải pháp Doanh nghiệp (B2B)' }}</h4>
                        <p>{{ $isEcoEn ? 'End-to-end hardware & maintenance packages with full VAT invoices and budget optimization for businesses.' : 'Thiết kế trọn gói thiết bị và dịch vụ bảo trì, tối ưu hóa ngân sách và quy trình vận hành cho đại lý.' }}</p>
                    </div>
                </div>
                <a target="_blank" href="{{ locale_url('/ban-hang-doanh-nghiep') }}" class="th-prm-row-btn"><i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="th-prm-row-item">
                <div class="th-prm-row-left">
                    <div class="th-prm-row-icon"><i class="fas fa-graduation-cap"></i></div>
                    <div>
                        <h4>{{ $isEcoEn ? 'Education Privileges' : 'Đặc quyền ngành Giáo dục' }}</h4>
                        <p>{{ $isEcoEn ? 'Special price subsidies and software/accessory perks for students, teachers, and education staff.' : 'Trợ giá chuyên biệt, ưu đãi hệ sinh thái phần mềm/phụ kiện cho HSSV và cán bộ giáo dục.' }}</p>
                    </div>
                </div>
                <a target="_blank" href="{{ locale_url('/cau-hoi-thuong-gap/dac-quyen-tro-gia-danh-rieng-cho-hoc-sinh-sinh-vien-nganh-giao-duc') }}" class="th-prm-row-btn"><i class="fas fa-arrow-right"></i></a>
            </div>
        </div>
    </div>
</section>
<!-- FOOTER CTA -->
<div class="th-prm-footer-cta">
    <div class="th-prm-footer-content">
        <h2>{{ $isEcoEn ? 'Smart investment, lifetime protection.' : 'Đầu tư thông minh, bảo vệ trọn đời.' }}</h2>
        <p>{{ $isEcoEn ? 'Let LaptopRe be your most reliable technology partner every step of the way.' : 'Hãy để LaptopRe trở thành điểm tựa công nghệ vững chắc nhất của bạn trên mọi chặng đường.' }}</p>
        <a target="_blank" rel="nofollow" href="https://zalo.me/1414521354870825817" class="th-prm-btn-glow">{{ $isEcoEn ? 'Get Priority Consultation Now' : 'Nhận Tư Vấn Đặc Quyền Ngay' }}</a>
    </div>
</div>
