<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\App\External;

use DateTimeInterface;
use Thinktomorrow\Chief\Plugins\Messages\Models\MessageStatus;

final readonly class UpsertExternalMessage
{
    /** @param array<int, array<string, mixed>> $presentations */
    public function __construct(
        public string $source,
        public string $externalId,
        public string $type,
        public string $title,
        public array $presentations,
        public int $revision,
        private string $status,
        public ?DateTimeInterface $startsAt = null,
        public ?DateTimeInterface $expiresAt = null,
        public ?array $permissions = null,
        public bool $dismissible = true,
        public string $severity = 'info',
        public array $data = [],
    ) {}

    public function getMessageStatus(): MessageStatus
    {
        return MessageStatus::from($this->status);
    }
}
