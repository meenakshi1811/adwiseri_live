<?php

use App\Services\SubscriberSubCategoryCatalog;
use Illuminate\Database\Migrations\Migration;

/**
 * Sign-up "Sub-Category" list: adds "NZ - IAA Advisors" (New Zealand's regulated immigration
 * advisers), listed after Australia - MARA. Its subscribers get New Zealand as their fixed country
 * and every common (non country-specific) visa category, both changeable in Settings.
 * The work lives in SubscriberSubCategoryCatalog, which the dropdown also runs once.
 */
return new class extends Migration
{
    public function up(): void
    {
        app(SubscriberSubCategoryCatalog::class)->apply();
    }

    public function down(): void
    {
        app(SubscriberSubCategoryCatalog::class)->revertNzIaa();
    }
};
