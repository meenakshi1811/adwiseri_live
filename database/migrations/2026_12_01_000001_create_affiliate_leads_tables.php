<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Affiliate portal > Leads (Enquiries): the consultancies an affiliate is working on bringing to adwiseri,
 * with a follow-up log like the subscribers' leads. A lead counts as a new sale (Converted) once a
 * subscriber with the same email exists.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('affiliate_leads')) {
            Schema::create('affiliate_leads', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index(); // the affiliate's linked user (users.id)
                $table->string('name');
                $table->string('business_name')->nullable();
                $table->string('email')->nullable()->index();
                $table->string('phone', 50)->nullable();
                $table->string('country', 100)->nullable();
                $table->string('city', 100)->nullable();
                $table->string('lead_source', 50)->default('Walk-in');
                $table->string('lead_status', 30)->default('Open');
                $table->text('notes')->nullable();
                $table->timestamp('last_worked_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('affiliate_lead_follow_ups')) {
            Schema::create('affiliate_lead_follow_ups', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('affiliate_lead_id')->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('status', 30)->nullable();
                $table->text('note')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_lead_follow_ups');
        Schema::dropIfExists('affiliate_leads');
    }
};
