<?php

namespace Thinktomorrow\Chief\Plugins\Messages\Events;

final class MessageRenewed
{
    public function __construct(public readonly int $messageId) {}
}
