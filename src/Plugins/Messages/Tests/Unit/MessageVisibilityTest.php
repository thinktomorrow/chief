<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\Unit;

use Carbon\CarbonImmutable;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Tests\TestCase;

final class MessageVisibilityTest extends TestCase
{
    public function test_an_active_message_is_visible_from_its_start_until_its_expiration(): void
    {
        $message = new Message([
            'status' => 'active',
            'starts_at' => '2026-12-10 09:00:00',
            'expires_at' => '2026-12-20 09:00:00',
        ]);

        $this->assertFalse($message->isVisibleAt(CarbonImmutable::parse('2026-12-10 08:59:59')));
        $this->assertTrue($message->isVisibleAt(CarbonImmutable::parse('2026-12-10 09:00:00')));
        $this->assertTrue($message->isVisibleAt(CarbonImmutable::parse('2026-12-20 08:59:59')));
        $this->assertFalse($message->isVisibleAt(CarbonImmutable::parse('2026-12-20 09:00:00')));
    }

    public function test_an_inactive_message_is_not_visible_during_its_active_period(): void
    {
        $message = new Message([
            'status' => 'inactive',
            'starts_at' => '2026-12-10 09:00:00',
            'expires_at' => '2026-12-20 09:00:00',
        ]);

        $this->assertFalse($message->isActive());
        $this->assertFalse($message->isVisibleAt(CarbonImmutable::parse('2026-12-15 09:00:00')));
    }

    public function test_schedule_and_expiration_are_derived_from_the_period(): void
    {
        $message = new Message([
            'status' => 'active',
            'starts_at' => '2026-12-10 09:00:00',
            'expires_at' => '2026-12-20 09:00:00',
        ]);

        $this->assertTrue($message->isActive());
        $this->assertTrue($message->isScheduled(CarbonImmutable::parse('2026-12-10 08:59:59')));
        $this->assertFalse($message->isScheduled(CarbonImmutable::parse('2026-12-10 09:00:00')));
        $this->assertFalse($message->isExpired(CarbonImmutable::parse('2026-12-20 08:59:59')));
        $this->assertTrue($message->isExpired(CarbonImmutable::parse('2026-12-20 09:00:00')));
    }

    public function test_an_active_message_without_a_period_remains_visible(): void
    {
        $message = new Message(['status' => 'active']);
        $date = CarbonImmutable::parse('2026-12-15 09:00:00');

        $this->assertFalse($message->isScheduled($date));
        $this->assertFalse($message->isExpired($date));
        $this->assertTrue($message->isVisibleAt($date));
    }
}
