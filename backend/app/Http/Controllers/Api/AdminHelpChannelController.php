<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\HelpChannel;
use App\Services\HelpChannelService;
use App\Services\Presenter;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminHelpChannelController extends Controller
{
    public function __construct(private readonly HelpChannelService $helpChannels) {}

    public function index(SettingsService $settings): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'content' => $this->content($settings),
                'channels' => HelpChannel::query()->ordered()->get()
                    ->map(fn (HelpChannel $channel) => Presenter::helpChannel($channel, admin: true))
                    ->values(),
            ],
            'meta' => ['types' => HelpChannel::TYPES],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->helpChannels->validateAndNormalize($request->all());

        $channel = DB::transaction(function () use ($request, $data): HelpChannel {
            $channel = HelpChannel::query()->create([
                ...$data,
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);
            $this->audit($request, 'help_channel.created', $channel, null, $this->auditMeta($channel));

            return $channel;
        });

        return response()->json([
            'success' => true,
            'data' => Presenter::helpChannel($channel, admin: true),
            'message' => 'Kanal bantuan ditambahkan.',
        ], 201);
    }

    public function update(Request $request, string $publicId): JsonResponse
    {
        $channel = HelpChannel::query()->where('public_id', $publicId)->firstOrFail();
        // Payload sebagian digabung dengan data lama, lalu divalidasi utuh
        // agar aturan per jenis kanal selalu ditegakkan.
        $merged = array_merge($channel->only([
            'type', 'label', 'value', 'url', 'description',
            'button_text', 'prefilled_message', 'sort_order', 'is_active',
        ]), $request->only([
            'type', 'label', 'value', 'url', 'description',
            'button_text', 'prefilled_message', 'sort_order', 'is_active',
        ]));
        $data = $this->helpChannels->validateAndNormalize($merged);

        $channel = DB::transaction(function () use ($request, $channel, $data): HelpChannel {
            $locked = HelpChannel::query()->whereKey($channel->id)->lockForUpdate()->firstOrFail();
            $old = $this->auditMeta($locked);
            $locked->fill($data);
            $locked->forceFill(['updated_by' => $request->user()->id])->save();
            $this->audit($request, 'help_channel.updated', $locked, $old, $this->auditMeta($locked));

            return $locked;
        });

        return response()->json([
            'success' => true,
            'data' => Presenter::helpChannel($channel, admin: true),
            'message' => 'Kanal bantuan diperbarui.',
        ]);
    }

    public function destroy(Request $request, string $publicId): JsonResponse
    {
        $channel = HelpChannel::query()->where('public_id', $publicId)->firstOrFail();
        $meta = $this->auditMeta($channel);
        $channel->delete();
        $this->audit($request, 'help_channel.deleted', $channel, $meta, null);

        return response()->json(['success' => true, 'data' => null, 'message' => 'Kanal bantuan dihapus.']);
    }

    /** Urutkan ulang kanal: ids dikirim sesuai urutan tampil yang diinginkan. */
    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'string'],
        ]);

        DB::transaction(function () use ($request, $data): void {
            foreach (array_values($data['ids']) as $index => $publicId) {
                HelpChannel::query()
                    ->where('public_id', $publicId)
                    ->update(['sort_order' => $index, 'updated_by' => $request->user()->id]);
            }
            $this->audit($request, 'help_channel.reordered', null, null, ['ids' => $data['ids']]);
        });

        return response()->json(['success' => true, 'data' => null, 'message' => 'Urutan kanal bantuan disimpan.']);
    }

    /** Judul, teks pembuka, dan catatan jam layanan halaman Bantuan. */
    public function updateContent(Request $request, SettingsService $settings): JsonResponse
    {
        $data = $request->validate([
            'help_title' => ['sometimes', 'string', 'max:120'],
            'help_intro' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'help_service_hours' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $old = $this->content($settings);
        $settings->setMany(array_map(fn ($value) => (string) ($value ?? ''), $data), $request->user()->id);
        $new = $this->content($settings);
        $this->audit($request, 'help_content.updated', null, $old, $new);

        return response()->json([
            'success' => true,
            'data' => $new,
            'message' => 'Teks halaman Bantuan disimpan.',
        ]);
    }

    private function content(SettingsService $settings): array
    {
        return [
            'help_title' => $settings->get('help_title', 'Butuh bantuan?'),
            'help_intro' => $settings->get('help_intro', ''),
            'help_service_hours' => $settings->get('help_service_hours', ''),
        ];
    }

    private function auditMeta(HelpChannel $channel): array
    {
        return [
            'type' => $channel->type,
            'label' => $channel->label,
            'value' => $channel->value,
            'url' => $channel->url,
            'is_active' => (bool) $channel->is_active,
            'sort_order' => (int) $channel->sort_order,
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
