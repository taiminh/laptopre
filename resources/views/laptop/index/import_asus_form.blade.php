
<div class="container mt-5 mb-5" style="min-height: 60vh;">
    <div class="row justify-content-center">
        <div class="col-md-7">
            <div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
                
                <div class="card-header text-white text-center py-3" style="background: linear-gradient(135deg, #0159a0, #003d73);">
                    <h4 class="mb-0" style="font-weight: 700;"><i class="fas fa-file-excel mr-2"></i>Cập nhật giá ASUS hàng loạt</h4>
                </div>
                
                <div class="card-body p-4 p-md-5">
                    
                    @if(session('error'))
                        <div class="alert alert-danger" style="border-radius: 8px; font-size: 14px;">
                            <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('error') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger" style="border-radius: 8px; font-size: 14px;">
                            <i class="fas fa-exclamation-triangle mr-1"></i> {{ $errors->first() }}
                        </div>
                    @endif

                    <!-- Sử dụng url()->current() để POST thẳng lại vào chính đường dẫn GET hiện tại -->
                    <form action="{{ url()->current() }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        
                        <div class="form-group mb-4">
                            <label style="font-weight: 600; color: #1e293b; font-size: 15px;">Chọn file Excel (.xlsx, .xls)</label>
                            
                            <div class="custom-file mt-2">
                                <input type="file" name="excel_file" class="custom-file-input" id="customFile" accept=".xlsx, .xls" required>
                                <label class="custom-file-label" for="customFile" data-browse="Chọn file" style="color: #64748b;">Chưa có file nào được chọn...</label>
                            </div>
                            
                            <div class="mt-3 p-3" style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px;">
                                <small class="form-text text-muted m-0" style="font-size: 13px; line-height: 1.5;">
                                    <i class="fas fa-info-circle text-primary"></i> <strong>Lưu ý cấu trúc file:</strong>
                                    <br>- Hệ thống sẽ tự động bỏ qua dòng đầu tiên (dòng tiêu đề).
                                    <br>- <strong>Cột A:</strong> Mã sản phẩm (Mã SKU).
                                    <br>- <strong>Cột C:</strong> Giá bán khuyến mãi.
                                </small>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-block text-white py-3 mt-4" style="background: #0159a0; border-radius: 10px; font-weight: bold; font-size: 15px; box-shadow: 0 4px 12px rgba(1, 89, 160, 0.2);" onclick="this.innerHTML='<i class=\'fas fa-spinner fa-spin mr-2\'></i> Đang đồng bộ dữ liệu...'; this.style.pointerEvents='none'; this.form.submit();">
                            <i class="fas fa-cloud-upload-alt mr-2"></i> BẮT ĐẦU CẬP NHẬT GIÁ
                        </button>
                        
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // JS: Tự động đổi tên "Chưa có file nào..." thành tên file thực tế vừa được khách chọn
    document.querySelector('.custom-file-input').addEventListener('change', function(e) {
        var fileName = document.getElementById("customFile").files[0].name;
        var nextSibling = e.target.nextElementSibling;
        nextSibling.innerText = fileName;
        nextSibling.style.color = '#0159a0';
        nextSibling.style.fontWeight = '600';
    });
</script>