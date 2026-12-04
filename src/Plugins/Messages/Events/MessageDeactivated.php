<?php

namespace Thinktomorrow\Chief\Plugins\Messages\Events;

final class MessageDeactivated
{
    public function __construct(public readonly int $messageId) {}
}
