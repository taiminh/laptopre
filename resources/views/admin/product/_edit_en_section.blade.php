@php
    $enTrans = \App\Model\ProductTranslation::where('product_id', $product->id)->where('locale', 'en')->first();
    $hasEnTrans = $enTrans && (trim((string) $enTrans->name) !== '' || trim((string) $enTrans->detail) !== '');
@endphp

{{-- Nội dung & Trạng thái Tiếng Anh (EN) --}}
<div class="col-12" id="enEdit">
    <div class="container">
        <div id="accordion">
            <div class="card">
                <div class="card-header" id="headingEN">
                    <h5 class="mb-0">
                        <button class="btn btn-link btn-collapse" data-toggle="collapse"
                            data-target="#collapseEN" aria-expanded="false"
                            aria-controls="collapseEN">
                            <i class="fas fa-language" aria-hidden="true"></i>
                            <span>Nội dung Tiếng Anh (EN)</span>
                            @if ($hasEnTrans)
                                <span class="badge badge-success ml-2" style="font-size: 12px; padding: 4px 9px;">Đã có bản EN</span>
                            @else
                                <span class="badge badge-secondary ml-2" style="font-size: 12px; padding: 4px 9px;">Chưa dịch EN</span>
                            @endif
                        </button>
                    </h5>
                </div>

                <div id="collapseEN"
                    class="collapse {{ Session::has('enEdit') ? 'show' : '' }}"
                    aria-labelledby="headingEN">
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 pb-3 border-bottom" style="gap: 10px;">
                            <div>
                                @if ($hasEnTrans)
                                    <span class="text-success font-weight-bold">
                                        <i class="fas fa-check-circle mr-1"></i> Sản phẩm đã có bản dịch Tiếng Anh
                                    </span>
                                    @if ($enTrans->translated_at)
                                        <span class="text-muted ml-2" style="font-size: 13px;">
                                            (Cập nhật: {{ \Carbon\Carbon::parse($enTrans->translated_at)->format('d/m/Y H:i') }})
                                        </span>
                                    @endif
                                @else
                                    <span class="text-warning font-weight-bold">
                                        <i class="fas fa-exclamation-triangle mr-1"></i> Chưa có bản dịch Tiếng Anh — ngoài trang `/en/...` đang dùng tạm Tiếng Việt.
                                    </span>
                                @endif
                            </div>

                            <button type="button" class="btn btn-primary btn-sm" id="btnTranslateProductEn" style="font-size: 13.5px; padding: 7px 14px;">
                                <i class="fas fa-magic mr-1"></i> Dịch AI tự động sang Tiếng Anh
                            </button>
                        </div>

                        <div id="enProductAlert" class="alert d-none mb-3"></div>

                        <form action="{{ route('admin.product.editEn', $product->id) }}" method="post">
                            @csrf
                            <div class="row">
                                <div class="form-group col-md-6">
                                    <label class="font-weight-bold">Tên sản phẩm (EN):</label>
                                    <input type="text" class="form-control" name="en_name" id="en_name"
                                           placeholder="English product title..."
                                           value="{{ optional($enTrans)->name }}">
                                </div>
                                <div class="form-group col-md-6">
                                    <label class="font-weight-bold">Đường dẫn / Slug (EN):</label>
                                    <input type="text" class="form-control" name="en_slug" id="en_slug"
                                           placeholder="Auto-generated if blank..."
                                           value="{{ optional($enTrans)->slug }}">
                                </div>
                                <div class="form-group col-md-6">
                                    <label class="font-weight-bold">SEO Title / Header (EN):</label>
                                    <input type="text" class="form-control" name="en_header" id="en_header"
                                           placeholder="English SEO header..."
                                           value="{{ optional($enTrans)->header }}">
                                </div>
                                <div class="form-group col-md-6">
                                    <label class="font-weight-bold">SEO Keywords (EN):</label>
                                    <input type="text" class="form-control" name="en_keyword" id="en_keyword"
                                           placeholder="English keywords..."
                                           value="{{ optional($enTrans)->keyword }}">
                                </div>
                                <div class="form-group col-md-12">
                                    <label class="font-weight-bold">Mô tả SEO (EN):</label>
                                    <textarea class="form-control" rows="3" name="en_description" id="en_description"
                                              placeholder="English meta description...">{{ optional($enTrans)->description }}</textarea>
                                </div>
                                <div class="form-group col-md-6">
                                    <label class="font-weight-bold">Nội dung khuyến mãi (EN):</label>
                                    <input type="text" class="form-control" name="en_promo" id="en_promo"
                                           value="{{ optional($enTrans)->promo }}">
                                </div>
                                <div class="form-group col-md-6">
                                    <label class="font-weight-bold">Text khuyến mãi màu đỏ (EN):</label>
                                    <input type="text" class="form-control" name="en_event" id="en_event"
                                           value="{{ optional($enTrans)->event }}">
                                </div>

                                @for ($ci = 1; $ci <= 5; $ci++)
                                    @php $cf = 'config_public_' . $ci; @endphp
                                    <div class="form-group col-md-4">
                                        <label class="font-weight-bold">Cấu hình chung {{ $ci }} (EN):</label>
                                        <input type="text" class="form-control" name="en_{{ $cf }}" id="en_{{ $cf }}"
                                               placeholder="VI: {{ $product->$cf }}"
                                               value="{{ optional($enTrans)->$cf }}">
                                    </div>
                                @endfor

                                <div class="form-group col-md-12">
                                    <label class="font-weight-bold">Bài viết chi tiết sản phẩm (EN - hỗ trợ HTML):</label>
                                    <textarea class="form-control" rows="10" name="en_detail" id="en_detail"
                                              placeholder="English product description / article HTML...">{{ optional($enTrans)->detail }}</textarea>
                                </div>

                                <div class="form-group col-md-12 d-flex flex-wrap align-items-center justify-content-between" style="gap: 10px;">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="en_is_locked" name="en_is_locked" value="1"
                                               {{ optional($enTrans)->is_locked ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="en_is_locked">
                                            Khóa bản dịch thủ công (không cho Cron AI tự động ghi đè)
                                        </label>
                                    </div>
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-save mr-1"></i> Lưu bản Tiếng Anh (EN)
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var $ = window.jQuery;
    if (!$) return;
    $('#btnTranslateProductEn').on('click', function() {
        var $btn = $(this);
        var $alert = $('#enProductAlert');
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Đang dịch AI...');
        $alert.addClass('d-none').removeClass('alert-success alert-danger');

        $.ajax({
            url: "{{ route('admin.product.translateEn', $product->id) }}",
            type: 'POST',
            data: { _token: '{{ csrf_token() }}' },
            success: function(res) {
                $btn.prop('disabled', false).html('<i class="fas fa-magic mr-1"></i> Dịch AI tự động sang Tiếng Anh');
                if (res && res.success && res.data) {
                    var d = res.data;
                    if (d.name !== undefined) $('#en_name').val(d.name);
                    if (d.slug !== undefined) $('#en_slug').val(d.slug);
                    if (d.header !== undefined) $('#en_header').val(d.header);
                    if (d.keyword !== undefined) $('#en_keyword').val(d.keyword);
                    if (d.description !== undefined) $('#en_description').val(d.description);
                    if (d.promo !== undefined) $('#en_promo').val(d.promo);
                    if (d.event !== undefined) $('#en_event').val(d.event);
                    if (d.detail !== undefined) $('#en_detail').val(d.detail);
                    for (var i = 1; i <= 5; i++) {
                        if (d['config_public_' + i] !== undefined) {
                            $('#en_config_public_' + i).val(d['config_public_' + i]);
                        }
                    }
                    $('#peEnStatusBadge').removeClass('pe-badge-neutral').addClass('pe-badge-indigo').html('<i class="fas fa-globe"></i> Đã có Tiếng Anh (EN)');
                    $alert.removeClass('d-none').addClass('alert-success').text(res.message || 'Đã dịch và lưu bản Tiếng Anh thành công!');
                } else {
                    $alert.removeClass('d-none').addClass('alert-danger').text((res && res.message) || 'Không thể dịch tự động.');
                }
            },
            error: function(xhr) {
                $btn.prop('disabled', false).html('<i class="fas fa-magic mr-1"></i> Dịch AI tự động sang Tiếng Anh');
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Lỗi kết nối dịch AI.';
                $alert.removeClass('d-none').addClass('alert-danger').text(msg);
            }
        });
    });
});
</script>
