<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shortlink;
use App\Services\Presenter;
use App\Services\UrlSafetyValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ShortlinkController extends Controller
{
    public function __construct(private readonly UrlSafetyValidator $validator) {}

    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->shortlinks()->latest();
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->where('code', 'like', '%'.$search.'%')
                    ->orWhere('title', 'like', '%'.$search.'%')
                    ->orWhere('destination_url', 'like', '%'.$search.'%');
            });
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $links = $query->paginate(min(50, max(1, (int) $request->query('per_page', 15))));

        return response()->json([
            'success' => true,
            'data' => collect($links->items())->map(fn (Shortlink $link) => Presenter::shortlink($link))->values(),
            'meta' => [
                'current_page' => $links->currentPage(),
                'last_page' => $links->lastPage(),
                'per_page' => $links->perPage(),
                'total' => $links->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, true);
        $data['destination_url'] = $this->validator->validate($data['destination_url']);
        $code = $data['alias'] ?? $this->generateCode();
        $this->ensureCodeAvailable($code);

        $link = $request->user()->shortlinks()->create([
            'code' => $code,
            'destination_url' => $data['destination_url'],
            'title' => $data['title'] ?? null,
            'notes' => $data['notes'] ?? null,
            'status' => $data['status'] ?? 'active',
            'expires_at' => $data['expires_at'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'data' => Presenter::shortlink($link),
            'message' => 'Shortlink berhasil dibuat.',
        ], 201);
    }

    public function show(Request $request, string $publicId): JsonResponse
    {
        $link = $this->owned($request, $publicId);

        return response()->json(['success' => true, 'data' => Presenter::shortlink($link)]);
    }

    public function update(Request $request, string $publicId): JsonResponse
    {
        $link = $this->owned($request, $publicId);
        $data = $this->validated($request, false, $link);

        if (array_key_exists('destination_url', $data)) {
            $data['destination_url'] = $this->validator->validate($data['destination_url']);
        }
        if (array_key_exists('alias', $data) && $data['alias'] !== null && $data['alias'] !== $link->code) {
            $this->ensureCodeAvailable($data['alias'], $link->id);
            $link->code = $data['alias'];
        }
        foreach (['destination_url', 'title', 'notes', 'status', 'expires_at'] as $field) {
            if (array_key_exists($field, $data)) {
                $link->{$field} = $data[$field];
            }
        }
        $link->save();

        return response()->json([
            'success' => true,
            'data' => Presenter::shortlink($link->fresh()),
            'message' => 'Shortlink diperbarui.',
        ]);
    }

    public function destroy(Request $request, string $publicId): JsonResponse
    {
        $link = $this->owned($request, $publicId);
        $link->delete();

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Shortlink dihapus.',
        ]);
    }

    private function owned(Request $request, string $publicId): Shortlink
    {
        return $request->user()->shortlinks()->where('public_id', $publicId)->firstOrFail();
    }

    private function validated(Request $request, bool $creating, ?Shortlink $link = null): array
    {
        $required = $creating ? 'required' : 'sometimes';

        return $request->validate([
            'destination_url' => [$required, 'string', 'max:2048'],
            'alias' => ['nullable', 'string', 'min:3', 'max:64', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]*$/'],
            'title' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'status' => ['sometimes', Rule::in(['active', 'disabled'])],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);
    }

    private function ensureCodeAvailable(string $code, ?int $ignoreId = null): void
    {
        if ($this->validator->isReservedSlug($code)) {
            throw ValidationException::withMessages([
                'alias' => 'Alias tersebut dicadangkan untuk sistem.',
            ]);
        }

        $exists = Shortlink::withTrashed()
            ->where('code', $code)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();
        if ($exists) {
            throw ValidationException::withMessages([
                'alias' => 'Alias sudah digunakan.',
            ]);
        }
    }

    private function generateCode(): string
    {
        $alphabet = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        do {
            $code = '';
            for ($i = 0; $i < 7; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while ($this->validator->isReservedSlug($code) || Shortlink::withTrashed()->where('code', $code)->exists());

        return $code;
    }
}
