<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\AuditLog;
use App\Services\ArticleCoverService;
use App\Services\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminArticleController extends Controller
{
    public function index(): JsonResponse
    {
        $articles = Article::query()->orderBy('stage')->get();

        return response()->json([
            'success' => true,
            'data' => $articles->map(fn (Article $article) => Presenter::article($article))->values(),
        ]);
    }

    public function update(Request $request, string $publicId): JsonResponse
    {
        $article = Article::query()->where('public_id', $publicId)->firstOrFail();

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'slug' => [
                'sometimes', 'string', 'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('articles', 'slug')->ignore($article->id),
                Rule::notIn((array) config('dinozlink.reserved_slugs', [])),
            ],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'body' => ['sometimes', 'string', 'max:60000'],
            'cover_url' => ['nullable', 'string', 'max:2048'],
            'author_name' => ['nullable', 'string', 'max:120'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('cover_url', $data)) {
            ArticleCoverService::validateCoverUrl($data['cover_url']);
            // Sampul upload lama yang diganti URL lain/kosong ikut dihapus.
            if ($data['cover_url'] !== $article->cover_url) {
                app(ArticleCoverService::class)->deleteUploaded($article->cover_url);
            }
        }

        $old = $this->auditMeta($article);
        $article->fill($data);
        if (array_key_exists('is_published', $data)) {
            $article->published_at = $data['is_published']
                ? ($article->published_at ?? now())
                : $article->published_at;
        }
        $article->save();
        $this->audit($request, 'article.updated', $article, $old, $this->auditMeta($article));

        return response()->json([
            'success' => true,
            'data' => Presenter::article($article),
            'message' => 'Artikel diperbarui.',
        ]);
    }

    /** Upload gambar sampul artikel (admin saja, ter-audit). */
    public function uploadCover(Request $request, string $publicId): JsonResponse
    {
        $article = Article::query()->where('public_id', $publicId)->firstOrFail();
        $request->validate([
            'cover' => ['required', 'file', 'max:'.ArticleCoverService::MAX_KILOBYTES],
        ], [
            'cover.required' => 'Pilih file gambar sampul dulu.',
            'cover.max' => 'Ukuran gambar sampul maksimal 5 MB.',
        ]);

        $service = app(ArticleCoverService::class);
        $old = $this->auditMeta($article);
        $newCoverUrl = $service->store($request->file('cover'));
        $service->deleteUploaded($article->cover_url);
        $article->cover_url = $newCoverUrl;
        $article->save();
        $this->audit($request, 'article.cover_uploaded', $article, $old, $this->auditMeta($article));

        return response()->json([
            'success' => true,
            'data' => Presenter::article($article),
            'message' => 'Gambar sampul terupload.',
        ]);
    }

    /** Hapus sampul artikel, termasuk file upload-nya (admin saja). */
    public function deleteCover(Request $request, string $publicId): JsonResponse
    {
        $article = Article::query()->where('public_id', $publicId)->firstOrFail();
        $old = $this->auditMeta($article);
        app(ArticleCoverService::class)->deleteUploaded($article->cover_url);
        $article->cover_url = null;
        $article->save();
        $this->audit($request, 'article.cover_deleted', $article, $old, $this->auditMeta($article));

        return response()->json([
            'success' => true,
            'data' => Presenter::article($article),
            'message' => 'Gambar sampul dihapus.',
        ]);
    }

    /** Metadata audit tanpa body penuh. */
    private function auditMeta(Article $article): array
    {
        return [
            'stage' => (int) $article->stage,
            'slug' => $article->slug,
            'title' => $article->title,
            'is_published' => (bool) $article->is_published,
            'body_hash' => hash('sha256', (string) $article->body),
            'body_length' => strlen((string) $article->body),
            'cover_url' => $article->cover_url,
        ];
    }

    private function audit(Request $request, string $action, mixed $target, ?array $old, ?array $new): void
    {
        AuditLog::query()->create([
            'actor_id' => $request->user()?->id,
            'action' => $action,
            'target_type' => $target ? $target::class : null,
            'target_id' => $target?->id,
            'old_values' => $old,
            'new_values' => $new,
            'ip_hash' => hash_hmac('sha256', (string) $request->ip(), (string) config('dinozlink.visitor_hash_key')),
        ]);
    }
}
