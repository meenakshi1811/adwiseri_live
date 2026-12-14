<?php

namespace App\Support;

/**
 * The footer's Resources pages (Help Centre, Demo Videos, User Guides, Product Updates) and Careers.
 * One template (web/resource_page) shows them; the wording of each page is set here.
 *
 * A page with 'coming_soon' => true says so in its header, until its real content (videos, guides,
 * release notes, openings) is ready.
 */
class ResourcePages
{
    public static function keys(): array
    {
        return array_keys(self::definitions());
    }

    public static function get(string $key): ?array
    {
        return self::definitions()[$key] ?? null;
    }

    /**
     * Each card: icon (an i-... symbol of the site sprite), title, text, and optionally a link (url + label).
     */
    public static function definitions(): array
    {
        $email = BrandedMail::supportEmail();

        // Topics shared by Demo Videos and User Guides: the five Solutions of the homepage.
        $topics = [
            ['icon' => 'user', 'title' => 'Client Management', 'text' => 'Adding clients, spouse and dependants, enquiries (leads) and client account records.'],
            ['icon' => 'users', 'title' => 'User Management', 'text' => 'Adding staff users and setting their User Access Rights, module by module.'],
            ['icon' => 'passport', 'title' => 'Application Management', 'text' => 'Opening applications, assigning them to advisors and tracking their progress.'],
            ['icon' => 'folder', 'title' => 'Document Management', 'text' => 'Storing documents and sending document checklists for clients to upload to.'],
            ['icon' => 'briefcase', 'title' => 'Associate Management', 'text' => 'Associates, referred business, and their invoices and payments.'],
        ];

        return [
            'help_centre' => [
                'title' => 'Help Centre',
                'eyebrow' => 'Resources',
                'heading' => 'How can we help?',
                'lead' => 'Find answers, reach our Support team, or see adwiseri in action.',
                'coming_soon' => false,
                'cards' => [
                    ['icon' => 'message', 'title' => 'FAQs', 'text' => 'Answers to the questions we are asked most about adwiseri, plans and billing.', 'url' => route('faqs'), 'label' => 'Read the FAQs'],
                    ['icon' => 'headset', 'title' => 'Contact Support', 'text' => 'Our Support team is available Monday – Friday, 8am – 6pm GMT. Email us at ' . $email . '.', 'url' => 'mailto:' . $email, 'label' => 'Email Support'],
                    ['icon' => 'login', 'title' => 'Raise a Support Ticket', 'text' => 'Already a subscriber? Sign in and raise a ticket from Support in your account, and track it there.', 'url' => route('ask_support'), 'label' => 'Raise a ticket'],
                    ['icon' => 'file', 'title' => 'User Guides', 'text' => 'Step-by-step guides to each module of adwiseri.', 'url' => route('user_guides'), 'label' => 'User Guides'],
                    ['icon' => 'zap', 'title' => 'Demo Videos', 'text' => 'Short walkthroughs of adwiseri, module by module.', 'url' => route('demo_videos'), 'label' => 'Demo Videos'],
                    ['icon' => 'calendar', 'title' => 'Get A Demo', 'text' => 'Book a live demo and we will show you how adwiseri fits the way your practice works.', 'url' => route('get_demo'), 'label' => 'Book a demo'],
                ],
            ],
            'demo_videos' => [
                'title' => 'Demo Videos',
                'eyebrow' => 'Resources',
                'heading' => 'See adwiseri in action',
                'lead' => 'We are recording short walkthrough videos of each module of adwiseri. Until they are ready, book a live demo and we will show you around.',
                'coming_soon' => true,
                'cards_heading' => 'Videos on the way',
                'cards' => $topics,
                'actions' => [
                    ['url' => route('get_demo'), 'label' => 'Book a live demo', 'primary' => true],
                    ['url' => route('help_centre'), 'label' => 'Help Centre', 'primary' => false],
                ],
            ],
            'user_guides' => [
                'title' => 'User Guides',
                'eyebrow' => 'Resources',
                'heading' => 'Step-by-step guides',
                'lead' => 'We are writing a guide for each module of adwiseri. In the meantime, the FAQs and our Support team can help with any question.',
                'coming_soon' => true,
                'cards_heading' => 'Guides on the way',
                'cards' => $topics,
                'actions' => [
                    ['url' => route('faqs'), 'label' => 'Read the FAQs', 'primary' => true],
                    ['url' => 'mailto:' . $email, 'label' => 'Email Support', 'primary' => false],
                ],
            ],
            'product_updates' => [
                'title' => 'Product Updates',
                'eyebrow' => 'Resources',
                'heading' => 'What is new in adwiseri',
                'lead' => 'New features and improvements will be posted here as they are released.',
                'coming_soon' => true,
                'cards' => [],
                'actions' => [
                    ['url' => route('features'), 'label' => 'See all features', 'primary' => true],
                    ['url' => route('get_demo'), 'label' => 'Get A Demo', 'primary' => false],
                ],
            ],
            'careers' => [
                'title' => 'Careers',
                'eyebrow' => 'Company',
                'heading' => 'Work with us',
                'lead' => 'We are building the platform that runs visa and immigration consultancies. There are no open positions right now; new openings will be listed on this page.',
                'coming_soon' => false,
                'cards' => [],
                'actions' => [
                    ['url' => route('contactus'), 'label' => 'Contact Us', 'primary' => true],
                    ['url' => route('aboutadvisori'), 'label' => 'About Us', 'primary' => false],
                ],
            ],
        ];
    }
}
