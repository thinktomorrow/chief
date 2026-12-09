<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Tests\Unit\Shared;

use DOMDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CleanupHTMLTest extends TestCase
{
    public function test_it_preserves_common_rich_text_formatting(): void
    {
        $html = '<h2>Onze aanpak</h2><p>Een <strong>helder</strong> plan met <em>advies</em>.</p>'
            .'<ul><li>Voorbereiding</li><li>Uitvoering</li></ul>';

        $cleaned = cleanupHTML($html);

        $this->assertStringContainsString('<h2>Onze aanpak</h2>', $cleaned);
        $this->assertStringContainsString('<p>Een <strong>helder</strong> plan met <em>advies</em>.</p>', $cleaned);
        $this->assertStringContainsString('<ul><li>Voorbereiding</li><li>Uitvoering</li></ul>', $cleaned);
    }

    public function test_it_preserves_safe_links_and_images(): void
    {
        $html = '<p><a href="/contact">Contact</a> en <a href="https://example.com/info">Meer info</a></p>'
            .'<img src="/media/team.jpg" alt="Ons team">';

        $document = new DOMDocument;
        $document->loadHTML('<!doctype html><html><body>'.cleanupHTML($html).'</body></html>');

        $links = $document->getElementsByTagName('a');
        $this->assertSame('/contact', $links->item(0)?->getAttribute('href'));
        $this->assertSame('https://example.com/info', $links->item(1)?->getAttribute('href'));

        $image = $document->getElementsByTagName('img')->item(0);
        $this->assertSame('/media/team.jpg', $image?->getAttribute('src'));
        $this->assertSame('Ons team', $image?->getAttribute('alt'));
    }

    public function test_it_keeps_readable_text_with_an_empty_whitelist(): void
    {
        $html = '<p>Café <strong>De Kroon</strong></p>';

        $this->assertSame('Café De Kroon', cleanupHTML($html, ''));
    }

    public function test_it_removes_unsafe_attributes_and_urls_from_allowed_tags(): void
    {
        $html = '<a href="javascript:alert(1)" onmouseover="alert(2)" title="Meer info">Lees meer</a>';

        $cleaned = cleanupHTML($html);

        $this->assertStringNotContainsString('javascript:', $cleaned);
        $this->assertStringNotContainsString('onmouseover', $cleaned);
        $this->assertStringContainsString('title="Meer info"', $cleaned);
        $this->assertStringContainsString('Lees meer', $cleaned);
    }

    public function test_it_removes_iframes_by_default_even_for_an_approved_provider(): void
    {
        $html = '<p>Bekijk de video</p><iframe src="https://www.youtube.com/embed/0xgW3iZ3sL0"></iframe>';

        $cleaned = cleanupHTML($html);

        $this->assertStringNotContainsString('<iframe', $cleaned);
        $this->assertStringContainsString('Bekijk de video', $cleaned);
    }

    #[DataProvider('approvedEmbedUrls')]
    public function test_it_keeps_approved_embeds_when_iframes_are_whitelisted(string $url): void
    {
        $html = '<iframe src="'.$url.'" title="Embed" loading="lazy" srcdoc="Preview"></iframe>';

        $cleaned = cleanupHTML($html, '<iframe>');

        $document = new DOMDocument;
        $document->loadHTML('<!doctype html><html><body>'.$cleaned.'</body></html>');
        $iframe = $document->getElementsByTagName('iframe')->item(0);

        $this->assertNotNull($iframe);
        $this->assertSame($url, $iframe->getAttribute('src'));
        $this->assertSame('Embed', $iframe->getAttribute('title'));
        $this->assertSame('lazy', $iframe->getAttribute('loading'));
        $this->assertFalse($iframe->hasAttribute('srcdoc'));
    }

    #[DataProvider('unapprovedEmbedUrls')]
    public function test_it_removes_iframes_with_unapproved_sources_even_when_whitelisted(string $url): void
    {
        $html = '<p>Meer informatie</p><iframe src="'.$url.'"></iframe>';

        $cleaned = cleanupHTML($html, '<p><iframe>');

        $this->assertStringNotContainsString('<iframe', $cleaned);
        $this->assertStringContainsString('Meer informatie', $cleaned);
    }

    public static function approvedEmbedUrls(): array
    {
        return [
            'YouTube' => ['https://www.youtube.com/embed/0xgW3iZ3sL0'],
            'YouTube privacy-enhanced' => ['https://www.youtube-nocookie.com/embed/0xgW3iZ3sL0'],
            'Vimeo' => ['https://player.vimeo.com/video/123456789'],
            'Google Maps' => ['https://www.google.com/maps/embed?pb=example'],
        ];
    }

    public static function unapprovedEmbedUrls(): array
    {
        return [
            'unknown provider' => ['https://example.com/embed/123'],
            'approved host but not an embed path' => ['https://www.google.com/maps'],
            'approved provider over HTTP' => ['http://player.vimeo.com/video/123456789'],
        ];
    }
}
