<?php

namespace App\Mail;

use App\Models\TeamMeeting;
use App\Models\TeamMeetingInvitee;
use App\Models\User;
use App\Support\BrandedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Confirmation to the meeting organiser that a member replied Yes or No (with their remarks). */
class TeamMeetingReplyMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TeamMeeting $meeting,
        public User $organiser,
        public User $member,
        public TeamMeetingInvitee $invitee
    ) {
    }

    public function build()
    {
        $yes = $this->invitee->response === TeamMeetingInvitee::RESPONSE_YES;
        $content = BrandedMail::renderBody('emails.bodies.team_meeting_reply', [
            'meeting' => $this->meeting,
            'organiser' => $this->organiser,
            'member' => $this->member,
            'invitee' => $this->invitee,
            'yes' => $yes,
        ]);
        $headerTitle = $yes ? 'Team Meeting Accepted' : 'Team Meeting Declined';

        $mail = $this->from(BrandedMail::alertsFromAddress(), BrandedMail::alertsFromName($this->member->name))
            ->subject($this->member->name . ' replied ' . ($yes ? 'Yes' : 'No') . ': ' . $this->meeting->title)
            ->view(BrandedMail::LAYOUT, compact('content', 'headerTitle') + BrandedMail::subscriberLayoutData($this->organiser));

        if (!empty($this->member->email)) {
            BrandedMail::applySubscriberReplyTo($mail, $this->member->email, $this->member->name);
        } else {
            BrandedMail::applyDefaultReplyTo($mail);
        }

        return $mail;
    }
}
