<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin Settings > Commissions: the referral commission for subscribers and for affiliates,
 * either one flat percentage or a percentage per revenue tier. One row per audience; no row
 * means the built-in rates still apply.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('commission_settings')) {
            return;
        }

        Schema::create('commission_settings', function (Blueprint $table) {
            $table->id();
            $table->string('audience', 20)->unique();   // subscriber | affiliate
            $table->string('structure', 10);            // flat | tiered
            $table->decimal('flat_rate', 5, 2)->nullable();
            // [{"up_to": 25000, "rate": 15}, ..., {"up_to": null, "rate": 20}], lowest tier first.
            $table->json('tiers')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->string('updated_by_name')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_settings');
    }
};
