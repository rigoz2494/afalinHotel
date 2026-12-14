<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

/**
 * @property string $id
 * @property CarbonInterface $created_at
 * @property string|null $submitted_at
 * @property int|null $rating
 * @property string|null $review
 */
class GuestReviewInvitation extends Model
{
    use HasUlids;

    protected $fillable = ['callback_request_id'];

    /** @return BelongsTo<CallbackRequest, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(CallbackRequest::class, 'callback_request_id');
    }

    public function expiresAt(): CarbonInterface
    {
        return $this->created_at->copy()->addDays(30);
    }

    public function guestUrl(): string
    {
        return URL::temporarySignedRoute('guest-review.show', $this->expiresAt(), ['invitation' => $this->id]);
    }
}
