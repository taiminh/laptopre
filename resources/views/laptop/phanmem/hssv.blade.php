@extends('templates.laptop.master')
@section('content')
    @php
        $parent = App\Model\Category::where('slug', $category->type)->first();
        // Lấy slug để phân loại (HSSV hoặc Doanh Nghiệp)
        $currentSlug = isset($slug) ? $slug : (isset($category) ? $category->slug : 'hoc-sinh-sinh-vien');
    @endphp
    <div class="nav-menu-background2"></div>
    <main class="main-content">
        <div class="container">
            <nav class="breadcrumb" aria-label="breadcrumb">
                <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
                @if($parent)
                <span class="separator">›</span>
                <a href="/{{$parent->slug}}">{{$parent->name}}</a>
                @endif
                <span class="separator">›</span>
                <a class="unactive">{{ $category->name }}</a>
            </nav>

            <!-- 1. BANNER QUẢNG CÁO -->
            <div class="top-dashboard-section mb-2">
                @include('laptop.partials._category_banner_slot', [
                    'bannerPage'   => 'software_category',
                    'scopes'       => ['software_category'],
                    'categorySlug' => $category->slug ?? '',
                ])
            </div>
            <script>
                $(document).ready(function(){
                    if ($('.th-banner-slider').length > 0) {
                        $('.th-banner-slider').slick({
                            slidesToShow: 2, slidesToScroll: 1, autoplay: true, autoplaySpeed: 4000, arrows: true, dots: false,
                            responsive: [{ breakpoint: 768, settings: { slidesToShow: 1, arrows: false, dots: true } }]
                        });
                    }
                });
                function hideDashboardSection(sectionId) { $('#' + sectionId).slideUp(300); }
            </script>

            <!-- ============================================================== -->
            <!-- 2. LỜI KHUYÊN CHUYÊN GIA (CHỈ HIỆN CHO HSSV)                   -->
            <!-- ============================================================== -->
            @if ($currentSlug === 'hoc-sinh-sinh-vien')
            <style>.expert-advice-trigger{background:#f8fafc;color:#0f172a;border-radius:8px;padding:16px 24px;display:flex;align-items:center;justify-content:space-between;cursor:pointer;margin-bottom:24px;transition:0.2s;border:1px solid #e2e8f0}.expert-advice-trigger:hover{background:#f1f5f9;border-color:#cbd5e1}.expert-advice-trigger h3{margin:0;font-size:15px;font-weight:700;display:flex;align-items:center;gap:10px}.expert-advice-trigger i.fa-lightbulb{color:#f59e0b;font-size:18px}</style>

            <div class="expert-advice-trigger" data-toggle="modal" data-target="#expertAdviceModal">
                <h3><i class="fas fa-lightbulb"></i> Lời khuyên: Hướng tới miễn phí toàn bộ phần mềm cho HSSV</h3>
                <i class="fas fa-chevron-right" style="color: #94a3b8; font-size: 14px;"></i>
            </div>

            <div class="modal fade" id="expertAdviceModal" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content" style="border-radius: 12px; border: none; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
                        <div class="modal-header" style="background: #0159a0; color: #fff; border: none; padding: 16px 20px;">
                            <h5 class="modal-title" style="font-weight: 700; font-size: 16px; color: #fff; text-transform: uppercase;">
                                <i class="fas fa-lightbulb text-warning mr-2"></i> Tối ưu chi phí phần mềm HSSV
                            </h5>
                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 1;">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body" style="padding: 24px; background: #fff;">
                            <ul style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 20px;">
                                <li style="display: flex; gap: 12px; align-items: flex-start;">
                                    <div style="background: #f0f7ff; color: #0159a0; width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 13px; flex-shrink: 0; border: 1px solid #ddecff;">1</div>
                                    <div>
                                        <strong style="display: block; color: #1e293b; margin-bottom: 4px; font-size: 14px;">Mua máy tính cài sẵn Windows bản quyền</strong>
                                        <span style="color: #475569; font-size: 13px; line-height: 1.5;">Hầu hết laptop phân phối chính hãng hiện nay đều tích hợp sẵn Windows. Điều này giúp bạn tiết kiệm đến 3 triệu đồng và bảo vệ máy khỏi virus từ các bản crack.</span>
                                    </div>
                                </li>
                                <li style="display: flex; gap: 12px; align-items: flex-start;">
                                    <div style="background: #f0f7ff; color: #0159a0; width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 13px; flex-shrink: 0; border: 1px solid #ddecff;">2</div>
                                    <div>
                                        <strong style="display: block; color: #1e293b; margin-bottom: 4px; font-size: 14px;">Kiểm tra Thư viện / Intranet của Trường</strong>
                                        <span style="color: #475569; font-size: 13px; line-height: 1.5;">Nhiều trường Đại học đã mua sẵn bản quyền các phần mềm đắt đỏ (SPSS, MISA, Office 365...). Hãy dùng Email @edu.vn để đăng nhập và tải về miễn phí.</span>
                                    </div>
                                </li>
                                <li style="display: flex; gap: 12px; align-items: flex-start;">
                                    <div style="background: #f0f7ff; color: #0159a0; width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 13px; flex-shrink: 0; border: 1px solid #ddecff;">3</div>
                                    <div>
                                        <strong style="display: block; color: #1e293b; margin-bottom: 4px; font-size: 14px;">Tìm kiếm trang "Education" của Hãng</strong>
                                        <span style="color: #475569; font-size: 13px; line-height: 1.5;">Autodesk, GitHub, Figma, Canva đều có trang web riêng cấp bản quyền miễn phí 100% cho giáo dục. Hãy tra cứu "Tên phần mềm + Education" trước khi quyết định mua.</span>
                                    </div>
                                </li>
                                <li style="display: flex; gap: 12px; align-items: flex-start;">
                                    <div style="background: #f0f7ff; color: #0159a0; width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 13px; flex-shrink: 0; border: 1px solid #ddecff;">4</div>
                                    <div>
                                        <strong style="display: block; color: #1e293b; margin-bottom: 4px; font-size: 14px;">Tham khảo các Anh/Chị khóa trước</strong>
                                        <span style="color: #475569; font-size: 13px; line-height: 1.5;">Đừng vội mua các phần mềm chuyên ngành từ năm nhất. Hãy hỏi anh chị khóa trên xem nhà trường yêu cầu sử dụng công cụ cụ thể nào vào năm học nào để tránh lãng phí.</span>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- ============================================================== -->
            <!-- 3. GIAO DIỆN NÚT MỞ BẢNG (GỌN GÀNG NGOÀI TRANG CHỦ)            -->
            <!-- ============================================================== -->
            <style>.th-rm-open-btn-container{background:#fff;border:1px solid #eaeaea;border-radius:12px;padding:30px 20px;text-align:center;margin-bottom:30px;box-shadow:0 2px 10px rgba(0,0,0,0.02)}.th-rm-open-btn-container h3{font-size:18px;font-weight:700;color:#0159a0;margin-bottom:8px;text-transform:uppercase}.th-rm-open-btn-container p{font-size:14px;color:#64748b;margin-bottom:20px}.th-rm-btn-trigger{background:#0159a0;color:#fff;border:none;padding:14px 32px;border-radius:30px;font-size:15px;font-weight:700;cursor:pointer;transition:0.3s;box-shadow:0 4px 15px rgba(1,89,160,0.2);display:inline-flex;align-items:center;gap:10px;outline:none}.th-rm-btn-trigger:hover{background:#004b87;transform:translateY(-2px);box-shadow:0 6px 20px rgba(1,89,160,0.3)}</style>

            <div class="th-rm-open-btn-container">
                @if ($currentSlug === 'doanh-nghiep')
                    <h3>Xây dựng hệ thống phần mềm doanh nghiệp</h3>
                    <p>Tự động cấu hình danh sách phần mềm bản quyền theo quy mô tổ chức của bạn.</p>
                @else
                    <h3>Lộ trình trang bị phần mềm học tập</h3>
                    <p>Khám phá và dự toán các công cụ phần mềm cần thiết nhất theo chuyên ngành của bạn.</p>
                @endif
                
                <button class="th-rm-btn-trigger" onclick="openSmoothRoadmapModal()">
                    Mở danh sách cấu hình tự động <i class="fas fa-magic"></i>
                </button>
            </div>

            <!-- ============================================================== -->
            <!-- 4. MODAL BẢNG DỰ TOÁN (HIỆU ỨNG MƯỢT - SMOOTH ANIMATION)       -->
            <!-- ĐƯA TOÀN BỘ BẢNG, BỘ LỌC, DỰ TOÁN VÀO ĐÂY                      -->
            <!-- ============================================================== -->
            <style>.th-smooth-modal-overlay{position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(15,23,42,0.6);backdrop-filter:blur(5px);z-index:1040;opacity:0;visibility:hidden;transition:all 0.3s ease;display:flex;align-items:center;justify-content:center}.th-smooth-modal-overlay.show{opacity:1;visibility:visible}.th-smooth-modal-content{background:#fff;width:95%;max-width:1000px;max-height:90vh;border-radius:16px;transform:scale(0.95) translateY(20px);transition:all 0.4s cubic-bezier(0.16,1,0.3,1);display:flex;flex-direction:column;overflow:hidden;box-shadow:0 25px 50px -12px rgba(0,0,0,0.25)}.th-smooth-modal-overlay.show .th-smooth-modal-content{transform:scale(1) translateY(0)}.th-sm-header{background:#fff;padding:20px 24px;border-bottom:1px solid #eaeaea;display:flex;justify-content:space-between;align-items:center;flex-shrink:0}.th-sm-header h4{margin:0;font-size:18px;font-weight:800;color:#0159a0;text-transform:uppercase}.th-sm-close{background:#f1f5f9;border:none;width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#64748b;cursor:pointer;transition:0.2s}.th-sm-close:hover{background:#e2e8f0;color:#0f172a}.th-sm-body{padding:24px;overflow-y:auto;flex:1;background:#fafbfc}.th-sm-body::-webkit-scrollbar{width:6px}.th-sm-body::-webkit-scrollbar-track{background:#f1f5f9;border-radius:10px}.th-sm-body::-webkit-scrollbar-thumb{background:#cbd5e1;border-radius:10px}.th-rm-stats-box{background:#fff;border-radius:12px;padding:20px 24px;display:flex;border:1px solid #eaeaea;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;margin-bottom:24px;box-shadow:0 2px 10px rgba(0,0,0,0.02)}.th-rm-stats-label{font-size:13px;color:#64748b;text-transform:uppercase;font-weight:700;margin-bottom:12px}.th-rm-price-wrap{display:flex;gap:30px;flex-wrap:wrap;margin-bottom:8px}.th-rm-price-item .title{font-size:13px;color:#64748b;margin-bottom:2px}.th-rm-stats-price{font-size:24px;font-weight:700;color:#0159a0;margin:0;line-height:1.2}.th-rm-stats-price span{font-size:14px;color:#0159a0;font-weight:600}.th-rm-stats-count{font-size:13px;color:#64748b;font-style:italic;margin-top:8px}.th-rm-stats-actions{display:flex;gap:10px}.th-rm-btn{background:#fff;border:1px solid #cbd5e1;color:#475569;padding:8px 16px;border-radius:30px;font-size:13px;font-weight:600;cursor:pointer;transition:0.2s}.th-rm-btn:hover{background:#f1f5f9;border-color:#94a3b8;color:#0f172a}.th-rm-filter-row{display:flex;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:16px}.th-rm-filter-btn{background:#fff;border:1px solid #e2e8f0;color:#475569;font-size:14px;font-weight:600;cursor:pointer;padding:8px 18px;border-radius:30px;transition:0.2s}.th-rm-filter-btn:hover{border-color:#cbd5e1;background:#f8fafc}.th-rm-filter-btn.active{color:#fff;background:#0159a0;border-color:#0159a0;box-shadow:0 2px 8px rgba(1,89,160,0.2)}.th-rm-subtabs{display:none;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:16px;padding-top:16px;border-top:1px dashed #e2e8f0}.th-rm-subtabs.show{display:flex}.th-rm-subtab-btn{background:#fff;border:1px solid #cbd5e1;color:#475569;padding:6px 16px;border-radius:30px;font-size:13px;font-weight:600;cursor:pointer;transition:0.2s}.th-rm-subtab-btn:hover,.th-rm-subtab-btn.active{background:#e6f3ff;border-color:#0159a0;color:#0159a0}.th-rm-table-wrap{overflow-x:auto;background:#fff;border-radius:12px;border:1px solid #eaeaea}.th-rm-table{width:100%;border-collapse:collapse;min-width:800px}.th-rm-table th{background:#f8fafc;padding:14px 16px;font-size:13px;font-weight:700;color:#475569;text-align:left;border-bottom:1px solid #eaeaea}.th-rm-table td{padding:16px;border-bottom:1px solid #f1f5f9;vertical-align:top;color:#333}.th-rm-table tbody tr{transition:background 0.2s}.th-rm-table tbody tr:hover{background:#fdfdfd}.th-rm-table tbody tr:last-child td{border-bottom:none}.th-rm-soft-name{font-weight:700;font-size:15px;color:#0159a0;display:inline-block;margin-bottom:6px;text-decoration:none}.th-rm-soft-name:hover{text-decoration:underline;color:#004b87}.th-rm-soft-cat{font-size:13px;color:#333;display:block;margin-bottom:4px;font-weight:600}.th-rm-soft-subcat{font-size:12px;color:#64748b;font-style:italic}.th-rm-badge{padding:4px 8px;border-radius:4px;font-size:11px;font-weight:600;display:inline-block;margin-bottom:8px;margin-left:8px;vertical-align:top}.th-rm-badge.free{background:#e6f8ec;color:#15803d;border:1px solid #bbf7d0}.th-rm-badge.paid{background:#f0f7ff;color:#0159a0;border:1px solid #ddecff}.th-rm-price-badge{font-size:14px;font-weight:700;white-space:nowrap}.th-rm-price-badge.free{color:#15803d}.th-rm-price-badge.paid{color:#d70018}.th-rm-note{font-size:13px;color:#475569;line-height:1.5;margin-top:4px}.th-rm-checkbox{width:18px;height:18px;cursor:pointer;accent-color:#0159a0;margin-top:2px}.th-rm-cta-box{margin-top:24px;text-align:center;display:none}.th-rm-btn-submit{background:#0159a0;color:#fff;border:none;padding:14px 32px;border-radius:30px;font-size:15px;font-weight:700;cursor:pointer;transition:0.3s;display:inline-flex;align-items:center;gap:8px;outline:none;box-shadow:0 4px 14px rgba(1,89,160,0.2)}.th-rm-btn-submit:hover{background:#004b87;transform:translateY(-2px);box-shadow:0 6px 20px rgba(1,89,160,0.3)}</style>

            <div class="th-smooth-modal-overlay" id="softwareRoadmapModal">
                <div class="th-smooth-modal-content">
                    <div class="th-sm-header">
                        <h4><i class="fas fa-list-alt mr-2"></i> Danh sách cấu hình phần mềm</h4>
                        <button class="th-sm-close" onclick="closeSmoothRoadmapModal()"><i class="fas fa-times"></i></button>
                    </div>
                    
                    <div class="th-sm-body">
                        <!-- Dự toán -->
                        <div class="th-rm-stats-box">
                            <div class="th-rm-stats-left">
                                <div class="th-rm-stats-label">Dự toán ngân sách đầu tư</div>
                                <div class="th-rm-price-wrap">
                                    <div class="th-rm-price-item">
                                        <div class="title">Chi phí hàng năm:</div>
                                        <div class="th-rm-stats-price" id="rm-total-year">0 <span>đ</span></div>
                                    </div>
                                    <div class="th-rm-price-item">
                                        <div class="title">Chi phí mua 1 lần (Vĩnh viễn):</div>
                                        <div class="th-rm-stats-price" id="rm-total-lifetime">0 <span>đ</span></div>
                                    </div>
                                </div>
                                <div class="th-rm-stats-count">Đã chọn <span id="rm-selected-count">0</span> phần mềm</div>
                            </div>
                            <div class="th-rm-stats-actions">
                                <button class="th-rm-btn" onclick="rmSelectAll(true)">Chọn tất cả</button>
                                <button class="th-rm-btn" onclick="rmSelectAll(false)">Bỏ chọn</button>
                            </div>
                        </div>

                        <!-- Bộ lọc Tầng 1 -->
                        <div class="th-rm-filter-row">
                            <button class="th-rm-filter-btn active" onclick="rmFilterLayer1('Tất cả', this)">Tất cả phần mềm</button>
                            <button class="th-rm-filter-btn" onclick="rmFilterLayer1('Nền tảng chung', this)">Nền tảng chung</button>
                            <button class="th-rm-filter-btn" onclick="rmFilterLayer1('Chuyên ngành', this)">{{ $currentSlug === 'doanh-nghiep' ? 'Quy mô / Lĩnh vực' : 'Chuyên ngành' }}</button>
                        </div>

                        <!-- Bộ lọc Tầng 2 -->
                        <div class="th-rm-subtabs" id="rm-subtabs">
                            @if ($currentSlug === 'doanh-nghiep')
                                <button class="th-rm-subtab-btn active" onclick="rmFilterLayer2('All Chuyên Ngành', this)">Tất cả quy mô</button>
                                <button class="th-rm-subtab-btn" onclick="rmFilterLayer2('Hộ kinh doanh', this)">Hộ kinh doanh</button>
                                <button class="th-rm-subtab-btn" onclick="rmFilterLayer2('Doanh nghiệp SME', this)">Doanh nghiệp SME</button>
                                <button class="th-rm-subtab-btn" onclick="rmFilterLayer2('Doanh nghiệp lớn', this)">Doanh nghiệp lớn</button>
                                <button class="th-rm-subtab-btn" onclick="rmFilterLayer2('Cơ quan nhà nước', this)">Cơ quan nhà nước</button>
                            @else
                                <button class="th-rm-subtab-btn active" onclick="rmFilterLayer2('All Chuyên Ngành', this)">Tất cả chuyên ngành</button>
                                <button class="th-rm-subtab-btn" onclick="rmFilterLayer2('Kinh tế & Kế toán', this)">Kinh tế & Kế toán</button>
                                <button class="th-rm-subtab-btn" onclick="rmFilterLayer2('Kỹ thuật & IT', this)">Kỹ thuật & IT</button>
                                <button class="th-rm-subtab-btn" onclick="rmFilterLayer2('Kiến trúc & Xây dựng', this)">Kiến trúc & Xây dựng</button>
                                <button class="th-rm-subtab-btn" onclick="rmFilterLayer2('Thiết kế & Media', this)">Thiết kế & Media</button>
                            @endif
                        </div>

                        <!-- Bảng Danh Sách -->
                        <div class="th-rm-table-wrap">
                            <table class="th-rm-table">
                                <thead>
                                    <tr>
                                        <th style="width: 50px; text-align: center;">Chọn</th>
                                        <th style="width: 45%;">Phần mềm & Giấy phép</th>
                                        <th>Phân loại</th>
                                        <th style="text-align: right;">Chi phí</th>
                                    </tr>
                                </thead>
                                <tbody id="rm-tbody">
                                    <!-- JS Đẩy Data vào đây -->
                                </tbody>
                            </table>
                        </div>

                        <!-- Nút CTA Mở Form Báo Giá -->
                        <div class="th-rm-cta-box" id="rm-cta-box">
                            <button class="th-rm-btn-submit" onclick="openContactFormFromRoadmap()">
                                Nhận báo giá giải pháp đã chọn <i class="fas fa-paper-plane"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <script>
                // Logic Đóng Mở Custom Smooth Modal
                function openSmoothRoadmapModal() {
                    const modal = document.getElementById('softwareRoadmapModal');
                    modal.style.display = 'flex';
                    // Trigger reflow
                    void modal.offsetWidth;
                    modal.classList.add('show');
                    document.body.style.overflow = 'hidden'; // Khóa cuộn trang nền
                }

                function closeSmoothRoadmapModal() {
                    const modal = document.getElementById('softwareRoadmapModal');
                    modal.classList.remove('show');
                    setTimeout(() => {
                        modal.style.display = 'none';
                        document.body.style.overflow = '';
                    }, 300); // Chờ hết CSS transition
                }

                // Chuyển từ Roadmap Modal sang Contact Modal (Form cũ)
                function openContactFormFromRoadmap() {
                    rmPrepareForm();
                    closeSmoothRoadmapModal();
                    // Đợi modal kia đóng hẳn mới bật modal form lên cho đỡ giật
                    setTimeout(() => {
                        $('#b2bContactModal').modal('show');
                    }, 350);
                }

                // ================= DATA LOGIC =================
                const coreSoftwares = [
                    { id: 'c4', name: 'Google Workspace, Canva, Notion', badge: 'Miễn phí', price: 0, period: '', cat: 'Lưu trữ & Sáng tạo', group: 'Nền tảng chung', note: 'Sử dụng Email trường (@edu.vn) để nâng cấp lên bản Education miễn phí.', url: 'https://workspace.google.com/education/', internal: false },
                    { id: 'c3', name: 'Phần mềm bản quyền Anti Virus', badge: 'Bảo mật', price: 150000, period: '/năm', cat: 'Bảo mật dữ liệu', group: 'Nền tảng chung', note: 'Chống virus từ USB in ấn bên ngoài và mã độc tống tiền.', url: '/phan-mem-ban-quyen-antivirus', internal: true },
                    { id: 'c2', name: 'Phần mềm bản quyền Office', badge: 'Cloud 1TB / Office', price: 300000, period: '/năm', cat: 'Văn phòng Offline', group: 'Nền tảng chung', note: 'Cung cấp Word, Excel, PowerPoint chuẩn không lỗi định dạng.', url: '/phan-mem-ban-quyen-office', internal: true },
                    { id: 'c1', name: 'Phần mềm bản quyền Windows', badge: 'Hệ điều hành', price: 2500000, period: '/vĩnh viễn', cat: 'Hệ điều hành', group: 'Nền tảng chung', note: 'Ưu tiên mua máy tính được tặng kèm Windows bản quyền tại Thanh Hương để tiết kiệm chi phí.', url: '/phan-mem-ban-quyen-windows', internal: true }
                ];

                const currentSlugMode = '{{ $currentSlug }}';
                let majorSoftwares = [];

                if (currentSlugMode === 'doanh-nghiep') {
                    majorSoftwares = [
                        { id: 'dn1', name: 'Phần mềm kế toán Hộ kinh doanh (ACMan/MISA)', badge: 'Theo quy định', price: 1500000, period: '/năm', cat: 'Kế toán HKD', group: 'Hộ kinh doanh', note: 'Đầy đủ sổ sách theo Thông tư 88/2021/TT-BTC, kết xuất báo cáo thuế trực tiếp.', url: '#', internal: false },
                        { id: 'dn2', name: 'Chữ ký số & Hóa đơn điện tử', badge: 'Dịch vụ bắt buộc', price: 1200000, period: '/năm', cat: 'Kê khai Thuế', group: 'Hộ kinh doanh', note: 'Gói cơ bản để phát hành hóa đơn điện tử máy tính tiền và nộp thuế online.', url: '#', internal: false },
                        
                        { id: 'dn3', name: 'Phần mềm Kế toán MISA AMIS / FAST', badge: 'Bản quyền', price: 3500000, period: '/năm', cat: 'Kế toán Doanh nghiệp', group: 'Doanh nghiệp SME', note: 'Quản lý tài chính, kho, công nợ. Tự động hóa nghiệp vụ kế toán chuyên sâu.', url: '#', internal: false },
                        { id: 'dn4', name: 'Microsoft 365 Business Standard', badge: 'Doanh nghiệp', price: 2500000, period: '/user/năm', cat: 'Văn phòng Đám mây', group: 'Doanh nghiệp SME', note: 'Email tên miền công ty bảo mật cao, Teams họp trực tuyến, 1TB lưu trữ nội bộ.', url: '#', internal: false },
                        
                        { id: 'dn5', name: 'Hệ thống Quản trị Tổng thể (ERP)', badge: 'Enterprise', price: 50000000, period: '/vĩnh viễn', cat: 'Quản trị Nguồn lực', group: 'Doanh nghiệp lớn', note: 'Giải pháp SAP/Oracle/Dynamics quản lý hợp nhất quy trình từ mua hàng đến sản xuất.', url: '#', internal: false },
                        { id: 'dn6', name: 'Phần mềm Quản lý Nhân sự (HRM)', badge: 'Enterprise', price: 15000000, period: '/năm', cat: 'Quản lý Nhân sự', group: 'Doanh nghiệp lớn', note: 'Chấm công tự động, tính lương phức tạp, đánh giá KPI nhân viên diện rộng.', url: '#', internal: false },
                        
                        { id: 'dn7', name: 'Hệ thống Quản lý văn bản (E-Office)', badge: 'Khối cơ quan', price: 20000000, period: '/vĩnh viễn', cat: 'Văn phòng điện tử', group: 'Cơ quan nhà nước', note: 'Số hóa quy trình làm việc, lưu trữ công văn, điều hành và trình ký điện tử an toàn.', url: '#', internal: false },
                        { id: 'dn8', name: 'Bảo mật Endpoint (Kaspersky Endpoint Security)', badge: 'Bảo mật Cấp cao', price: 800000, period: '/máy/năm', cat: 'Bảo mật Mạng lưới', group: 'Cơ quan nhà nước', note: 'Hệ thống phòng chống xâm nhập dữ liệu nhạy cảm cấp chính phủ.', url: '/phan-mem-ban-quyen-antivirus', internal: true }
                    ];
                } else {
                    majorSoftwares = [
                        { id: 'm1', name: 'Power BI, Excel Advanced', badge: 'Free / M365', price: 0, period: '', cat: 'Phân tích & Báo cáo', group: 'Kinh tế & Kế toán', note: 'Dùng PowerBI Desktop miễn phí để phân tích dữ liệu.', url: 'https://powerbi.microsoft.com/', internal: false },
                        { id: 'm2', name: 'MISA SME / AMIS', badge: 'Edu / Server Trường', price: 0, period: '', cat: 'Kế toán thực hành', group: 'Kinh tế & Kế toán', note: 'Thực hành kế toán máy trên key bản quyền nội bộ của trường.', url: 'https://amis.misa.vn/', internal: false },
                        { id: 'm3', name: 'JetBrains IDEs, GitHub Pack', badge: 'Miễn phí (Edu mail)', price: 0, period: '', cat: 'Lập trình & Server', group: 'Kỹ thuật & IT', note: 'Lấy đặc quyền Github Pack nhận Domain, Cloud server miễn phí.', url: 'https://education.github.com/pack', internal: false },
                        { id: 'm4', name: 'VMware Pro, Docker', badge: 'Miễn phí cá nhân', price: 0, period: '', cat: 'Ảo hóa', group: 'Kỹ thuật & IT', note: 'Cài máy ảo học Network, Linux không tốn phí bản quyền.', url: 'https://www.vmware.com/', internal: false },
                        { id: 'm5', name: 'Autodesk (AutoCAD, Revit)', badge: 'Miễn phí (Edu mail)', price: 0, period: '', cat: 'Bản vẽ Kỹ thuật 2D/3D', group: 'Kiến trúc & Xây dựng', note: 'Autodesk cấp miễn phí toàn bộ hệ sinh thái cho sinh viên.', url: 'https://www.autodesk.com/education/edu-software', internal: false },
                        { id: 'm6', name: 'SketchUp Pro', badge: 'Gói Sinh Viên', price: 1300000, period: '/năm', cat: 'Mô hình hóa 3D', group: 'Kiến trúc & Xây dựng', note: 'Bản quyền giá rẻ cho sinh viên kiến trúc dựng hình nhanh.', url: 'https://www.sketchup.com/en/plans-and-pricing#for-higher-education', internal: false },
                        { id: 'm7', name: 'Adobe Creative Cloud', badge: 'Giảm 60% (Gói HSSV)', price: 4800000, period: '/năm', cat: 'Đồ họa & Dựng phim', group: 'Thiết kế & Media', note: 'Bắt buộc dùng bản quyền để thiết kế không lỗi file.', url: '/phan-mem-ban-quyen-adobe', internal: false },
                        { id: 'm8', name: 'Figma', badge: 'Miễn phí (Edu mail)', price: 0, period: '', cat: 'Thiết kế UI/UX', group: 'Thiết kế & Media', note: 'Nền tảng thiết kế giao diện web/app chuẩn công nghiệp hiện nay.', url: 'https://www.figma.com/education/', internal: false }
                    ];
                }

                const allData = [...majorSoftwares, ...coreSoftwares]; 
                
                let currentLayer1 = 'Tất cả'; 
                let currentLayer2 = 'All Chuyên Ngành'; 
                let selectedSet = new Set(); 

                function renderTable() {
                    const tbody = document.getElementById('rm-tbody');
                    tbody.innerHTML = '';
                    
                    let filteredData = [];

                    // Logic Filter đảm bảo Core nằm dưới cùng
                    if (currentLayer1 === 'Tất cả') {
                        filteredData = [...majorSoftwares, ...coreSoftwares];
                    } else if (currentLayer1 === 'Nền tảng chung') {
                        filteredData = coreSoftwares;
                    } else if (currentLayer1 === 'Chuyên ngành') {
                        if (currentLayer2 === 'All Chuyên Ngành') {
                            let coreEssentials = coreSoftwares.filter(x => x.id === 'c1' || x.id === 'c2' || x.id === 'c3');
                            filteredData = [...majorSoftwares, ...coreEssentials];
                        } else {
                            let majors = majorSoftwares.filter(x => x.group === currentLayer2);
                            let coreEssentials = coreSoftwares.filter(x => x.id === 'c1' || x.id === 'c2' || x.id === 'c3');
                            filteredData = [...majors, ...coreEssentials];
                        }
                    }

                    filteredData.forEach(app => {
                        let isChecked = selectedSet.has(app.id) ? 'checked' : '';
                        let priceText = app.price === 0 ? 'Miễn phí' : new Intl.NumberFormat('vi-VN').format(app.price) + 'đ' + app.period;
                        let priceClass = app.price === 0 ? 'free' : 'paid';
                        let badgeClass = app.price === 0 ? 'free' : 'paid';

                        let linkAttr = app.internal ? '' : 'rel="nofollow" target="_blank"';
                        let linkTag = `<a href="${app.url}" class="th-rm-soft-name" ${linkAttr}>${app.name}</a>`;

                        tbody.innerHTML += `
                            <tr>
                                <td style="text-align: center;">
                                    <input type="checkbox" class="th-rm-checkbox" value="${app.id}" ${isChecked} onchange="toggleRow('${app.id}', this.checked)">
                                </td>
                                <td>
                                    ${linkTag}
                                    <span class="th-rm-badge ${badgeClass}">${app.badge}</span>
                                    <div class="th-rm-note">${app.note}</div>
                                </td>
                                <td>
                                    <span class="th-rm-soft-cat">${app.cat}</span>
                                    <span class="th-rm-soft-subcat">${currentLayer1 === 'Tất cả' || currentLayer1 === 'Nền tảng chung' ? app.group : 'Phân loại • ' + app.group}</span>
                                </td>
                                <td style="text-align: right;">
                                    <span class="th-rm-price-badge ${priceClass}">${priceText}</span>
                                </td>
                            </tr>
                        `;
                    });

                    updateStats();
                }

                function rmFilterLayer1(type, btnObj) {
                    currentLayer1 = type;
                    document.querySelectorAll('.th-rm-filter-btn').forEach(btn => btn.classList.remove('active'));
                    if (btnObj) btnObj.classList.add('active');

                    const subtabs = document.getElementById('rm-subtabs');
                    if (type === 'Chuyên ngành') {
                        subtabs.classList.add('show');
                        rmFilterLayer2('All Chuyên Ngành', document.querySelector('.th-rm-subtab-btn'));
                    } else {
                        subtabs.classList.remove('show');
                        renderTable();
                    }
                }

                function rmFilterLayer2(major, btnObj) {
                    currentLayer2 = major;
                    document.querySelectorAll('.th-rm-subtab-btn').forEach(btn => btn.classList.remove('active'));
                    if (btnObj) btnObj.classList.add('active');
                    renderTable();
                }

                function toggleRow(id, isChecked) {
                    if (isChecked) selectedSet.add(id); else selectedSet.delete(id);
                    updateStats();
                }

                function rmSelectAll(isSelectAll) {
                    document.querySelectorAll('.th-rm-checkbox').forEach(cb => {
                        let id = cb.value;
                        if(isSelectAll) { cb.checked = true; selectedSet.add(id); }
                        else { cb.checked = false; selectedSet.delete(id); }
                    });
                    updateStats();
                }

                function updateStats() {
                    let totalYear = 0;
                    let totalLifetime = 0;

                    selectedSet.forEach(id => {
                        let app = allData.find(x => x.id === id);
                        if(app) {
                            if (app.period === '/năm' || app.period === '/user/năm' || app.period === '/máy/năm') totalYear += app.price;
                            if (app.period === '/vĩnh viễn') totalLifetime += app.price;
                        }
                    });

                    document.getElementById('rm-selected-count').innerText = selectedSet.size;
                    document.getElementById('rm-total-year').innerHTML = new Intl.NumberFormat('vi-VN').format(totalYear) + ' <span>đ</span>';
                    document.getElementById('rm-total-lifetime').innerHTML = new Intl.NumberFormat('vi-VN').format(totalLifetime) + ' <span>đ</span>';
                    
                    let ctaBox = document.getElementById('rm-cta-box');
                    let hasPaidSoft = false;
                    selectedSet.forEach(id => {
                        let app = allData.find(x => x.id === id);
                        if(app && app.price > 0) hasPaidSoft = true;
                    });
                    ctaBox.style.display = hasPaidSoft ? 'block' : 'none';
                }

                function rmPrepareForm() {
                    let names = [];
                    selectedSet.forEach(id => {
                        let app = allData.find(x => x.id === id);
                        if(app && app.price > 0) names.push(app.name);
                    });
                    let textarea = document.getElementById('b2bNoteArea');
                    if(textarea) {
                        let prefixText = currentSlugMode === 'doanh-nghiep' ? "Tôi cần tư vấn/báo giá giải pháp phần mềm doanh nghiệp: " : "Tôi cần mua các phần mềm HSSV: ";
                        textarea.value = names.length > 0 ? prefixText + names.join(" + ") : "";
                    }
                }

                document.addEventListener('DOMContentLoaded', () => {
                    selectedSet.add('c1'); selectedSet.add('c2');
                    renderTable();
                });
            </script>

            <!-- ============================================================== -->
            <!-- MODAL FORM LIÊN HỆ TƯ VẤN (GIỮ NGUYÊN FORM CSS CỦA BẠN TRƯỚC ĐÓ)-->
            <!-- ============================================================== -->
            <style>#b2bContactModal .modal-content{border:none !important;border-radius:12px !important;overflow:hidden !important;box-shadow:0 10px 30px rgba(0,0,0,0.2) !important;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif !important;max-height:90vh !important;display:flex !important;flex-direction:column !important}#b2bContactModal .modal-header{background:#0159a0 !important;color:#fff !important;border-bottom:none !important;padding:16px 24px !important;display:flex !important;align-items:center !important;justify-content:space-between !important;flex-shrink:0 !important}#b2bContactModal .modal-title-wrap{display:flex !important;align-items:center !important;gap:12px !important}#b2bContactModal .modal-title-icon{font-size:28px !important;color:#fff !important;display:flex !important;align-items:center !important}#b2bContactModal .modal-title-icon i{color:#fff !important}#b2bContactModal .modal-title-text h5{margin:0 !important;font-weight:800 !important;font-size:18px !important;color:#fff !important;text-transform:uppercase !important}#b2bContactModal .modal-title-text p{margin:2px 0 0 0 !important;font-size:13px !important;color:rgba(255,255,255,0.9) !important;font-weight:500 !important}#b2bContactModal .close-btn{background:transparent !important;border:none !important;color:#fff !important;font-size:15px !important;font-weight:600 !important;cursor:pointer !important;opacity:0.9 !important;display:flex !important;align-items:center !important;gap:6px !important;outline:none !important}#b2bContactModal .close-btn i{color:#fff !important;font-size:16px !important}#b2bContactModal .close-btn:hover{opacity:1 !important}#b2bContactModal .modal-body{padding:24px !important;background:#fff !important;overflow-y:auto !important;flex:1 !important}#b2bContactModal .modal-body::-webkit-scrollbar{width:6px !important}#b2bContactModal .modal-body::-webkit-scrollbar-track{background:#f1f5f9 !important;border-radius:10px !important}#b2bContactModal .modal-body::-webkit-scrollbar-thumb{background:#cbd5e1 !important;border-radius:10px !important}.b2b-support-title{font-weight:800 !important;font-size:15px !important;color:#0159a0 !important;margin-bottom:16px !important;display:flex !important;align-items:center !important;gap:8px !important;text-transform:uppercase !important}.b2b-support-title i{color:#0159a0 !important;font-size:18px !important}.b2b-branch-grid{display:grid !important;grid-template-columns:1fr 1fr !important;gap:15px !important;margin-bottom:20px !important}.b2b-branch-card{background:#fff !important;border:1px solid #eaeaea !important;border-radius:8px !important;padding:15px !important}.b2b-branch-name{font-size:14px !important;font-weight:700 !important;color:#333 !important;margin-bottom:12px !important;display:flex !important;align-items:center !important;gap:8px !important}.b2b-branch-name i{color:#999 !important;font-size:14px !important}.b2b-branch-actions{display:flex !important;gap:10px !important}.b2b-btn-call,.b2b-btn-zalo{flex:1 !important;display:flex !important;align-items:center !important;justify-content:center !important;gap:6px !important;padding:8px 0 !important;border-radius:6px !important;font-size:13px !important;font-weight:600 !important;text-decoration:none !important;transition:0.2s !important;cursor:pointer !important}.b2b-btn-call{background:#f0f7ff !important;color:#0159a0 !important;border:1px solid #ddecff !important}.b2b-btn-call i{color:#0159a0 !important;font-size:13px !important;margin:0 !important}.b2b-btn-call:hover{background:#0159a0 !important;color:#fff !important;border-color:#0159a0 !important}.b2b-btn-call:hover i{color:#fff !important}.b2b-btn-zalo{background:#fff !important;color:#0159a0 !important;border:1px solid #eaeaea !important}.b2b-btn-zalo img{width:14px !important;height:14px !important;object-fit:contain !important;margin:0 !important;display:inline-block !important}.b2b-btn-zalo:hover{background:#f0f7ff !important;border-color:#ddecff !important}.b2b-premium-link{display:flex !important;align-items:center !important;justify-content:center !important;gap:8px !important;background:#fff !important;border:1px solid #eaeaea !important;color:#0159a0 !important;padding:12px !important;border-radius:30px !important;font-size:14px !important;font-weight:600 !important;text-decoration:none !important;margin-bottom:24px !important;transition:0.2s !important;width:100% !important;box-sizing:border-box !important}.b2b-premium-link i{color:#0159a0 !important;font-size:16px !important}.b2b-premium-link:hover{background:#f0f7ff !important;border-color:#0159a0 !important}.b2b-divider-wrap{position:relative !important;margin:30px 0 !important;text-align:center !important}.b2b-divider-line{border-top:1px dashed #cbd5e1 !important;position:absolute !important;top:50% !important;left:0 !important;right:0 !important;z-index:1 !important}.b2b-divider-text{background:#fff !important;padding:0 15px !important;color:#94a3b8 !important;font-size:12px !important;font-weight:700 !important;position:relative !important;z-index:2 !important;text-transform:uppercase !important;display:inline-block !important}.b2b-radio-row{display:flex !important;align-items:center !important;margin-bottom:20px !important;gap:20px !important}.b2b-radio-label{font-weight:700 !important;font-size:14px !important;color:#333 !important;margin:0 !important}.b2b-radio-custom{display:flex !important;align-items:center !important;gap:6px !important;cursor:pointer !important;font-size:14px !important;color:#333 !important;font-weight:500 !important;margin:0 !important}.b2b-radio-custom input[type="radio"]{width:18px !important;height:18px !important;accent-color:#0159a0 !important;cursor:pointer !important;margin:0 !important}.b2b-form-row{display:flex !important;gap:15px !important;margin-bottom:15px !important}.b2b-form-col{flex:1 !important}.b2b-form-group{margin-bottom:15px !important}.b2b-input-wrap{position:relative !important;display:flex !important;align-items:center !important;background:#f4f6f8 !important;border-radius:8px !important;overflow:hidden !important;border:1px solid transparent !important;transition:0.2s !important;width:100% !important}.b2b-input-wrap:focus-within{border-color:#0159a0 !important;background:#fff !important;box-shadow:0 0 0 3px rgba(1,89,160,0.1) !important}.b2b-input-icon{width:45px !important;text-align:center !important;display:flex !important;align-items:center !important;justify-content:center !important}.b2b-input-icon i{color:#888 !important;font-size:15px !important;margin:0 !important}.b2b-input-wrap:focus-within .b2b-input-icon i{color:#0159a0 !important}.b2b-input{flex:1 !important;width:100% !important;border:none !important;background:transparent !important;padding:12px 15px 12px 0 !important;font-size:14px !important;color:#333 !important;outline:none !important;font-family:inherit !important;box-shadow:none !important;margin:0 !important}.b2b-input::placeholder{color:#94a3b8 !important;font-weight:500 !important}textarea.b2b-input{resize:none !important;padding-top:12px !important}.b2b-submit-btn{width:100% !important;background:#0159a0 !important;color:#fff !important;border:none !important;padding:14px !important;border-radius:8px !important;font-size:15px !important;font-weight:800 !important;cursor:pointer !important;transition:0.3s !important;margin-top:10px !important;text-transform:uppercase !important;display:flex !important;align-items:center !important;justify-content:center !important;gap:8px !important;outline:none !important}.b2b-submit-btn i{color:#fff !important;font-size:15px !important;margin:0 !important}.b2b-submit-btn:hover{background:#004b87 !important;box-shadow:0 4px 12px rgba(1,89,160,0.3) !important;transform:translateY(-2px) !important}@media (max-width:768px){#b2bContactModal .modal-content{max-height:95vh !important}.b2b-branch-grid{grid-template-columns:1fr !important}.b2b-form-row{flex-direction:column !important;gap:15px !important}}</style>

            <div class="modal fade" id="b2bContactModal" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                    <div class="modal-content">
                        
                        <div class="modal-header">
                            <div class="modal-title-wrap">
                                <div class="modal-title-icon"><i class="far fa-handshake"></i></div>
                                <div class="modal-title-text">
                                    <h5>NHẬN TƯ VẤN PHẦN MỀM {{ $currentSlug === 'doanh-nghiep' ? 'DOANH NGHIỆP' : 'HỌC TẬP' }}</h5>
                                    <p>Cam kết giá tốt nhất - Phản hồi trong 15 phút</p>
                                </div>
                            </div>
                            <button type="button" class="close-btn" data-dismiss="modal" aria-label="Close">
                                <i class="fas fa-times"></i> Đóng
                            </button>
                        </div>
                        
                        <form action="#" method="POST" id="formB2bContact" style="margin:0; display: contents;">
                            {{ csrf_field() }}
                            <input type="hidden" name="config_id" value="{{ isset($config) ?$config->id : 1 }}">
                            
                            <div class="modal-body">
                                <div class="b2b-support-title"><i class="fas fa-headset"></i> HỖ TRỢ KHẨN CẤP QUA 4 CHI NHÁNH</div>
                                <div class="b2b-branch-grid">
                                    <div class="b2b-branch-card">
                                        <div class="b2b-branch-name"><i class="fas fa-map-marker-alt"></i> Hà Nội (Thái Hà)</div>
                                        <div class="b2b-branch-actions">
                                            <a href="tel:0969936777" class="b2b-btn-call"><i class="fas fa-phone-alt"></i> 096 993 6777</a>
                                            <a href="https://zalo.me/0969936777" target="_blank" class="b2b-btn-zalo"><img loading="lazy" src="/templates/laptopre/assets/images/zalo.png" alt="Zalo"> Zalo</a>
                                        </div>
                                    </div>
                                    <div class="b2b-branch-card">
                                        <div class="b2b-branch-name"><i class="fas fa-map-marker-alt"></i> TP.HCM (Tân Bình)</div>
                                        <div class="b2b-branch-actions">
                                            <a href="tel:0345674889" class="b2b-btn-call"><i class="fas fa-phone-alt"></i> 0345 674 889</a>
                                            <a href="https://zalo.me/0345674889" target="_blank" class="b2b-btn-zalo"><img loading="lazy" src="/templates/laptopre/assets/images/zalo.png" alt="Zalo"> Zalo</a>
                                        </div>
                                    </div>
                                    <div class="b2b-branch-card">
                                        <div class="b2b-branch-name"><i class="fas fa-map-marker-alt"></i> Đà Nẵng (Hàm Nghi)</div>
                                        <div class="b2b-branch-actions">
                                            <a href="tel:0949121368" class="b2b-btn-call"><i class="fas fa-phone-alt"></i> 0949 12 1368</a>
                                            <a href="https://zalo.me/0949121368" target="_blank" class="b2b-btn-zalo"><img loading="lazy" src="/templates/laptopre/assets/images/zalo.png" alt="Zalo"> Zalo</a>
                                        </div>
                                    </div>
                                    <div class="b2b-branch-card">
                                        <div class="b2b-branch-name"><i class="fas fa-map-marker-alt"></i> Đà Nẵng (Thái Thị Bôi)</div>
                                        <div class="b2b-branch-actions">
                                            <a href="tel:0968886363" class="b2b-btn-call"><i class="fas fa-phone-alt"></i> 096 888 63 63</a>
                                            <a href="https://zalo.me/0968886363" target="_blank" class="b2b-btn-zalo"><img loading="lazy" src="/templates/laptopre/assets/images/zalo.png" alt="Zalo"> Zalo</a>
                                        </div>
                                    </div>
                                </div>

                                <a href="/ban-hang-doanh-nghiep" target="_blank" class="b2b-premium-link">
                                    <i class="fas fa-medal"></i> Xem quyền lợi dành riêng cho Doanh nghiệp & Đại lý
                                </a>

                                <div class="b2b-divider-wrap">
                                    <div class="b2b-divider-line"></div>
                                    <span class="b2b-divider-text">HOẶC ĐIỀN FORM TƯ VẤN</span>
                                </div>
                                
                                <div class="b2b-radio-row">
                                    <span class="b2b-radio-label">Danh xưng:</span>
                                    <label class="b2b-radio-custom"><input type="radio" name="gender" value="Anh" checked><span>Anh</span></label>
                                    <label class="b2b-radio-custom"><input type="radio" name="gender" value="Chị"><span>Chị</span></label>
                                </div>

                                <div class="b2b-form-row">
                                    <div class="b2b-form-col">
                                        <div class="b2b-input-wrap"><div class="b2b-input-icon"><i class="far fa-user"></i></div><input type="text" name="fullname" class="b2b-input" placeholder="Họ và tên (*)" required></div>
                                    </div>
                                    <div class="b2b-form-col">
                                        <div class="b2b-input-wrap"><div class="b2b-input-icon"><i class="fas fa-phone-alt"></i></div><input type="tel" name="phone" class="b2b-input" placeholder="Số điện thoại (*)" required></div>
                                    </div>
                                </div>

                                <div class="b2b-form-group">
                                    <div class="b2b-input-wrap"><div class="b2b-input-icon"><i class="far fa-building"></i></div><input type="text" name="company" class="b2b-input" placeholder="Tên Công ty / Trường học / Tổ chức"></div>
                                </div>

                                <div class="b2b-form-group">
                                    <div class="b2b-input-wrap"><div class="b2b-input-icon"><i class="fas fa-hashtag"></i></div><input type="text" name="masothue" class="b2b-input" placeholder="Mã số thuế (Tùy chọn)"></div>
                                </div>

                                <div class="b2b-form-group">
                                    <div class="b2b-input-wrap"><div class="b2b-input-icon"><i class="far fa-envelope"></i></div><input type="email" name="email" class="b2b-input" placeholder="Email nhận báo giá (Tùy chọn)"></div>
                                </div>
                                
                                <div class="b2b-form-group">
                                    <div class="b2b-input-wrap" style="align-items: flex-start;"><div class="b2b-input-icon" style="padding-top: 14px;"><i class="far fa-comment-dots"></i></div><textarea name="note" id="b2bNoteArea" class="b2b-input" rows="3" placeholder="Ghi chú thêm..."></textarea></div>
                                </div>

                                <button type="button" class="b2b-submit-btn" onclick="SubmitCustomerRegister()">
                                    <i class="far fa-paper-plane"></i> GỬI YÊU CẦU NGAY
                                </button>
                                
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <script>
                function SubmitCustomerRegister() {
                    let form = $('#formB2bContact');
                    let name = form.find('input[name="fullname"]').val().trim();
                    let phone = form.find('input[name="phone"]').val().trim();
                    if (!name || phone.length < 9) { alert('Vui lòng nhập đủ Họ tên và SĐT!'); return; }
                    
                    let btn = form.find('.b2b-submit-btn');
                    let oldText = btn.html();
                    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> ĐANG GỬI...');

                    $.ajax({
                        url: "{{ route('ajax.b2b.contact') }}", type: 'POST', data: form.serialize(),
                        success: function(res) {
                            alert(res.message || 'Gửi yêu cầu thành công!');
                            form[0].reset(); $('#b2bContactModal').modal('hide');
                            btn.prop('disabled', false).html(oldText);
                        },
                        error: function() { alert('Lỗi kết nối mạng!'); btn.prop('disabled', false).html(oldText); }
                    });
                }
            </script>

            <div class="filter-criteria-wrapper mt-5">
                
                <div id="active-filters-area" class="filter-row active-row" style="display: none;">
                    <div class="filter-label text-primary">Đang chọn:</div>
                    <div class="filter-items-container align-items-center">
                        <div id="filter-tags" class="d-inline-flex flex-wrap" style="gap: 8px;"></div>
                        <button type="button" class="btn btn-sm text-danger p-0 ml-2 font-weight-bold" onclick="clearAllFilters()" style="font-size: 13px;"><u>Xóa tất cả</u></button>
                    </div>
                </div>

                <div class="filter-row">
                    <div class="filter-label">Khoảng giá:</div>
                    <div class="filter-items-container">
                        <div class="filter-item-box filter-item" id="filter-muc-gia">
                            <div class="radio-grid-box inline-radio-price">
                                
                                <label class="">
                                    <input type="radio" class="d-none" name="muc-gia" value="duoi-500-nghin"
                                        onclick="handleModalFilterChange(this, 'muc-gia', 'Dưới 500.000đ', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>Dưới 500k</span>
                                </label>

                                <label class="">
                                    <input type="radio" class="d-none" name="muc-gia" value="tu-500-1-trieu"
                                        onclick="handleModalFilterChange(this, 'muc-gia', '500đ - 1 Triệu', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>500k - 1 Triệu</span>
                                </label>

                                <label class="">
                                    <input type="radio" class="d-none" name="muc-gia" value="tu-1-3-trieu"
                                        onclick="handleModalFilterChange(this, 'muc-gia', '1 - 3 Triệu', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>1 - 3 Triệu</span>
                                </label>

                                <label class="">
                                    <input type="radio" class="d-none" name="muc-gia" value="tu-3-5-trieu"
                                        onclick="handleModalFilterChange(this, 'muc-gia', '3 - 5 Triệu', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>3 - 5 Triệu</span>
                                </label>

                                <label class="">
                                    <input type="radio" class="d-none" name="muc-gia" value="tu-5-10-trieu"
                                        onclick="handleModalFilterChange(this, 'muc-gia', '5 - 10 Triệu', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>5 - 10 Triệu</span>
                                </label>

                                <label class="">
                                    <input type="radio" class="d-none" name="muc-gia" value="tren-10-trieu"
                                        onclick="handleModalFilterChange(this, 'muc-gia', 'Trên 10 Triệu', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>Trên 10 Triệu</span>
                                </label>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <form method="get" id="filter-form" style="display: contents;">
                <div class="tgdd-filter-container border-box-radius p-2">
                    <div class="tgdd-sort-row">
                        <span class="tgdd-sort-title d-none d-md-inline-block">Sắp xếp theo:</span>
                        
                        @php $currentSort = ''; @endphp
                        
                        <label class="tgdd-sort-btn filter-sort-chip">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="noi-bat" 
                                onclick="handleChipClick(this, 'sap-xep-theo', 'Nổi bật', 'filter-sort-chip', null)"> Nổi bật
                        </label>
                        <i class="ellipse"></i>
                        <label class="tgdd-sort-btn filter-sort-chip {{ $currentSort == 'ban-chay' ? 'active' : '' }}">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="ban-chay" {{ $currentSort == 'ban-chay' ? 'checked' : '' }} 
                                onclick="handleChipClick(this, 'sap-xep-theo', 'Bán chạy', 'filter-sort-chip', null)"> Bán chạy
                        </label>
                        <i class="ellipse"></i>
                        <label class="tgdd-sort-btn filter-sort-chip {{ $currentSort == 'giam-gia' ? 'active' : '' }}">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="giam-gia" {{ $currentSort == 'giam-gia' ? 'checked' : '' }} 
                                onclick="handleChipClick(this, 'sap-xep-theo', 'Giảm giá', 'filter-sort-chip', null)"> Giảm giá
                        </label>
                        <i class="ellipse"></i>
                        <label class="tgdd-sort-btn filter-sort-chip {{ $currentSort == 'moi' ? 'active' : '' }}">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="moi" {{ $currentSort == 'moi' ? 'checked' : '' }} 
                                onclick="handleChipClick(this, 'sap-xep-theo', 'Mới', 'filter-sort-chip', null)"> Mới
                        </label>
                        <i class="ellipse"></i>

                        <div class="tgdd-dropdown-wrapper" onclick="togglePopup(event, 'popup-gia')">
                            <span id="label-gia" class="tgdd-sort-text">Giá <i class="fas fa-caret-down ml-1"></i></span>
                            <div id="popup-gia" class="simple-popup">
                                <label class="filter-sort-popup-chip">
                                    <input type="radio" class="d-none" name="sap-xep-theo" value="gia-thap" 
                                        onclick="handleChipClick(this, 'sap-xep-theo', 'Giá thấp đến cao', null, 'popup-gia'); closeAllPopups();"> Giá thấp đến cao
                                </label>
                                <label class="filter-sort-popup-chip">
                                    <input type="radio" class="d-none" name="sap-xep-theo" value="gia-cao" 
                                        onclick="handleChipClick(this, 'sap-xep-theo', 'Giá cao xuống thấp', null, 'popup-gia'); closeAllPopups();"> Giá cao xuống thấp
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <div class="category-products-wrapper bg-white border-box-radius mb-3 p-md-4 shadow-sm">
                <h1 class="th-cat-page-h1">{{ isset($category) && $category ? (method_exists($category, 'tr') ? $category->tr('name') : $category->name) : '' }}</h1>
                @php $arr = "["; @endphp

                @if (isset($all_products) && $all_products->count() > 0)
                    <div class="product-grid" id="related-products">
                        @foreach ($all_products as $key => $product)
                            @if($key <= 9)
                                @php $arr .= "'$product->id',"; @endphp
                            @endif
                            @php
                                $activeColor = $product->color ? ($product->color->where('active', 1)->first() ?? $product->color->first()) : null;
                                $activeConfig = ($activeColor && $activeColor->config) ? ($activeColor->config->where('active', 1)->first() ?? $activeColor->config->first()) : null;
                            @endphp
                            @if ($activeConfig)
                                @php
                                    $price = (float) ($activeConfig->price ?? 0);
                                    $pro_price = (float) ($activeConfig->price_promotion ?? 0);
                                    $effectivePro = ($pro_price > 0) ? $pro_price : $price;
                                    $paramSlugs = $product->parameter ? $product->parameter->pluck('slug_value')->implode(',') : '';
                                    $displayClass = $key < 20 ? '' : 'd-none';
                                    $discountValue = ($price > 0 && $effectivePro > 0 && $price > $effectivePro) ? ($price - $effectivePro) : 0;
                                    $dataAttrsHtml = 'data-params="' . e($paramSlugs) . '" data-price="' . e($effectivePro) . '" data-discount="' . e($discountValue) . '" data-condition="' . e((string) $product->condition) . '" data-status="' . e((string) $product->status) . '" data-flashsale="' . e((string) $product->flash_sale) . '" data-created="' . e((string) strtotime($product->created_at)) . '"';
                                @endphp
                                @include('layout.product-card', [
                                    'product' => $product,
                                    'cardColor' => $activeColor,
                                    'activeConfig' => $activeConfig,
                                    'cardImage' => $product->picture,
                                    'showInStock' => true,
                                    'extraClasses' => 'js-product-item ' . $displayClass,
                                    'dataAttrsHtml' => $dataAttrsHtml,
                                ])
                            @endif
                        @endforeach
                    </div>

                    <div class="view-more-container mt-4 pt-3 justify-content-center" id="pagination-container">
                        @php 
                            $limit = 20; 
                            $remaining = isset($count_products) ? max(0, $count_products - $limit) : 0; 
                        @endphp
                        
                        @if($remaining > 0)
                            <button type="button" class="btn-load-more" id="btn-load-more" onclick="loadMore()">
                                Xem thêm <span id="remaining-count">{{ $remaining }}</span> sản phẩm <i class="fas fa-caret-down ml-2"></i>
                            </button>
                        @endif
                    </div>
                @else
                    <div class="empty-state-container text-center py-5">
                        <img loading="lazy" src="{{ asset('templates/laptopre/assets/images/noti-search.png') }}" alt="Không tìm thấy sản phẩm" class="mb-4 mx-auto d-block" style="max-width: 130px; opacity: 0.85;">
                        <h3 class="empty-title mb-2" style="font-size: 20px; font-weight: 700; color: #0159a0;">Rất tiếc, không tìm thấy sản phẩm phù hợp!</h3>
                        <p class="empty-desc text-muted mb-4" style="font-size: 15px;">Chúng tôi không tìm thấy thiết bị nào khớp với các tiêu chí lọc của bạn. Vui lòng thử lại.</p>
                        <button type="button" class="btn btn-outline-primary px-4 py-2 font-weight-bold" style="border-radius: 8px;" onclick="clearAllFilters()">
                            <i class="fas fa-undo-alt mr-2"></i> Xóa tất cả bộ lọc
                        </button>
                    </div>
                @endif
            </div>

            <!-- SEO BÊN DƯỚI CÙNG -->
            @include('laptop.partials._category_bottom_banner')

            <div class="features-section border-box-radius">
                <div class="features-grid">
                    <div class="feature-item">
                        <div class="feature-icon"><img loading="lazy" src="/templates/laptopre/assets/images/thuonghieu.png" alt="Icon"></div>
                        <div class="feature-text"><p class="feature-title">Thương hiệu đảm bảo</p><p class="feature-desc">Nhập khẩu, bảo hành chính hãng</p></div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon"><img loading="lazy" src="/templates/laptopre/assets/images/doi-tra.png" alt="Icon"></div>
                        <div class="feature-text"><p class="feature-title">Đổi trả dễ dàng</p><p class="feature-desc">Theo chính sách đổi trả tại Thanh Hương</p></div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon"><img loading="lazy" src="/templates/laptopre/assets/images/giao-hang.png" alt="Icon"></div>
                        <div class="feature-text"><p class="feature-title">Giao hàng miễn phí</p><p class="feature-desc">Trên toàn quốc</p></div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon"><img loading="lazy" src="/templates/laptopre/assets/images/chat-luong.png" alt="Icon"></div>
                        <div class="feature-text"><p class="feature-title">Sản phẩm chất lượng</p><p class="feature-desc">Đảm bảo tương thích và độ bền cao</p></div>
                    </div>
                </div>
            </div>
        </div>
    </main>

<!-- JAVASCRIPT BỘ LỌC GRID CŨ TỪ SOURCE GỐC (KHÔNG THAY ĐỔI) -->
<script type="text/javascript">
    let selectedFilters = {};
    let currentVisibleLimit = 20;
    const limitStep = 20;
    let allProductCards = [];

    document.addEventListener('DOMContentLoaded', function() {
        allProductCards = $('.js-product-item').toArray();
        
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.forEach((value, key) => {
            const radio = document.querySelector(`input[name="${key}"][value="${value}"]`);
            if (radio) radio.checked = true;
        });

        document.querySelectorAll('#filter-form input[type="radio"], .filter-criteria-wrapper input[type="radio"]').forEach(function(radio) {
            if (radio.checked && radio.value !== '' && radio.value !== 'tat-ca') {
                const groupName = radio.getAttribute('name');
                if (!['sap-xep-theo', 'sap-xep-gia'].includes(groupName)) {
                    const label = radio.closest('label');
                    const span = label.querySelector('span');
                    const textValue = span ? span.textContent.trim() : label.textContent.replace(/\(\d+\)/g, '').trim(); 
                    
                    selectedFilters[groupName] = textValue;
                    label.classList.add('active');
                    const filterItem = document.getElementById('filter-' + groupName);
                    if(filterItem) filterItem.classList.add('has-value');
                }
            }
        });

        updateActiveFilterTags();
        renderFilteredProducts(false, true); 

        document.addEventListener('click', function(event) {
            if (!event.target.closest('.filter-item')) {
                document.querySelectorAll('.filter-item').forEach(item => item.classList.remove('active'));
            }
        });
    });

    function getCurrentActiveSlugs() {
        let activeSlugs = {};
        Object.keys(selectedFilters).forEach(key => {
            if (['sap-xep-theo', 'sap-xep-gia'].includes(key)) return;
            let val = $('input[name="'+key+'"]:checked').val();
            if (val) activeSlugs[key] = val;
        });
        return activeSlugs;
    }

    function isProductMatch($card, testSlugs) {
        let paramsAttr = $card.attr('data-params');
        let params = paramsAttr ? paramsAttr.toLowerCase().split(',').map(s => s.trim()) : [];
        let productPrice = parseFloat($card.attr('data-price')) || 0;

        return Object.keys(testSlugs).every(key => {
            let val = testSlugs[key].toLowerCase().trim();
            if (!val) return true;
            
            if (key === 'muc-gia') {
                switch(val) {
                    case 'duoi-500-nghin':   return productPrice < 500000;
                    case 'tu-500-1-trieu':  return productPrice >= 500000 && productPrice <= 1000000;
                    case 'tu-1-3-trieu':  return productPrice > 1000000 && productPrice <= 3000000;
                    case 'tu-3-5-trieu':  return productPrice > 3000000 && productPrice <= 5000000;
                    case 'tu-5-10-trieu':  return productPrice > 5000000 && productPrice <= 10000000;
                    case 'tren-10-trieu':   return productPrice > 10000000;
                    default: return true;
                }
            }
            return params.some(p => p === val || p.includes(val));
        });
    }

    function updateFilterCounts(currentSlugs) {
        $('.filter-criteria-wrapper input[type="radio"], .tgdd-needs-row input[type="radio"]').each(function() {
            let $radio =$(this);
            let groupName = $radio.attr('name');
            let val = $radio.val();

            if (['sap-xep-theo', 'sap-xep-gia'].includes(groupName)) return;
            if (!val || val === 'tat-ca') return;

            let testSlugs = Object.assign({}, currentSlugs);
            testSlugs[groupName] = val; 

            let count = 0;
            allProductCards.forEach(card => {
                if (isProductMatch($(card), testSlugs)) count++;
            });

            let $label =$radio.closest('label');
            let $countSpan =$label.find('.filter-count');
            
            if ($countSpan.length === 0) {$label.append('<span class="filter-count text-danger" style="font-size: 13px; font-weight: bold; margin-left: 4px;"></span>');
                $countSpan =$label.find('.filter-count');
            }
            
            $countSpan.text(`(${count})`);

            if (count === 0) {
                $label.css('opacity', '0.4');             } else {$label.css('opacity', '1');
            }
        });
    }

    function toggleFilter(filterId) {
        const currentItem = document.getElementById(filterId);
        if(!currentItem) return;
        const isActive = currentItem.classList.contains('active');
        document.querySelectorAll('.filter-item').forEach(item => item.classList.remove('active'));
        if (!isActive) currentItem.classList.add('active');
    }

    function updateActiveFilterTags() {
        let html = '';
        let hasFilter = false;

        Object.keys(selectedFilters).forEach(key => {
            if (['sap-xep-theo', 'sap-xep-gia'].includes(key)) return;
            
            let text = selectedFilters[key]; 
            hasFilter = true;
            html += `<span class="badge p-2 d-inline-flex align-items-center" style="font-size: 13px; font-weight: normal; background: #e6f3ff; color: #0159a0; border: 1px solid #0159a0; border-radius: 4px;">
                        ${text} 
                        <i class="fas fa-times ml-2" style="cursor:pointer;" onclick="clearFilter('${key}', 'filter-${key}')"></i>
                    </span>`;
        });

        $('#filter-tags').html(html);
        if(hasFilter) {
            $('#active-filters-area').css('display', 'flex');
        } else {
            $('#active-filters-area').hide();
        }
    }

    function clearFilter(paramName, elementId) {
        let $input =$(`input[name="${paramName}"]`);
        $input.prop('checked', false);$input.closest('label').removeClass('active');
        delete selectedFilters[paramName]; 
        if (elementId) { $(`#${elementId}`).removeClass('has-value active'); }
        updateActiveFilterTags();
        resetAndFilter(); 
    }

    function clearAllFilters() {
        if (window.location.search) { window.location.href = window.location.pathname; return; }
        $('input[type="radio"]').prop('checked', false);
        $('.filter-item, .radio-grid-box label, .filter-need-chip').removeClass('has-value active');
        selectedFilters = {};
        updateActiveFilterTags();
        resetAndFilter();
    }

    function applyAndViewResults() {
        document.querySelectorAll('.filter-item').forEach(item => item.classList.remove('active'));
        resetAndFilter(); 
    }

    function renderFilteredProducts(isAppending = false, isInitial = false) {
        const $grid =$('#related-products');
        const $paginateContainer =$('#pagination-container');
        const $btnLoadMore =$('#btn-load-more');
        
        let hasActiveFilters = Object.keys(selectedFilters).length > 0;

        if (!isInitial) {
            if (!isAppending) {
                $paginateContainer.hide();$grid.html('<div class="col-12 text-center py-5" style="grid-column: 1/-1;"><i class="fas fa-spinner fa-spin fa-2x" style="color: #0159a0;"></i><div class="mt-2 text-muted">Đang tải dữ liệu...</div></div>');
            } else {
                $btnLoadMore.html('<i class="fas fa-spinner fa-spin"></i> Đang tải...').prop('disabled', true);
            }
        }

        setTimeout(() => {
            let matched = [];
            let currentSlugs = getCurrentActiveSlugs();
            
            let sortValue = 'noi-bat';
            if ($('input[name="sap-xep-gia"]:checked').length) {
                sortValue = $('input[name="sap-xep-gia"]:checked').val();
            } else if ($('input[name="sap-xep-theo"]:checked').length) {
                sortValue = $('input[name="sap-xep-theo"]:checked').val();
            }

            allProductCards.forEach(card => {
                if (isProductMatch($(card), currentSlugs)) {
                    matched.push(card);
                }
            });

            matched.sort((a, b) => {
                let statusA = parseInt($(a).data('status'));
                let statusB = parseInt($(b).data('status'));
                const getStatusWeight = (st) => {
                    if (st === 1) return 5; if (st === 2) return 4; 
                    if (st === 3) return 3; if (st === 4) return 2; if (st === 0) return 1; return 0;
                };

                let weightA = getStatusWeight(statusA);
                let weightB = getStatusWeight(statusB);

                if (weightA !== weightB) return weightB - weightA; 

                let priceA = parseFloat($(a).data('price')) || 0;
                let priceB = parseFloat($(b).data('price')) || 0;
                let conditionA = parseFloat($(a).data('condition')) || 0;
                let conditionB = parseFloat($(b).data('condition')) || 0;
                let discountA = parseFloat($(a).data('discount')) || 0;
                let discountB = parseFloat($(b).data('discount')) || 0;
                let flashsaleA = parseFloat($(a).data('flashsale')) || 0;
                let flashsaleB = parseFloat($(b).data('flashsale')) || 0;
                let createdA = parseFloat($(a).data('created')) || 0;
                let createdB = parseFloat($(b).data('created')) || 0;

                switch (sortValue) {
                    case 'ban-chay': return flashsaleB - flashsaleA;
                    case 'giam-gia': return discountB - discountA;
                    case 'moi':      return createdB - createdA;
                    case 'gia-thap': return priceA - priceB;
                    case 'gia-cao':  return priceB - priceA;
                    case 'noi-bat':
                    default:         return conditionB - conditionA;
                }
            });

            if (!isInitial || hasActiveFilters) {
                $grid.empty();
                
                if (matched.length === 0) {
                    $grid.html(`
                        <div class="col-12 text-center py-5" style="grid-column: 1/-1;">
                            <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Không tìm thấy sản phẩm nào phù hợp với tiêu chí lọc.</p>
                            <button type="button" class="btn btn-outline-primary px-4 py-2 mt-3 font-weight-bold" style="border-radius: 8px;" onclick="clearAllFilters()">
                                <i class="fas fa-undo-alt mr-2"></i> Xóa tất cả bộ lọc
                            </button>
                        </div>
                    `);
                } else {
                    matched.slice(0, currentVisibleLimit).forEach(card => {
                        $(card).removeClass('d-none');$grid.append(card);
                    });
                }
            }
            
            let remaining = matched.length - currentVisibleLimit;
            if (remaining > 0) {
                $paginateContainer.show();$btnLoadMore.html(`Xem thêm <span id="remaining-count">${remaining}</span> sản phẩm <i class="fas fa-caret-down ml-2"></i>`).prop('disabled', false);
            } else {
                $paginateContainer.hide();
            }

            updateFilterCounts(currentSlugs);
            
        }, isInitial ? 0 : 300);
    }

    function togglePopup(event, popupId) {
        event.stopPropagation(); 
        let popup = document.getElementById(popupId);
        closeAllPopups();
        if (popup) { popup.classList.toggle('show'); }
    }

    function closeAllPopups() {
        document.querySelectorAll('.simple-popup.show').forEach(function(popup) { popup.classList.remove('show'); });
    }

    document.addEventListener('click', function(event) {
        if (!event.target.closest('.tgdd-dropdown-wrapper')) { closeAllPopups(); }
    });

    function handleModalFilterChange(inputElement, groupName, textValue, elementId) {
        const labelsInGroup = document.querySelectorAll(`input[name="${groupName}"]`);
        labelsInGroup.forEach(radio => {
            if(radio.closest('label')) radio.closest('label').classList.remove('active');
        });

        if (selectedFilters[groupName] === textValue) {
            inputElement.checked = false;
            delete selectedFilters[groupName];
            const filterItem = document.getElementById(elementId);
            if (filterItem) filterItem.classList.remove('has-value');
        } else {
            inputElement.checked = true;
            inputElement.closest('label').classList.add('active');
            selectedFilters[groupName] = textValue;
            const filterItem = document.getElementById(elementId);
            if (filterItem) filterItem.classList.add('has-value');
        }
        updateActiveFilterTags();
    }

    function handleChipClick(inputElement, groupName, textValue, chipClass, popupId) {
        if (groupName === 'sap-xep-theo' || inputElement.name === 'sap-xep-gia') {
            $('input[name="sap-xep-theo"]').prop('checked', false).closest('label').removeClass('active');
            $('input[name="sap-xep-gia"]').prop('checked', false).closest('label').removeClass('active');
            
            let $labelGia =$('#label-gia');
            if ($labelGia.length) {$labelGia.removeClass('active').html('Giá <i class="fas fa-caret-down ml-1"></i>');
            }
            
            inputElement.checked = true;
            if (inputElement.closest('label')) inputElement.closest('label').classList.add('active');
            
            if (popupId || inputElement.name === 'sap-xep-gia') {
                if ($labelGia.length) {$labelGia.addClass('active').html(textValue + ' <i class="fas fa-caret-down ml-1"></i>');
                }
            }
        } else {
            const labelsInGroup = document.querySelectorAll(`input[name="${groupName}"]`);
            labelsInGroup.forEach(radio => {
                if(radio.closest('label')) radio.closest('label').classList.remove('active');
            });
            
            if (selectedFilters[groupName] === textValue) {
                inputElement.checked = false;
                delete selectedFilters[groupName];
            } else {
                inputElement.checked = true;
                if(inputElement.closest('label')) inputElement.closest('label').classList.add('active');
                selectedFilters[groupName] = textValue;
            }
            updateActiveFilterTags();
        }
        resetAndFilter();
    }

    function resetAndFilter() {
        currentVisibleLimit = limitStep;
        renderFilteredProducts(false, false);
    }

    function loadMore() {
        currentVisibleLimit += limitStep;
        renderFilteredProducts(true, false);
    }
</script>
@stop
@section('header')
    @php
        $isSoftEn = (function_exists('current_locale') && current_locale() === 'en');
        $fallbackSoftTitle = $currentSlug === 'doanh-nghiep'
            ? ($isSoftEn ? 'Licensed Business Software Solutions | Thanh Huong Technology' : 'Phần mềm bản quyền cho Doanh nghiệp chính hãng | Thanh Hương Technology')
            : ($isSoftEn ? 'Licensed Student Software & Study Deals | Thanh Huong Technology' : 'Phần mềm bản quyền cho Học sinh - Sinh viên giá ưu đãi | Thanh Hương Technology');
        $fallbackSoftDesc = $currentSlug === 'doanh-nghiep'
            ? ($isSoftEn ? 'Genuine licensed enterprise software (Microsoft 365, Windows, Antivirus, Accounting) with VAT invoice and technical support.' : 'Cung cấp giải pháp phần mềm bản quyền chính hãng cho doanh nghiệp: Microsoft 365, Windows, Antivirus, xuất hóa đơn VAT, hỗ trợ triển khai tận nơi.')
            : ($isSoftEn ? 'Licensed software roadmap and genuine Office, Windows, Adobe, and Antivirus packages for students at Thanh Huong Technology.' : 'Danh mục phần mềm bản quyền chính hãng giá tốt cho học sinh, sinh viên: Windows, Office, Adobe, Antivirus kèm tư vấn tối ưu chi phí.');
        $resolvedSoftTitle = trim(strip_tags((string) ($category->tr('title_seo') ?? '')));
        if ($resolvedSoftTitle === '') {
            $resolvedSoftTitle = trim(strip_tags((string) ($category->tr('name') ?? ''))) ?: $fallbackSoftTitle;
            if (mb_strlen($resolvedSoftTitle) < 35) {
                $resolvedSoftTitle = $fallbackSoftTitle;
            }
        }
        $resolvedSoftDesc = trim(strip_tags((string) ($category->tr('description_seo') ?? ''))) ?: $fallbackSoftDesc;
    @endphp
    <title>{{ $resolvedSoftTitle }}</title>
    <meta name="keywords" content="{{ $category->tr('name') ?: $resolvedSoftTitle }}" />
    <meta name="news_keywords" content="{{ $category->tr('name') ?: $resolvedSoftTitle }}" />
    <meta name="description" content="{{ $resolvedSoftDesc }}"/>
    <meta property="og:title" content="{{ $resolvedSoftTitle }}" />
    <meta property="og:description" content="{{ $resolvedSoftDesc }}" />
    <meta property="og:image" content= "{{ url('/upload/' . ($category->image_cate ?: 'category/no-image.png')) }}" />
    <meta property="og:url" itemprop="url" content="{{ url()->current() }}">
    <meta property="og:type" content="website" />
    <meta itemprop="name" content="Thanh Hương Technology" />
    <meta itemprop="description" content="{{ $resolvedSoftDesc }}" />
    <meta itemprop="image" content= "/upload/{{ $category->image_cate ?: 'category/no-image.png' }}" />
    <!-- Og Image -->
    <meta property="og:image:secure_url" content="/upload/{{ $category->image_cate ?: 'category/no-image.png' }}" />
    <meta property="og:image:type" content="image/png" />
    <meta property="og:image:width" content="1200" />
    <meta property="og:image:height" content="627" />   
    <meta property="og:image:alt" content="{{ $resolvedSoftTitle }}" />
    
    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/category.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/slide.css') }}">
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "BreadcrumbList",
  "itemListElement": [
    {
      "@type": "ListItem",
      "position": 1,
      "name": "Trang chủ",
      "item": "{{ url('/') }}"
    }
    @if($parent)
    ,{
      "@type": "ListItem",
      "position": 2,
      "name": "{{ $parent->name }}",
      "item": "{{ url('/' . $parent->slug) }}"
    },
    {
      "@type": "ListItem",
      "position": 3,
      "name": "{{ $category->name }}",
      "item": "{{ url()->current() }}"
    }
    @else
    ,{
      "@type": "ListItem",
      "position": 2,
      "name": "{{ $category->name }}",
      "item": "{{ url()->current() }}"
    }
    @endif
  ]
}
</script>
@stop

@section('dynamic')
    <script>
        dataLayer.push({
            'event': 'view_search',
            'remarketing_data': {      
               'ecomm_prodid': {!! rtrim(isset($arr) ?$arr : "[", ", ") !!}],
               'ecomm_pagetype': 'searchresults'
            }
       });
    </script>
@endsection