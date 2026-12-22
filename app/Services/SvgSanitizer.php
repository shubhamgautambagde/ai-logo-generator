<?php
declare(strict_types=1);

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Strict SVG allowlist sanitizer used before any SVG is stored, downloaded or
 * rendered into an <img>/canvas. Remains the defense against unsafe markup
 * (script, foreignObject, event handlers, external references, CSS expressions).
 */
class SvgSanitizer
{
    private const ALLOWED_TAGS = [
        'svg', 'g', 'path', 'circle', 'ellipse', 'rect', 'polygon', 'polyline',
        'line', 'text', 'tspan', 'defs', 'lineargradient', 'radialgradient',
        'stop', 'use',
    ];

    private const ALLOWED_ATTRS = [
        'id', 'class', 'viewbox', 'width', 'height', 'x', 'y', 'cx', 'cy', 'r',
        'rx', 'ry', 'd', 'points', 'fill', 'stroke', 'stroke-width', 'stroke-linecap',
        'stroke-linejoin', 'opacity', 'transform', 'x1', 'y1', 'x2', 'y2',
        'offset', 'stop-color', 'stop-opacity', 'font-family', 'font-size',
        'font-weight', 'text-anchor', 'letter-spacing', 'fill-rule', 'clip-rule',
        'href', 'xmlns', 'xmlns:xlink', 'version', 'dominant-baseline',
    ];

    public static function clean(string $svg): string
    {
        $svg = trim($svg);
        if ($svg === '') {
            throw new \InvalidArgumentException('Empty SVG document.');
        }
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($svg, LIBXML_NONET | LIBXML_NOCDATA);
        if (!$loaded || $dom->documentElement === null) {
            throw new \InvalidArgumentException('SVG is not well-formed XML.');
        }
        $root = $dom->documentElement;
        if (strtolower($root->tagName) !== 'svg') {
            throw new \InvalidArgumentException('SVG root element must be <svg>.');
        }
        self::walk($root);
        $out = $dom->saveXML($root);
        if ($out === false || stripos($out, '<script') !== false || stripos($out, 'onerror') !== false) {
            throw new \RuntimeException('SVG sanitization failed safety checks.');
        }
        return $out;
    }

    private static function walk(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE || $child->nodeType === XML_DOCUMENT_TYPE_NODE) {
                $node->removeChild($child);
                continue;
            }
            if (!$child instanceof DOMElement) {
                if ($child->nodeType !== XML_TEXT_NODE && $child->nodeType !== XML_CDATA_SECTION_NODE) {
                    $node->removeChild($child);
                }
                continue;
            }
            $tag = strtolower($child->tagName);
            if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                $node->removeChild($child);
                continue;
            }
            foreach (iterator_to_array($child->attributes) as $attr) {
                $name = strtolower($attr->name);
                $value = $attr->value;
                $forbidden = !in_array($name, self::ALLOWED_ATTRS, true)
                    || str_starts_with($name, 'on')
                    || $name === 'style'
                    || (bool)preg_match('/javascript|vbscript|expression|data:text/i', $value)
                    || (($name === 'href' || $name === 'xlink:href') && (bool)preg_match('/^\s*(javascript|vbscript|data:text)/i', $value));
                if ($forbidden) {
                    $child->removeAttributeNode($attr);
                }
            }
            self::walk($child);
        }
    }
}
