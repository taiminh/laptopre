<?php

namespace App\Console\Commands;

use App\Model\Language;
use App\Model\TranslationGlossary;
use App\Services\LanguageService;
use App\Services\UiTranslationCompiler;
use Illuminate\Console\Command;

class I18nInit extends Command
{
    protected $signature = 'i18n:init';
    protected $description = 'Khởi tạo dữ liệu nền tảng đa ngôn ngữ (ngôn ngữ VI/EN, từ điển thuật ngữ, nạp & biên dịch UI lang files)';

    public function handle(UiTranslationCompiler $compiler)
    {
        $this->info('1. Khởi tạo danh sách ngôn ngữ mặc định (VI, EN)...');
        Language::updateOrCreate(
            ['code' => 'vi'],
            [
                'name'           => 'Vietnamese',
                'native_name'    => 'Tiếng Việt',
                'hreflang'       => 'vi-VN',
                'flag_icon'      => 'vn',
                'is_default'     => true,
                'is_active'      => true,
                'auto_translate' => false,
                'sort_order'     => 1,
            ]
        );
        Language::updateOrCreate(
            ['code' => 'en'],
            [
                'name'           => 'English',
                'native_name'    => 'English',
                'hreflang'       => 'en',
                'flag_icon'      => 'gb',
                'is_default'     => false,
                'is_active'      => true,
                'auto_translate' => true,
                'sort_order'     => 2,
            ]
        );
        LanguageService::clearCache();

        $this->info('2. Khởi tạo bộ từ điển thuật ngữ chuẩn LaptopRe (Glossary)...');
        $defaultTerms = [
            ['Thanh Hương Technology', 'Thanh Huong Technology', true],
            ['LaptopRe.vn', 'LaptopRe.vn', true],
            ['LaptopZin.vn', 'LaptopZin.vn', true],
            ['ThinkPad', 'ThinkPad', true],
            ['ASUS ROG', 'ASUS ROG', true],
            ['MacBook', 'MacBook', true],
            ['HSSV', 'Students & Teachers', false],
            ['Trả góp 0%', '0% Installment', false],
            ['Mới 100% chính hãng', '100% Brand-New Genuine', false],
            ['Like New 99%', 'Like New 99%', true],
            ['Bảo hành 12 tháng', '12-Month Warranty', false],
            ['Đà Nẵng', 'Da Nang', false],
            ['Hà Nội', 'Hanoi', false],
            ['TP.HCM', 'Ho Chi Minh City', false],
        ];
        foreach ($defaultTerms as $item) {
            TranslationGlossary::firstOrCreate(
                ['source_term' => $item[0], 'locale' => 'en'],
                ['target_term' => $item[1], 'do_not_translate' => $item[2], 'is_active' => true]
            );
        }

        $this->info('3. Nạp các file resources/lang/{vi,en}/*.php vào bảng ui_translations...');
        $imported = $compiler->importFromFiles(['vi', 'en'], false);
        $this->info("   -> Đã nạp {$imported} khóa câu chữ mới vào DB.");

        $this->info('4. Biên dịch lại file PHP tĩnh tối ưu OPcache...');
        $compiled = $compiler->compile();
        $this->info('   -> Đã xuất bản ' . $compiled['count'] . ' tệp ngôn ngữ.');

        $this->info('Hoàn tất khởi tạo nền tảng đa ngôn ngữ!');
        return 0;
    }
}
