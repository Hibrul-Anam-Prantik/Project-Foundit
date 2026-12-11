<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateNotificationPreferencesRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\ClaimRequest;
use App\Models\FoundItem;
use App\Models\LostReport;
use App\Models\NotificationPreference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * R12: Student Profile & Notification Preferences Controller.
 *
 * Allows students to update contact details, view their lost/found/claim history,
 * and configure email alert preferences for item matches and claim updates.
 */
class ProfileController extends Controller
{
    /**
     * Display the student's profile and contact details form.
     */
    public function show(Request $request): View
    {
        $user = $request->user();
        $preferences = NotificationPreference::forUser((int) $user->id);

        return view('profile.show', [
            'user' => $user,
            'preferences' => $preferences,
        ]);
    }

    /**
     * Update the authenticated student's contact details.
     */
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return redirect()
            ->route('profile.show')
            ->with('status_message', 'Profile contact details updated successfully.');
    }

    /**
     * Display the student's combined Lost Reports, Found Items, and Claim Requests history.
     */
    public function history(Request $request): View
    {
        $userId = (int) $request->user()->id;

        $lostReports = Schema::hasTable('lost_reports')
            ? LostReport::query()->forUser($userId)->latest()->limit(20)->get()
            : collect();

        $foundItems = Schema::hasTable('found_items')
            ? FoundItem::query()->where('reporter_id', $userId)->latest()->limit(20)->get()
            : collect();

        $claims = Schema::hasTable('claim_requests')
            ? ClaimRequest::query()->with('foundItem')->forClaimant($userId)->latest()->limit(20)->get()
            : collect();

        return view('profile.history', [
            'lostReports' => $lostReports,
            'foundItems' => $foundItems,
            'claims' => $claims,
        ]);
    }

    /**
     * Display notification preference settings for email alerts.
     */
    public function notifications(Request $request): View
    {
        $preferences = NotificationPreference::forUser((int) $request->user()->id);

        return view('profile.notifications', [
            'user' => $request->user(),
            'preferences' => $preferences,
        ]);
    }

    /**
     * Save email alert preferences (email_on_match, email_on_claim_update).
     */
    public function updateNotifications(UpdateNotificationPreferencesRequest $request): RedirectResponse
    {
        $preferences = NotificationPreference::forUser((int) $request->user()->id);

        $preferences->update([
            'email_on_match' => $request->boolean('email_on_match'),
            'email_on_claim_update' => $request->boolean('email_on_claim_update'),
        ]);

        return redirect()
            ->route('profile.notifications')
            ->with('status_message', 'Notification preferences saved.');
    }
}
