<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\App\Local;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Shared\ModelReferences\ModelReference;

trait WithLocalMessage
{
    private function composePresentationListingFromInput(array $input): array
    {
        $presentations = array_map(
            fn (string $placement): array => [
                'placement' => $placement,
                'type' => $this->typesByPlacement()[$placement],
            ],
            array_values($input['placements']),
        );

        return $presentations;
    }

    /**
     * Currently hardcoded placement -> presentation relation,
     * but can be later on be added to form for more options
     *
     * @return string[]
     */
    private function typesByPlacement(): array
    {
        return [
            'admin.banner' => 'banner',
            'dashboard' => 'card',
        ];
    }

    private function validate(array $input): array
    {
        // Repeat starts with an empty row; only completely empty rows are placeholders.
        if (is_array($input['links'] ?? null)) {
            $input['links'] = array_values(array_filter($input['links'], fn ($link): bool => ! is_array($link)
                || ! blank($link['label'] ?? null)
                || ! blank($link['url'] ?? null)));
        }

        $validated = Validator::make($input, [
            'type' => ['required', Rule::in(['announcement', 'security', 'upgrade'])],
            'title' => ['required', 'string', 'max:255'],
            'severity' => ['required', Rule::in(['info', 'success', 'warning', 'critical'])],
            'dismissible' => ['sometimes', 'boolean'],
            'placements' => ['required', 'array', 'min:1'],
            'placements.*' => ['required', 'string', 'distinct', Rule::in(array_keys($this->typesByPlacement()))],
            'content' => ['nullable', 'string'],
            'links' => ['sometimes', 'array'],
            'links.*' => ['required', 'array'],
            'links.*.label' => ['required', 'string', 'max:255'],
            'links.*.url' => ['required', 'string', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value) || Message::safeLinkUrl($value) === null) {
                    $fail('The '.$attribute.' must be a safe link URL.');
                }
            }],
        ])->validate();

        $validated['links'] = array_map(
            fn (array $link): array => ['label' => $link['label'], 'url' => $link['url']],
            $validated['links'] ?? [],
        );

        return $validated;
    }

    private function findMessageByReference(string $referenceString): Message
    {
        $reference = ModelReference::fromString($referenceString);

        if ($reference->className() !== Message::class || ! ctype_digit($reference->id()) || (int) $reference->id() < 1) {
            throw new \InvalidArgumentException('Invalid message reference.');
        }

        $message = Message::findOrFail((int) $reference->id());

        // Only locally owned messages are editable.
        if ($message->isExternal()) {
            throw new AuthorizationException('This message is managed outside Chief.');
        }

        return $message;
    }
}
