<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Minor clients (under 18 on their date of birth): the client record also holds their parent /
 * guardian's name (required), email and phone. Email and phone may be left blank when they are the
 * same as the client's own ("enter if different from above"): the client's are stored then.
 */
class ClientGuardian
{
    public const ADULT_AGE = 18;

    public static function isMinor($dob): bool
    {
        if (empty($dob)) {
            return false;
        }

        try {
            return Carbon::parse($dob)->age < self::ADULT_AGE;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function columnsExist(): bool
    {
        static $exists = null;

        return $exists ??= Schema::hasColumn('clients', 'guardian_name');
    }

    /** Validation rules for the guardian fields (only enforced when the client is a minor). */
    public static function rules(Request $request): array
    {
        if (!self::isMinor($request->input('dob'))) {
            return [];
        }

        return [
            'guardian_name' => 'required|string|min:3|max:255',
            'guardian_email' => 'nullable|valid_email|max:255',
            'guardian_phone' => 'nullable|phone_intl',
        ];
    }

    public static function messages(): array
    {
        return [
            'guardian_name.required' => 'Parent / Guardian is required for a client under 18.',
        ];
    }

    /** Stores the guardian details for a minor, and clears them for an adult. */
    public static function apply($client, Request $request): void
    {
        if (!self::columnsExist()) {
            return;
        }

        if (!self::isMinor($client->dob)) {
            $client->guardian_name = null;
            $client->guardian_email = null;
            $client->guardian_phone = null;

            return;
        }

        $client->guardian_name = trim((string) $request->input('guardian_name'));
        $client->guardian_email = trim((string) $request->input('guardian_email')) ?: $client->email;
        $client->guardian_phone = trim((string) $request->input('guardian_phone')) ?: $client->phone;
    }
}
