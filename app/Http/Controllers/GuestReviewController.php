<?php

namespace App\Http\Controllers;

use App\Enums\CallbackRequestStatus;
use App\Models\GuestReviewInvitation;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class GuestReviewController
{
    public function show(GuestReviewInvitation $invitation): Response
    {
        abort_unless($invitation->booking()->where('status', CallbackRequestStatus::Closed)->exists(), 410);
        abort_if($invitation->submitted_at !== null, 410);

        return response()->view('guest-review', ['action' => $invitation->guestUrl()], 200, [
            'Cache-Control' => 'no-store',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    public function store(Request $request, GuestReviewInvitation $invitation): Response
    {
        abort_unless($invitation->booking()->where('status', CallbackRequestStatus::Closed)->exists(), 410);
        abort_if($invitation->submitted_at !== null, 410);
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'review' => ['required', 'string', 'max:3000'],
        ]);

        $updated = GuestReviewInvitation::query()->whereKey($invitation->id)
            ->whereNull('submitted_at')
            ->update([...$data, 'submitted_at' => now()]);

        abort_unless($updated === 1, 410);

        return response()->view('guest-review', ['action' => null], 200, [
            'Cache-Control' => 'no-store',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
