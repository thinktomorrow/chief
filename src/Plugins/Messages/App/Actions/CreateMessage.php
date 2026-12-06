<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\App\Actions;

use DateTimeInterface;

final readonly class CreateMessage
{
    /**
     * @param  array<int, array<string, mixed>>  $presentations
     * @param  list<string>|null  $permissions
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public string $type,
        public string $title,
        public array $presentations,
        public ?DateTimeInterface $startsAt = null,
        public ?DateTimeInterface $expiresAt = null,
        public ?array $permissions = null,
        public bool $dismissible = true,
        public string $severity = 'info',
        public array $data = [],
    ) {}
}
