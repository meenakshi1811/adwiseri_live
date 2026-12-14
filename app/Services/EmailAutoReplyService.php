<?php

namespace App\Services;

use App\Mail\MailboxAutoReplyMail;
use App\Models\EmailAutoReplyLog;
use App\Support\EmailAddress;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Throwable;

class EmailAutoReplyService
{
    public function isEnabled(): bool
    {
        return (bool) config('email_auto_replies.enabled', true);
    }

    public function mailboxConfig(string $mailbox): ?array
    {
        $mailbox = EmailAddress::normalize($mailbox);
        $mailboxes = config('email_auto_replies.mailboxes', []);

        if (!isset($mailboxes[$mailbox]) || !is_array($mailboxes[$mailbox])) {
            return null;
        }

        return $mailboxes[$mailbox];
    }

    public function parseIncomingMessage(string $rawMessage): array
    {
        $headers = $this->extractHeaders($rawMessage);

        return [
            'from' => EmailAddress::extractFromHeader($headers['from'] ?? ''),
            'from_name' => $this->extractSenderName($headers['from'] ?? ''),
            'message_id' => trim((string) ($headers['message-id'] ?? '')),
            'subject' => trim((string) ($headers['subject'] ?? '')),
            'auto_submitted' => strtolower(trim((string) ($headers['auto-submitted'] ?? ''))),
            'precedence' => strtolower(trim((string) ($headers['precedence'] ?? ''))),
            'x_auto_response_suppress' => strtolower(trim((string) ($headers['x-auto-response-suppress'] ?? ''))),
        ];
    }

    public function shouldSendAutoReply(string $mailbox, array $parsedMessage): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        $mailbox = EmailAddress::normalize($mailbox);
        $config = $this->mailboxConfig($mailbox);

        if (!$config || empty($config['enabled'])) {
            return false;
        }

        $sender = EmailAddress::normalize($parsedMessage['from'] ?? '');

        if (!EmailAddress::isValidRecipient($sender)) {
            return false;
        }

        if (EmailAddress::isInternalDomain($sender)) {
            return false;
        }

        if ($this->isAutomatedSender($sender, $parsedMessage)) {
            return false;
        }

        if ($this->recentlyReplied($mailbox, $sender)) {
            return false;
        }

        $messageId = trim((string) ($parsedMessage['message_id'] ?? ''));
        if ($messageId !== '' && $this->alreadyRepliedToMessage($mailbox, $messageId)) {
            return false;
        }

