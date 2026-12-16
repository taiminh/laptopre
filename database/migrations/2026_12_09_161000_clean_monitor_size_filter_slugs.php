<?php

use App\Console\Commands\MediaRecoverBrokenImages;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CleanMonitorSizeFilterSlugs extends Migration
{
    /**
     * Loại bỏ bộ lọc mặc định "tam-nen-man-hinh=va&" khỏi các danh mục Kích thước màn hình
     * (chỉ giữ lọc theo kích thước: man-hinh-may-tinh?kich-thuoc-man-hinh=...),
     * đồng thời sửa slug nhóm "Kích thước màn hình" về man-hinh-may-tinh để tránh 404 khi bấm Xem tất cả.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('categories')) {
            return;
        }

        $rows = DB::table('categories')
            ->where(function ($q) {
                $q->where('slug', 'like', '%tam-nen-man-hinh=va&kich-thuoc-man-hinh=%')
                  ->orWhere(function ($q2) {
                      $q2->where('parent_id', 1570)
                         ->where('slug', 'like', '%tam-nen-man-hinh=va&%');
                  });
            })
            ->get(['id', 'slug']);

        foreach ($rows as $row) {
            $cleanedSlug = str_replace(
                ['tam-nen-man-hinh=va&amp;', 'tam-nen-man-hinh=va&'],
                '',
                (string) $row->slug
            );
            $cleanedSlug = preg_replace('/\?&+/', '?', $cleanedSlug);
            DB::table('categories')
                ->where('id', $row->id)
                ->update(['slug' => $cleanedSlug]);
        }

        // Nhóm cha "Kích thước màn hình" (#1570) hiện trỏ /kich-thuoc-man-hinh (404) -> trỏ về /man-hinh-may-tinh
        DB::table('categories')
            ->where('id', 1570)
            ->where('slug', 'kich-thuoc-man-hinh')
            ->update(['slug' => 'man-hinh-may-tinh']);

        $this->flushMenuCaches();
    }

    /**
     * Reverse the migration.
     *
     * @return void
     */
    public function down()
    {
        if (!Schema::hasTable('categories')) {
            return;
        }

        $rows = DB::table('categories')
            ->where('parent_id', 1570)
            ->where('slug', 'like', 'man-hinh-may-tinh?kich-thuoc-man-hinh=%')
            ->get(['id', 'slug']);

        foreach ($rows as $row) {
            $restored = str_replace(
                'man-hinh-may-tinh?kich-thuoc-man-hinh=',
                'man-hinh-may-tinh?tam-nen-man-hinh=va&kich-thuoc-man-hinh=',
                (string) $row->slug
            );
            DB::table('categories')
                ->where('id', $row->id)
                ->update(['slug' => $restored]);
        }

        DB::table('categories')
            ->where('id', 1570)
            ->where('slug', 'man-hinh-may-tinh')
            ->update(['slug' => 'kich-thuoc-man-hinh']);

        $this->flushMenuCaches();
    }

    protected function flushMenuCaches()
    {
        foreach ([
            'i18n:vi:header_menus',
            'i18n:en:header_menus',
            'i18n:vi:header_menus_v3',
            'i18n:en:header_menus_v3',
            'mob_drawer_panes_v3_vi',
            'mob_drawer_panes_v3_en',
        ] as $key) {
            try {
                Cache::forget($key);
            } catch (\Throwable $e) {
            }
        }

        try {
            if (class_exists(MediaRecoverBrokenImages::class)) {
                MediaRecoverBrokenImages::flushFrontendCaches();
            }
        } catch (\Throwable $e) {
        }
    }
}
