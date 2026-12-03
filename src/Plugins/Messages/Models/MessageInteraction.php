<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Models;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MessageInteraction extends Model
{
    protected $table = 'chief_message_interactions';

    protected $guarded = [];

    protected $casts = [
        'seen_at' => 'immutable_datetime',
        'dismissed_at' => 'immutable_datetime',
        'revision' => 'integer',
    ];

    /**
     * Find the interaction for the message revision presented to this user.
     */
    public function scopeForPresentedMessage(Builder $query, PresentedMessageId $id): Builder
    {
        return $query->where(self::keyForPresentedMessage($id));
    }

    /**
     * Reuse the interaction across placements, creating it for this revision when needed.
     *
     * Placement controls visibility, but does not identify a user's interaction.
     * user interaction has effect on all placements of a message. So when a
     * user dismisses a message, it is dismissed on all placements.
     */
    public static function firstOrCreateForPresentedMessage(PresentedMessageId $id): self
    {
        return self::query()->firstOrCreate(self::keyForPresentedMessage($id));
    }

    private static function keyForPresentedMessage(PresentedMessageId $id): array
    {
        return [
            'message_id' => $id->messageId,
            'user_id' => $id->userId,
            'revision' => $id->revision,
        ];
    }

    public function markAsSeen(DateTimeInterface $at): void
    {
        if ($this->seen_at === null) {
            $this->seen_at = CarbonImmutable::instance($at);
        }
    }

    public function dismiss(DateTimeInterface $at): void
    {
        if ($this->dismissed_at === null) {
            $this->dismissed_at = CarbonImmutable::instance($at);
        }
    }
}
