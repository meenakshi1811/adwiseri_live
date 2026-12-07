<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * A subscriber's switches for the automatic client emails (Settings > Reminders).
 * No row means the defaults: Birthday Greeting on, Visa Renewal Reminder on, 90 days before expiry.
 */
class ClientAutoEmailSetting extends Model
{
    public const DAYS_BEFORE_OPTIONS = [30, 60, 90, 120, 180];
    public const DEFAULT_DAYS_BEFORE = 90;

    protected $table = 'client_auto_email_settings';

    protected $fillable = [
        'user_id',
        'birthday_enabled',
        'visa_renewal_enabled',
        'visa_renewal_days_before',
        'bcc_subscriber',
        'last_run_on',
    ];

    protected $casts = [
        'birthday_enabled' => 'boolean',
        'visa_renewal_enabled' => 'boolean',
        'visa_renewal_days_before' => 'integer',
        'bcc_subscriber' => 'boolean',
    ];

    protected $attributes = [
        'birthday_enabled' => true,
        'visa_renewal_enabled' => true,
        'visa_renewal_days_before' => self::DEFAULT_DAYS_BEFORE,
        'bcc_subscriber' => false,
    ];

    public static function tableExists(): bool
    {
        static $exists = null;

        return $exists ??= Schema::hasTable('client_auto_email_settings');
    }

    /** The subscriber's settings, or unsaved defaults. */
    public static function forUser(int $userId): self
    {
        if (!self::tableExists()) {
            return new self(['user_id' => $userId]);
        }

        return self::query()->where('user_id', $userId)->first() ?? new self(['user_id' => $userId]);
    }

    public function daysBefore(): int
    {
        $days = (int) $this->visa_renewal_days_before;

        return $days > 0 ? $days : self::DEFAULT_DAYS_BEFORE;
    }
}
