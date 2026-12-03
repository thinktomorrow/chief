<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\Unit;

use Carbon\CarbonImmutable;
use Thinktomorrow\Chief\Plugins\Messages\Models\MessageInteraction;
use Thinktomorrow\Chief\Tests\TestCase;

final class MessageInteractionTest extends TestCase
{
    public function test_seen_at_keeps_the_first_moment(): void
    {
        $interaction = new MessageInteraction;
        $first = CarbonImmutable::parse('2026-12-10 09:00:00');

        $interaction->markAsSeen($first);
        $interaction->markAsSeen($first->addMinute());

        $this->assertEquals($first, $interaction->seen_at);
    }

    public function test_dismissed_at_keeps_the_first_dismissal(): void
    {
        $interaction = new MessageInteraction;
        $first = CarbonImmutable::parse('2026-12-10 09:00:00');

        $interaction->dismiss($first);
        $interaction->dismiss($first->addMinute());

        $this->assertEquals($first, $interaction->dismissed_at);
    }
}
