<?php

namespace Thinktomorrow\Chief\Plugins\Messages\Events;

final class MessageUpdated
{
    public function __construct(public readonly int $messageId) {}
}
