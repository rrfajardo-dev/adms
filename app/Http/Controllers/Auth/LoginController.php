<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\HrLoginRedirect;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Session;
use Auth;
use DB;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    public function __construct()
    {
        $this->middleware('guest')->except(['logout', 'locked', 'unlock']);
    }

    /** Display the login page */
    public function login()
    {
        return view('auth.login');
    }

    /** Authenticate user and redirect */
    public function authenticate(Request $request)
    {
        $request->validate([
            'email'    => 'required|string',
            'password' => 'required|string',
        ]);
        try {
            $credentials = $request->only('email', 'password');
            // $credentials = $request->only('email', 'password') + ['status' => 'Active'];
            if (Auth::attempt($credentials)) {
                $user = Auth::user();
                Session::put($this->getUserSessionData($user));

                app(AuditLogger::class)->record(
                    'user.login',
                    "HR user {$user->email} signed in",
                    ['email' => $user->email],
                    $user,
                    actor: $user,
                );

                return redirect()->to(HrLoginRedirect::target())->with('success', 'Login successfully :)');
            }

            $failed = User::where('email', $request->input('email'))->first();
            app(AuditLogger::class)->record(
                'user.login_failed',
                'HR sign-in failed',
                ['email' => (string) $request->input('email')],
                $failed,
                actorType: 'user',
                actorName: (string) $request->input('email'),
                actorId: $failed?->id,
            );

            return redirect('login')->with('error', 'Wrong Username or Password');
        } catch (\Exception $e) {
            \Log::info($e);
            return redirect()->back()->with('error', 'Login failed. Please try again.');
        }
    }

    /** Prepare User Session Data */
    private function getUserSessionData($user)
    {
        return [
            'fname'                => $user->fname,
            'mname'                => $user->mname,
            'lname'                => $user->lname,
            'email'                => $user->email,
            'office_id'            => $user->office_id,
            'rank_id'              => $user->rank_id,
            'phone_number'         => $user->phone_number,
            'qual'                 => $user->qual,
            'badge'                => $user->badge,
            'gender'               => $user->gender,
            'bdate'                => $user->bdate,
            'phone'                => $user->phone,
        ];
    }


    /** Logout and clear session */
    public function logout(Request $request)
    {
        // Log out only the HR ("web") guard and drop HR-specific session keys. Flushing the whole
        // session would also sign out an applicant who is logged in from the same browser.
        $user = Auth::guard('web')->user();
        if ($user) {
            app(AuditLogger::class)->record(
                'user.logout',
                "HR user {$user->email} signed out",
                ['email' => $user->email],
                $user,
                actor: $user,
            );
        }

        Auth::guard('web')->logout();
        $request->session()->forget(array_merge(array_keys($this->getUserSessionData(new User())), ['google2fa_verified']));
        $request->session()->regenerateToken();
        return redirect('login')->with('success', 'You have been logged out successfully!');
    }
}