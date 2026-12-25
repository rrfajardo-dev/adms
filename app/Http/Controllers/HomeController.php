<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\ApplicantDocument;
use App\Models\JobApplication;
use App\Models\JobPosition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class HomeController extends Controller
{
    protected const THEMES = ['light', 'dark'];

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $canViewApplicants = (bool) $user->can('view applicants');
        $canViewPositions = (bool) $user->can('view job positions');

        return view('dashboard.home', [
            'applicantCount'     => $canViewApplicants ? Applicant::count() : null,
            'openPositionCount'  => $canViewPositions ? JobPosition::open()->count() : null,
            'applicationCount'   => $canViewApplicants ? JobApplication::count() : null,
            'documentCount'      => $user->can('view applicant documents') ? ApplicantDocument::count() : null,
            'perPosition'        => $canViewPositions
                ? JobPosition::query()->withCount('applications')->orderByDesc('applications_count')->orderBy('title')->limit(10)->get()
                : collect(),
            'recentApplicants'   => $canViewApplicants
                ? Applicant::query()->with('profile')->latest()->limit(8)->get()
                : collect(),
            'recentApplications' => $canViewApplicants
                ? JobApplication::query()->with(['applicant.profile', 'jobPosition'])->latest()->limit(8)->get()
                : collect(),
            'canViewApplicants'  => $canViewApplicants,
            'canViewPositions'   => $canViewPositions,
        ]);
    }

    public function profile(Request $request)
    {
        return view('dashboard.profile', [
            'user'   => $request->user()->load(['rank', 'office']),
            'themes' => self::THEMES,
        ]);
    }


    public function settings(Request $request)
    {
        return view('dashboard.settings', [
            'user'   => $request->user()->load(['rank', 'office']),
            'themes' => self::THEMES,
        ]);
    }


    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'email'            => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'phone'            => ['nullable', 'string', 'max:255'],
            'theme_preference' => ['required', Rule::in(self::THEMES)],
            'password'         => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        // A blank password means "keep the current one".
        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()->route('profile')->with('success', 'Your profile has been updated.');
    }

    /**
     * Stores an uploaded avatar on the public disk under avatars/{user id}/ and replaces the old one.
     */
    public function updateAvatar(Request $request)
    {
        $request->validateWithBag('avatar', [
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:2048', 'dimensions:min_width=64,min_height=64,max_width=4000,max_height=4000'],
        ], [
            'avatar.required'   => 'Choose an image to upload.',
            'avatar.image'      => 'The avatar must be an image.',
            'avatar.mimes'      => 'The avatar must be a JPG, PNG, GIF or WEBP image.',
            'avatar.max'        => 'The avatar may not be larger than 2 MB.',
            'avatar.dimensions' => 'The avatar must be between 64×64 and 4000×4000 pixels.',
        ]);

        $user = $request->user();
        $oldPath = $user->avatar;

        $path = $request->file('avatar')->store("avatars/{$user->id}", 'public');
        if (!$path) {
            return back()->with('error', 'Unable to save the avatar. Check that the web server can write storage/app/public.');
        }

        $user->forceFill(['avatar' => $path])->save();

        if ($oldPath && $oldPath !== $path) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()->route('profile')->with('success', 'Your avatar has been updated.');
    }

    public function removeAvatar(Request $request)
    {
        $user = $request->user();

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
            $user->forceFill(['avatar' => null])->save();
        }

        return redirect()->route('profile')->with('success', 'Your avatar has been removed.');
    }

    /**
     * Saves the theme picked in the header switcher (called in the background via fetch).
     */
    public function updateTheme(Request $request)
    {
        $validated = $request->validate([
            'theme' => ['required', Rule::in(self::THEMES)],
        ]);

        $request->user()->update(['theme_preference' => $validated['theme']]);

        return response()->json(['theme' => $validated['theme']]);
    }
}
