<?php

namespace App\Console\Commands;

use App\Services\UiTranslationCompiler;
use Illuminate\Console\Command;

class I18nCompileUi extends Command
{
    protected $signature = 'i18n:compile-ui {--locale= : Chỉ biên dịch 1 locale} {--group= : Chỉ biên dịch 1 group}';
    protected $description = 'Biên dịch bảng ui_translations ra tệp PHP tĩnh resources/lang/{locale}/{group}.php (OPcache)';

    public function handle(UiTranslationCompiler $compiler)
    {
        $res = $compiler->compile($this->option('locale') ?: null, $this->option('group') ?: null);
        $this->info('Đã xuất bản ' . $res['count'] . ' tệp lang PHP tĩnh.');
        return 0;
    }
}
