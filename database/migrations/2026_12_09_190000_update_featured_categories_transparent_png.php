<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use App\Model\Setting;
use App\Support\FeaturedCategoryStore;

class UpdateFeaturedCategoriesTransparentPng extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        $row = Setting::where('key', FeaturedCategoryStore::SETTING_KEY)->first();
        if (!$row) {
            FeaturedCategoryStore::clearHomeCache();
            return;
        }

        $raw = method_exists($row, 'rawViValue') ? $row->rawViValue() : $row->value;
        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded) || empty($decoded)) {
            FeaturedCategoryStore::clearHomeCache();
            return;
        }

        $changed = false;
        foreach ($decoded as $idx => $entry) {
            if (!is_array($entry) || empty($entry['image'])) {
                continue;
            }
            $img = (string) $entry['image'];
            if (strpos($img, '/templates/laptopre/assets/images/featured-real/') !== false && substr($img, -5) === '.webp') {
                $pngCandidate = substr($img, 0, -5) . '.png';
                if (is_file(public_path(ltrim($pngCandidate, '/')))) {
                    $decoded[$idx]['image'] = $pngCandidate;
                    $changed = true;
                }
            }
        }

        if ($changed) {
            FeaturedCategoryStore::saveItems($decoded);
        } else {
            FeaturedCategoryStore::clearHomeCache();
        }
    }

    public function down()
    {
        // Keep transparent PNG icons unless reverted via Admin UI.
    }
}
