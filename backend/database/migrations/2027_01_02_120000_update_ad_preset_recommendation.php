<?php

use App\Models\AdSlot;
use App\Services\AdPresetService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ad_slots')) {
            return;
        }

        $definitions = AdPresetService::definitions();
        $definitionKeys = collect($definitions)
            ->map(fn (array $definition): string => $this->key($definition))
            ->all();

        // Hanya database yang sudah pernah membuat preset lama yang
        // dimigrasi susunannya. Instalasi baru tetap mulai tanpa slot
        // sampai admin menekan tombol preset.
        $oldPresetPlaceholders = DB::table('ad_slots')
            ->where('name', 'like', 'Preset ·%')
            ->where(function ($query): void {
                $query->whereNull('code')
                    ->orWhere('code', '')
                    ->orWhere('code', 'like', '%PRESET DINOZLINK%');
            })
            ->get();

        if ($oldPresetPlaceholders->isEmpty()) {
            return;
        }

        $createdBy = $oldPresetPlaceholders->first()?->created_by;
        $now = now();

        DB::transaction(function () use ($definitions, $definitionKeys, $oldPresetPlaceholders, $createdBy, $now): void {
            foreach ($oldPresetPlaceholders as $slot) {
                if (! in_array($this->key((array) $slot), $definitionKeys, true)) {
                    DB::table('ad_slots')->where('id', $slot->id)->delete();
                }
            }

            foreach ($definitions as $definition) {
                $existing = DB::table('ad_slots')
                    ->where('placement', $definition['placement'])
                    ->where('platform', $definition['platform'])
                    ->where('ad_type', $definition['ad_type'])
                    ->first();

                if ($existing !== null) {
                    // Slot berisi script asli admin tidak dihapus,
                    // tidak dinonaktifkan, dan tidak ditimpa.
                    if (AdSlot::isPlaceholderCode((string) $existing->code)
                        && str_starts_with((string) $existing->name, 'Preset ·')) {
                        DB::table('ad_slots')->where('id', $existing->id)->update([
                            'name' => $definition['name'],
                            'position' => $definition['position'],
                            'sort_order' => $definition['sort_order'],
                            'notes' => $definition['notes'],
                            'is_active' => false,
                            'updated_at' => $now,
                        ]);
                    }
                    continue;
                }

                DB::table('ad_slots')->insert([
                    'public_id' => (string) Str::uuid(),
                    'placement' => $definition['placement'],
                    'name' => $definition['name'],
                    'platform' => $definition['platform'],
                    'ad_type' => $definition['ad_type'],
                    'position' => $definition['position'],
                    'render_mode' => 'page_script',
                    'code' => AdSlot::PLACEHOLDER_CODE,
                    'is_active' => false,
                    'sort_order' => $definition['sort_order'],
                    'notes' => $definition['notes'],
                    'created_by' => $createdBy,
                    'updated_by' => $createdBy,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
    }

    public function down(): void
    {
        // Susunan preset rekomendasi dipertahankan; slot placeholder
        // lama tidak dibuat ulang.
    }

    private function key(array $slot): string
    {
        return implode('|', [
            $slot['placement'] ?? '',
            $slot['platform'] ?? '',
            $slot['ad_type'] ?? '',
        ]);
    }
};
