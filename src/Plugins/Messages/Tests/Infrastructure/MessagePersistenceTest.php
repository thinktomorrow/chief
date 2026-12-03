<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\Infrastructure;

use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Tests\ChiefTestCase;

final class MessagePersistenceTest extends ChiefTestCase
{
    public function test_a_message_retains_its_presentation_and_defaults_after_reloading(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'title' => 'Nieuwe versie beschikbaar',
            'permissions' => ['update-setting'],
            'url' => '/releases',
            'presentations' => [
                ['placement' => 'admin.banner', 'type' => 'banner', 'variant' => 'default'],
            ],
        ]);

        $reloaded = $message->fresh();

        $this->assertSame('local', $reloaded->source);
        $this->assertSame('inactive', $reloaded->status);
        $this->assertSame(1, $reloaded->revision);
        $this->assertTrue($reloaded->dismissible);
        $this->assertSame(['update-setting'], $reloaded->permissions);
        $this->assertSame('/releases', $reloaded->dynamic('url'));
        $this->assertSame('/releases', $reloaded->url);
        $this->assertSame(
            [['placement' => 'admin.banner', 'type' => 'banner', 'variant' => 'default']],
            $reloaded->presentations,
        );
    }
}
