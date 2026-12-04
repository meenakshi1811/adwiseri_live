<?php

namespace App\Support;

/**
 * Ready-made marketing emails for consultancy businesses: New Visa Category, Promotions and
 * Anniversary Offer. A subscriber picks one in Communication > Email Broadcast (which fills the
 * subject and body) and may reword their own copy in Settings > Email Templates.
 *
 * A broadcast sends the same text to every recipient, so the copy greets "Valued Client" rather
 * than a name. Text in [square brackets] is for the consultancy to fill in; the broadcast page will
 * not send while any of it is left. {{subscriber_name}} is filled with the business name when the
 * template is loaded into a broadcast.
 */
class BroadcastEmailTemplates
{
    public const KEYS = ['new_visa_category', 'promotions', 'anniversary_offer'];

    /** @return list<array{template_key: string, template_name: string, subject: string, body: string}> */
    public static function defaults(): array
    {
        $signOff = '<p>Sincerely,<br>{{subscriber_name}}</p>';

        return [
            [
                'template_key' => 'new_visa_category',
                'template_name' => 'New Visa Category',
                'subject' => 'Now Available: [Visa Category] for [Country]',
                'body' => '<p>Dear Valued Client,</p>'
                    . '<p>We are pleased to announce that we now offer expert advice and full application support for the <strong>[Visa Category]</strong> for <strong>[Country]</strong>.</p>'
                    . '<p><strong>Who is it for?</strong><br>[Who can apply, e.g. skilled professionals, students, or family members of residents.]</p>'
                    . '<p><strong>Key benefits:</strong></p>'
                    . '<ul><li>[Benefit 1, e.g. a pathway to permanent residence]</li><li>[Benefit 2, e.g. family members can be included]</li><li>[Benefit 3, e.g. faster processing times]</li></ul>'
                    . '<p><strong>How we can help:</strong></p>'
                    . '<ul><li>Eligibility assessment</li><li>Personalised document checklist and preparation</li><li>Application filing and tracking</li><li>Regular updates until the final decision</li></ul>'
                    . '<p>If you, or someone you know, may be interested, simply reply to this email or call us on [Phone Number] to book a consultation.</p>'
                    . $signOff,
            ],
            [
                'template_key' => 'promotions',
                'template_name' => 'Promotions',
                'subject' => 'Limited-Time Offer: [Discount]% Off [Service Name]',
                'body' => '<p>Dear Valued Client,</p>'
                    . '<p>For a limited time, we are offering <strong>[Discount]% off</strong> our <strong>[Service Name]</strong> service.</p>'
                    . '<p>[One or two lines about the service, e.g. complete visa application support, from the eligibility check to the final decision.]</p>'
                    . '<p><strong>Offer details:</strong><br>'
                    . 'Offer: [Discount]% off [Service Name]<br>'
                    . 'Valid until: [Offer End Date]<br>'
                    . 'Promo code: [Promo Code]</p>'
                    . '<p>To claim this offer, reply to this email or call us on [Phone Number] and quote the promo code before the offer ends.</p>'
                    . '<p style="font-size:12px;color:#6b7280;">Terms: Valid for new bookings made before the offer end date. Cannot be combined with any other offer.</p>'
                    . $signOff,
            ],
            [
                'template_key' => 'anniversary_offer',
                'template_name' => 'Anniversary Offer',
                'subject' => 'Celebrating [Number] Years: A Special Thank-You Offer for You',
                'body' => '<p>Dear Valued Client,</p>'
                    . '<p>This month we celebrate <strong>[Number] years</strong> of helping students, professionals and families achieve their goals of studying, working and settling abroad. We could not have done it without the trust of clients like you.</p>'
                    . '<p>To say thank you, we are offering <strong>[Discount]% off [Service Name]</strong> on all bookings made between <strong>[Start Date]</strong> and <strong>[End Date]</strong>.</p>'
                    . '<p>Know someone planning to study, work or settle abroad? Feel free to share this offer with them. It applies to them too.</p>'
                    . '<p>To claim your anniversary offer, reply to this email or call us on [Phone Number].</p>'
                    . '<p>Thank you for being part of our journey.</p>'
                    . $signOff,
            ],
        ];
    }
}
