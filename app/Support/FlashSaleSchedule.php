<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Kịch bản Flash Sale chuẩn Thế Giới Di Động (GMT+7):
 * - 3 khung giờ vàng cố định mỗi ngày + 1 khung Đêm mở bán sớm (không bao giờ chết đếm 00:00:00):
 *     09:00 – 12:00 (Sáng Giá Sốc)
 *     12:00 – 18:00 (Trưa & Chiều Deal Hot)
 *     18:00 – 22:00 (Tối Săn Deal Khủng)
 *     22:00 – 09:00 hôm sau (Flash Sale Đêm · Mở bán sớm)
 */
class FlashSaleSchedule
{
    /**
     * Tính khung giờ đang diễn ra, thời điểm kết thúc (Unix timestamp) và danh sách slots hiển thị.
     *
     * @param  bool  $isEn
     * @return array
     */
    public static function currentState($isEn = false)
    {
        $now = Carbon::now('Asia/Ho_Chi_Minh');
        $hour = (int) $now->format('G');
        $today = $now->copy()->startOfDay();

        // 3 khung giờ vàng ban ngày
        $daySlots = [
            [
                'key'      => 'slot-09',
                'time'     => '09:00 – 12:00',
                'short'    => '09:00',
                'start_h'  => 9,
                'end_h'    => 12,
                'start_ts' => $today->copy()->setTime(9, 0, 0)->timestamp,
                'end_ts'   => $today->copy()->setTime(12, 0, 0)->timestamp,
            ],
            [
                'key'      => 'slot-12',
                'time'     => '12:00 – 18:00',
                'short'    => '12:00',
                'start_h'  => 12,
                'end_h'    => 18,
                'start_ts' => $today->copy()->setTime(12, 0, 0)->timestamp,
                'end_ts'   => $today->copy()->setTime(18, 0, 0)->timestamp,
            ],
            [
                'key'      => 'slot-18',
                'time'     => '18:00 – 22:00',
                'short'    => '18:00',
                'start_h'  => 18,
                'end_h'    => 22,
                'start_ts' => $today->copy()->setTime(18, 0, 0)->timestamp,
                'end_ts'   => $today->copy()->setTime(22, 0, 0)->timestamp,
            ],
        ];

        $isNightSlot = ($hour >= 22 || $hour < 9);
        $activeSlot = null;
        $slotsOut = [];

        if ($isNightSlot) {
            // 22:00 -> 09:00 sáng hôm sau
            $nightEnd = ($hour >= 22)
                ? $today->copy()->addDay()->setTime(9, 0, 0)
                : $today->copy()->setTime(9, 0, 0);

            $nightSlot = [
                'key'      => 'slot-night',
                'time'     => '22:00 – 09:00',
                'short'    => '22:00',
                'status'   => 'active',
                'state_lb' => $isEn ? 'Live Now' : 'Đang diễn ra',
                'end_ts'   => $nightEnd->timestamp,
            ];
            $activeSlot = $nightSlot;
            $slotsOut[] = $nightSlot;

            foreach ($daySlots as $ds) {
                $slotsOut[] = [
                    'key'      => $ds['key'],
                    'time'     => $ds['time'],
                    'short'    => $ds['short'],
                    'status'   => 'upcoming',
                    'state_lb' => $isEn ? ($hour >= 22 ? 'Tomorrow' : 'Up Next') : ($hour >= 22 ? 'Ngày mai' : 'Sắp diễn ra'),
                    'end_ts'   => $ds['end_ts'],
                ];
            }
        } else {
            foreach ($daySlots as $ds) {
                if ($hour >= $ds['end_h']) {
                    $st = 'ended';
                    $lb = $isEn ? 'Ended' : 'Đã kết thúc';
                } elseif ($hour >= $ds['start_h'] && $hour < $ds['end_h']) {
                    $st = 'active';
                    $lb = $isEn ? 'Live Now' : 'Đang diễn ra';
                } else {
                    $st = 'upcoming';
                    $lb = $isEn ? 'Up Next' : 'Sắp diễn ra';
                }

                $entry = [
                    'key'      => $ds['key'],
                    'time'     => $ds['time'],
                    'short'    => $ds['short'],
                    'status'   => $st,
                    'state_lb' => $lb,
                    'end_ts'   => $ds['end_ts'],
                ];
                if ($st === 'active') {
                    $activeSlot = $entry;
                }
                $slotsOut[] = $entry;
            }
        }

        return [
            'active_slot' => $activeSlot,
            'end_ts'      => $activeSlot ? $activeSlot['end_ts'] : ($now->timestamp + 7200),
            'server_ts'   => $now->timestamp,
            'slots'       => $slotsOut,
            'rule_text'   => $isEn
                ? 'Limited flash-sale slots per window · Hold online price for 2 hours · Full official warranty'
                : 'Giá sốc giới hạn theo khung giờ · Số lượng suất có hạn · Giữ suất online 2 giờ · Đầy đủ VAT & BH chính hãng',
        ];
    }
}
