<?php

namespace Thinktomorrow\Chief\Plugins\Messages\Events;

final class MessageActivated
{
    public function __construct(public readonly int $messageId) {}
}
