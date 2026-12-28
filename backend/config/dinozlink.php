<?php

return [
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),
    'shortlink_base_url' => env('SHORTLINK_BASE_URL', env('APP_URL', 'http://dinozlink.test')),
    'visitor_hash_key' => env('VISITOR_HASH_KEY', env('APP_KEY')),
    'ad_adapter' => env('DINOZLINK_AD_ADAPTER', 'null'),
    // Trusted operator-provided HTML for a manual/direct advertiser slot.
    // Never populate this with AdSense code for the interstitial page.
    'manual_ad_slot_html' => env('DINOZLINK_MANUAL_AD_SLOT_HTML'),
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
        // Sample only. This is not a promised/final publisher rate.
        'publisher_cpm_idr' => '10000',
        'minimum_withdrawal_idr' => '20000',
        'withdrawal_fee_idr' => '0',
        'countdown_seconds' => '5',
        'duplicate_window_hours' => '24',
        'ad_slot_mode' => 'null',
        'ad_slot_label' => 'Ruang iklan pengujian',
        'article_stages_count' => '3',
        'article_min_seconds' => '5',
        'final_countdown_seconds' => '5',
        'scroll_required' => '1',
        'landing_ads_enabled' => '1',
        'final_ads_enabled' => '1',
    ],
];
