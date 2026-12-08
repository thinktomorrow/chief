<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\App\Local;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\MessageApplication;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\UpdateMessage;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Shared\ModelReferences\ModelReference;

final class UpdateLocalMessage
{
    public function __construct(private MessageApplication $application) {}

    /** @param array<string, mixed> $input */
    public function handle(string $referenceString, array $input): void
    {
        Gate::authorize('update-setting');

        $reference = ModelReference::fromString($referenceString);

        if ($reference->className() !== Message::class || ! ctype_digit($reference->id()) || (int) $reference->id() < 1) {
            throw new InvalidArgumentException('Invalid message reference.');
        }

        $message = Message::findOrFail((int) $reference->id());

        // Only locally owned messages are editable.
        if ($message->isExternal()) {
            throw new AuthorizationException('This message is managed outside Chief.');
        }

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

        $presentations = array_map(
            fn (string $placement): array => [
                'placement' => $placement,
                'type' => $typesByPlacement[$placement],
            ],
            array_values($validated['placements']),
        );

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
