<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use App\Services\RichTextSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsRichEditorTest extends TestCase
{
    use RefreshDatabase;

    private function konten(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_KONTEN,
            'email' => 'konten-editor-'.uniqid().'@simateduh.test',
        ]);
    }

    public function test_article_form_uses_word_style_editor(): void
    {
        $this->actingAs($this->konten())
            ->get('/cms/artikel')
            ->assertOk()
            ->assertSee('data-rich-editor', false)
            ->assertSee('contenteditable="true"', false)
            ->assertSee('data-cmd="bold"', false)
            ->assertSee('data-cmd="formatBlock"', false)
            // Kontrol Word-like lengkap: font, ukuran, warna, highlight,
            // undo/redo, pangkat, garis pemisah.
            ->assertSee('data-role="fontName"', false)
            ->assertSee('data-role="fontSize"', false)
            ->assertSee('data-role="foreColor"', false)
            ->assertSee('data-role="hiliteColor"', false)
            ->assertSee('data-cmd="undo"', false)
            ->assertSee('data-cmd="superscript"', false)
            ->assertSee('data-cmd="insertHorizontalRule"', false);
    }

    public function test_font_and_color_formatting_survive_sanitizer(): void
    {
        $body = '<p><font face="Georgia" color="#b91c1c" size="3">Georgia merah</font></p>'
            .'<p><span style="font-family: Arial; font-size: 18px; color: rgb(28, 25, 23); background-color: #fef08a">gaya word</span></p>'
            .'<p><span style="background-image: url(javascript:x); position: fixed">serangan gaya</span></p>'
            .'<p><font face="Comic Sans MS">family tidak dikenal</font></p>'
            .'<hr><p>luas x<sup>2</sup> dan air H<sub>2</sub>O</p>';

        $this->actingAs($this->konten())->post('/cms/artikel', [
            'title' => 'Format Word Lengkap',
            'body' => $body,
            'is_published' => 1,
        ])->assertRedirect();

        $saved = Article::firstOrFail()->body;

        // Format font & warna aman dipertahankan.
        $this->assertStringContainsString('<font face="Georgia"', $saved);
        $this->assertStringContainsString('color="#b91c1c"', $saved);
        $this->assertStringContainsString('font-family: arial', $saved);
        $this->assertStringContainsString('font-size: 18px', $saved);
        $this->assertStringContainsString('background-color: #fef08a', $saved);
        $this->assertStringContainsString('rgb(28, 25, 23)', $saved);
        $this->assertStringContainsString('<hr>', $saved);
        $this->assertStringContainsString('<sup>2</sup>', $saved);
        $this->assertStringContainsString('<sub>2</sub>', $saved);

        // Gaya berbahaya / family asing dibuang.
        $this->assertStringNotContainsString('url(', $saved);
        $this->assertStringNotContainsString('position', $saved);
        $this->assertStringNotContainsString('Comic', $saved);
    }

    public function test_save_without_body_fails_with_visible_error(): void
    {
        // Tanpa isi editor → redirect kembali dengan error terlihat
        // (bukan blokir senyap browser dari input hidden required).
        $this->actingAs($this->konten())
            ->from('/cms/artikel')
            ->post('/cms/artikel', ['title' => 'Tanpa Isi'])
            ->assertRedirect('/cms/artikel')
            ->assertSessionHasErrors('body');

        $this->assertDatabaseMissing('articles', ['title' => 'Tanpa Isi']);
    }

    public function test_html_body_is_sanitized_on_save(): void
    {
        $body = '<p>Haloo <strong>tebal</strong> dan <em>miring</em>.</p>'
            .'<script>alert("xss")</script>'
            .'<p onclick="steal()">paragraf jahat</p>'
            .'<a href="javascript:alert(1)">tautan jahat</a>'
            .'<a href="https://apsen.my.id">tautan resmi</a>'
            .'<iframe src="https://evil.test"></iframe>'
            .'<p style="text-align: center">rata tengah</p>'
            .'<div class="messy">div unwrap <span class="x">span bersih</span></div>';

        $this->actingAs($this->konten())->post('/cms/artikel', [
            'title' => 'Artikel Editor Kaya',
            'body' => $body,
            'is_published' => 1,
        ])->assertRedirect();

        $saved = Article::firstOrFail()->body;

        // Format Word dipertahankan.
        $this->assertStringContainsString('<strong>tebal</strong>', $saved);
        $this->assertStringContainsString('<em>miring</em>', $saved);
        $this->assertStringContainsString('text-align: center', $saved);

        // Bahaya dibuang total.
        $this->assertStringNotContainsString('<script', $saved);
        $this->assertStringNotContainsString('alert("xss")', $saved);
        $this->assertStringNotContainsString('onclick', $saved);
        $this->assertStringNotContainsString('javascript:', $saved);
        $this->assertStringNotContainsString('<iframe', $saved);
        $this->assertStringNotContainsString('<div', $saved);
        $this->assertStringNotContainsString('class=', $saved);

        // Tautan http dipertahankan + aman; href javascript dibuang atributnya.
        $this->assertStringContainsString('href="https://apsen.my.id"', $saved);
        $this->assertStringContainsString('rel="noopener noreferrer"', $saved);
        $this->assertStringNotContainsString('href="javascript', $saved);
    }

    public function test_plain_text_body_normalized_to_paragraphs(): void
    {
        $this->actingAs($this->konten())->post('/cms/artikel', [
            'title' => 'Artikel Teks Polos',
            'body' => "Paragraf satu.\n\nBaris A\nBaris B.",
            'is_published' => 1,
        ])->assertRedirect();

        $saved = Article::firstOrFail()->body;

        $this->assertStringStartsWith('<p>Paragraf satu.</p>', $saved);
        $this->assertStringContainsString('<p>Baris A<br>Baris B.</p>', $saved);
    }

    public function test_public_article_renders_formatted_html(): void
    {
        $article = Article::create([
            'title' => 'Render Kaya',
            'slug' => 'render-kaya',
            'body' => (new RichTextSanitizer)->clean('<h2>Judul Bagian</h2><p>Dengan <strong>penebalan</strong> dan <a href="https://apsen.my.id/artikel">tautan</a>.</p><ul><li>poin satu</li></ul>'),
            'is_published' => true,
            'published_at' => now('Asia/Jakarta'),
        ]);

        $this->get('/artikel/'.$article->slug)
            ->assertOk()
            ->assertSee('<strong>penebalan</strong>', false)
            ->assertSee('<h2>Judul Bagian</h2>', false)
            ->assertSee('article-body', false);
    }

    public function test_editor_formatting_appears_identically_on_public_page(): void
    {
        // Alur penuh: POST editor (format Word lengkap) → simpan tersanitasi
        // → halaman publik merender SEMUA format sama seperti di editor.
        $body = '<p style="text-align: center"><font face="Georgia" color="#b91c1c">Georgia merah tengah</font></p>'
            .'<p><span style="font-family: Arial; font-size: 18px; background-color: #fef08a">highlight kuning 18px</span></p>'
            .'<h2>Judul Bagian</h2>'
            .'<ul><li>poin <sup>pangkat</sup> dan <sub>bawah</sub></li></ul>'
            .'<blockquote>kutipan wise</blockquote>'
            .'<hr>'
            .'<p><a href="https://apsen.my.id/artikel">tautan resmi</a></p>';

        $this->actingAs($this->konten())->post('/cms/artikel', [
            'title' => 'Fidelity WYSIWYG',
            'body' => $body,
            'is_published' => 1,
            'published_at' => now('Asia/Jakarta')->toDateString(),
        ])->assertRedirect();

        $slug = Article::firstOrFail()->slug;

        $this->get('/artikel/'.$slug)
            ->assertOk()
            ->assertSee('article-body', false)
            // Font & warna (attribute + inline style) lolos apa adanya.
            ->assertSee('<font face="Georgia"', false)
            ->assertSee('color="#b91c1c"', false)
            ->assertSee('text-align: center', false)
            ->assertSee('font-family: arial', false)
            ->assertSee('font-size: 18px', false)
            ->assertSee('background-color: #fef08a', false)
            // Struktur.
            ->assertSee('<h2>Judul Bagian</h2>', false)
            ->assertSee('<sup>pangkat</sup>', false)
            ->assertSee('<sub>bawah</sub>', false)
            ->assertSee('<blockquote>kutipan wise</blockquote>', false)
            ->assertSee('<hr>', false)
            ->assertSee('rel="noopener noreferrer"', false);
    }

    public function test_legacy_plain_article_still_renders_escaped(): void
    {
        Article::create([
            'title' => 'Artikel Lama',
            'slug' => 'artikel-lama',
            'body' => 'Teks polos warisan tanpa markup sama sekali.',
            'is_published' => true,
            'published_at' => now('Asia/Jakarta'),
        ]);

        $this->get('/artikel/artikel-lama')
            ->assertOk()
            ->assertSee('Teks polos warisan tanpa markup sama sekali.', false);
    }
}
