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
}
