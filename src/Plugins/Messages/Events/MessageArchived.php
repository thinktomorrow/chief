<?php

namespace Thinktomorrow\Chief\Plugins\Messages\Events;

final class MessageArchived
{
    public function __construct(public readonly int $messageId) {}
}
