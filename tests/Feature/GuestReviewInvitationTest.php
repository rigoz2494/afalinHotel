<?php

namespace Tests\Feature;

use App\Jobs\SendGuestReviewInvitation;
use App\Models\CallbackRequest;
use App\Models\GuestReviewInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GuestReviewInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_link_can_be_opened_repeatedly_but_submitted_once(): void
    {
        $invitation = $this->invitation();
        $link = $invitation->guestUrl();

        $this->get(route('guest-review.show', $invitation))->assertForbidden();
        $this->get($link)->assertOk();
        $this->get($link)->assertOk();
        $this->post($link, ['rating' => 8])->assertSessionHasErrors(['rating', 'review']);
        $this->post($link, ['rating' => 5, 'review' => 'Thank you!'])->assertOk();
        $this->post($link, ['rating' => 1, 'review' => 'Replacement'])->assertGone();

        $this->assertDatabaseHas('guest_review_invitations', [
            'id' => $invitation->id,
            'rating' => 5,
            'review' => 'Thank you!',
        ]);
    }

    public function test_gateway_receives_only_active_invitations_when_configured(): void
    {
        Http::fake(['https://gateway.example/*' => Http::response([], 202)]);
        $invitation = $this->invitation();
        $job = new SendGuestReviewInvitation($invitation->id);
        config(['services.guest_review.url' => null]);
        $job->handle();
        Http::assertNothingSent();

        config(['services.guest_review.url' => 'https://gateway.example/reviews']);
        $job->handle();
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Idempotency-Key', $invitation->id)
            && $request['review_url'] === $invitation->guestUrl());

        $this->travel(31)->days();
        $this->get($invitation->guestUrl())->assertForbidden();
        $job->handle();
        Http::assertSentCount(1);
    }

    private function invitation(): GuestReviewInvitation
    {
        $booking = CallbackRequest::factory()->create(['status' => 'closed']);

        return GuestReviewInvitation::query()->create(['callback_request_id' => $booking->id]);
    }
}
