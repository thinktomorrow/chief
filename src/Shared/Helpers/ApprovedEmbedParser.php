<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Shared\Helpers;

use Dom\Element;
use Dom\Node;
use DOMElement;
use DOMNode;
use Symfony\Component\HtmlSanitizer\Parser\ParserInterface;

final class ApprovedEmbedParser implements ParserInterface
{
    private const EMBED_URL = '~\Ahttps://(?:'
        .'www\.youtube(?:-nocookie)?\.com/embed/[A-Za-z0-9_-]+'
        .'|player\.vimeo\.com/video/[0-9]+'
        .'|www\.google\.com/maps/embed'
        .')(?:\?(?:[A-Za-z0-9._!$&()*+,;=:@/?-]|%[0-9A-Fa-f]{2})*)?\z~';

    public function __construct(private readonly ParserInterface $parser) {}

    public function parse(string $html, string $context = 'body'): Node|DOMNode|null
    {
        $root = $this->parser->parse($html, $context);

        if ($root === null) {
            return null;
        }

        // Remove rejected embeds from the parsed tree so an iframe never
        // survives without an approved source. Symfony filters the remaining attributes.
        $parents = [$root];

        while ($parents !== []) {
            $parent = array_pop($parents);

            foreach (iterator_to_array($parent->childNodes) as $child) {
                if (! $child instanceof Element && ! $child instanceof DOMElement) {
                    continue;
                }

                if (strtolower($child->localName) !== 'iframe') {
                    $parents[] = $child;

                    continue;
                }

                if (preg_match(self::EMBED_URL, $child->getAttribute('src') ?? '') !== 1) {
                    $parent->removeChild($child);

                    continue;
                }

                while ($child->firstChild !== null) {
                    $child->removeChild($child->firstChild);
                }
            }
        }

        return $root;
    }
}
