<?php

return [
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),
    'shortlink_base_url' => env('SHORTLINK_BASE_URL', env('APP_URL', 'http://dinozlink.test')),
    'visitor_hash_key' => env('VISITOR_HASH_KEY', env('APP_KEY')),
    'ad_adapter' => env('DINOZLINK_AD_ADAPTER', 'null'),
    // Trusted operator-provided HTML for a manual/direct advertiser slot.
    // Never populate this with AdSense code for the interstitial page.
    'manual_ad_slot_html' => env('DINOZLINK_MANUAL_AD_SLOT_HTML'),
    'google' => [
        // OAuth Client ID (Web) untuk login Google. Bukan API key dan
        // bukan client secret; lihat docs/GOOGLE_LOGIN.md.
        'client_id' => env('GOOGLE_CLIENT_ID'),
    ],
    'anticheat' => [
        // Batas kecepatan klik terhitung (kandidat) per identitas
        // pengunjung. Di atas batas ini klik ditandai tidak valid
        // walau linknya berbeda-beda (pola click farming).
        'max_candidates_per_hour' => (int) env('DINOZLINK_MAX_CANDIDATES_PER_HOUR', 60),
        'max_candidates_per_publisher_per_day' => (int) env('DINOZLINK_MAX_CANDIDATES_PER_PUBLISHER_PER_DAY', 30),
    ],
    'security' => [
        // Enforcement is deliberately opt-in. Keep false locally until SMTP
        // works and existing accounts have had a chance to verify.
        'require_email_verification' => filter_var(env('DINOZLINK_REQUIRE_EMAIL_VERIFICATION', false), FILTER_VALIDATE_BOOLEAN),
        'email_verification_expire_minutes' => (int) env('DINOZLINK_EMAIL_VERIFICATION_EXPIRE_MINUTES', 60),
        // Enable only after the production admin has enrolled in 2FA.
        'require_admin_two_factor' => filter_var(env('DINOZLINK_REQUIRE_ADMIN_2FA', false), FILTER_VALIDATE_BOOLEAN),
        'two_factor_challenge_expire_minutes' => (int) env('DINOZLINK_2FA_CHALLENGE_EXPIRE_MINUTES', 5),
    ],
    'blocked_domains' => array_values(array_filter(array_map(
        static fn (string $domain): string => strtolower(trim($domain)),
        explode(',', (string) env('DINOZLINK_BLOCKED_DOMAINS', ''))
    ))),
    'reserved_slugs' => [
        'admin', 'api', 'app', 'auth', 'login', 'register', 'logout', 'dashboard',
        'terms', 'privacy', 'cookie', 'abuse', 'report', 'report-abuse', 'contact',
        'about', 'faq', 'assets', 'storage', 'health', 'up', 'sanctum', 'legal',
        'links', 'wallet', 'withdrawals', 'settings', 'robots.txt', 'sitemap.xml',
        'favicon.ico', 'favicon.svg', 'artikel', 'langkah', 'final', 'preview-iklan',
    ],
    'defaults' => [
        // Tarif member: Rp35 per klik valid hasil rekonsiliasi.
        // Kredit tetap dibatasi pendapatan provider dan ambang rekonsiliasi.
        'publisher_cpm_idr' => '35000',
        'minimum_withdrawal_idr' => '50000',
        'withdrawal_fee_idr' => '0',
        'countdown_seconds' => '5',
        'duplicate_window_hours' => '24',
        'ad_slot_mode' => 'null',
        'ad_slot_label' => 'Konten tambahan',
        'article_stages_count' => '3',
        'article_min_seconds' => '5',
        // Timer per tahap artikel (detik), ditegakkan server di setiap tahap.
        'article_1_seconds' => '25',
        'article_2_seconds' => '15',
        'article_3_seconds' => '15',
        'final_countdown_seconds' => '5',
        // Rekonsiliasi pendapatan iklan agregat (lihat
        // docs/REVENUE_RECONCILIATION.md). Rata-rata pool > Rp35/klik
        // kandidat menyetujui semua klik. Rata-rata <= Rp35 memakai
        // kuota floor(total pool / Rp70), minimal 1 klik bila pool
        // positif, dibagi proporsional per member.
        'reconciliation_valid_threshold_idr' => '35',
        'reconciliation_partial_divisor_idr' => '70',
        'publisher_revenue_share_percent' => '70',
        'reconciliation_include_landing' => '0',
        'scroll_required' => '1',
        'landing_ads_enabled' => '1',
        'final_ads_enabled' => '1',
        // Teks halaman Bantuan member, diubah admin dari Panel Admin → Bantuan.
        'help_title' => 'Butuh bantuan?',
        'help_intro' => 'Hubungi admin DinozLink melalui kanal di bawah ini. Sertakan email akun dan penjelasan masalah Anda agar cepat dibantu.',
        'help_service_hours' => '',
    ],
];
