<?php

use App\Support\HomeDealsStore;
use Illuminate\Database\Migrations\Migration;

class UpdateHomeDealTabsAndSaleSpotlights extends Migration
{
    public function up()
    {
        $def = HomeDealsStore::defaults();
        $cfg = HomeDealsStore::allRaw();

        $cfg['deal_stage']['tabs'] = $def['deal_stage']['tabs'];
        $cfg['online_spotlight']   = $def['online_spotlight'];

        HomeDealsStore::saveConfig($cfg);
    }

    public function down()
    {
        // Không xóa cấu hình trang chủ khi rollback
        HomeDealsStore::clearHomeCache();
    }
}
