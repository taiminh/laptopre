@php $langCode = strtolower((string) ($code ?? 'vi')); @endphp
@if($langCode === 'vi')
<svg class="th-flag-svg th-flag-vi" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false">
  <circle cx="12" cy="12" r="12" fill="#DA251D"/>
  <polygon points="12,5.8 13.392,10.084 17.897,10.084 14.252,12.732 15.644,17.016 12,14.368 8.356,17.016 9.748,12.732 6.103,10.084 10.608,10.084" fill="#FFCD00"/>
</svg>
@elseif($langCode === 'en')
<svg class="th-flag-svg th-flag-en" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false">
  <rect width="24" height="24" fill="#012169"/>
  <path d="M0,0 L24,24 M24,0 L0,24" stroke="#FFFFFF" stroke-width="4.4"/>
  <path d="M0,0 L24,24 M24,0 L0,24" stroke="#C8102E" stroke-width="2.2"/>
  <path d="M12,0 V24 M0,12 H24" stroke="#FFFFFF" stroke-width="6.8"/>
  <path d="M12,0 V24 M0,12 H24" stroke="#C8102E" stroke-width="3.8"/>
</svg>
@else
<span class="th-flag-fallback">{{ strtoupper($langCode) }}</span>
@endif
