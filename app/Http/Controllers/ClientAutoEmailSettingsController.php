<?php

namespace App\Http\Controllers;

use App\Models\ClientAutoEmailSetting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Settings > Reminders > Birthday Greetings / Visa Renewal: the consultancy's switches. */
class ClientAutoEmailSettingsController extends Controller
{
    public function save(Request $request): JsonResponse
    {
        $user = $request->user();
        $subscriber = strcasecmp((string) $user->user_type, 'Subscriber') === 0 ? $user : User::find($user->added_by);
        if (!$subscriber || strcasecmp((string) $subscriber->user_type, 'Subscriber') !== 0) {
            return response()->json(['ok' => false, 'message' => 'These settings are for consultancies only.'], 403);
        }
        if (!ClientAutoEmailSetting::tableExists()) {
            return response()->json(['ok' => false, 'message' => 'This feature needs a database update. Please contact support.'], 503);
        }

        $validated = $request->validate([
            'type' => ['required', Rule::in(['birthday', 'visa_renewal'])],
            'enabled' => 'required|boolean',
            'days_before' => ['nullable', 'integer', Rule::in(ClientAutoEmailSetting::DAYS_BEFORE_OPTIONS)],
            'bcc_subscriber' => 'nullable|boolean',
        ]);

        $setting = ClientAutoEmailSetting::forUser((int) $subscriber->id);
        if ($validated['type'] === 'birthday') {
            $setting->birthday_enabled = (bool) $validated['enabled'];
        } else {
            $setting->visa_renewal_enabled = (bool) $validated['enabled'];
            if (!empty($validated['days_before'])) {
                $setting->visa_renewal_days_before = (int) $validated['days_before'];
            }
        }
        if (array_key_exists('bcc_subscriber', $validated) && $validated['bcc_subscriber'] !== null) {
            $setting->bcc_subscriber = (bool) $validated['bcc_subscriber'];
        }
        $setting->user_id = $subscriber->id;
        $setting->save();

        $label = $validated['type'] === 'birthday' ? 'Birthday greetings' : 'Visa renewal reminders';

        return response()->json([
            'ok' => true,
            'message' => $label . ' are now ' . ($validated['enabled'] ? 'ON' : 'OFF') . '.',
        ]);
    }
}
