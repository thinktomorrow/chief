<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\App\Actions;

final readonly class DeleteMessage
{
    public function __construct(
        public int $messageId,
    ) {}
}
