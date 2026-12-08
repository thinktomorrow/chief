<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\App\Local;

use Illuminate\Support\Facades\Gate;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\CreateMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\MessageApplication;

final class CreateLocalMessage
{
    use WithLocalMessage;

    public function __construct(private MessageApplication $application) {}

    /** @param array<string, mixed> $input */
    public function handle(array $input): void
    {
        Gate::authorize('update-setting');

        $validated = $this->validate($input);

        $presentations = $this->composePresentationListingFromInput($validated);

        $this->application->createMessage(new CreateMessage(
            type: $validated['type'],
            title: $validated['title'],
            presentations: $presentations,
            severity: $validated['severity'],
            dismissible: (bool) ($validated['dismissible'] ?? false),
            data: [
                'url' => $validated['url'] ?? null,
                'link_label' => $validated['link_label'] ?? null,
            ],
        ));
    }
}
