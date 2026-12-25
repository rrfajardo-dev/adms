<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\HrLoginRedirect;
use Illuminate\Http\Request;
use PragmaRX\Google2FA\Google2FA;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class TwoFactorController extends Controller
{
    /**
     * Show the setup screen (QR code) if not already enrolled,
     * or a "already enabled" message if they are.
     */
    public function show(Request $request)
    {
        $user = $request->user();

        if ($user->google2fa_enabled) {
            return redirect('/home')->with('status', '2FA is already enabled on your account.');
        }

        $google2fa = new Google2FA();

        // Reuse an existing pending secret if one was already generated,
        // otherwise create a fresh one.
        $secret = $user->google2fa_secret
            ? decrypt($user->google2fa_secret)
            : $google2fa->generateSecretKey();

        if (!$user->google2fa_secret) {
            $user->update(['google2fa_secret' => encrypt($secret)]);
        }

        $qrCodeUrl = $google2fa->getQRCodeUrl(
            config('app.name'),
            $user->email,
            $secret
        );

        $renderer = new ImageRenderer(new RendererStyle(200), new SvgImageBackEnd());
        $writer = new Writer($renderer);
        $qrSvg = $writer->writeString($qrCodeUrl);

        return view('auth.2fa-setup', compact('qrSvg', 'secret'));
    }

    /**
     * Confirm the code entered during initial setup, and turn 2FA on.
     */
    public function enable(Request $request)
    {
        if ($request->user()->google2fa_enabled) {
            return redirect('/home');
        }

        $request->validate(['one_time_password' => 'required']);

        $google2fa = new Google2FA();
        $valid = $google2fa->verifyKey(
            decrypt($request->user()->google2fa_secret),
            $request->one_time_password
        );

        if ($valid) {
            $request->user()->update(['google2fa_enabled' => true]);
            session(['google2fa_verified' => true]);
            $request->session()->regenerate();

            $request->user()->update(['current_session_id' => $request->session()->getId()]);

            return redirect('/home')->with('status', '2FA enabled successfully.');
        }

        return back()->withErrors(['one_time_password' => 'Invalid code.']);
    }

    /**
     * Turn 2FA off and wipe the stored secret.
     */
    public function disable(Request $request)
    {
        $request->user()->update([
            'google2fa_enabled' => false,
            'google2fa_secret' => null,
        ]);

        session()->forget('google2fa_verified');

        return redirect('/home')->with('status', '2FA disabled.');
    }

    /**
     * Show the "enter your code" challenge screen, used on every login
     * once 2FA is enabled for the account.
     */
    public function showVerifyForm()
    {
        return view('auth.2fa-verify');
    }

    /**
     * Verify the code entered at login time.
     */
    public function verify(Request $request)
    {
        if (! $request->user()->google2fa_enabled || ! $request->user()->google2fa_secret) {
            return redirect()->route('2fa/setup');
        }

        $request->validate(['one_time_password' => 'required']);

        $google2fa = new Google2FA();
        $valid = $google2fa->verifyKey(
            decrypt($request->user()->google2fa_secret),
            $request->one_time_password
        );

        if ($valid) {
            session(['google2fa_verified' => true]);
            $request->session()->regenerate();

            $request->user()->update(['current_session_id' => $request->session()->getId()]);

            return redirect()->to(HrLoginRedirect::target());
        }

        return back()->withErrors(['one_time_password' => 'Invalid code.']);
    }
}