<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArticleCoverUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.url' => 'http://dinozlink.test',
            'dinozlink.visitor_hash_key' => 'testing-visitor-hash-key',
        ]);
        Storage::fake('public');
    }

    private function article(): Article
    {
        return Article::query()->where('stage', 1)->firstOrFail();
    }

    public function test_admin_uploads_cover_and_it_is_stored_with_random_name_and_audited(): void
    {
        $admin = User::factory()->admin()->create();
        $article = $this->article();

        $response = $this->actingAs($admin)->postJson(
            "/api/admin/articles/{$article->public_id}/cover",
            ['cover' => UploadedFile::fake()->image('sampul saya.jpg', 1200, 675)]
        )->assertOk()->assertJsonPath('message', 'Gambar sampul terupload.');

        $article->refresh();
        $this->assertMatchesRegularExpression('#^/storage/article-covers/[A-Za-z0-9]{40}\.jpg$#', $article->cover_url);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $article->cover_url));
        $this->assertStringContainsString('/storage/article-covers/', (string) $response->json('data.cover_url'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'article.cover_uploaded', 'actor_id' => $admin->id]);
    }

    public function test_member_cannot_upload_or_delete_cover(): void
    {
        $member = User::factory()->create();
        $article = $this->article();

        $this->actingAs($member)->postJson(
            "/api/admin/articles/{$article->public_id}/cover",
            ['cover' => UploadedFile::fake()->image('x.jpg', 800, 450)]
        )->assertForbidden();
        $this->actingAs($member)->deleteJson("/api/admin/articles/{$article->public_id}/cover")->assertForbidden();
    }

    public function test_svg_and_disguised_files_are_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $article = $this->article();

        $svg = UploadedFile::fake()->createWithContent('sampul.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->actingAs($admin)->postJson("/api/admin/articles/{$article->public_id}/cover", ['cover' => $svg])
            ->assertUnprocessable()->assertJsonValidationErrors('cover');

        $fake = UploadedFile::fake()->createWithContent('sampul.jpg', 'ini bukan gambar');
        $this->actingAs($admin)->postJson("/api/admin/articles/{$article->public_id}/cover", ['cover' => $fake])
            ->assertUnprocessable()->assertJsonValidationErrors('cover');

        $this->assertNull($article->refresh()->cover_url);
    }

    public function test_replacing_and_deleting_cover_removes_old_file(): void
    {
        $admin = User::factory()->admin()->create();
        $article = $this->article();

        $this->actingAs($admin)->postJson("/api/admin/articles/{$article->public_id}/cover",
            ['cover' => UploadedFile::fake()->image('satu.png', 1000, 563)])->assertOk();
        $first = str_replace('/storage/', '', $article->refresh()->cover_url);
        Storage::disk('public')->assertExists($first);

        $this->actingAs($admin)->postJson("/api/admin/articles/{$article->public_id}/cover",
            ['cover' => UploadedFile::fake()->image('dua.webp', 1000, 563)])->assertOk();
        $second = str_replace('/storage/', '', $article->refresh()->cover_url);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        $this->actingAs($admin)->deleteJson("/api/admin/articles/{$article->public_id}/cover")->assertOk();
        $this->assertNull($article->refresh()->cover_url);
        Storage::disk('public')->assertMissing($second);
        $this->assertDatabaseHas('audit_logs', ['action' => 'article.cover_deleted', 'actor_id' => $admin->id]);
    }

    public function test_google_imgres_and_non_image_cover_urls_are_rejected_with_friendly_message(): void
    {
        $admin = User::factory()->admin()->create();
        $article = $this->article();

        $this->actingAs($admin)->patchJson("/api/admin/articles/{$article->public_id}", [
            'cover_url' => 'https://www.google.com/imgres?q=cara+membuat+sampul',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('cover_url')
            ->assertJsonFragment(['cover_url' => ['Itu alamat halaman pencarian gambar Google, bukan file gambarnya, jadi sampul akan rusak. Klik kanan gambarnya, pilih "Salin alamat gambar", atau pakai opsi Upload gambar.']]);

        $this->actingAs($admin)->patchJson("/api/admin/articles/{$article->public_id}", [
            'cover_url' => 'https://example.com/halaman-artikel.html',
        ])->assertUnprocessable()->assertJsonValidationErrors('cover_url');

        $this->actingAs($admin)->patchJson("/api/admin/articles/{$article->public_id}", [
            'cover_url' => 'https://example.com/sampul.jpg?ukuran=besar',
        ])->assertOk();
        $this->assertSame('https://example.com/sampul.jpg?ukuran=besar', $article->refresh()->cover_url);
    }
}
