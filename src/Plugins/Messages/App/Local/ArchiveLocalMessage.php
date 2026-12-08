<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\App\Local;

use DomainException;
use Illuminate\Support\Facades\Gate;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\ArchiveMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\MessageApplication;
use Thinktomorrow\Chief\Plugins\Messages\Models\MessageStatus;

final class ArchiveLocalMessage
{
    use WithLocalMessage;

    public function __construct(private MessageApplication $application) {}

    /** @param array<string, mixed> $data */
    public function handle(array $formData, array $data): void
    {
        Gate::authorize('update-setting');

        $message = $this->findMessageByReference($data['item']);

        // Archiving is a transition, not a way to publish the same archived event twice.
        if (! in_array($message->status, MessageStatus::allowedStatesForArchiving(), true)) {
            throw new DomainException('This message cannot undergo this status change.');
        }

        $this->application->archiveMessage(new ArchiveMessage($message->id));
    }
}
