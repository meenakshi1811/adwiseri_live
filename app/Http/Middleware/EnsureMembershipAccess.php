<?php

namespace App\Http\Middleware;

use App\Services\SubscriptionLapseService;
use App\Services\SubscriptionTermPricing;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureMembershipAccess
{
    /** @var array<int, string> */
    private const LAPSED_ALLOWED_ROUTE_NAMES = [
        'membership',
        'membership_renewal',
        'user_membership',
        'upgrade_membership',
        'make_payment',
        'pay_securely',
        'stripe.post',
        'logout',
        'check_login',
        '/',
        'home',
    ];

    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return $next($request);
        }

        $user = Auth::user();

        if (!SubscriptionTermPricing::isMembershipAccessBlocked($user)) {
            return $next($request);
        }

        // The lapse term is over: clear the wallet and offers now if the daily job has not yet.
        $subscriber = SubscriptionTermPricing::billingSubscriber($user);
        if ($subscriber) {
            try {
                app(SubscriptionLapseService::class)->process($subscriber);
            } catch (\Throwable $e) {
                \Log::warning('Lapse processing failed', ['user_id' => $subscriber->id, 'error' => $e->getMessage()]);
            }
        }

        $routeName = $request->route()?->getName();

        if ($routeName && in_array($routeName, self::LAPSED_ALLOWED_ROUTE_NAMES, true)) {
            return $next($request);
        }

        // Data-claim time: after the 30-day lapse term the account owner can still download all their
        // data, until 60 days after expiry (the download action itself checks who and when).
        if ($routeName === 'download_all_data' && $subscriber
            && app(SubscriptionLapseService::class)->withinDataClaimTime($subscriber)) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => 'Your subscription has lapsed. Please renew or choose a new plan to continue.',
            ], 403);
        }

        // Signed in, but no module access: the Subscription page shows the renewal message and a
        // Renew button (staff are asked to contact their account owner).
        return redirect()
            ->route('user_membership')
            ->with('subscription_lapsed', true);
    }
}
