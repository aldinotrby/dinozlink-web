<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\AuditLog;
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
            'cover_url' => ['nullable', 'url', 'max:2048'],
            'author_name' => ['nullable', 'string', 'max:120'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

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
