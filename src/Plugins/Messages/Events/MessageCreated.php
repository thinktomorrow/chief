<?php

namespace Thinktomorrow\Chief\Plugins\Messages\Events;

final class MessageCreated
{
    public function __construct(public readonly int $messageId) {}
}
