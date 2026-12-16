<?php

namespace App\Support;

use Illuminate\Http\Request;

class BranchCatalog
{
    public const COOKIE_NAME = 'th_branch';

    /**
     * Canonical list of all 4 Thanh Huong showrooms nationwide.
     */
    public static function all(bool $isEn = false): array
    {
        return [
            [
                'key'         => 'dn-ham-nghi',
                'short_vi'    => 'ĐN · 143 Hàm Nghi',
                'short_en'    => 'Da Nang · Ham Nghi',
                'title_vi'    => 'Đà Nẵng · 143 Hàm Nghi',
                'title_en'    => 'Da Nang · 143 Ham Nghi',
                'address_vi'  => '143 Hàm Nghi, Q. Thanh Khê, Đà Nẵng',
                'address_en'  => '143 Ham Nghi, Thanh Khe, Da Nang',
                'phone'       => '0949 121 368',
                'note_label'  => 'Đà Nẵng - 143 Hàm Nghi, Thanh Khê (0949 121 368)',
            ],
            [
                'key'         => 'dn-thai-thi-boi',
                'short_vi'    => 'ĐN · 24 Thái Thị Bôi',
                'short_en'    => 'Da Nang · Thai Thi Boi',
                'title_vi'    => 'Đà Nẵng · 24 Thái Thị Bôi',
                'title_en'    => 'Da Nang · 24 Thai Thi Boi',
                'address_vi'  => '24 Thái Thị Bôi, Q. Thanh Khê, Đà Nẵng',
                'address_en'  => '24 Thai Thi Boi, Thanh Khe, Da Nang',
                'phone'       => '096 888 63 63',
                'note_label'  => 'Đà Nẵng - 24 Thái Thị Bôi, Thanh Khê (096 888 63 63)',
            ],
            [
                'key'         => 'hn-thai-ha',
                'short_vi'    => 'Hà Nội · Thái Hà',
                'short_en'    => 'Hanoi · Thai Ha',
                'title_vi'    => 'Hà Nội · 178 Thái Hà',
                'title_en'    => 'Hanoi · 178 Thai Ha',
                'address_vi'  => '22 ngõ 178 Thái Hà, Đống Đa, Hà Nội',
                'address_en'  => '22 Alley 178 Thai Ha, Dong Da, Hanoi',
                'phone'       => '096 993 6777',
                'note_label'  => 'Hà Nội - 22 ngõ 178 Thái Hà, Đống Đa (096 993 6777)',
            ],
            [
                'key'         => 'hcm-bay-hien',
                'short_vi'    => 'TP.HCM · 51 Đường A4',
                'short_en'    => 'HCMC · 51 A4 St.',
                'title_vi'    => 'TP.HCM · 51 Đường A4',
                'title_en'    => 'HCMC · 51 A4 St.',
                'address_vi'  => '51 đường A4, P. Bảy Hiền, TP.HCM',
                'address_en'  => '51 A4 St., Bay Hien Ward, HCMC',
                'phone'       => '0345 674 889',
                'note_label'  => 'TP.HCM - 51 đường A4, P. Bảy Hiền (0345 674 889)',
            ],
        ];
    }

    public static function find(string $key): ?array
    {
        $norm = strtolower(trim($key));
        if ($norm === '') {
            return null;
        }
        foreach (self::all(false) as $branch) {
            if ($branch['key'] === $norm) {
                return $branch;
            }
        }
        return null;
    }

    /**
     * Resolve customer-selected branch key/object from explicit form input or session cookie.
     */
    public static function resolveFromRequest(Request $request): ?array
    {
        $candidates = [
            $request->input('th_selected_branch'),
            $request->input('selected_branch'),
            $request->cookie(self::COOKIE_NAME),
            $_COOKIE[self::COOKIE_NAME] ?? null,
        ];

        foreach ($candidates as $cand) {
            if (!is_string($cand) || trim($cand) === '') {
                continue;
            }
            $branch = self::find($cand);
            if ($branch !== null) {
                return $branch;
            }
        }

        return null;
    }

    /**
     * Idempotently append customer-chosen branch info to any note/message string.
     */
    public static function appendNote(Request $request, ?string $baseNote, string $prefix = 'Chi nhánh khách chọn'): string
    {
        $clean = trim((string) $baseNote);
        $branch = self::resolveFromRequest($request);
        if (!$branch) {
            return $clean;
        }

        $tag = '[' . $prefix . ': ' . $branch['note_label'] . ']';
        if (stripos($clean, $prefix . ':') !== false || strpos($clean, $branch['note_label']) !== false) {
            return $clean;
        }

        return $clean !== '' ? ($clean . "\n" . $tag) : $tag;
    }
}
