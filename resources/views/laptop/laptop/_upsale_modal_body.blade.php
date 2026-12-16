<div class="z-modal-toolbar">
    <div class="z-modal-tabs-wrapper">
        @foreach($upsaleGroups as $groupKey => $groupItems)
            @php
                $rawLabel = $upsaleTabLabels[$groupKey] ?? $groupKey;
                $cleanGroupName = preg_replace('/^[0-9.]+\s*/', '', $rawLabel);
            @endphp
            <button type="button"
                    class="z-tab-btn {{ $loop->first ? 'active' : '' }}"
                    data-group="{{ $groupKey }}"
                    data-target="tab-upsale-{{ $groupKey }}">
                <span>{{ $cleanGroupName }}</span>
                <span class="z-tab-count">{{ $groupItems->count() }}</span>
            </button>
        @endforeach
    </div>
    <div class="z-modal-search-wrap" id="zModalSearchWrap">
        <i class="fas fa-search"></i>
        <input type="text" id="zModalSearchInput" class="z-modal-search-input" placeholder="{{ ui('product.upsale_search_placeholder', 'Tìm nhanh theo tên sản phẩm mua kèm...') }}" autocomplete="off">
        <button type="button" id="zModalSearchClear" class="z-modal-search-clear" style="display:none;" aria-label="Clear">&times;</button>
    </div>
</div>

<div class="modal-body p-0 z-modal-body-scroll">
    @foreach($upsaleGroups as $groupKey => $groupItems)
        <div class="z-tab-content {{ $loop->first ? 'active' : '' }}"
            id="tab-upsale-{{ $groupKey }}"
            data-group="{{ $groupKey }}">

            @foreach($groupItems as $key => $upItem)
                @php
                    $cfg = $upItem->config;
                    $prod = $cfg->color->product ?? null;
                @endphp
                @if($cfg && $prod)
                    @php
                        $itemName = $cfg->tr('name') ?: $prod->tr('name');
                        $originPrice = (int) $upItem->origin_price;
                        $dealPrice   = (int) $upItem->calculated_upsale_price;
                        $savedAmount = max(0, $originPrice - $dealPrice);
                        $badgeText   = '';
                        if ($savedAmount > 0) {
                            $badgeText = ($upItem->discount_type === 'percent')
                                ? '-' . rtrim(rtrim(number_format($upItem->discount_value, 1, '.', ''), '0'), '.') . '%'
                                : '-' . number_format($savedAmount, 0, ',', '.') . 'đ';
                        }

                        $itemCountdownIso = '';
                        if (!empty($upItem->countdown_at)) {
                            try {
                                $dtItem = \Carbon\Carbon::parse($upItem->countdown_at);
                                if ($dtItem->isFuture()) {
                                    $itemCountdownIso = $dtItem->format('Y-m-d\TH:i:s');
                                }
                            } catch (\Exception $e) {
                                $itemCountdownIso = '';
                            }
                        }

                        $detailUrl = function_exists('locale_url')
                            ? locale_url(route('laptop.laptop.detail', ['type' => $prod->type, 'detail' => $cfg->slug ?: $prod->slug], false))
                            : route('laptop.laptop.detail', ['type' => $prod->type, 'detail' => $cfg->slug ?: $prod->slug]);
                    @endphp

                    <div class="z-modal-item-card {{ $key == 0 ? 'selected' : '' }}"
                        data-config-id="{{ $cfg->id }}"
                        data-search-text="{{ mb_strtolower($itemName) }}"
                        onclick="selectModalCard(this)">

                        <input type="radio"
                            name="modal_upsale_{{ $groupKey }}"
                            class="z-modal-radio"
                            value="{{ $cfg->id }}"
                            data-group="{{ $groupKey }}"
                            data-name="{{ $itemName }}"
                            data-img="/upload/{{ $prod->picture ?? '' }}"
                            data-hot="{{ $upItem->is_hot ? '1' : '0' }}"
                            data-price="{{ number_format($dealPrice, 0, ',', '.') }}đ"
                            data-raw-price="{{ $dealPrice }}"
                            data-oldprice="{{ number_format($originPrice, 0, ',', '.') }}đ"
                            data-raw-oldprice="{{ $originPrice }}"
                            data-badge-text="{{ $badgeText }}"
                            data-saved="{{ $savedAmount }}"
                            data-countdown="{{ $itemCountdownIso }}"
                            data-link="{{ $detailUrl }}"
                            {{ $key == 0 ? 'checked' : '' }}>

                        <div class="z-modal-card-top">
                            <div class="z-modal-badges">
                                @if($upItem->is_hot)
                                    <span class="z-badge-hot"><i class="fas fa-fire"></i> HOT</span>
                                @endif
                                @if(!empty($badgeText))
                                    <span class="z-badge-save">{{ $badgeText }}</span>
                                @endif
                            </div>
                            <span class="z-radio-circle"><i class="fas fa-check"></i></span>
                        </div>

                        <div class="z-modal-card-mid">
                            <div class="z-modal-img-wrap">
                                <img src="/upload/{{ $prod->picture ?? '' }}"
                                    alt="{{ $itemName }}"
                                    class="z-modal-item-img"
                                    loading="lazy">
                            </div>
                            <a href="{{ $detailUrl }}"
                            target="_blank"
                            class="z-modal-item-name"
                            onclick="event.stopPropagation()"
                            title="{{ $itemName }}">
                                {{ $itemName }}
                            </a>

                            <!-- ĐỒNG HỒ COUNTDOWN TRONG TỪNG CARD MODAL (ẨN NẾU RỖNG) -->
                            <div class="z-modal-countdown js-upsale-countdown"
                                data-countdown="{{ $itemCountdownIso }}"
                                style="{{ !empty($itemCountdownIso) ? '' : 'display:none;' }}">
                                <i class="fas fa-stopwatch"></i>
                                <span>{{ ui('product.upsale_left', 'Còn:') }} <strong data-role="timer">--:--:--</strong></span>
                            </div>
                        </div>

                        <div class="z-modal-card-bottom">
                            <div class="z-modal-prices">
                                <span class="z-modal-item-price">{{ number_format($dealPrice, 0, ',', '.') }}đ</span>
                                @if($originPrice > $dealPrice)
                                    <span class="z-modal-item-old-price">{{ number_format($originPrice, 0, ',', '.') }}đ</span>
                                @endif
                            </div>

                            <span class="z-modal-pick-pill">
                                <span class="pick-idle">{{ ui('product.upsale_pick', 'Chọn') }}</span>
                                <span class="pick-active"><i class="fas fa-check"></i> {{ ui('product.upsale_picked', 'Đã chọn') }}</span>
                            </span>
                        </div>
                    </div>
                @endif
            @endforeach

            <div class="z-modal-empty-search" style="display:none;">
                <i class="fas fa-search"></i>
                <p>{{ ui('product.upsale_no_match', 'Không tìm thấy sản phẩm phù hợp trong nhóm này.') }}</p>
            </div>
        </div>
    @endforeach
</div>
