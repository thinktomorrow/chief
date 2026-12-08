<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\App\Local;

use Illuminate\Support\Facades\Gate;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\MessageApplication;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\UpdateMessage;

final class UpdateLocalMessage
{
    use WithLocalMessage;

    public function __construct(private MessageApplication $application) {}

    /** @param array<string, mixed> $input */
    public function handle(string $referenceString, array $input): void
    {
        Gate::authorize('update-setting');

        $message = $this->findMessageByReference($referenceString);

        $validated = $this->validate($input);

        $presentations = $this->composePresentationListingFromInput($validated);

        $this->application->updateMessage(new UpdateMessage($message->id, [
            'type' => $validated['type'],
            'title' => $validated['title'],
            'severity' => $validated['severity'],
            'dismissible' => (bool) ($validated['dismissible'] ?? false),
            'presentations' => $presentations,
            'data' => [
                'url' => $validated['url'] ?? null,
                'link_label' => $validated['link_label'] ?? null,
            ],
        ]));
    }
}
