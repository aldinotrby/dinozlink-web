<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ValidationMessagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Mesin pengguna memakai APP_LOCALE=id; pesan validasi tidak boleh
        // tampil sebagai kunci mentah seperti "validation.min.string".
        app()->setLocale('id');
        config(['sanctum.stateful' => ['localhost:5173']]);
        $this->withHeaders(['Referer' => 'http://localhost:5173/login']);
    }

    public function test_alias_dua_karakter_membalas_pesan_indonesia(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/shortlinks', [
            'destination_url' => 'https://www.youtube.com',
            'alias' => 'YT',
            'title' => 'YTB',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('alias')
            ->assertJsonPath('errors.alias.0', 'Alias minimal 3 karakter.');
        $this->assertStringNotContainsString('validation.', $response->getContent());
    }

    public function test_pesan_validasi_shortlink_lainnya_bahasa_indonesia(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/shortlinks', [
            'alias' => '-tidak-valid!',
            'title' => str_repeat('a', 161),
            'status' => 'aneh',
            'expires_at' => now()->subDay()->toISOString(),
        ])->assertUnprocessable()
            ->assertJsonPath('errors.destination_url.0', 'URL tujuan wajib diisi.')
            ->assertJsonPath(
                'errors.alias.0',
                'Alias hanya boleh berisi huruf, angka, tanda hubung (-), dan garis bawah (_), serta diawali huruf atau angka.'
            )
            ->assertJsonPath('errors.title.0', 'Judul tidak boleh lebih dari 160 karakter.')
            ->assertJsonPath('errors.status.0', 'Pilihan Status tidak valid.')
            ->assertJsonPath('errors.expires_at.0', 'Tanggal kedaluwarsa harus setelah waktu sekarang.');
    }

    public function test_pesan_validasi_auth_bahasa_indonesia_tanpa_kunci_mentah(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => '',
            'email' => 'bukan-email',
            'city' => '',
            'password' => 'lemah',
            'password_confirmation' => 'beda',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'city', 'password']);
        $this->assertStringNotContainsString('validation.', $response->getContent());
        $this->assertStringContainsString('wajib diisi', $response->getContent());
        $this->assertStringContainsString('alamat email yang valid', $response->getContent());

        $login = $this->postJson('/api/auth/login', []);
        $login->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Email wajib diisi.')
            ->assertJsonPath('errors.password.0', 'Kata sandi wajib diisi.');
        $this->assertStringNotContainsString('validation.', $login->getContent());
    }

    public function test_email_sudah_dipakai_memakai_pesan_indonesia(): void
    {
        User::factory()->create(['email' => 'sudah@example.com']);

        $response = $this->postJson('/api/auth/register', [
            'name' => 'Pengguna Baru',
            'email' => 'sudah@example.com',
            'city' => 'Surabaya',
            'password' => 'Password#123',
            'password_confirmation' => 'Password#123',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Email sudah digunakan.');
        $this->assertStringNotContainsString('validation.', $response->getContent());
    }
}
