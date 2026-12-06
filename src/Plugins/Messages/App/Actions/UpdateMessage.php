<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\App\Actions;

use DateTimeInterface;

final readonly class UpdateMessage
{
    /**
     * @param array{
     *     type?: string,
     *     title?: string,
     *     presentations?: array<int, array<string, mixed>>,
     *     starts_at?: DateTimeInterface|null,
     *     expires_at?: DateTimeInterface|null,
     *     permissions?: list<string>|null,
     *     dismissible?: bool,
     *     severity?: string,
     *     data?: array<string, mixed>
     * } $changes
     */
    public function __construct(
        public int $messageId,
        public array $changes,
    ) {}
}
