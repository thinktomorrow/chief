<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\Infrastructure;

use Carbon\CarbonImmutable;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Plugins\Messages\Models\MessageInteraction;
use Thinktomorrow\Chief\Tests\ChiefTestCase;

final class MessageInteractionPersistenceTest extends ChiefTestCase
{
    public function test_a_new_revision_has_its_own_interaction(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'title' => 'Nieuwe versie',
            'revision' => 1,
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ]);

        $user = $this->fakeUser();

        $first = new MessageInteraction([
            'message_id' => $message->id,
            'user_id' => $user->id,
            'revision' => $message->revision,
        ]);
        $first->dismiss(CarbonImmutable::parse('2026-12-10 09:00:00'));
        $first->save();

        $message->revision = 2;
        $message->save();

        $second = MessageInteraction::create([
            'message_id' => $message->id,
            'user_id' => $user->id,
            'revision' => $message->revision,
        ]);

        $this->assertNotNull($first->fresh()->dismissed_at);
        $this->assertNull($second->fresh()->dismissed_at);
        $this->assertSame(2, MessageInteraction::count());
    }
}
