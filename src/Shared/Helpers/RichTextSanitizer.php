<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Shared\Helpers;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Parser\NativeParser;

final class RichTextSanitizer
{
    private const DEFAULT_TAGS = [
        'code', 'span', 'div', 'label', 'a', 'br', 'p', 'b', 'i', 'del',
        'strike', 'u', 'img', 'video', 'audio', 'source', 'blockquote',
        'mark', 'cite', 'small', 'ul', 'ol', 'li', 'hr', 'dl', 'dt', 'dd',
        'sup', 'sub', 'big', 'pre', 'figure', 'figcaption', 'strong', 'em',
        'table', 'tr', 'td', 'th', 'tbody', 'thead', 'tfoot',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
    ];

    private const ATTRIBUTES = [
        'a' => ['href'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'video' => ['src', 'poster', 'controls', 'preload', 'width', 'height'],
        'audio' => ['src', 'controls', 'preload'],
        'source' => ['src', 'type'],
        'td' => ['colspan', 'rowspan'],
        'th' => ['colspan', 'rowspan', 'scope'],
        'iframe' => ['src', 'width', 'height', 'loading', 'allowfullscreen'],
    ];

    /** @param string|list<string>|false|null $whitelist */
    public static function sanitize(string $html, string|array|false|null $whitelist = null): string
    {
        $tags = match (true) {
            $whitelist === null, $whitelist === false => self::DEFAULT_TAGS,
            is_array($whitelist) => array_map('strtolower', $whitelist),
            default => self::parseTagList($whitelist),
        };

        // Preserve the text of excluded formatting tags, but drop active
        // content and its descendants. A caller can only narrow this policy
        // or explicitly opt in to approved iframe embeds.
        $config = (new HtmlSanitizerConfig)
            ->defaultAction(HtmlSanitizerAction::Block)
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->allowMediaSchemes(['http', 'https']);

        foreach (['script', 'style', 'iframe', 'object', 'embed', 'template', 'svg', 'math'] as $tag) {
            $config = $config->dropElement($tag);
        }

        foreach (array_intersect([...self::DEFAULT_TAGS, 'iframe'], $tags) as $tag) {
            $config = $config->allowElement($tag, ['title', ...(self::ATTRIBUTES[$tag] ?? [])]);
        }

        if (! in_array('iframe', $tags, true)) {
            return (new HtmlSanitizer($config))->sanitize($html);
        }

        return (new HtmlSanitizer($config, new ApprovedEmbedParser(new NativeParser)))->sanitize($html);
    }

    /** @return list<string> */
    private static function parseTagList(string $whitelist): array
    {
        preg_match_all('/<([a-z][a-z0-9-]*)>/i', $whitelist, $matches);

        return array_map('strtolower', $matches[1]);
    }
}
