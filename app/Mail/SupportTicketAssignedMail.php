<?php

namespace App\Mail;

use App\Models\Tickets;
use App\Models\User;
use App\Support\BrandedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Tells a support user (admin staff) that a ticket has been assigned to them. */
class SupportTicketAssignedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        protected Tickets $ticket,
        protected User $assignee,
        protected ?User $assignedBy,
        protected string $ticketUrl
    ) {
    }

    public function build()
    {
        $ticket = $this->ticket;
        $headerTitle = 'Support Ticket Assigned';

        $by = $this->assignedBy ? e($this->assignedBy->name) : 'An administrator';
        $subscriber = $ticket->subscriber
            ? e($ticket->subscriber->name) . ' (' . (int) $ticket->subscriber_id . ')'
            : '-';
        $raisedOn = $ticket->created_at ? $ticket->created_at->format('d-m-Y H:i') : '-';

        $content = '<p style="margin:0 0 12px 0;">Hello ' . e($this->assignee->name) . ',</p>'
            . '<p style="margin:0 0 12px 0;">' . $by . ' has assigned support ticket <strong>#' . e($ticket->ticket_no)
            . '</strong> to you. Please start working on it.</p>'
            . '<p style="margin:0 0 6px 0;"><strong>Ticket ID:</strong> ' . e($ticket->ticket_no) . '</p>'
            . '<p style="margin:0 0 6px 0;"><strong>Subscriber:</strong> ' . $subscriber . '</p>'
            . '<p style="margin:0 0 6px 0;"><strong>Department:</strong> ' . e($ticket->support ?: '-') . '</p>'
            . '<p style="margin:0 0 6px 0;"><strong>Status:</strong> ' . e($ticket->status ?: '-') . '</p>'
            . '<p style="margin:0 0 12px 0;"><strong>Raised on:</strong> ' . e($raisedOn) . '</p>'
            . '<p style="margin:0 0 12px 0;"><strong>Issue:</strong><br>' . nl2br(e($ticket->issue)) . '</p>'
            . '<p style="margin:0 0 12px 0;"><a href="' . e($this->ticketUrl) . '" style="color:#695EEE;">Open the ticket</a></p>'
            . '<p style="margin:0;">Thank you.</p>';

        return BrandedMail::applyPlatformEnvelope(
            $this->subject('Support ticket #' . $ticket->ticket_no . ' assigned to you')
                ->view(BrandedMail::LAYOUT, compact('content', 'headerTitle'))
        );
    }
}
