<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdSlot;
use App\Models\AuditLog;
use App\Services\AdPresetService;
use App\Services\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminAdSlotController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = AdSlot::query()->orderBy('placement')->orderBy('sort_order')->orderBy('id');
        if ($placement = $request->query('placement')) {
            $query->where('placement', $placement);
        }
        $slots = $query->get();

        return response()->json([
            'success' => true,
            'data' => $slots->map(fn (AdSlot $slot) => Presenter::adSlot($slot))->values(),
            'meta' => [
                'placements' => AdSlot::PLACEMENTS,
                'max_active_per_placement' => AdSlot::MAX_ACTIVE_PER_PLACEMENT,
                'preset' => AdPresetService::status(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateSlot($request, partial: false);

        $this->assertActivatable((bool) ($data['is_active'] ?? false), (string) $data['code']);

        $slot = DB::transaction(function () use ($request, $data): AdSlot {
            $this->assertActiveLimit($data['placement'], (bool) ($data['is_active'] ?? false));
            $slot = AdSlot::query()->create([
                ...$data,
                'is_active' => (bool) ($data['is_active'] ?? false),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);
            $this->audit($request, 'ad_slot.created', $slot, null, $this->auditMeta($slot));

            return $slot;
        });

        return response()->json([
            'success' => true,
            'data' => Presenter::adSlot($slot),
            'message' => 'Slot iklan dibuat.',
        ], 201);
    }

    public function update(Request $request, string $publicId): JsonResponse
    {
        $data = $this->validateSlot($request, partial: true);
        $slot = AdSlot::query()->where('public_id', $publicId)->firstOrFail();

        $slot = DB::transaction(function () use ($request, $slot, $data): AdSlot {
            $locked = AdSlot::query()->whereKey($slot->id)->lockForUpdate()->firstOrFail();
            $placement = $data['placement'] ?? $locked->placement;
            $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : (bool) $locked->is_active;
            $this->assertActivatable($isActive, (string) ($data['code'] ?? $locked->code));
            $this->assertActiveLimit($placement, $isActive, excludeId: $locked->id);

            $old = $this->auditMeta($locked);
            $locked->fill($data);
            $locked->forceFill(['updated_by' => $request->user()->id])->save();
            $this->audit($request, 'ad_slot.updated', $locked, $old, $this->auditMeta($locked));

            return $locked;
        });

        return response()->json([
            'success' => true,
            'data' => Presenter::adSlot($slot),
            'message' => 'Slot iklan diperbarui.',
        ]);
    }

    /**
     * Buat preset 3 penyedia per artikel (tanpa popunder): 11 slot
     * nonaktif ber-placeholder siap tempel script. Idempotent dan
     * tidak menimpa slot/script yang sudah ada.
     */
    public function preset(Request $request, AdPresetService $presets): JsonResponse
    {
        $result = DB::transaction(function () use ($request, $presets): array {
            $result = $presets->createMissing($request->user()->id);
            $this->audit($request, 'ad_slot.preset_created', null, null, [
                'created' => array_map(fn (AdSlot $slot): string => $slot->name, $result['created']),
                'created_count' => count($result['created']),
                'skipped_count' => count($result['skipped']),
            ]);

            return $result;
        });

        $created = count($result['created']);
        $skipped = count($result['skipped']);

        return response()->json([
            'success' => true,
            'data' => [
                'created' => array_map(fn (AdSlot $slot): array => Presenter::adSlot($slot), $result['created']),
                'created_count' => $created,
                'skipped_count' => $skipped,
                'skipped' => array_map(fn (array $item): string => $item['name'], $result['skipped']),
                'preset' => AdPresetService::status(),
            ],
            'message' => $created > 0
                ? "Preset dibuat: {$created} slot baru nonaktif siap tempel script, {$skipped} dilewati karena sudah ada."
                : "Preset sudah lengkap: 0 slot baru, {$skipped} slot sudah ada dan tidak diubah.",
        ]);
    }

    /** Slot aktif wajib berisi script asli, bukan placeholder preset. */
    private function assertActivatable(bool $willBeActive, string $code): void
    {
        if ($willBeActive && AdSlot::isPlaceholderCode($code)) {
            throw ValidationException::withMessages([
                'code' => 'Slot belum bisa diaktifkan: tempel script asli penyedia iklan terlebih dahulu, ganti placeholder preset.',
            ]);
        }
    }

    public function destroy(Request $request, string $publicId): JsonResponse
    {
        $slot = AdSlot::query()->where('public_id', $publicId)->firstOrFail();
        $meta = $this->auditMeta($slot);
        $slot->delete();
        $this->audit($request, 'ad_slot.deleted', $slot, $meta, null);

        return response()->json(['success' => true, 'data' => null, 'message' => 'Slot iklan dihapus.']);
    }

    /**
     * Maksimum 3 slot AKTIF per placement. Baris placement dikunci
     * (lockForUpdate) di dalam transaksi agar dua request bersamaan
     * tidak sama-sama lolos.
     */
    private function assertActiveLimit(string $placement, bool $willBeActive, ?int $excludeId = null): void
    {
        if (! $willBeActive) {
            return;
        }
        $activeCount = AdSlot::query()
            ->where('placement', $placement)
            ->where('is_active', true)
            ->when($excludeId, fn ($q) => $q->whereKeyNot($excludeId))
            ->lockForUpdate()
            ->count();
        if ($activeCount >= AdSlot::MAX_ACTIVE_PER_PLACEMENT) {
            throw ValidationException::withMessages([
                'is_active' => 'Placement '.$placement.' sudah memiliki '.AdSlot::MAX_ACTIVE_PER_PLACEMENT
                    .' slot aktif (maksimum). Nonaktifkan slot lain terlebih dahulu.',
            ]);
        }
    }

    private function validateSlot(Request $request, bool $partial): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'placement' => [$required, Rule::in(AdSlot::PLACEMENTS)],
            'name' => [$required, 'string', 'max:120'],
            'platform' => [$required, 'string', 'max:80'],
            'ad_type' => [$required, Rule::in(AdSlot::AD_TYPES)],
            'position' => [$required, Rule::in(AdSlot::POSITIONS)],
            'render_mode' => [$required, Rule::in(AdSlot::RENDER_MODES)],
            'code' => [$required, 'string', 'max:60000'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:999'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    /** Metadata audit tanpa code penuh: cukup hash + panjang code. */
    private function auditMeta(AdSlot $slot): array
    {
        return [
            'placement' => $slot->placement,
            'name' => $slot->name,
            'platform' => $slot->platform,
            'ad_type' => $slot->ad_type,
            'position' => $slot->position,
            'render_mode' => $slot->render_mode,
            'is_active' => (bool) $slot->is_active,
            'sort_order' => (int) $slot->sort_order,
            'code_hash' => hash('sha256', (string) $slot->code),
            'code_length' => strlen((string) $slot->code),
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