        return true;
    }

    public function sendAutoReply(string $mailbox, array $parsedMessage): bool
    {
        $mailbox = EmailAddress::normalize($mailbox);
        $config = $this->mailboxConfig($mailbox);

        if (!$config || !$this->shouldSendAutoReply($mailbox, $parsedMessage)) {
            return false;
        }

        $sender = EmailAddress::normalize($parsedMessage['from'] ?? '');
        $subject = trim((string) ($config['subject'] ?? 'Thank you for contacting Adwiseri'));
        $body = trim((string) ($config['body'] ?? ''));
        $fromName = trim((string) ($config['from_name'] ?? 'Adwiseri'));

        if ($body === '') {
            return false;
        }

        // "Hello {name},": the sender's name, else the mailbox's fallback, else just "Hello,".
        $name = $this->resolveSenderName($sender, (string) ($parsedMessage['from_name'] ?? ''));
        if ($name === '') {
            $name = trim((string) ($config['fallback_name'] ?? ''));
        }
        $body = $name === ''
            ? str_replace([' {name}', '{name}'], '', $body)
            : str_replace('{name}', $name, $body);

        try {
            Mail::to($sender)->send(new MailboxAutoReplyMail($mailbox, $fromName, $subject, $body));

            EmailAutoReplyLog::create([
                'mailbox' => $mailbox,
                'sender_email' => $sender,
                'incoming_message_id' => trim((string) ($parsedMessage['message_id'] ?? '')) ?: null,
                'sent_at' => now(),
            ]);

            return true;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }

    /**
     * The display name in a From header: "Rahul Sharma" <rahul@x.com>, or rahul@x.com (Rahul Sharma).
     */
    protected function extractSenderName(?string $fromHeader): string
    {
        $value = trim((string) $fromHeader);

        if (preg_match('/^(.*?)<[^>]*>/s', $value, $matches)) {
            return $this->cleanName($matches[1]);
        }
        if (preg_match('/\(([^()]+)\)\s*$/', $value, $matches)) {
            return $this->cleanName($matches[1]);
        }

        return '';
    }

    /**
     * The name on the email, or else the name we already hold for that address.
     */
    public function resolveSenderName(string $sender, string $headerName = ''): string
    {
        $name = $this->cleanName($headerName);
        if ($name !== '') {
            return $name;
        }

        // Form data first (Contact Us, Request A Demo, enquiries), then the people we hold.
        $sources = [
            ['contact_messages', 'name'],
            ['demo_requests', 'name'],
            ['visa_enquiries', 'full_name'],
            ['clients', 'name'],
            ['users', 'name'],
            ['affiliates', 'name'],
            ['affiliate_leads', 'name'],
        ];

        foreach ($sources as [$table, $column]) {
            try {
                if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column) || !Schema::hasColumn($table, 'email')) {
                    continue;
                }
                $found = DB::table($table)
                    ->whereRaw('LOWER(TRIM(email)) = ?', [EmailAddress::normalize($sender)])
                    ->orderByDesc('id')
                    ->value($column);
                $name = $this->cleanName($found);
                if ($name !== '') {
                    return $name;
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $this->nameFromAddress($sender);
    }

    /** Mailbox names that are not a person's name (info@, sales@, …). */
    private const NON_PERSONAL_MAILBOXES = [
        'info', 'admin', 'administrator', 'contact', 'contactus', 'hello', 'hi', 'support', 'help', 'helpdesk',
        'sales', 'office', 'mail', 'email', 'enquiry', 'enquiries', 'inquiry', 'inquiries', 'team', 'accounts',
        'account', 'billing', 'finance', 'hr', 'jobs', 'careers', 'marketing', 'service', 'services', 'care',
        'reception', 'webmaster', 'postmaster', 'noreply', 'no', 'reply', 'test', 'user', 'mailer', 'daemon',
    ];

    /**
     * Last resort: a name from the address itself when it reads like one
     * (rahul.sharma@… → "Rahul Sharma", priya_k@… → "Priya K"). Mailboxes like info@ give no name.
     */
    public function nameFromAddress(string $sender): string
    {
        $local = strtolower((string) strstr(EmailAddress::normalize($sender), '@', true));
        $local = preg_replace('/\+.*$/', '', $local);   // rahul+news@ → rahul
        $words = preg_split('/[._\-]+/', preg_replace('/\d+/', ' ', $local), -1, PREG_SPLIT_NO_EMPTY);
        $words = array_values(array_filter(array_map('trim', $words), function ($word) {
            return $word !== '' && preg_match('/^[a-z]+$/', $word);
        }));

        if (!$words || count($words) > 3 || strlen($words[0]) < 2) {
            return '';
        }
        foreach ($words as $word) {
            if (in_array($word, self::NON_PERSONAL_MAILBOXES, true)) {
                return '';
            }
        }

        return $this->cleanName(implode(' ', $words));
    }

    protected function cleanName($name): string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return '';
        }

        // =?UTF-8?B?...?= encoded names (non-English names, some mail apps).
        if (function_exists('iconv_mime_decode')) {
            $decoded = @iconv_mime_decode($name, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
            if (is_string($decoded) && $decoded !== '') {
                $name = $decoded;
            }
        }

        $name = trim(preg_replace('/\s+/u', ' ', str_replace(['\\"', '"'], '', $name)), " '\t");

        // Not a usable name: an address typed as the name, or something far too long.
        if ($name === '' || strpos($name, '@') !== false || mb_strlen($name) > 60) {
            return '';
        }

        // "rahul sharma" / "RAHUL SHARMA" => "Rahul Sharma"; mixed case is kept as the sender wrote it.
        if ($name === mb_strtolower($name) || $name === mb_strtoupper($name)) {
            $name = mb_convert_case($name, MB_CASE_TITLE, 'UTF-8');
        }

        return $name;
    }

    protected function isAutomatedSender(string $sender, array $parsedMessage): bool
    {
        $localPart = strstr($sender, '@', true) ?: '';

        if (in_array($localPart, ['mailer-daemon', 'postmaster', 'noreply', 'no-reply', 'donotreply', 'do-not-reply'], true)) {
            return true;
        }

        $autoSubmitted = (string) ($parsedMessage['auto_submitted'] ?? '');
        if ($autoSubmitted !== '' && $autoSubmitted !== 'no') {
            return true;
        }

        $precedence = (string) ($parsedMessage['precedence'] ?? '');
        if (in_array($precedence, ['bulk', 'junk', 'list'], true)) {
            return true;
        }

        $suppress = (string) ($parsedMessage['x_auto_response_suppress'] ?? '');
        if ($suppress !== '' && $suppress !== 'none') {
            return true;
        }

        return false;
    }

    protected function recentlyReplied(string $mailbox, string $sender): bool
    {
        $hours = max(1, (int) config('email_auto_replies.cooldown_hours', 24));

        return EmailAutoReplyLog::query()
            ->where('mailbox', EmailAddress::normalize($mailbox))
            ->where('sender_email', EmailAddress::normalize($sender))
            ->where('sent_at', '>=', now()->subHours($hours))
            ->exists();
    }

    protected function alreadyRepliedToMessage(string $mailbox, string $messageId): bool
    {
        return EmailAutoReplyLog::query()
            ->where('mailbox', EmailAddress::normalize($mailbox))
            ->where('incoming_message_id', $messageId)
            ->exists();
    }

    protected function extractHeaders(string $rawMessage): array
    {
        $headerSection = $rawMessage;

        if (preg_match("/\r?\n\r?\n/", $rawMessage, $matches, PREG_OFFSET_CAPTURE)) {
            $headerSection = substr($rawMessage, 0, $matches[0][1]);
        }

        $headers = [];
        $currentName = null;
        $currentValue = '';

        foreach (preg_split("/\r?\n/", $headerSection) as $line) {
            if ($line === '') {
                continue;
            }

            if (preg_match('/^\s+/', $line) && $currentName !== null) {
                $currentValue .= ' ' . trim($line);
                continue;
            }

            if ($currentName !== null) {
                $headers[$currentName] = trim($currentValue);
            }

            if (!preg_match('/^([^:]+):\s*(.*)$/', $line, $matches)) {
                $currentName = null;
                $currentValue = '';
                continue;
            }

            $currentName = strtolower(trim($matches[1]));
            $currentValue = $matches[2];
        }

        if ($currentName !== null) {
            $headers[$currentName] = trim($currentValue);
        }

        return $headers;
    }
}
