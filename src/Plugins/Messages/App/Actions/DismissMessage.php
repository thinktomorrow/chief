<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\App\Actions;

use DateTimeInterface;
use Thinktomorrow\Chief\Plugins\Messages\Models\PresentedMessageId;

final readonly class DismissMessage
{
    public function __construct(
        private int $messageId,
        private int $userId,
        private string $placement,
        public DateTimeInterface $dismissedAt,
        private int $revision,
    ) {}

    public function getPresentedMessageId(): PresentedMessageId
    {
        return new PresentedMessageId($this->messageId, $this->userId, $this->revision, $this->placement);
    }
}
