<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Sanitizer whitelist untuk badan artikel dari editor WYSIWYG CMS (gaya
 * Word). Hanya tag & atribut aman yang lolos: skrip/iframe/object, atribut
 * event (on*), dan href javascript: dibuang. Atribut style dibatasi ketat
 * ke text-align saja (posisi rata teks ala Word). Teks polos (artikel lama)
 * dinormalkan menjadi <p>/<br> agar perender publik selalu menerima HTML.
 */
class RichTextSanitizer
{
    /** Tag yang diizinkan (gaya pemformatan dasar Word). */
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'del',
        'h2', 'h3', 'h4', 'blockquote', 'ul', 'ol', 'li', 'a', 'span',
    ];

    /** Tag yang dibuang beserta seluruh isinya. */
    private const DROPPED_TAGS = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'img', 'video', 'audio'];

    /** Atribut yang diizinkan per tag. */
    private const ALLOWED_ATTRIBUTES = [
        'a' => ['href'],
    ];

    /** Nilai style yang diizinkan (rata teks saja — tanpa url()/expression). */
    private const ALLOWED_STYLE_PATTERN = '/^text-align:\s*(left|center|right|justify);?$/i';

    public function clean(string $html): string
    {
        $html = trim($html);

        if ($html === '') {
            return '';
        }

        // Teks polos (artikel lama / tempelan tanpa format): paragraf & baris.
        if (strip_tags($html) === $html) {
            return $this->plainTextToHtml($html);
        }

        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<div id="__richtext">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        // Wrapper = div pertama (fragment bisa berisi div dari editor).
        $wrapper = $dom->getElementsByTagName('div')->item(0);

        if ($wrapper === null) {
            return $this->plainTextToHtml($html);
        }

        $output = '';

        foreach (iterator_to_array($wrapper->childNodes) as $node) {
            $output .= $this->sanitizeNode($node, $dom);
        }

        return trim($output);
    }

    /**
     * Sanitasi satu node rekursif: elemen di luar whitelist di-unwrap
     * (isinya dipertahankan), elemen berbahaya dibuang total, atribut
     * disaring per whitelist.
     */
    private function sanitizeNode(DOMNode $node, DOMDocument $dom): string
    {
        // Hanya elemen & teks yang lolos — komentar/kustom dibuang.
        if ($node->nodeType !== XML_ELEMENT_NODE && $node->nodeType !== XML_TEXT_NODE) {
            return '';
        }

        if ($node instanceof DOMElement) {
            $tag = strtolower($node->tagName);

            if (in_array($tag, self::DROPPED_TAGS, true)) {
                return '';
            }

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                // Unwrap: pertahankan anak-anaknya tanpa pembungkusnya.
                $output = '';

                foreach (iterator_to_array($node->childNodes) as $child) {
                    $output .= $this->sanitizeNode($child, $dom);
                }

                return $output;
            }

            $attributes = [];

            foreach (iterator_to_array($node->attributes ?? []) as $attribute) {
                $name = strtolower($attribute->name);

                if (in_array($name, self::ALLOWED_ATTRIBUTES[$tag] ?? [], true)) {
                    if ($name === 'href' && $this->isSafeHref($attribute->value)) {
                        $attributes['href'] = $attribute->value;
                    }

                    continue;
                }

                if ($name === 'style' && preg_match(self::ALLOWED_STYLE_PATTERN, trim($attribute->value)) === 1) {
                    $attributes['style'] = trim($attribute->value);
                }
                // Atribut lain (on*, class, src, ...) dibuang.
            }

            $inner = '';

            foreach (iterator_to_array($node->childNodes) as $child) {
                $inner .= $this->sanitizeNode($child, $dom);
            }

            // Tautan eksternal: buka di tab baru tanpa referrer leak.
            if ($tag === 'a' && isset($attributes['href'])) {
                $attributes['target'] = '_blank';
                $attributes['rel'] = 'noopener noreferrer';
            }

            $attributeHtml = '';

            foreach ($attributes as $name => $value) {
                $attributeHtml .= ' '.$name.'="'.htmlspecialchars($value, ENT_QUOTES, 'UTF-8').'"';
            }

            return '<'.$tag.$attributeHtml.'>'.$inner.'</'.$tag.'>';
        }

        return $dom->saveHTML($node);
    }

    private function isSafeHref(string $href): bool
    {
        $href = trim(html_entity_decode($href, ENT_QUOTES, 'UTF-8'));

        return (bool) preg_match('#^https?://#i', $href);
    }

    /**
     * Teks polos → HTML: blok dipisah baris kosong menjadi <p>, baris tunggal
     * menjadi <br>. Konten di-escape (teks polos tidak boleh jadi markup).
     */
    private function plainTextToHtml(string $text): string
    {
        $blocks = preg_split('/\R{2,}/', $text) ?: [];
        $output = '';

        foreach ($blocks as $block) {
            $block = trim($block);

            if ($block === '') {
                continue;
            }

            $lines = array_map(
                fn (string $line): string => htmlspecialchars($line, ENT_QUOTES, 'UTF-8'),
                preg_split('/\R/', $block) ?: []
            );

            $output .= '<p>'.implode('<br>', $lines).'</p>';
        }

        return $output;
    }
}
