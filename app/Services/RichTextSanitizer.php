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
        'h2', 'h3', 'h4', 'blockquote', 'ul', 'ol', 'li', 'a', 'span', 'font',
        'hr', 'sup', 'sub',
    ];

    /** Tag yang dibuang beserta seluruh isinya. */
    private const DROPPED_TAGS = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'img', 'video', 'audio'];

    /** Atribut yang diizinkan per tag. */
    private const ALLOWED_ATTRIBUTES = [
        'a' => ['href'],
        'font' => ['face', 'color', 'size'],
    ];

    /** Family font yang dikenal (dropdown editor + fallback browser). */
    private const SAFE_FONT_FAMILIES = [
        'arial', 'helvetica', 'times new roman', 'times', 'georgia', 'garamond',
        'verdana', 'tahoma', 'trebuchet ms', 'courier new', 'roboto', 'fraunces',
        'system-ui', 'serif', 'sans-serif', 'monospace',
    ];

    /** Ukuran font: keyword relatif atau px dalam rentang wajar. */
    private const SAFE_FONT_SIZE_PATTERN = '/^(xx-small|x-small|small|medium|large|x-large|xx-large|larger|smaller|\d{1,2}(px|pt|em)?)$/i';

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
                $value = trim($attribute->value);

                if ($name === 'href' && in_array($name, self::ALLOWED_ATTRIBUTES[$tag] ?? [], true) && $this->isSafeHref($value)) {
                    $attributes['href'] = $value;

                    continue;
                }

                // Atribut <font> hasil execCommand (face/color/size).
                if ($tag === 'font') {
                    if ($name === 'face' && $this->isSafeFontFamily($value)) {
                        $attributes['face'] = $value;
                    } elseif ($name === 'color' && $this->isSafeColor($value)) {
                        $attributes['color'] = $value;
                    } elseif ($name === 'size' && preg_match('/^[1-7]$/', $value) === 1) {
                        $attributes['size'] = $value;
                    }

                    continue;
                }

                // Style dibatasi ke deklarasi aman (rata teks, font, ukuran,
                // warna) — url()/expression/!important mustahil lolos.
                if ($name === 'style') {
                    $safeStyle = $this->sanitizeStyle($value);

                    if ($safeStyle !== '') {
                        $attributes['style'] = $safeStyle;
                    }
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
     * Family font dikenal (daftar whitelist — nama multi-kata boleh dengan
     * tanda kutip; karakter aneh/url mustahil lolos).
     */
    private function isSafeFontFamily(string $family): bool
    {
        $normalized = strtolower(trim($family, " \t\n\r\0\x0B\"'"));

        return in_array($normalized, self::SAFE_FONT_FAMILIES, true);
    }

    /**
     * Warna aman: hex (#rgb/#rrggbb), rgb() numerik polos, atau nama warna
     * CSS umum — tanpa url()/expression/var().
     */
    private function isSafeColor(string $color): bool
    {
        $color = strtolower(trim($color));

        if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/', $color) === 1) {
            return true;
        }

        if (preg_match('/^rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\)$/', $color) === 1) {
            return true;
        }

        return preg_match('/^[a-z]{3,20}$/', $color) === 1
            && ! str_contains($color, 'url')
            && ! str_contains($color, 'expression')
            && ! str_contains($color, 'var');
    }

    /**
     * Parse atribut style → hanya deklarasi aman yang dipertahankan:
     * text-align, font-family (whitelist), font-size (rental wajar),
     * color & background-color (warna aman).
     */
    private function sanitizeStyle(string $style): string
    {
        $parts = [];

        foreach (explode(';', $style) as $declaration) {
            if (! str_contains($declaration, ':')) {
                continue;
            }

            [$property, $value] = array_map('trim', explode(':', $declaration, 2));
            $property = strtolower($property);
            $value = strtolower($value);

            if ($property === 'text-align' && preg_match('/^(left|center|right|justify)$/', $value) === 1) {
                $parts[] = $property.': '.$value;

                continue;
            }

            if ($property === 'font-family' && $this->isSafeFontFamily($value)) {
                $parts[] = $property.': '.$value;

                continue;
            }

            if ($property === 'font-size' && $this->isSafeFontSize($value)) {
                $parts[] = $property.': '.$value;

                continue;
            }

            if (in_array($property, ['color', 'background-color'], true) && $this->isSafeColor($value)) {
                $parts[] = $property.': '.$value;
            }
        }

        return implode('; ', $parts);
    }

    private function isSafeFontSize(string $size): bool
    {
        if (preg_match('/^(\d{1,2})(px|pt)$/', $size, $matches) === 1) {
            $amount = (int) $matches[1];

            return $amount >= 8 && $amount <= 72;
        }

        return preg_match(self::SAFE_FONT_SIZE_PATTERN, $size) === 1;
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
