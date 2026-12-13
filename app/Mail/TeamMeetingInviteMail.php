<?php

namespace App\Mail;

use App\Models\TeamMeeting;
use App\Models\User;
use App\Support\BrandedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Team meeting invitation to one member: meeting details, the online meeting link, Yes / No reply links. */
class TeamMeetingInviteMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TeamMeeting $meeting,
        public User $organiser,
        public User $member,
        public string $yesUrl,
        public string $noUrl
    ) {
    }

    public function build()
    {
        $content = BrandedMail::renderBody('emails.bodies.team_meeting_invite', [
            'meeting' => $this->meeting,
            'organiser' => $this->organiser,
            'member' => $this->member,
            'yesUrl' => $this->yesUrl,
            'noUrl' => $this->noUrl,
        ]);
        $headerTitle = 'Team Meeting Invitation';

        $mail = $this->from(BrandedMail::alertsFromAddress(), BrandedMail::alertsFromName(BrandedMail::businessName($this->organiser)))
            ->subject('Team Meeting: ' . $this->meeting->title . ' - ' . $this->meeting->dateLabel() . ' ' . $this->meeting->timeLabel())
            ->view(BrandedMail::LAYOUT, compact('content', 'headerTitle') + BrandedMail::subscriberLayoutData($this->organiser));

        if (!empty($this->organiser->email)) {
            BrandedMail::applySubscriberReplyTo($mail, $this->organiser->email, $this->organiser->name);
        } else {
            BrandedMail::applyDefaultReplyTo($mail);
        }

        return $mail;
    }
}
