<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicInfoContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_shows_real_destination_information(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            // Alamat & identitas destinasi yang sebenarnya (bukan placeholder Malang).
            ->assertSee('Dusun Linggusari')
            ->assertSee('Kabupaten Bondowoso')
            ->assertSee('Pos Registrasi Raung')
            // Fungsi ganda destinasi.
            ->assertSee('pendakian jalur Sumberwringin')
            // Daya tarik & fasilitas.
            ->assertSee('Sendang')
            ->assertSee('Teduh Café')
            ->assertSee('Musala')
            // Meta description SEO.
            ->assertSee('name="description"', false);

        $response->assertDontSee('Kabupaten Malang');
        $response->assertDontSee('info@teduh.com');
        $response->assertDontSee('0812-3456-7890');
    }

    public function test_footer_contact_uses_config_whatsapp(): void
    {
        config(['services.payment.whatsapp' => '081299998888']);

        $this->get('/')
            ->assertOk()
            ->assertSee('081299998888');
    }
}
