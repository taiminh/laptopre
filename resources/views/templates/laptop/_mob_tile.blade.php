@php
    $visual = th_mobile_tile_visual($tileItem, $parentCategory ?? null, $all_brands ?? null, true);
    $fallbackIcon = $visual['icon_html'] ?? '<i class="fas fa-tag"></i>';
@endphp
<a href="{{ locale_url('/' . $tileItem->slug) }}" class="th-mob-tile">
  @if($visual['type'] === 'img' && !empty($visual['src']))
    <div class="th-mob-tile-img {{ !empty($visual['is_brand']) ? 'is-brand-logo' : '' }}">
      <img src="{{ $visual['src'] }}"
           alt="{{ $tileItem->tr('name') }}"
           width="{{ !empty($visual['is_brand']) ? 76 : 56 }}"
           height="{{ !empty($visual['is_brand']) ? 32 : 46 }}"
           loading="lazy"
           decoding="async"
           onload="this.parentElement.classList.add('is-loaded')"
           onerror="var p=this.parentElement;p.classList.remove('is-brand-logo');p.classList.add('is-fallback');this.remove()">
      <span class="th-mob-tile-fb">{!! $fallbackIcon !!}</span>
    </div>
  @else
    <div class="th-mob-tile-ico">{!! $fallbackIcon !!}</div>
  @endif
  <span>{{ $tileItem->tr('name') }}</span>
</a>
