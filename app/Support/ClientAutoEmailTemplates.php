<?php

namespace App\Support;

/**
 * Automatic emails a subscriber's clients receive (Settings > Reminders switches them on or off;
 * the wording is the subscriber's own in Settings > Email Templates):
 *
 * - Birthday Greeting: on the client's birthday.
 * - Visa Renewal Reminder: some days (90 by default) before the visa expiry date recorded on an
 *   application, to win the renewal (repeat business).
 *
 * Placeholders: {{client_name}}, {{client_first_name}}, {{subscriber_name}}, {{subscriber_email}},
 * {{subscriber_phone}}; for the visa reminder also {{visa_type}}, {{visa_country}},
 * {{visa_expiry_date}}, {{days_left}} and {{application_id}}.
 */
class ClientAutoEmailTemplates
{
    public const BIRTHDAY = 'birthday_greeting';
    public const VISA_RENEWAL = 'visa_renewal_reminder';

    public const KEYS = [self::BIRTHDAY, self::VISA_RENEWAL];

    /** @return list<array{template_key: string, template_name: string, subject: string, body: string}> */
    public static function defaults(): array
    {
        return [
            [
                'template_key' => self::BIRTHDAY,
                'template_name' => 'Birthday Greeting',
                'subject' => 'Happy Birthday, {{client_first_name}}!',
                'body' => '<p>Dear {{client_first_name}},</p>'
                    . '<p>Everyone at <strong>{{subscriber_name}}</strong> wishes you a very happy birthday!</p>'
                    . '<p>May the year ahead bring you good health, happiness and success in all your plans, at home and abroad.</p>'
                    . '<p>Thank you for trusting us with your journey. If there is anything we can help you or your family with, we are only an email away.</p>'
                    . '<p>Warm wishes,<br>{{subscriber_name}}</p>',
            ],
            [
                'template_key' => self::VISA_RENEWAL,
                'template_name' => 'Visa Renewal Reminder',
                'subject' => 'Your {{visa_type}} expires on {{visa_expiry_date}}: time to plan your renewal',
                'body' => '<p>Dear {{client_first_name}},</p>'
                    . '<p>Our records show that your visa expires in <strong>{{days_left}} days</strong>.</p>'
                    . '<p><strong>Visa Type :</strong> {{visa_type}}</p>'
                    . '<p><strong>Country :</strong> {{visa_country}}</p>'
                    . '<p><strong>Expiry Date :</strong> {{visa_expiry_date}}</p>'
                    . '<p>Renewal and extension applications can take several weeks, and applying late may affect your right to stay, work or study. We recommend starting the process now.</p>'
                    . '<p><strong>How we can help:</strong></p>'
                    . '<ul><li>Checking your eligibility to renew, extend or switch to another visa</li>'
                    . '<li>An up-to-date document checklist</li>'
                    . '<li>Preparing and submitting your application</li>'
                    . '<li>Tracking it until the final decision</li></ul>'
                    . '<p>To book your renewal consultation, simply reply to this email or write to us at {{subscriber_email}}.</p>'
                    . '<p>Sincerely,<br>{{subscriber_name}}</p>',
            ],
        ];
    }

    /** Picture shown under the header of every Birthday Greeting (cake, flowers, balloons, gifts). */
    public static function birthdayBannerUrl(): string
    {
        return url('web_assets/images/email/birthday-banner.png');
    }

    /** @return array{template_key: string, template_name: string, subject: string, body: string}|null */
    public static function default(string $key): ?array
    {
        foreach (self::defaults() as $template) {
            if ($template['template_key'] === $key) {
                return $template;
            }
        }

        return null;
    }
}
