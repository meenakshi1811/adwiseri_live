<?php

namespace App\Http\Controllers;

use App\Models\TeamMeeting;
use App\Models\TeamMeetingInvitee;
use App\Services\TeamMeetingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Communications > Team Meetings: arrange an online meeting with account members, and their replies. */
class TeamMeetingController extends Controller
{
    public function __construct(private TeamMeetingService $service)
    {
    }

    public function index()
    {
        $user = Auth::user();
        if (membership_access_blocked($user)) {
            return redirect()->route('user_membership')->with('price_plan_expiry', 'Please renew or upgrade your subscription plan.');
        }

        $this->service->ensureTablesExist();

        $members = $this->service->invitableUsers($user);
        $arranged = TeamMeeting::with(['invitees.user:id,name'])
            ->where('organiser_id', $user->id)
            ->orderByDesc('meeting_date')->orderByDesc('meeting_time')
            ->get();
        $invitations = TeamMeetingInvitee::with(['meeting.organiser:id,name'])
            ->where('user_id', $user->id)
            ->whereHas('meeting')
            ->get()
            ->sortByDesc(fn ($i) => optional($i->meeting->startsAt())->timestamp)
            ->values();
        $replyUrls = $invitations->mapWithKeys(fn ($i) => [$i->id => $this->service->replyUrl($i)]);

        $page = 'team_meetings';

        return view('web.team_meetings', compact('user', 'page', 'members', 'arranged', 'invitations', 'replyUrls'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        // The site-wide date picker (web/layout/footer) turns the date field into a dd-mm-yyyy text
        // box; the database column needs yyyy-mm-dd.
        $rawDate = trim((string) $request->input('meeting_date'));
        if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/', $rawDate, $m)) {
            $request->merge(['meeting_date' => sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1])]);
        }

        $data = $request->validate([
            'title' => 'required|string|max:150',
            'agenda' => 'nullable|string|max:2000',
            'meeting_date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'meeting_time' => 'required|date_format:H:i',
            'duration_minutes' => 'required|integer|in:15,30,45,60,90,120',
            'members' => 'required|array|min:1',
            'members.*' => 'integer',
        ], [
            'members.required' => 'Please select at least one member.',
            'meeting_date.date_format' => 'Please choose a valid meeting date.',
        ]);

        $start = Carbon::parse($data['meeting_date'] . ' ' . $data['meeting_time']);
        if ($start->lte(now())) {
            return back()->withInput()->withErrors(['meeting_time' => 'Please choose a time in the future.']);
        }

        // Only members of the organiser's own account can be invited.
        $allowed = $this->service->invitableUsers($user)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $memberIds = array_values(array_intersect(array_map('intval', $data['members']), $allowed));
        if (!$memberIds) {
            return back()->withInput()->withErrors(['members' => 'Please select at least one member from your list of users.']);
        }

        $result = $this->service->arrange($user, $data, $memberIds);

        $message = 'Meeting arranged. Invitations sent to ' . count($memberIds) . ' member(s) by email and notification.';
        if ($result['email_failed']) {
            $message = 'Meeting arranged and members notified in the system, but the email could not be sent to: '
                . implode(', ', $result['email_failed']) . '.';
        }

        return redirect()->route('team_meetings')->with($result['email_failed'] ? 'team_meeting_warning' : 'team_meeting_success', $message);
    }

    /** Reply page from the email or notification (signed link: works without signing in). */
    public function reply(Request $request, TeamMeetingInvitee $invitee)
    {
        $meeting = $invitee->meeting;
        if (!$meeting) {
            abort(404);
        }

        $choice = in_array($request->query('choice'), [TeamMeetingInvitee::RESPONSE_YES, TeamMeetingInvitee::RESPONSE_NO], true)
            ? $request->query('choice')
            : ($invitee->response !== TeamMeetingInvitee::RESPONSE_PENDING ? $invitee->response : null);

        return view('web.team_meeting_reply', [
            'invitee' => $invitee,
            'meeting' => $meeting,
            'organiser' => $meeting->organiser,
            'choice' => $choice,
            'closed' => $meeting->hasStarted() || $meeting->status === TeamMeeting::STATUS_CANCELLED,
            'saveUrl' => $this->service->replySaveUrl($invitee),
            'saved' => (bool) session('team_meeting_reply_saved'),
        ]);
    }

    public function saveReply(Request $request, TeamMeetingInvitee $invitee)
    {
        $meeting = $invitee->meeting;
        if (!$meeting) {
            abort(404);
        }

        $data = $request->validate([
            'response' => 'required|in:yes,no',
            'remarks' => 'nullable|string|max:1000',
        ], [
            'response.required' => 'Please choose Yes or No.',
        ]);

        if ($meeting->hasStarted() || $meeting->status === TeamMeeting::STATUS_CANCELLED) {
            return redirect($this->service->replyUrl($invitee));
        }

        $this->service->recordReply($invitee, $data['response'], $data['remarks'] ?? null);

        return redirect($this->service->replyUrl($invitee))->with('team_meeting_reply_saved', true);
    }
}
