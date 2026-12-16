@if(isset($activeParamGroup) && $activeParamGroup && $activeParamGroup->child && $activeParamGroup->child->count() > 0)
    @php
        $subGroupSlug = (string) $activeParamGroup->slug_name;
        $subGroupLabel = method_exists($activeParamGroup, 'tr')
            ? ($activeParamGroup->tr('value') ?: $activeParamGroup->tr('name'))
            : ($activeParamGroup->value ?: $activeParamGroup->name);
        $activeSubVal = strtolower(trim((string) request()->get($subGroupSlug, '')));
    @endphp
    <div class="filter-row">
        <div class="filter-label">{{ $subGroupLabel }}:</div>
        <div class="filter-items-container">
            <div class="filter-item-box filter-item{{ $activeSubVal !== '' ? ' has-value' : '' }}" id="filter-{{ $subGroupSlug }}">
                <div class="radio-grid-box inline-radio-price">
                    @foreach($activeParamGroup->child->sortBy('position') as $subChild)
                        @php
                            $childLabel = method_exists($subChild, 'tr') ? $subChild->tr('value') : $subChild->value;
                            $childVal = (string) $subChild->slug_value;
                            $isSubChecked = ($activeSubVal !== '' && $activeSubVal === strtolower(trim($childVal)));
                            $filterIdArg = 'filter-' . $subGroupSlug;
                        @endphp
                        @if($childVal !== '')
                            <label class="{{ $isSubChecked ? 'active' : '' }}">
                                <input type="radio" class="d-none" name="{{ $subGroupSlug }}" value="{{ $childVal }}" {{ $isSubChecked ? 'checked' : '' }}
                                    onclick="handleModalFilterChange(this, @json($subGroupSlug), @json($childLabel), @json($filterIdArg)); applyAndViewResults();">
                                <span>{{ $childLabel }}</span>
                            </label>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endif
