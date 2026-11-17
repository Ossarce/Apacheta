<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Sanea el HTML de Quill antes de guardarlo (descripciones de sectores y zonas las escribe la comunidad
 * y se muestran con {!! !!}). Lista blanca: solo las etiquetas que genera el editor, solo clases "ql-*"
 * y solo enlaces http/https/mailto. Todo lo demás (scripts, on*, style, javascript:, iframes…) se quita.
 * Los espacios duros (U+00A0) que Quill mete al pegar texto pasan a espacios normales: con ellos el párrafo
 * entero es una sola "palabra" y el navegador la corta en cualquier letra.
 */
class HtmlSanitizer
{
    private const ALLOWED_TAGS = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'h2', 'h3', 'ul', 'ol', 'li', 'blockquote', 'a', 'span'];

    // Etiquetas que se eliminan con todo su contenido (no solo la etiqueta)
    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'noscript', 'template', 'svg', 'math', 'form', 'textarea', 'select', 'button'];

    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }

        $document = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        // Envoltorio con charset para que DOMDocument respete UTF-8 (tildes, ñ)
        $document->loadHTML('<?xml encoding="UTF-8"><div id="sanitize-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('sanitize-root');
        if (! $root) {
            return strip_tags($html);
        }

        self::cleanChildren($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return trim($output);
    }

    private static function cleanChildren(DOMNode $node): void
    {
        // Copia: la lista cambia mientras se reemplazan nodos
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                $node->removeChild($child);
                continue;
            }
            if ($child->nodeType === XML_TEXT_NODE) {
                // Texto: se conserva (DOMDocument lo escapa al serializar), sin espacios duros
                if (str_contains($child->nodeValue, "\u{00A0}")) {
                    $child->nodeValue = str_replace("\u{00A0}", ' ', $child->nodeValue);
                }
                continue;
            }
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            // Elementos de interfaz que Quill mete en su HTML interno (p. ej. <span class="ql-ui">)
            if (in_array($tag, self::DROP_WITH_CONTENT, true)
                || in_array('ql-ui', preg_split('/\s+/', $child->getAttribute('class')), true)) {
                $node->removeChild($child);
                continue;
            }

            self::cleanChildren($child);

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                // Etiqueta no permitida: se deja su contenido, sin la etiqueta
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            self::cleanAttributes($child, $tag);
        }
    }

    private static function cleanAttributes(DOMElement $element, string $tag): void
    {
        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->name);
            $keep = false;

            if ($name === 'class') {
                $classes = array_filter(preg_split('/\s+/', $attribute->value), fn ($class) => str_starts_with($class, 'ql-'));
                if ($classes) {
                    $element->setAttribute('class', implode(' ', $classes));
                    $keep = true;
                }
            } elseif ($tag === 'a' && $name === 'href') {
                $keep = (bool) preg_match('#^(https?://|mailto:)#i', trim($attribute->value));
            }

            if (! $keep) {
                $element->removeAttribute($attribute->name);
            }
        }

        if ($tag === 'a') {
            if ($element->hasAttribute('href')) {
                $element->setAttribute('target', '_blank');
                $element->setAttribute('rel', 'noopener nofollow');
            }
        }
    }
}
