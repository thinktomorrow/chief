<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\App;

use Thinktomorrow\Chief\Plugins\Messages\App\Local\CreateLocalMessage;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Tests\ChiefTestCase;

final class CreateLocalMessageTest extends ChiefTestCase
{
    public function test_a_local_message_can_have_optional_html_and_multiple_ordered_links(): void
    {
        $this->actingAs($this->developer(), 'chief');

        app(CreateLocalMessage::class)->handle([
            'type' => 'announcement',
            'title' => 'Nieuwe versie',
            'severity' => 'info',
            'placements' => ['admin.banner', 'dashboard'],
            'content' => '<p>Lees <strong>meer</strong> over de release.</p>',
            'links' => [
                ['label' => 'Release notes', 'url' => '/release'],
                ['label' => 'Support', 'url' => 'mailto:support@getchief.be'],
            ],
        ]);

        $message = Message::sole();

        $this->assertSame('<p>Lees <strong>meer</strong> over de release.</p>', $message->dynamic('content'));
        $this->assertSame([
            ['label' => 'Release notes', 'url' => '/release'],
            ['label' => 'Support', 'url' => 'mailto:support@getchief.be'],
        ], $message->links());
    }

    public function test_content_and_links_can_be_left_blank(): void
    {
        $this->actingAs($this->developer(), 'chief');

        app(CreateLocalMessage::class)->handle([
            'type' => 'announcement',
            'title' => 'Korte melding',
            'severity' => 'info',
            'placements' => ['admin.banner'],
            'links' => [['label' => null, 'url' => null]],
        ]);

        $message = Message::sole();

        $this->assertNull($message->dynamic('content'));
        $this->assertSame([], $message->links());
    }
}
