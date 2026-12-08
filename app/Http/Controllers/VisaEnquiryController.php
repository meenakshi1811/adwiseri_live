<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

use App\Models\VisaEnquiry;
use App\Models\Activities;
use App\Models\User;
use App\Models\EnquiryResidencyHistory;
use App\Models\EnquiryTravelHistory;
use App\Models\EnquiryRefusalHistory;
use App\Models\EnquiryWorkExperience;
use App\Models\EnquiryChild;
use App\Models\EnquiryFundingSource;
use App\Services\LeadEnquiryService;

class VisaEnquiryController extends Controller
{
    private function normalizeDateValue($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = is_string($value) ? trim($value) : $value;

        if ($value === '') {
            return null;
        }

        $formats = ['d-m-Y', 'Y-m-d', 'd/m/Y', 'Y/m/d'];

        foreach ($formats as $format) {
            try {
                $date = Carbon::createFromFormat($format, (string) $value);
                if ($date && $date->format($format) === (string) $value) {
                    return $date->format('Y-m-d');
                }
            } catch (\Exception $exception) {
                continue;
            }
        }

        try {
            return Carbon::parse((string) $value)->format('Y-m-d');
        } catch (\Exception $exception) {
            return null;
        }
    }

    private function normalizeDateArray($dates): array
    {
        if (!is_array($dates)) {
            return [];
        }

        return array_map(function ($date) {
            return $this->normalizeDateValue($date);
        }, $dates);
    }

    private function normalizeCountryPreferences($countryPreferences): array
    {
        if (!is_array($countryPreferences)) {
            return [null, null, null];
        }

        $normalizedPreferences = collect($countryPreferences)
            ->map(fn ($country) => trim((string) $country))
            ->filter()
            ->unique()
            ->values()
            ->take(3)
            ->all();

        return [
            $normalizedPreferences[0] ?? null,
            $normalizedPreferences[1] ?? null,
            $normalizedPreferences[2] ?? null,
        ];
    }

