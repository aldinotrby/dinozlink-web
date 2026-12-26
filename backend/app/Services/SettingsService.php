<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;

class SettingsService
{
    public function all(): array
    {
        $defaults = config('dinozlink.defaults', []);
        if (! Schema::hasTable('settings')) {
            return $defaults;
        }

        return array_merge($defaults, Setting::query()->pluck('value', 'key')->all());
    }

    public function get(string $key, ?string $default = null): ?string
    {
        $values = $this->all();

        return array_key_exists($key, $values) ? (string) $values[$key] : $default;
    }

    public function decimal(string $key, string $default = '0'): string
    {
        $value = $this->get($key, $default);

        return is_numeric($value) ? number_format((float) $value, 6, '.', '') : $default;
    }

    public function integer(string $key, int $default = 0): int
    {
        $value = $this->get($key);

        return is_numeric($value) ? (int) $value : $default;
    }

    public function setMany(array $values, ?int $updatedBy = null): array
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => (string) $value, 'updated_by' => $updatedBy]
            );
        }

        return $this->all();
    }
}
