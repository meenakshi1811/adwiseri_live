<?php

namespace App\Services;

use App\Mail\TeamMeetingInviteMail;
use App\Mail\TeamMeetingReplyMail;
use App\Models\TeamMeeting;
use App\Models\TeamMeetingInvitee;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Team Meetings (Communications module): a user picks members of their own account (the
 * subscriber and their staff users), and each one gets an email and a system notification with
 * the online meeting link and Yes / No reply links. A reply (with optional remarks) is stored on
 * the invitee row and confirmed to the organiser by email and notification.
 *
 * The online meeting itself runs on Jitsi Meet (free, no account or API key needed to create a
 * meeting): each meeting gets its own hard-to-guess room address. The address base can point to
 * another Jitsi server with TEAM_MEETING_BASE_URL.
 */
class TeamMeetingService
{
    public const NOTIFICATION_TYPE = 'team_meetings';

    public function ensureTablesExist(): void
    {
        if (!Schema::hasTable('team_meetings')) {
            Schema::create('team_meetings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('subscriber_id')->index();
                $table->unsignedBigInteger('organiser_id')->index();
                $table->string('title', 150);
                $table->text('agenda')->nullable();
                $table->date('meeting_date');
                $table->time('meeting_time');
                $table->unsignedSmallInteger('duration_minutes')->default(30);
                $table->string('meeting_link');
                $table->string('status', 20)->default(TeamMeeting::STATUS_SCHEDULED);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('team_meeting_invitees')) {
            Schema::create('team_meeting_invitees', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('team_meeting_id');
                $table->unsignedBigInteger('user_id')->index();
                $table->string('response', 10)->default(TeamMeetingInvitee::RESPONSE_PENDING);
                $table->text('remarks')->nullable();
                $table->timestamp('responded_at')->nullable();
                $table->timestamps();

                $table->unique(['team_meeting_id', 'user_id']);
                $table->foreign('team_meeting_id')->references('id')->on('team_meetings')->onDelete('cascade');
            });
        }
    }

    public function subscriberIdFor(User $user): int
    {
        return empty($user->added_by) ? (int) $user->id : (int) $user->added_by;
    }