    public function store(Request $request)
    {
        $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|valid_email|real_email|max:255',
            'contact_no' => 'required|phone_intl',
            'dob' => ['nullable', function ($attribute, $value, $fail) {
                $normalizedDob = $this->normalizeDateValue($value);
                if ($value !== null && trim((string) $value) !== '' && $normalizedDob === null) {
                    $fail('The date of birth is not a valid date.');
                    return;
                }
                if ($normalizedDob !== null && Carbon::parse($normalizedDob)->isAfter(Carbon::today())) {
                    $fail('The date of birth cannot be in the future.');
                }
            }],
            'country_pref' => 'required|array|min:1',
            'country_pref.0' => 'required|string|max:255',
            'country_pref.*' => 'nullable|string|max:255|distinct',
            'visa_category' => 'required|string|max:255',
            'address' => 'required|string|min:3|max:1000',
            'postcode' => 'nullable|regex:/^[A-Za-z0-9\s\-]{3,10}$/',
            'country' => 'required|string|max:255',
            'spouse_apply_together' => 'nullable|boolean',
            'spouse_age' => 'nullable|integer|min:0|max:120',
            'spouse_qualification' => 'nullable|string|max:255',
            'spouse_work_experience_years' => 'nullable|numeric|min:0|max:80',
        ]);

        $subscriber = User::find($request->subscriber_id);
        if ($subscriber) {
            $ccErrors = app(\App\Services\CountryCategorySettingsService::class)->validateEnquirySelection(
                $subscriber,
                $request->country_pref ?? [],
                $request->visa_category
            );
            if (!empty($ccErrors)) {
                return back()->withInput()->withErrors($ccErrors);
            }
        }

        DB::beginTransaction();

        try{
            [$countryPref1, $countryPref2, $countryPref3] = $this->normalizeCountryPreferences($request->country_pref);

            $enquiryData = [
                'subscriber_id' => $request->subscriber_id,
                'full_name' => $request->full_name,
                'dob' => $this->normalizeDateValue($request->dob),
                'email' => $request->email,
                'contact_no' => $request->contact_no,
                'marital_status' => $request->marital_status,
                'address' => $request->address,
                'postcode' => $request->postcode,
                'country' => $request->country,

                'country_pref_1' => $countryPref1,
                'country_pref_2' => $countryPref2,
                'country_pref_3' => $countryPref3,

                'visa_category' => $request->visa_category,

                'qualification' => $request->qualification,
                'institution' => $request->institution,
                'passing_year' => $request->passing_year,
                'grade' => $request->grade,

                'english_test' => $request->english_test,
                'overall_score' => $request->overall_score,
                'test_date' => $this->normalizeDateValue($request->test_date),

                'spouse_name' => $request->spouse_name,
                'spouse_apply_together' => $request->boolean('spouse_apply_together'),
                'spouse_age' => $request->spouse_age,
                'spouse_qualification' => $request->spouse_qualification,
                'spouse_work_experience_years' => $request->spouse_work_experience_years,
                'spouse_email' => null,
                'spouse_dob' => null,
                'spouse_contact' => null,

                'form_date' => $this->normalizeDateValue($request->form_date),
                'place' => $request->place,
                'print_name' => $request->print_name,
                'signature' => $request->signature,
            ];

            if (Schema::hasColumn('visa_enquiries', 'form_date')) {
                $enquiryData['form_date'] = $this->normalizeDateValue($request->form_date);
            }

            if (Schema::hasColumn('visa_enquiries', 'place')) {
                $enquiryData['place'] = $request->place;
            }

            if (Schema::hasColumn('visa_enquiries', 'print_name')) {
                $enquiryData['print_name'] = $request->print_name;
            } elseif (Schema::hasColumn('visa_enquiries', 'sign_name')) {
                $enquiryData['sign_name'] = $request->print_name;
            }

            $leadService = app(LeadEnquiryService::class);
            $enquiryData = array_merge(
                $enquiryData,
                $leadService->leadFollowUpFieldsForEnquiryForm($request, auth()->user())
            );

            $enquiry = VisaEnquiry::create($enquiryData);

            $subscriber = User::find($request->subscriber_id);
            $activity = new Activities();
            $activity->subscriber_id = $request->subscriber_id;
            $activity->user_id = $request->subscriber_id;
            $activity->user_name = $subscriber->name ?? 'Subscriber';
            $activity->activity_name = "New Enquiry Added";
            $activity->activity_detail = "New enquiry {$enquiry->full_name} submitted at " . Carbon::now()->format('d M, Y H:i:s');
            $activity->activity_icon = "user.png";
            $activity->save();


            /* Residency History */

            if($request->res_country){
                foreach($request->res_country as $key=>$country){

                    EnquiryResidencyHistory::create([
                        'enquiry_id' => $enquiry->id,
                        'country' => $country,
                        'duration' => $request->res_duration[$key] ?? null,
                        'visa_category' => $request->res_visa[$key] ?? null
                    ]);

                }
            }


            /* Travel History */

            if($request->travel_country){
                foreach($request->travel_country as $key=>$country){

                    EnquiryTravelHistory::create([
                        'enquiry_id' => $enquiry->id,
                        'country' => $country,
                        'duration' => $request->travel_duration[$key] ?? null
                    ]);

                }
            }


            /* Visa Refusal */
            $refusalDates = $this->normalizeDateArray($request->refusal_date ?? []);
            if($request->refusal_country){
                foreach($request->refusal_country as $key=>$country){

                    EnquiryRefusalHistory::create([
                        'enquiry_id' => $enquiry->id,
                        'country' => $country,
                        'refusal_date' => $refusalDates[$key] ?? null,
                        'refusal_reason' => $request->refusal_reason[$key] ?? null
                    ]);

                }
            }


            /* Work Experience */
            $joiningDates = $this->normalizeDateArray($request->joining_date ?? []);
            $toDates = $this->normalizeDateArray($request->to_date ?? []);
            if($request->job_title){
                foreach($request->job_title as $key=>$job){

                    EnquiryWorkExperience::create([
                        'enquiry_id' => $enquiry->id,
                        'job_title' => $job,
                        'employer' => $request->employer[$key] ?? null,
                        'work_country' => $request->work_country[$key] ?? null,
                        'joining_date' => $joiningDates[$key] ?? null,
                        'to_date' => $toDates[$key] ?? null
                    ]);

                }
            }


            /* Children */
            $childDobs = $this->normalizeDateArray($request->child_dob ?? []);
            if($request->child_name){
                foreach($request->child_name as $key=>$child){

                    EnquiryChild::create([
                        'enquiry_id' => $enquiry->id,
                        'child_name' => $child,
                        'child_age' => $request->child_age[$key] ?? null,
                        'child_gender' => $request->child_relation[$key] ?? ($request->child_gender[$key] ?? null),
                        'child_dob' => $childDobs[$key] ?? null,
                        'apply_together' => !empty($request->child_apply_together[$key]) ? 1 : 0
                    ]);

                }
            }


            /* Funding Sources */

            if($request->funding){
                foreach($request->funding as $fund){

                    EnquiryFundingSource::create([
                        'enquiry_id' => $enquiry->id,
                        'funding_source' => $fund
                    ]);

                }
            }

            DB::commit();

            return redirect()->route('enquiries')->with('success','Enquiry submitted successfully.');

        }catch(\Exception $e){

            DB::rollBack();
            echo'<pre>'; print_r($e->getMessage()); echo'</pre>';exit();
            return redirect()->back()->with('error','Something went wrong. Please try again.');

        }

    }

}
