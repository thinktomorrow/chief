<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\App\Local;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\CreateMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\MessageApplication;

final class CreateLocalMessage
{
    public function __construct(private MessageApplication $application) {}

    /** @param array<string, mixed> $input */
    public function handle(array $input): void
    {
        Gate::authorize('update-setting');

        // Currently hardcoded placement -> presentation relation, but can be later on be added to form for more options
        $typesByPlacement = [
            'admin.banner' => 'banner',
            'dashboard' => 'card',
        ];

        $validated = Validator::make($input, [
            'type' => ['required', Rule::in(['announcement', 'security', 'upgrade'])],
            'title' => ['required', 'string', 'max:255'],
            'severity' => ['required', Rule::in(['info', 'success', 'warning', 'critical'])],
            'dismissible' => ['sometimes', 'boolean'],
            'placements' => ['required', 'array', 'min:1'],
            'placements.*' => ['required', 'string', 'distinct', Rule::in(array_keys($typesByPlacement))],
            'url' => ['nullable', 'string'],
            'link_label' => ['nullable', 'string'],
        ])->validate();

        // The local form selects places; each place has one supported presentation type.
        $presentations = array_map(
            fn (string $placement): array => [
                'placement' => $placement,
                'type' => $typesByPlacement[$placement],
            ],
            array_values($validated['placements']),
        );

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