    /** Everyone in the user's account (the subscriber and their staff users) except the user. */
    public function invitableUsers(User $user): Collection
    {
        $subscriberId = $this->subscriberIdFor($user);

        return User::where(function ($q) use ($subscriberId) {
            $q->where('id', $subscriberId)->orWhere('added_by', $subscriberId);
        })
            ->where('id', '!=', $user->id)
            ->whereNotNull('email')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'user_type', 'added_by']);
    }

    /** A new, hard-to-guess Jitsi Meet room address for one meeting. */
    public function newMeetingLink(string $title): string
    {
        $base = rtrim((string) config('services.team_meetings.base_url', 'https://meet.jit.si'), '/');
        $slug = Str::of($title)->ascii()->replaceMatches('/[^A-Za-z0-9]+/', '')->limit(30, '');

        return $base . '/Adwiseri' . ($slug->isNotEmpty() ? '-' . $slug : '') . '-' . Str::random(16);
    }

    /**
     * Saves the meeting and its invitees, then emails and notifies each invitee.
     *
     * @param  array{title: string, agenda?: ?string, meeting_date: string, meeting_time: string, duration_minutes: int}  $data
     * @param  int[]  $memberIds  already checked against invitableUsers()
     * @return array{meeting: TeamMeeting, emailed: int, email_failed: string[]}
     */
    public function arrange(User $organiser, array $data, array $memberIds): array
    {
        $this->ensureTablesExist();

        $meeting = TeamMeeting::create([
            'subscriber_id' => $this->subscriberIdFor($organiser),
            'organiser_id' => $organiser->id,
            'title' => $data['title'],
            'agenda' => $data['agenda'] ?? null,
            'meeting_date' => $data['meeting_date'],
            'meeting_time' => Carbon::createFromFormat('H:i', $data['meeting_time'])->format('H:i:s'),
            'duration_minutes' => (int) $data['duration_minutes'],
            'meeting_link' => $this->newMeetingLink($data['title']),
            'status' => TeamMeeting::STATUS_SCHEDULED,
        ]);

        $members = User::whereIn('id', $memberIds)->get();
        $emailed = 0;
        $failed = [];

        foreach ($members as $member) {
            $invitee = TeamMeetingInvitee::create([
                'team_meeting_id' => $meeting->id,
                'user_id' => $member->id,
                'response' => TeamMeetingInvitee::RESPONSE_PENDING,
            ]);

            $replyUrl = $this->replyUrl($invitee);

            try {
                Mail::to($member->email)->send(new TeamMeetingInviteMail(
                    $meeting,
                    $organiser,
                    $member,
                    $this->replyUrl($invitee, TeamMeetingInvitee::RESPONSE_YES),
                    $this->replyUrl($invitee, TeamMeetingInvitee::RESPONSE_NO)
                ));
                $emailed++;
            } catch (\Throwable $e) {
                Log::error('Team meeting invite email failed for user ' . $member->id . ' (meeting ' . $meeting->id . '): '
                    . get_class($e) . ': ' . $e->getMessage());
                $failed[] = $member->name;
            }

            // The meeting is saved and emailed by now: a notification problem must not turn into an
            // error page (a retry would send the invitations twice).
            try {
                app(NotificationService::class)->notifyUser(
                    $member,
                    self::NOTIFICATION_TYPE,
                    'Team meeting: ' . $meeting->title,
                    $organiser->name . ' invited you to an online meeting on ' . $meeting->dateLabel() . ' at '
                        . $meeting->timeLabel() . '. Please reply Yes or No.',
                    $replyUrl
                );
            } catch (\Throwable $e) {
                Log::error('Team meeting notification failed for user ' . $member->id . ' (meeting ' . $meeting->id . '): '
                    . get_class($e) . ': ' . $e->getMessage());
            }
        }

        return ['meeting' => $meeting, 'emailed' => $emailed, 'email_failed' => $failed];
    }

    /**
     * The invitee's reply page (signed, so it opens from the email without signing in). With $choice,
     * Yes or No is already picked on the page.
     */
    public function replyUrl(TeamMeetingInvitee $invitee, ?string $choice = null): string
    {
        $params = ['invitee' => $invitee->id];
        if ($choice !== null) {
            $params['choice'] = $choice;
        }

        return URL::temporarySignedRoute('team_meetings.reply', $this->linkExpiry($invitee), $params);
    }

    public function replySaveUrl(TeamMeetingInvitee $invitee): string
    {
        return URL::temporarySignedRoute('team_meetings.reply.save', $this->linkExpiry($invitee), ['invitee' => $invitee->id]);
    }

    /** Links work until a day after the meeting starts (at least a week from when they are made). */
    private function linkExpiry(TeamMeetingInvitee $invitee): Carbon
    {
        $start = $invitee->meeting ? $invitee->meeting->startsAt() : null;
        $expiry = now()->addDays(7);
        if ($start && $start->copy()->addDay()->gt($expiry)) {
            $expiry = $start->copy()->addDay();
        }

        return $expiry;
    }

    /**
     * Stores the invitee's reply and confirms it to the organiser (email + notification). A reply can
     * be changed until the meeting starts; the organiser hears about each change.
     */
    public function recordReply(TeamMeetingInvitee $invitee, string $response, ?string $remarks): void
    {
        $invitee->response = $response;
        $invitee->remarks = $remarks !== null && trim($remarks) !== '' ? trim($remarks) : null;
        $invitee->responded_at = now();
        $invitee->save();

        $meeting = $invitee->meeting;
        $organiser = $meeting ? User::find($meeting->organiser_id) : null;
        $member = $invitee->user;
        if (!$meeting || !$organiser || !$member) {
            return;
        }

        $answer = $response === TeamMeetingInvitee::RESPONSE_YES ? 'Yes (will attend)' : 'No (cannot attend)';

        if (!empty($organiser->email)) {
            try {
                Mail::to($organiser->email)->send(new TeamMeetingReplyMail($meeting, $organiser, $member, $invitee));
            } catch (\Throwable $e) {
                Log::error('Team meeting reply email failed for organiser ' . $organiser->id . ' (meeting ' . $meeting->id . '): '
                    . get_class($e) . ': ' . $e->getMessage());
            }
        }

        app(NotificationService::class)->notifyUser(
            $organiser,
            self::NOTIFICATION_TYPE,
            $member->name . ' replied ' . ($response === TeamMeetingInvitee::RESPONSE_YES ? 'Yes' : 'No') . ': ' . $meeting->title,
            $answer . ($invitee->remarks ? ' — Remarks: ' . Str::limit($invitee->remarks, 150) : ''),
            route('team_meetings')
        );
    }
}
