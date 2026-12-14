<?php

namespace App\Jobs;

use App\Enums\CallbackRequestStatus;
use App\Models\GuestReviewInvitation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

class SendGuestReviewInvitation implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 15;

    public function __construct(public readonly string $invitationId) {}

    public function handle(): void
    {
        $url = config('services.guest_review.url');
        $invitation = GuestReviewInvitation::query()->find($this->invitationId);

        if (! is_string($url) || $url === '' || ! $invitation || $invitation->submitted_at !== null || $invitation->expiresAt()->isPast()) {
            return;
        }

        $booking = $invitation->booking()->first();

        if ($booking?->status !== CallbackRequestStatus::Closed) {
            return;
        }

        $request = Http::timeout(10)
            ->withoutRedirecting()
            ->withHeader('Idempotency-Key', $invitation->id)
            ->asJson();

        $secret = config('services.guest_review.secret');

        if (is_string($secret) && $secret !== '') {
            $request->withToken($secret);
        }

        $response = $request->post($url, [
            'event' => 'guest_review.invited',
            'invitation_id' => $invitation->id,
            'phone' => $booking->phone,
            'review_url' => $invitation->guestUrl(),
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Guest review gateway returned HTTP '.$response->status().'.');
        }
    }
}
