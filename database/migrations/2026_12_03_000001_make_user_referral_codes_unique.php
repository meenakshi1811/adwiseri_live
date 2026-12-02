<?php

use App\Support\ReferralCode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Referral codes become unique per account:
 *  1. Empty codes become NULL (a unique index allows many NULLs, but not many '').
 *  2. Staff users lose the copy of their owner's code they were given when created. Pages read the
 *     owner's code instead, and commission already goes to the owner.
 *  3. Any other account sharing a code keeps it only on the oldest account (the one the commission
 *     lookup has always found first); the others get a new code. Each change is logged.
 *  4. A unique index on users.referral stops a duplicate ever being saved again.
 */
return new class extends Migration
{
    private const INDEX = 'users_referral_unique';

    public function up(): void
    {
        if (!Schema::hasColumn('users', 'referral')) {
            return;
        }

        DB::table('users')->where('referral', '')->update(['referral' => null]);

        // Staff ("User") accounts holding their owner's code.
        $staffCopies = DB::table('users as staff')
            ->join('users as owner', 'owner.id', '=', 'staff.added_by')
            ->where('staff.user_type', 'User')
            ->whereNotNull('staff.referral')
            ->whereColumn('staff.referral', 'owner.referral')
            ->pluck('staff.id');
        if ($staffCopies->isNotEmpty()) {
            DB::table('users')->whereIn('id', $staffCopies)->update(['referral' => null]);
            Log::info('[referral-codes] Cleared owner code copied to staff users.', ['user_ids' => $staffCopies->all()]);
        }

        // Staff with some other code: clear it too, unless someone signed up with it or it earned
        // commission (then it is kept, and stays unique like any other code).
        $otherStaff = DB::table('users')->where('user_type', 'User')->whereNotNull('added_by')->whereNotNull('referral')->get(['id', 'referral']);
        $unused = $otherStaff->filter(function ($staff) {
            $usedBySignup = DB::table('users')->where('referral_code', $staff->referral)->exists();
            $usedByLedger = Schema::hasTable('referrals') && DB::table('referrals')->where('referral_code', $staff->referral)->exists();
            return !$usedBySignup && !$usedByLedger;
        })->pluck('id');
        if ($unused->isNotEmpty()) {
            DB::table('users')->whereIn('id', $unused)->update(['referral' => null]);
            Log::info('[referral-codes] Cleared unused referral codes on staff users.', ['user_ids' => $unused->all()]);
        }

        // Any remaining shared code: the oldest account keeps it, the others get a new one.
        $duplicates = DB::table('users')->whereNotNull('referral')
            ->select('referral')->groupBy('referral')->havingRaw('COUNT(*) > 1')->pluck('referral');
        foreach ($duplicates as $code) {
            $ids = DB::table('users')->where('referral', $code)->orderBy('id')->pluck('id');
            foreach ($ids->slice(1) as $id) {
                $new = ReferralCode::generate();
                DB::table('users')->where('id', $id)->update(['referral' => $new]);
                Log::warning('[referral-codes] Duplicate referral code replaced.', ['user_id' => $id, 'old' => $code, 'new' => $new, 'kept_by' => $ids->first()]);
            }
        }

        if (!$this->hasIndex()) {
            Schema::table('users', function ($table) {
                $table->unique('referral', self::INDEX);
            });
        }
    }

    public function down(): void
    {
        if ($this->hasIndex()) {
            Schema::table('users', function ($table) {
                $table->dropUnique(self::INDEX);
            });
        }
    }

    private function hasIndex(): bool
    {
        return collect(DB::select('SHOW INDEX FROM users WHERE Key_name = ?', [self::INDEX]))->isNotEmpty();
    }
};
