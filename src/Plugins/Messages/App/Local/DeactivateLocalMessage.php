<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\App\Local;

use Illuminate\Support\Facades\Gate;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\DeactivateMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\MessageApplication;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Plugins\Messages\Models\MessageStatus;

final class DeactivateLocalMessage
{
    use WithLocalMessage;

    public function __construct(private MessageApplication $application) {}

    /** @param array<string, mixed> $input */
    public function handle(array $formData, array $data): void
    {
        Gate::authorize('update-setting');

        $message = $this->findMessageByReference($data['item']);

        $this->protectStateTransition($message);

        $this->application->deactivateMessage(new DeactivateMessage($message->id));
    }

    private function protectStateTransition(Message $message): void
    {
        if (! in_array($message->status, MessageStatus::allowedStatesForDeactivation())) {
            throw new \DomainException('This message cannot undergo this status change.');
        }
    }
}
