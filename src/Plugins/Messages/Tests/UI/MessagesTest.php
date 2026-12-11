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

    public function test_banner_and_card_render_sanitized_html_and_multiple_safe_links(): void
    {
        Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Nieuwe versie',
            'presentations' => [
                ['placement' => 'admin.banner', 'type' => 'banner'],
                ['placement' => 'dashboard', 'type' => 'card'],
            ],
            'data' => [
                'content' => '<p onclick="alert(1)">Lees <strong>meer</strong><script>alert(1)</script></p>',
                'links' => [
                    ['label' => 'Release notes', 'url' => '/release'],
                    ['label' => 'Support', 'url' => 'mailto:support@getchief.be'],
                    ['label' => 'Onveilig', 'url' => 'javascript:alert(1)'],
                ],
            ],
        ]);

        $this->actingAs($this->fakeUser(), 'chief');

        foreach (['admin.banner', 'dashboard'] as $placement) {
            Livewire::test(Messages::class, ['placement' => $placement])
                ->assertSeeHtml('<p>Lees <strong>meer</strong></p>')
                ->assertSeeHtml('href="/release"')
                ->assertSeeHtml('href="mailto:support@getchief.be"')
                ->assertDontSee('Onveilig')
                ->assertDontSee('onclick=')
                ->assertDontSee('alert(1)');
        }
    }

    public function test_existing_single_link_still_renders_without_a_links_list(): void
    {
        Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Bestaand bericht',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
            'data' => ['url' => '/release', 'link_label' => 'Release notes'],
        ]);

        $this->actingAs($this->fakeUser(), 'chief');

        Livewire::test(Messages::class, ['placement' => 'admin.banner'])
            ->assertSeeHtml('href="/release"')
            ->assertSee('Release notes');
    }
}
