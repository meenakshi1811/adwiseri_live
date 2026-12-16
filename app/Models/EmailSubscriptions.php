<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmailSubscriptions extends Model
{
    use HasFactory;

    public const STATUS_SUBSCRIBED = 'subscribed';
    public const STATUS_UNSUBSCRIBED = 'unsubscribed';
    /** Signed up, but has not clicked the confirmation link yet: not on the list. */
    public const STATUS_PENDING = 'pending';

    protected $table = 'email_subscriptions';
    protected $primaryKey = 'id';
    protected $fillable = [
        'email',
        'status',
        'unsubscribed_at',
        'confirmation_token',
        'confirmation_sent_at',
        'confirmed_at',
    ];

    protected $hidden = ['confirmation_token'];

    protected $casts = [
        'unsubscribed_at' => 'datetime',
        'confirmation_sent_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $subscription) {
            if (empty($subscription->status) && \Illuminate\Support\Facades\Schema::hasColumn('email_subscriptions', 'status')) {
                // A new email waits for its owner to confirm it.
                $subscription->status = self::STATUS_PENDING;
            }
        });
    }

    /** On the list: confirmed and not unsubscribed. (Rows saved before statuses existed have none.) */
    public function isSubscribed(): bool
    {
        $status = strtolower(trim((string) ($this->status ?? '')));

        return $status === '' || $status === self::STATUS_SUBSCRIBED;
    }

    public function isPending(): bool
    {
        return strtolower(trim((string) ($this->status ?? ''))) === self::STATUS_PENDING;
    }

    public function statusLabel(): string
    {
        if ($this->isPending()) {
            return 'Pending Confirmation';
        }

        return $this->isSubscribed() ? 'Subscribed' : 'Unsubscribed';
    }

    public function statusBadgeClass(): string
    {
        if ($this->isPending()) {
            return 'email-subscriber-status--pending';
        }

        return $this->isSubscribed() ? 'email-subscriber-status--subscribed' : 'email-subscriber-status--unsubscribed';
    }
}
