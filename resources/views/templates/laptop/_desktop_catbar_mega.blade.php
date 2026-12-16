@php
  $allChildren = $dbCat->child ? $dbCat->child : collect();
  $validGroups = $allChildren->filter(function ($g) {
      return $g->child && $g->child->count() > 0;
  })->values();
  if ($validGroups->isEmpty()) {
      $validGroups = $allChildren->values();
  }
  $groupCount = $validGroups->count();
  if ($groupCount === 1) {
      $megaGridClass = 'th-mega-cols-1';
      $megaWrapClass = 'is-mega-w1';
  } elseif ($groupCount === 2) {
      $megaGridClass = 'th-mega-cols-2';
      $megaWrapClass = 'is-mega-w2';
  } else {
      $megaGridClass = 'th-mega-cols-3';
      $megaWrapClass = '';
  }
@endphp
@php
  $megaAlignClass = (!empty($isRightEdge) && $megaWrapClass !== '') ? ' is-mega-right' : '';
@endphp
<div class="th-catbar-mega {{ $megaWrapClass }}{{ $megaAlignClass }}" role="region" aria-label="{{ $dbCat->tr('name') }}">
  <div class="th-catbar-mega-inner">
    <div class="th-mega-groups-grid {{ $megaGridClass }}">
      @foreach ($validGroups as $children)
        <div class="th-mega-tgdd-group">
          <div class="th-mega-group-hd">
            <h5 class="th-mega-heading">
              <a href="{{ locale_url('/' . ltrim((string) $children->slug, '/')) }}">{{ $children->tr('name') }}</a>
            </h5>
            <a href="{{ locale_url('/' . ltrim((string) $children->slug, '/')) }}" class="th-mega-more">
              {{ ui('common.view_all', 'Xem tất cả') }} <i class="fas fa-chevron-right" aria-hidden="true"></i>
            </a>
          </div>
          @if ($children->child && $children->child->count() > 0)
            @php
              $resolvedTiles = [];
              $nonBrandSrcFreq = [];
              foreach ($children->child as $child) {
                  $v = th_mobile_tile_visual($child, $dbCat, $all_brands ?? null, true);
                  if (($v['type'] ?? '') === 'img' && empty($v['is_brand']) && !empty($v['src'])) {
                      $nonBrandSrcFreq[$v['src']] = ($nonBrandSrcFreq[$v['src']] ?? 0) + 1;
                  }
                  $resolvedTiles[] = ['child' => $child, 'tile' => $v];
              }
            @endphp
            <div class="th-mega-tgdd-grid">
              @foreach ($resolvedTiles as $pair)
                @php
                  $child = $pair['child'];
                  $vTile = $pair['tile'];
                  $tileSlug = ltrim((string) $child->slug, '/');
                  $isClonePhoto = (($vTile['type'] ?? '') === 'img' && empty($vTile['is_brand']) && !empty($vTile['src']) && ($nonBrandSrcFreq[$vTile['src']] ?? 0) >= 2);
                @endphp
                <a href="{{ locale_url('/' . $tileSlug) }}" class="th-mega-tgdd-tile" data-icon-slot="{{ $tileSlug }}">
                  <span class="th-mega-tgdd-ico">
                    @if(!$isClonePhoto && ($vTile['type'] ?? '') === 'img' && !empty($vTile['src']))
                      <img src="{{ $vTile['src'] }}" alt="{{ $child->tr('name') }}" width="64" height="42" loading="lazy" decoding="async"
                           onerror="this.style.display='none';if(this.nextElementSibling)this.nextElementSibling.style.display='inline-flex';">
                      <span class="th-mega-tgdd-fb" style="display:none;">{!! $vTile['icon_html'] ?? '<i class="fas fa-tag"></i>' !!}</span>
                    @else
                      <span class="th-mega-tgdd-fb">{!! $vTile['icon_html'] ?? '<i class="fas fa-tag"></i>' !!}</span>
                    @endif
                  </span>
                  <span class="th-mega-tgdd-lbl">{{ $child->tr('name') }}</span>
                </a>
              @endforeach
            </div>
          @endif
        </div>
      @endforeach
    </div>
  </div>
</div>
