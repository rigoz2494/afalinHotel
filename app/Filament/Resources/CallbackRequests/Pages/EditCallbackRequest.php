<?php

namespace App\Filament\Resources\CallbackRequests\Pages;

use App\Enums\CallbackRequestStatus;
use App\Filament\Resources\CallbackRequests\CallbackRequestResource;
use App\Jobs\SendGuestReviewInvitation;
use App\Models\CallbackRequest;
use App\Models\GuestReviewInvitation;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditCallbackRequest extends EditRecord
{
    protected static string $resource = CallbackRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('guestReviewLink')
                ->label(__('Review link'))
                ->visible(fn (CallbackRequest $record): bool => $record->status === CallbackRequestStatus::Closed)
                ->requiresConfirmation()
                ->modalDescription(__('Create a review link only after confirming that the guest has stayed. The link is valid for 30 days.'))
                ->action(fn (CallbackRequest $record) => $this->prepareReviewLink($record, false)),
            Action::make('sendGuestReviewLink')
                ->label(__('Queue review invitation'))
                ->visible(fn (CallbackRequest $record): bool => $record->status === CallbackRequestStatus::Closed
                    && filled(config('services.guest_review.url')))
                ->requiresConfirmation()
                ->modalDescription(__('Confirm the guest completed their stay before sending the review link.'))
                ->action(fn (CallbackRequest $record) => $this->prepareReviewLink($record, true)),
            Action::make('readGuestReview')
                ->label(__('Guest review'))
                ->visible(fn (CallbackRequest $record): bool => $this->submittedReview($record) !== null)
                ->modalHeading(__('Guest review'))
                ->modalDescription(fn (CallbackRequest $record): string => $this->reviewDescription($record))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel(__('Close')),
            DeleteAction::make(),
        ];
    }

    private function submittedReview(CallbackRequest $record): ?GuestReviewInvitation
    {
        return GuestReviewInvitation::query()->where('callback_request_id', $record->id)->whereNotNull('submitted_at')->first();
    }

    private function reviewDescription(CallbackRequest $record): string
    {
        $review = $this->submittedReview($record);

        return $review ? $review->rating.'/5 · '.$review->review : '';
    }

    private function prepareReviewLink(CallbackRequest $record, bool $send): void
    {
        abort_unless($record->fresh()?->status === CallbackRequestStatus::Closed, 403);

        $invitation = GuestReviewInvitation::query()->firstOrCreate(['callback_request_id' => $record->id]);

        if ($invitation->submitted_at !== null || $invitation->expiresAt()->isPast()) {
            Notification::make()->title(__('The review link has already been used or expired.'))->warning()->send();

            return;
        }

        if ($send && filled(config('services.guest_review.url'))) {
            SendGuestReviewInvitation::dispatch($invitation->id);
        }

        Notification::make()
            ->title($send ? __('Review invitation queued') : __('Review link'))
            ->body($invitation->guestUrl())
            ->persistent()
            ->success()
            ->send();
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
