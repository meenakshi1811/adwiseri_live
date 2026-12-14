<?php

use App\Services\PriceTierLayoutService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/** Key/value site settings (first used by Admin Settings > Price Tiers). */
return new class extends Migration {
    public function up()
    {
        PriceTierLayoutService::ensureTableExists();
    }

    public function down()
    {
        Schema::dropIfExists('site_settings');
    }
};
