<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Simulasi MySQL tidak berjalan (mis. Laragon belum Start All):
 * respons API harus 503 ramah tanpa membocorkan SQLSTATE/SQL/session id.
 */
class DatabaseUnavailableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'mysql',
            'database.connections.mysql.host' => '127.0.0.1',
            // Port yang pasti tidak ada server MySQL-nya.
            'database.connections.mysql.port' => 59999,
            'database.connections.mysql.database' => 'dinozlink',
            'database.connections.mysql.username' => 'root',
            'database.connections.mysql.password' => '',
            'session.driver' => 'database',
        ]);
        DB::purge('mysql');
    }

    public function test_login_returns_friendly_503_without_leaking_sql_when_database_is_down(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'aldino@dinozlink.test',
            'password' => 'password-salah',
        ]);

        $response->assertStatus(503)
            ->assertJsonPath('code', 'database_unavailable')
            ->assertJsonPath(
                'message',
                'Server sedang tidak dapat terhubung ke database. Coba lagi beberapa saat.'
            );

        $body = $response->getContent();
        $this->assertStringNotContainsString('SQLSTATE', $body);
        $this->assertStringNotContainsString('select', strtolower($body));
        $this->assertStringNotContainsString('sessions', $body);
        $this->assertStringNotContainsString('3306', $body);
        $this->assertStringNotContainsString('59999', $body);
    }

    public function test_security_config_returns_friendly_503_when_database_is_down(): void
    {
        // Referer frontend memicu middleware sesi stateful Sanctum, sehingga
        // pembacaan session database ikut teruji saat MySQL mati.
        $response = $this->withHeaders(['Referer' => 'http://localhost:5173/login'])
            ->withCookie(config('session.cookie'), 'sesi-uji-database-mati')
            ->getJson('/api/auth/security-config');

        $response->assertStatus(503)
            ->assertJsonPath('code', 'database_unavailable');

        $this->assertStringNotContainsString('SQLSTATE', $response->getContent());
    }

    public function test_csrf_cookie_returns_friendly_503_when_database_is_down(): void
    {
        $response = $this->getJson('/sanctum/csrf-cookie');

        $response->assertStatus(503)
            ->assertJsonPath('code', 'database_unavailable');

        $this->assertStringNotContainsString('SQLSTATE', $response->getContent());
    }
}
