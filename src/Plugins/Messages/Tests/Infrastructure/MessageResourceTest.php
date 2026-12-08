<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\Infrastructure;

use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Tests\ChiefTestCase;

final class MessageResourceTest extends ChiefTestCase
{
    public function test_the_index_lists_local_and_external_messages(): void
    {
        Message::create([
            'type' => 'announcement',
            'title' => 'Lokaal bericht',
            'presentations' => [
                ['placement' => 'admin.banner', 'type' => 'banner'],
            ],
        ]);

        Message::create([
            'source' => 'hub',
            'external_id' => 'hub-message-123',
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Hub-bericht',
            'presentations' => [
                ['placement' => 'admin.banner', 'type' => 'banner'],
            ],
        ]);

        $this->actingAs($this->developer(), 'chief')
            ->get(route('chief.message.index'))
            ->assertOk()
            ->assertSeeText('Lokaal bericht')
            ->assertSeeText('Hub-bericht');
    }

    public function test_the_index_requires_settings_permission(): void
    {
        $this->actingAs($this->fakeUser(), 'chief')
            ->get(route('chief.message.index'))
            ->assertRedirect(route('chief.back.dashboard'))
            ->assertSessionHas('messages.error');
    }
}
