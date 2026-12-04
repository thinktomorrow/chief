<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\App\Actions;

use DateTimeInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Thinktomorrow\Chief\Admin\Users\User;
use Thinktomorrow\Chief\Plugins\Messages\App\Queries\VisibleMessages;
use Thinktomorrow\Chief\Plugins\Messages\Events\MessageActivated;
use Thinktomorrow\Chief\Plugins\Messages\Events\MessageDeactivated;
use Thinktomorrow\Chief\Plugins\Messages\Events\MessageRenewed;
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

    public function renewMessage(RenewMessage $command): void
    {
        $message = Message::findOrFail($command->messageId);

        if ($message->isExternal()) {
            throw new AuthorizationException('This message is managed outside Chief.');
        }

        $message->renew();
        $message->save();

        event(new MessageRenewed($message->id));
    }

    public function activateMessage(ActivateMessage $command): void
    {
        $message = Message::findOrFail($command->messageId);

        if ($message->isExternal()) {
            throw new AuthorizationException('This message is managed outside Chief.');
        }

        $message->activate();
        $message->save();

        event(new MessageActivated($message->id));
    }

    public function deactivateMessage(DeactivateMessage $command): void
    {
        $message = Message::findOrFail($command->messageId);

        if ($message->isExternal()) {
            throw new AuthorizationException('This message is managed outside Chief.');
        }

        $message->deactivate();
        $message->save();

        event(new MessageDeactivated($message->id));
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
