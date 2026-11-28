<?php

namespace App\Http\Controllers;
use DB;
use Auth;
use Hash;
use App;
use Mail;
use Session;
use Cookie;
use Validator;
use Carbon\Carbon;
use Illuminate\Http\Request;

use App\Models\User;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    // public function __construct()
    // {
    //     $this->middleware(['auth','check.device']);
    // }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */

     public function index()
    {
        if (config('app.sys_ops_level') !== '117X_ENABLED') {
            return response()->json(['error' => 'Access denied.'], 403);
        }

        $user = Auth::user();
        if($user){
            if($user->user_type=='admin' or $user->user_type == 'Support'){

                $users = User::get();
                return redirect()->route('admin_profile');
            }
            else{
                $user = Auth::user();
                return redirect()->route('login');
            }
        }
        else{
            return redirect('/login');
        }
    }

    public function logout()
    {
        $user = Auth::user() ?? Auth::guard('affiliates')->user();
        $user_type = $user->user_type ?? null;

        $this->endSession();

        if ($user_type == 'admin') {
            return redirect('/admin');
        } elseif ($user_type == 'Affiliate' || $user instanceof \App\Models\Affiliates) {
            return redirect('/AffiliatesLogin');
        }

        return redirect()->route('login');
    }

    public function logout_affiliate()
    {
        $this->endSession();

        return redirect('/AffiliatesLogin');
    }

    /**
     * Signs out of every login (users and affiliates, including their "remember me" cookies) and
     * starts a fresh session with a new CSRF token. Affiliate logout used to sign out of the wrong
     * login (the default one), and neither logout renewed the session.
     */
    private function endSession(): void
    {
        foreach (['web', 'affiliates'] as $guard) {
            try {
                if (Auth::guard($guard)->check()) {
                    Auth::guard($guard)->logout();
                }
            } catch (\Throwable $e) {
                // A guard that cannot be read is already signed out.
            }
        }

        Session::flush();
        Session::invalidate();
        Session::regenerateToken();
    }
}
