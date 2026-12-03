<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\App\Actions;

use DateTimeInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Thinktomorrow\Chief\Admin\Users\User;
use Thinktomorrow\Chief\Plugins\Messages\App\Queries\VisibleMessages;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Plugins\Messages\Models\MessageInteraction;

class MessageApplication
{
    public function __construct(private VisibleMessages $visibleMessages) {}

    public function markMessageAsSeen(MarkMessageAsSeen $command): void
    {
        $reference = $command->getPresentedMessageId();
        $message = Message::findOrFail($reference->messageId);
        $user = User::findOrFail($reference->userId);

        if ($reference->revision !== $message->revision) {
            return;
        }

        $this->assertMessageIsVisible($reference->placement, $user, $message, $command->seenAt);

        $interaction = MessageInteraction::firstOrCreateForPresentedMessage($reference);

        $interaction->markAsSeen($command->seenAt);
        $interaction->save();
    }

    public function dismissMessage(DismissMessage $command): void
    {
        $reference = $command->getPresentedMessageId();
        $message = Message::findOrFail($reference->messageId);
        $user = User::findOrFail($reference->userId);

        // A delayed retry belongs to the revision the user saw, not a renewed message.
        if ($reference->revision !== $message->revision) {
            return;
        }

        if (! $message->dismissible) {
            throw new AuthorizationException('This message cannot be dismissed.');
        }

        // A retry of an already completed dismissal must not depend on visibility.
        if (MessageInteraction::forPresentedMessage($reference)->whereNotNull('dismissed_at')->exists()) {
            return;
        }

        $this->assertMessageIsVisible($reference->placement, $user, $message, $command->dismissedAt);

        $interaction = MessageInteraction::firstOrCreateForPresentedMessage($reference);

        $interaction->dismiss($command->dismissedAt);
        $interaction->save();
    }

    private function assertMessageIsVisible(string $placement, User $user, Message $message, DateTimeInterface $at): void
    {
        $isMessageVisible = $this->visibleMessages
            ->forPlacement($placement, $user, $at)
            ->contains('id', $message->id);

        if (! $isMessageVisible) {
            throw new AuthorizationException('This message is not visible to the user.');
        }
    }
}
