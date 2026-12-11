<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\Unit;

use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Tests\TestCase;

final class MessageLinkUrlTest extends TestCase
{
    public function test_it_accepts_external_internal_and_contact_links(): void
    {
        foreach ([
            'https://getchief.be/releases',
            'http://example.com/news',
            '/admin/settings',
            'mailto:kevin@getchief.be',
            'tel:+32123456789',
        ] as $url) {
            $message = new Message(['data' => ['url' => $url]]);

            $this->assertSame($url, $message->linkUrl());
        }
    }

    public function test_it_ignores_missing_or_unsupported_links(): void
    {
        $this->assertNull((new Message)->linkUrl());

        foreach ([
            '',
            'javascript:alert(1)',
            '//example.com/news',
        ] as $url) {
            $message = new Message(['data' => ['url' => $url]]);

            $this->assertNull($message->linkUrl());
        }
    }

    public function test_multiple_links_keep_their_order_and_ignore_unsafe_urls(): void
    {
        $message = new Message(['data' => [
            'links' => [
                ['label' => 'Eerste', 'url' => '/eerste'],
                ['label' => 'Onveilig', 'url' => 'javascript:alert(1)'],
                ['label' => 'Tweede', 'url' => 'https://getchief.be/tweede'],
            ],
        ]]);

        $this->assertSame([
            ['label' => 'Eerste', 'url' => '/eerste'],
            ['label' => 'Tweede', 'url' => 'https://getchief.be/tweede'],
        ], $message->links());
    }

    public function test_old_single_links_remain_available_until_an_explicit_list_replaces_them(): void
    {
        $legacy = ['url' => '/release', 'link_label' => 'Release notes'];

        $this->assertSame([
            ['label' => 'Release notes', 'url' => '/release'],
        ], (new Message(['data' => $legacy]))->links());

        $this->assertSame([], (new Message(['data' => [...$legacy, 'links' => []]]))->links());
    }
}
