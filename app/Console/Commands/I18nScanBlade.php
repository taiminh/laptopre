<?php

namespace App\Console\Commands;

use App\Model\UiTranslation;
use App\Services\LanguageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class I18nScanBlade extends Command
{
    protected $signature = 'i18n:scan-blade';
    protected $description = 'Quét tất cả file Blade tìm key ui("group.key", "fallback") hoặc __("group.key") chưa có trong ui_translations';

    public function handle()
    {
        $defaultLocale = LanguageService::defaultCode();
        $files = File::allFiles(resource_path('views'));
        $found = [];

        foreach ($files as $file) {
            if (substr($file->getFilename(), -10) !== '.blade.php') {
                continue;
            }
            $content = File::get($file->getPathname());

            // Khớp ui('group.key', 'fallback') hoặc ui("group.key", "fallback")
            if (preg_match_all("/\bui\(\s*['\"]([a-zA-Z0-9_-]+)\.([a-zA-Z0-9_.-]+)['\"]\s*(?:,\s*['\"]([^'\"]*)['\"])?/u", $content, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $m) {
                    $fk = $m[1] . '.' . $m[2];
                    if (!isset($found[$fk]) || ($found[$fk]['fallback'] === '' && !empty($m[3]))) {
                        $found[$fk] = ['group' => $m[1], 'key' => $m[2], 'fallback' => $m[3] ?? ''];
                    }
                }
            }

            // Khớp __('group.key')
            if (preg_match_all("/\b__\(\s*['\"]([a-zA-Z0-9_-]+)\.([a-zA-Z0-9_.-]+)['\"]/u", $content, $matches2, PREG_SET_ORDER)) {
                foreach ($matches2 as $m) {
                    $fk = $m[1] . '.' . $m[2];
                    if (!isset($found[$fk])) {
                        $found[$fk] = ['group' => $m[1], 'key' => $m[2], 'fallback' => ''];
                    }
                }
            }
        }

        $added = 0;
        foreach ($found as $item) {
            $exists = UiTranslation::where('group', $item['group'])
                ->where('key', $item['key'])
                ->where('locale', $defaultLocale)
                ->exists();

            if (!$exists) {
                UiTranslation::create([
                    'group'           => $item['group'],
                    'key'             => $item['key'],
                    'locale'          => $defaultLocale,
                    'value'           => $item['fallback'] !== '' ? $item['fallback'] : $item['key'],
                    'is_ai_generated' => false,
                    'is_locked'       => false,
                ]);
                $added++;
            }
        }

        $this->info("Đã quét xong " . count($files) . " file Blade. Tìm thấy " . count($found) . " key, thêm mới {$added} key vào ui_translations.");
        return 0;
    }
}
