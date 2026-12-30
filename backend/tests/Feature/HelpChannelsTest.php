<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\HelpChannel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpChannelsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.url' => 'http://dinozlink.test',
            'dinozlink.frontend_url' => 'http://localhost:5173',
            'dinozlink.shortlink_base_url' => 'http://go.dinozlink.test',
            'dinozlink.visitor_hash_key' => 'testing-visitor-hash-key',
        ]);
    }

    public function test_admin_can_crud_help_channels_and_member_sees_active_only(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        // WhatsApp admin: 08... dinormalisasi ke 62... + pesan awal.
        $wa = $this->postJson('/api/admin/help-channels', [
            'type' => 'whatsapp_admin',
            'label' => 'WhatsApp Admin',
            'value' => '0812-3456-7890',
            'description' => 'Chat langsung dengan admin.',
            'button_text' => 'Chat WhatsApp',
            'prefilled_message' => 'Halo admin, saya butuh bantuan.',
            'is_active' => true,
            'sort_order' => 1,
        ])->assertCreated()
            ->assertJsonPath('data.value', '6281234567890')
            ->assertJsonPath('data.display_value', '+6281234567890')
            ->json('data');
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $wa['action_url']);

        $group = $this->postJson('/api/admin/help-channels', [
            'type' => 'whatsapp_group',
            'label' => 'Grup WhatsApp Publisher',
            'url' => 'https://chat.whatsapp.com/AbCdEfGhIjKlMnOp',
            'is_active' => true,
            'sort_order' => 2,
        ])->assertCreated()->json('data');

        $this->postJson('/api/admin/help-channels', [
            'type' => 'whatsapp_channel',
            'label' => 'Channel WhatsApp DinozLink',
            'url' => 'https://whatsapp.com/channel/0029VaExample',
            'is_active' => false,
            'sort_order' => 3,
        ])->assertCreated();

        $this->postJson('/api/admin/help-channels', [
            'type' => 'email',
            'label' => 'Email Bantuan',
            'value' => 'Bantuan@DinozLink.example',
            'is_active' => true,
            'sort_order' => 4,
        ])->assertCreated()
            ->assertJsonPath('data.value', 'bantuan@dinozlink.example')
            ->assertJsonPath('data.action_url', 'mailto:bantuan@dinozlink.example?subject=Bantuan%20DinozLink');

        $telegram = $this->postJson('/api/admin/help-channels', [
            'type' => 'telegram',
            'label' => 'Telegram Admin',
            'value' => '@dinozlink_admin',
            'is_active' => true,
            'sort_order' => 5,
        ])->assertCreated()
            ->assertJsonPath('data.action_url', 'https://t.me/dinozlink_admin')
            ->json('data');

        // Admin menambah kolom/baris sebanyak yang dibutuhkan.
        $this->postJson('/api/admin/help-channels', [
            'type' => 'custom_link',
            'label' => 'Pusat Panduan',
            'url' => 'https://example.com/panduan',
            'is_active' => true,
            'sort_order' => 6,
        ])->assertCreated();
        $this->assertSame(6, HelpChannel::query()->count());

        // Teks halaman bantuan diubah admin.
        $this->patchJson('/api/admin/help/content', [
            'help_title' => 'Halo, ada yang bisa kami bantu?',
            'help_intro' => 'Pilih kanal tercepat di bawah ini.',
            'help_service_hours' => 'Senin–Sabtu 09.00–17.00 WIB',
        ])->assertOk()->assertJsonPath('data.help_service_hours', 'Senin–Sabtu 09.00–17.00 WIB');

        // Member hanya melihat kanal aktif + teks bantuan.
        $member = User::factory()->create();
        $this->actingAs($member);
        $help = $this->getJson('/api/help')->assertOk()
            ->assertJsonPath('data.content.help_title', 'Halo, ada yang bisa kami bantu?')
            ->json('data');
        $labels = array_column($help['channels'], 'label');
        $this->assertContains('WhatsApp Admin', $labels);
        $this->assertContains('Grup WhatsApp Publisher', $labels);
        $this->assertNotContains('Channel WhatsApp DinozLink', $labels);
        // Field mentah formulir admin tidak bocor ke member.
        $this->assertArrayNotHasKey('prefilled_message', $help['channels'][0]);

        // Update sebagian: nonaktifkan grup, member tidak lagi melihatnya.
        $this->actingAs($admin);
        $this->patchJson('/api/admin/help-channels/'.$group['id'], ['is_active' => false])->assertOk();
        $this->actingAs($member);
        $labels = array_column($this->getJson('/api/help')->json('data.channels'), 'label');
        $this->assertNotContains('Grup WhatsApp Publisher', $labels);

        // Urutkan ulang: telegram jadi pertama.
        $this->actingAs($admin);
        $ids = HelpChannel::query()->ordered()->pluck('public_id')->all();
        $reordered = array_merge([$telegram['id']], array_values(array_diff($ids, [$telegram['id']])));
        $this->postJson('/api/admin/help-channels/reorder', ['ids' => $reordered])->assertOk();
        $this->assertSame($telegram['id'], HelpChannel::query()->ordered()->first()->public_id);

        // Hapus + semua perubahan ter-audit.
        $this->deleteJson('/api/admin/help-channels/'.$telegram['id'])->assertOk();
        $this->assertSame(5, HelpChannel::query()->count());
        foreach (['help_channel.created', 'help_channel.updated', 'help_channel.deleted', 'help_channel.reordered', 'help_content.updated'] as $action) {
            $this->assertTrue(AuditLog::query()->where('action', $action)->exists(), $action);
        }
    }

    public function test_help_channel_validation_rejects_dangerous_or_wrong_values(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $cases = [
            // Nomor WhatsApp tidak valid.
            [['type' => 'whatsapp_admin', 'label' => 'WA', 'value' => '12345'], 'value'],
            [['type' => 'whatsapp_admin', 'label' => 'WA', 'value' => '0215551234'], 'value'],
            // Grup/channel harus host WhatsApp resmi via https.
            [['type' => 'whatsapp_group', 'label' => 'Grup', 'url' => 'https://example.com/grup'], 'url'],
            [['type' => 'whatsapp_group', 'label' => 'Grup', 'url' => 'http://chat.whatsapp.com/abc'], 'url'],
            [['type' => 'whatsapp_channel', 'label' => 'Channel', 'url' => 'https://whatsapp.com/bukan-channel'], 'url'],
            // Email tidak valid.
            [['type' => 'email', 'label' => 'Email', 'value' => 'bukan-email'], 'value'],
            // Telegram username/URL tidak valid.
            [['type' => 'telegram', 'label' => 'TG', 'value' => '@ab'], 'value'],
            [['type' => 'telegram', 'label' => 'TG', 'url' => 'https://example.com/dinozlink'], 'url'],
            // Skema berbahaya selalu ditolak.
            [['type' => 'custom_link', 'label' => 'Link', 'url' => 'javascript:alert(1)'], 'url'],
            [['type' => 'custom_link', 'label' => 'Link', 'url' => 'data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg=='], 'url'],
            [['type' => 'custom_link', 'label' => 'Link', 'url' => 'https://user:pass@example.com/'], 'url'],
            [['type' => 'custom_link', 'label' => 'Link', 'url' => 'http://127.0.0.1/admin'], 'url'],
            // Jenis tidak dikenal.
            [['type' => 'sms', 'label' => 'SMS', 'value' => '081234567890'], 'type'],
        ];

        foreach ($cases as [$payload, $field]) {
            $this->postJson('/api/admin/help-channels', $payload)
                ->assertUnprocessable()
                ->assertJsonValidationErrors($field);
        }
        $this->assertSame(0, HelpChannel::query()->count());

        // Telegram via URL t.me dinormalisasi ke username.
        $this->postJson('/api/admin/help-channels', [
            'type' => 'telegram',
            'label' => 'Telegram',
            'url' => 'https://t.me/dinozlink_official',
            'is_active' => true,
        ])->assertCreated()
            ->assertJsonPath('data.value', 'dinozlink_official')
            ->assertJsonPath('data.action_url', 'https://t.me/dinozlink_official');
    }

    public function test_help_role_permissions_and_empty_state(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member);

        // Belum ada kanal: keadaan kosong, teks bawaan tetap tampil.
        $this->getJson('/api/help')->assertOk()
            ->assertJsonPath('data.channels', [])
            ->assertJsonPath('data.content.help_title', 'Butuh bantuan?');

        // Member ditolak endpoint admin bantuan.
        $this->getJson('/api/admin/help-channels')->assertForbidden();
        $this->postJson('/api/admin/help-channels', [])->assertForbidden();
        $this->patchJson('/api/admin/help/content', [])->assertForbidden();

        // Admin ditolak endpoint bantuan member seperti fitur publisher lain.
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $this->getJson('/api/help')->assertForbidden()
            ->assertJsonPath('message', 'Akun admin hanya untuk kontrol platform dan tidak dapat memakai fitur member.');
        $this->getJson('/api/admin/help-channels')->assertOk()
            ->assertJsonPath('data.channels', []);
    }
}
