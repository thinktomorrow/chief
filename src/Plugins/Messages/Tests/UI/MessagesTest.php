<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\UI;

use Livewire\Livewire;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Plugins\Messages\Models\MessageInteraction;
use Thinktomorrow\Chief\Plugins\Messages\UI\Livewire\Messages;
use Thinktomorrow\Chief\Tests\ChiefTestCase;

final class MessagesTest extends ChiefTestCase
{
    public function test_dismissing_a_rendered_message_hides_it_for_the_current_user(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Nieuwe versie',
            'presentations' => [
                ['placement' => 'admin.banner', 'type' => 'banner'],
            ],
        ])->refresh();

        $user = $this->fakeUser();
        $this->actingAs($user, 'chief');

        $component = Livewire::test(Messages::class, [
            'placement' => 'admin.banner',
        ]);

        $component->assertSee('Nieuwe versie');

        // Rendering alone does not mean the user has seen the message.
        $this->assertSame(0, MessageInteraction::count());

        $component
            ->call('dismiss', $message->id, $message->revision)
            ->assertDontSee('Nieuwe versie');

        $interaction = MessageInteraction::sole();

        $this->assertSame($user->id, $interaction->user_id);
        $this->assertSame($message->revision, $interaction->revision);
        $this->assertNotNull($interaction->dismissed_at);
        $this->assertNull($interaction->seen_at);
    }

    public function test_a_message_is_marked_as_seen_only_after_the_visibility_signal(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Nieuwe versie',
            'presentations' => [
                ['placement' => 'admin.banner', 'type' => 'banner'],
            ],
        ])->refresh();

        $user = $this->fakeUser();
        $this->actingAs($user, 'chief');

        $component = Livewire::test(Messages::class, [
            'placement' => 'admin.banner',
        ])->assertSee('Nieuwe versie');

        $this->assertSame(0, MessageInteraction::count());

        $component->call('markAsSeen', $message->id, $message->revision);

        $interaction = MessageInteraction::sole();

        $this->assertSame($user->id, $interaction->user_id);
        $this->assertSame($message->revision, $interaction->revision);
        $this->assertNotNull($interaction->seen_at);
        $this->assertNull($interaction->dismissed_at);
    }

    public function test_each_placement_uses_its_own_message_presentation(): void
    {
        Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Nieuwe versie',
            'presentations' => [
                ['placement' => 'admin.banner', 'type' => 'banner'],
                ['placement' => 'dashboard', 'type' => 'card'],
            ],
        ]);

        $this->actingAs($this->fakeUser(), 'chief');

        Livewire::test(Messages::class, ['placement' => 'admin.banner'])
            ->assertSee('Nieuwe versie')
            ->assertSeeHtml('data-message-presentation="banner"')
            ->assertDontSeeHtml('data-message-presentation="card"');

        Livewire::test(Messages::class, ['placement' => 'dashboard'])
            ->assertSee('Nieuwe versie')
            ->assertSeeHtml('data-message-presentation="card"')
            ->assertDontSeeHtml('data-message-presentation="banner"');

        // Rendering either placement must not register a seen interaction.
        $this->assertSame(0, MessageInteraction::count());
    }
}
