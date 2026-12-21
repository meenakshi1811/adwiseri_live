<?php

namespace App\Support;

/**
 * The footer's Resources pages (Help Centre, Demo Videos, User Guides, Product Updates) and Careers.
 * One template (web/resource_page) shows them; the wording of each page is set here.
 *
 * A page with 'coming_soon' => true says so in its header, until its real content (videos, guides,
 * release notes, openings) is ready.
 *
 * - User Guides: 'guide' is the one-page Getting Started guide (prints on one A4 page).
 * - Demo Videos: 'video' plays the demo video set in DEMO_VIDEO_URL (YouTube, Vimeo or an .mp4 link).
 * - Product Updates: 'updates' are the release notes, newest first. Add new ones at the top.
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

        $video = self::demoVideo();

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
                'lead' => $video
                    ? 'Watch a walkthrough of adwiseri, from adding a client to tracking their application. More videos, module by module, are on the way.'
                    : 'We are recording short walkthrough videos of each module of adwiseri. Until they are ready, book a live demo and we will show you around.',
                'coming_soon' => !$video,
                'video' => $video,
                'cards_heading' => $video ? 'More videos on the way' : 'Videos on the way',
                'cards' => $topics,
                'actions' => [
                    ['url' => route('get_demo'), 'label' => 'Book a live demo', 'primary' => true],
                    ['url' => route('help_centre'), 'label' => 'Help Centre', 'primary' => false],
                ],
            ],
            'user_guides' => [
                'title' => 'User Guides',
                'eyebrow' => 'Resources',
                'heading' => 'Getting started with adwiseri',
                'lead' => 'Everything you need to run your practice on adwiseri, in one page. Print it or save it as a PDF to keep beside you.',
                'coming_soon' => false,
                'guide' => self::gettingStartedGuide($email),
                'cards_heading' => 'Detailed guides on the way',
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
                'lead' => 'The latest features and improvements, newest first.',
                'coming_soon' => false,
                'updates' => self::productUpdates(),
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

    /**
     * The demo video, from DEMO_VIDEO_URL: a YouTube or Vimeo link (played in an embedded player) or a
     * direct .mp4 / .webm link. Null until it is set.
     *
     * @return array{type: string, src: string, title: string}|null
     */
    public static function demoVideo(): ?array
    {
        $url = trim((string) config('services.demo_video.url', ''));
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }
        $title = trim((string) config('services.demo_video.title', '')) ?: 'adwiseri product demo';

        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return ['type' => 'embed', 'src' => 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0', 'title' => $title];
        }
        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
            return ['type' => 'embed', 'src' => 'https://player.vimeo.com/video/' . $m[1], 'title' => $title];
        }
        if (preg_match('~\.(mp4|webm)(\?.*)?$~i', $url)) {
            return ['type' => 'file', 'src' => $url, 'title' => $title];
        }

        return null;
    }

    /** The one-page Getting Started guide: the steps in the order a new subscriber sets up. */
    private static function gettingStartedGuide(string $email): array
    {
        return [
            'title' => 'adwiseri: Getting Started Guide',
            'steps' => [
                ['icon' => 'building', 'title' => 'Set up your account', 'module' => 'Settings',
                    'text' => 'Add your organisation details and logo, your invoice settings, and the application statuses and document checklists you use for each visa category.'],
                ['icon' => 'userplus', 'title' => 'Add your team', 'module' => 'Users (Staff)',
                    'text' => 'Add a user for each member of staff and set their User Access Rights module by module: no access, read only, or read & write.'],
                ['icon' => 'user', 'title' => 'Add clients and enquiries', 'module' => 'Clients',
                    'text' => 'Record new enquiries (leads) and convert them into clients. Each applicant is a client of their own; for clients under 18, add their parent or guardian.'],
                ['icon' => 'passport', 'title' => 'Assign and track applications', 'module' => 'Applications',
                    'text' => 'Open an application for a client, choose the visa category, assign it to one or more advisors, and move its status forward as the case progresses.'],
                ['icon' => 'folder', 'title' => 'Collect documents', 'module' => 'Clients > Documents',
                    'text' => 'Upload documents to the client\'s file, or send a document checklist so the client can upload what is needed themselves.'],
                ['icon' => 'receipt', 'title' => 'Raise invoices and get paid', 'module' => 'Invoices & Payments',
                    'text' => 'Raise invoices for clients and associates, record payments, and see each client\'s account balance at a glance.'],
                ['icon' => 'message', 'title' => 'Stay in touch', 'module' => 'Communications',
                    'text' => 'Message your team, send email broadcasts, and arrange online Team Meetings that staff reply to with Yes or No.'],
                ['icon' => 'chart', 'title' => 'Monitor your practice', 'module' => 'Dashboard & Reports',
                    'text' => 'Choose what your Dashboard shows with Customize, and download or schedule Reports. Paid plans also include Analytics.'],
            ],
            'tips' => [
                'Need more clients or users? Upgrade from Subscription at any time: the unused days of your current plan are credited towards the new one.',
                'Your plan\'s limits count what you add during your subscription term, including records deleted later.',
                'Need help? Raise a ticket from Support in your account, or email ' . $email . ' (Monday – Friday, 8am – 6pm GMT).',
            ],
        ];
    }

    /**
     * Release notes shown on Product Updates, newest first. Add new entries at the top.
     *
     * @return array<int, array{date: string, tag: string, icon: string, title: string, text: string}>
     */
    public static function productUpdates(): array
    {
        return [
            ['date' => '2026-12-15', 'tag' => 'Subscription', 'icon' => 'up',
                'title' => 'Upgrade mid-term and pay only the difference',
                'text' => 'Move to a higher plan at any time. The unused days of your current plan are credited at checkout, and your confirmation email and invoice show the full breakdown.'],
            ['date' => '2026-12-15', 'tag' => 'Dashboard', 'icon' => 'grid',
                'title' => 'Customize your Dashboard',
                'text' => 'Choose which headers and charts your Dashboard shows with the new Customize button.'],
            ['date' => '2026-12-13', 'tag' => 'Communications', 'icon' => 'calendar',
                'title' => 'Team Meetings',
                'text' => 'Arrange an online meeting with your staff in a few clicks. Invitations go out by email and as a notification; replies (Yes or No, with remarks) are sent back to you.'],
            ['date' => '2026-12-13', 'tag' => 'Clients', 'icon' => 'users',
                'title' => 'Parent / Guardian details for minors',
                'text' => 'When a client is under 18, adwiseri asks for their parent or guardian, with an email and phone number if different from the client\'s.'],
            ['date' => '2026-12-11', 'tag' => 'Applications', 'icon' => 'passport',
                'title' => 'Clearer application tracking',
                'text' => 'Application Management shows one row per application, with tracking times. Each status list shows only the statuses of that visa category, in order, so a status can only move forward.'],
            ['date' => '2026-12-04', 'tag' => 'Applications', 'icon' => 'userplus',
                'title' => 'Assign an application to more than one user',
                'text' => 'Share an application between several members of your team, so everyone working on the case can see and update it.'],
        ];
    }
}
