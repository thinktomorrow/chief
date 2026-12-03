<?php

namespace Thinktomorrow\Chief\Plugins\Messages\Models;

final readonly class PresentedMessageId
{
    public function __construct(
        public int $messageId,
        public int $userId,
        public int $revision,
        public string $placement,
    ) {}
}
