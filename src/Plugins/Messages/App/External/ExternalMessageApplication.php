<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\App\External;

use Thinktomorrow\Chief\Plugins\Messages\Events\MessageCreated;
use Thinktomorrow\Chief\Plugins\Messages\Events\MessageUpdated;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;

class ExternalMessageApplication
{
    public function upsertExternalMessage(UpsertExternalMessage $command): void
    {
        if ($command->source === 'local'
            || trim($command->source) === ''
            || trim($command->externalId) === ''
            || $command->revision < 1) {
            throw new \InvalidArgumentException('An external message needs a source, external ID and revision.');
        }

        $message = Message::firstOrNew([
            'source' => $command->source,
            'external_id' => $command->externalId,
        ]);

        // A delayed snapshot must not replace a newer visibility cycle.
        if ($message->exists && $command->revision < $message->revision) {
            return;
        }

        $isNew = ! $message->exists;

        $changed = $message->persistMessage([
            'type' => $command->type,
            'title' => $command->title,
            'presentations' => $command->presentations,
            'revision' => $command->revision,
            'status' => $command->getMessageStatus()->value,
            'starts_at' => $command->startsAt,
            'expires_at' => $command->expiresAt,
            'permissions' => $command->permissions,
            'dismissible' => $command->dismissible,
            'severity' => $command->severity,
            // data: external data updates individual keys; omitted keys remain part of the message.
            'data' => $command->data,
        ]);

        if (! $changed) {
            return;
        }

        event($isNew
            ? new MessageCreated($message->id)
            : new MessageUpdated($message->id));
    }
}
