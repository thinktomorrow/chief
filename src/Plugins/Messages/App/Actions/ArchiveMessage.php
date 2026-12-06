<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\App\Actions;

final readonly class ArchiveMessage
{
    public function __construct(
        public int $messageId,
    ) {}
}
