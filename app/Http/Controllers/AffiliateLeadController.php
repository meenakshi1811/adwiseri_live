<?php

namespace App\Http\Controllers;

use App\Models\AffiliateLead;
use App\Models\AffiliateLeadFollowUp;
use App\Models\Countries;
use App\Models\User;
use App\Services\AffiliateLeadService;
use App\Services\AffiliateReportSettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Affiliate portal > Leads (Enquiries). Each affiliate sees and manages only their own leads.
 */
class AffiliateLeadController extends Controller
{
    public function __construct(private AffiliateLeadService $leads)
    {
    }

    /** The affiliate's linked user, or null when no affiliate is signed in. */
    private function portalUser(): ?User
    {
        $account = Auth::guard('affiliates')->user();
        if (!$account) {
            return null;
        }
        $user = app(AffiliateReportSettingService::class)->resolveLinkedUser($account);
        if ($user) {
            $user['type_user'] = 'affiliate';
        }

        return $user;
    }

    /** The lead, only when it belongs to this affiliate; anyone else's lead is "not found". */
    private function ownedLead(User $user, $id): AffiliateLead
    {
        $lead = AffiliateLead::where('user_id', $user->id)->find((int) $id);
        if (!$lead) {
            abort(404);
        }

        return $lead;
    }

    public function index()
    {
        $user = $this->portalUser();
        if (!$user) {
            return redirect()->route('affiliate.createLogin');
        }

        $this->leads->syncConversions((int) $user->id);
        $leads = AffiliateLead::with('followUps')
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->get();
        $subscribersByEmail = $this->leads->matchedSubscribers((int) $user->id);

        return view('affiliate.leads', [
            'user' => $user,
            'affiliateUser' => Auth::guard('affiliates')->user(),
            'page' => 'leads',
            'leads' => $leads,
            'subscribersByEmail' => $subscribersByEmail,
            'countries' => Countries::orderBy('country_name')->pluck('country_name'),
            'sources' => AffiliateLeadService::SOURCES,
            'statuses' => AffiliateLeadService::STATUSES,
            'stats' => $this->leads->stats((int) $user->id),
        ]);
    }

    private function rules(): array
    {
        return [
            'name' => 'required|string|max:191',
            'business_name' => 'nullable|string|max:191',
            'email' => 'nullable|email|max:191',
            'phone' => 'nullable|string|max:50',
            'country' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'lead_source' => ['nullable', 'string', Rule::in(AffiliateLeadService::SOURCES)],
            'lead_status' => ['nullable', 'string', Rule::in(AffiliateLeadService::STATUSES)],
            'notes' => 'nullable|string|max:2000',
        ];
    }

    private function fill(AffiliateLead $lead, array $data): void
    {
        $lead->name = trim($data['name']);
        $lead->business_name = $data['business_name'] ?? null;
        $lead->email = isset($data['email']) ? strtolower(trim($data['email'])) : null;
        $lead->phone = $data['phone'] ?? null;
        $lead->country = $data['country'] ?? null;
        $lead->city = $data['city'] ?? null;
        $lead->lead_source = $this->leads->normalizeSource($data['lead_source'] ?? null);
        $lead->lead_status = $this->leads->normalizeStatus($data['lead_status'] ?? null, $lead->lead_status ?: 'Open');
        $lead->notes = $data['notes'] ?? null;
    }

    public function store(Request $request)
    {
        $user = $this->portalUser();
        if (!$user) {
            return redirect()->route('affiliate.createLogin');
        }
        $data = $request->validate($this->rules());

        $lead = new AffiliateLead(['user_id' => $user->id]);
        $this->fill($lead, $data);
        $lead->last_worked_at = now();
        $lead->save();
        AffiliateLeadFollowUp::create(['affiliate_lead_id' => $lead->id, 'user_id' => $user->id, 'status' => $lead->lead_status, 'note' => 'Lead added.']);
        $this->leads->syncConversions((int) $user->id);

        return redirect()->route('affiliate_leads')->with('lead_saved', 'Lead added.');
    }

    public function update(Request $request, $id)
    {
        $user = $this->portalUser();
        if (!$user) {
            return redirect()->route('affiliate.createLogin');
        }
        $lead = $this->ownedLead($user, $id);
        $data = $request->validate($this->rules());

        $before = $lead->lead_status;
        $this->fill($lead, $data);
        $lead->last_worked_at = now();
        $lead->save();
        if ($before !== $lead->lead_status) {
            AffiliateLeadFollowUp::create(['affiliate_lead_id' => $lead->id, 'user_id' => $user->id, 'status' => $lead->lead_status, 'note' => 'Status changed from ' . $before . ' to ' . $lead->lead_status . '.']);
        }
        $this->leads->syncConversions((int) $user->id);

        return redirect()->route('affiliate_leads')->with('lead_saved', 'Lead updated.');
    }

    public function followUp(Request $request, $id)
    {
        $user = $this->portalUser();
        if (!$user) {
            return redirect()->route('affiliate.createLogin');
        }
        $lead = $this->ownedLead($user, $id);
        $data = $request->validate([
            'lead_status' => ['required', 'string', Rule::in(AffiliateLeadService::STATUSES)],
            'note' => 'required|string|max:2000',
        ]);

        $lead->lead_status = $data['lead_status'];
        $lead->last_worked_at = now();
        $lead->save();
        AffiliateLeadFollowUp::create(['affiliate_lead_id' => $lead->id, 'user_id' => $user->id, 'status' => $data['lead_status'], 'note' => $data['note']]);

        return redirect()->route('affiliate_leads')->with('lead_saved', 'Follow-up saved.');
    }

    public function destroy($id)
    {
        $user = $this->portalUser();
        if (!$user) {
            return redirect()->route('affiliate.createLogin');
        }
        $lead = $this->ownedLead($user, $id);
        AffiliateLeadFollowUp::where('affiliate_lead_id', $lead->id)->delete();
        $lead->delete();

        return redirect()->route('affiliate_leads')->with('lead_saved', 'Lead deleted.');
    }
}
