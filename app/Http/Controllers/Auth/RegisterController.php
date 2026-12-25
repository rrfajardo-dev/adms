<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Rank;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class RegisterController extends Controller
{
    /** Show the registration page */
    public function register()
    {
        return view('auth.register', [
            'ranks' => Rank::orderBy('id')->get(),
        ]);
    }

    /** Store New User */
    public function storeUser(Request $request)
    {
        try {
            $validated = $request->validate([
                'fname' => ['required', 'string', 'max:255'],
                'mname' => ['required', 'string', 'max:255'],
                'lname' => ['required', 'string', 'max:255'],
                'rank_id' => ['required', 'integer', 'exists:ranks,id'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ]);

            User::create([
                'fname' => $validated['fname'],
                'mname' => $validated['mname'],
                'lname' => $validated['lname'],
                'rank_id' => $validated['rank_id'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);
        } catch (QueryException $exception) {
            Log::error('Registration failed while creating a user.', [
                'email' => $request->input('email'),
                'exception' => $exception,
            ]);

            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['registration' => 'We could not create your account. Please try again later.']);
        }

        return redirect()->route('login')->with('success', 'Your account has been created. Please sign in.');
    }
}
