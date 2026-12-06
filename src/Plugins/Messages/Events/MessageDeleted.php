<?php

namespace Thinktomorrow\Chief\Plugins\Messages\Events;

final class MessageDeleted
{
    public function __construct(public readonly int $messageId) {}
}
