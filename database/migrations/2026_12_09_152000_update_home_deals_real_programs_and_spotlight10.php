<?php

use App\Support\HomeDealsStore;
use Illuminate\Database\Migrations\Migration;

class UpdateHomeDealsRealProgramsAndSpotlight10 extends Migration
{
    public function up()
    {
        $cur = HomeDealsStore::allRaw();
        $def = HomeDealsStore::defaults();

        $cur['duo_banners'] = $def['duo_banners'];
        $cur['online_spotlight'] = $def['online_spotlight'];
        $cur['campaign_strip']['heading_vi'] = $def['campaign_strip']['heading_vi'];
        $cur['campaign_strip']['heading_en'] = $def['campaign_strip']['heading_en'];
        $cur['campaign_strip']['poster_url'] = $def['campaign_strip']['poster_url'];
        $cur['campaign_strip']['poster_image'] = $def['campaign_strip']['poster_image'];

        HomeDealsStore::saveConfig($cur);
    }

    public function down()
    {
    }
}
