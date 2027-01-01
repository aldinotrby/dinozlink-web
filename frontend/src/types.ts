export interface User {
  id: string
  name: string
  email: string
  city: string | null
  auth_provider: 'email' | 'google'
  role: 'user' | 'admin'
  status: 'active' | 'suspended'
  suspended_reason: string | null
  timezone: string
  locale: string
  email_verified_at: string | null
  email_verified: boolean
  two_factor_enabled: boolean
  created_at: string | null
}

export interface Shortlink {
  id: string
  code: string
  short_url: string
  destination_url: string
  title: string | null
  notes: string | null
  status: 'active' | 'disabled' | 'flagged'
  is_expired: boolean
  expires_at: string | null
  raw_visits_count: number
  valid_clicks_count: number
  invalid_clicks_count: number
  billable_events_count: number
  created_at: string | null
  updated_at: string | null
  owner?: User
}

export interface Wallet {
  currency: string
  available_balance: string
  pending_balance: string
  reserved_balance: string
}

export interface Earning {
  id: string
  amount: string
  currency: string
  cpm_snapshot?: string
  status:
    | 'awaiting_reconciliation'
    | 'estimated'
    | 'confirmed'
    | 'reconciliation_rejected'
    | 'rejected'
    | 'reversed'
  shortlink: { code: string; title: string | null } | null
  confirmed_at: string | null
  created_at: string | null
}

export interface WalletTransaction {
  id: string
  type: string
  direction: 'credit' | 'debit'
  amount: string
  currency: string
  balance_before: string
  balance_after: string
  pending_before: string
  pending_after: string
  reserved_before: string
  reserved_after: string
  status: string
  description: string | null
  created_at: string | null
}

export interface Withdrawal {
  id: string
  amount: string
  fee: string
  net_amount: string
  currency: string
  method: 'bank' | 'ewallet'
  provider: string
  account_name: string
  account_number_masked: string
  account_number?: string
  status: 'pending' | 'approved' | 'processing' | 'paid' | 'rejected' | 'failed' | 'cancelled'
  admin_notes: string | null
  reviewed_at: string | null
  paid_at: string | null
  created_at: string | null
  user?: User
}

export interface DashboardData {
  summary: {
    total_links: number
    raw_visits: number
    valid_clicks: number
    invalid_clicks: number
    billable_events: number
    today_valid_clicks: number
    today_billable_events: number
    estimated_earnings: string
    confirmed_earnings: string
    lifetime_earnings: string
    publisher_cpm_idr?: string
    cpm_is_sample?: boolean
    /** Klik valid yang menunggu rekonsiliasi pendapatan provider (belum earning). */
    candidate_clicks?: number
    awaiting_reconciliation_amount?: string | number
    awaiting_reconciliation_count?: number
    reconciliation_rejected_clicks?: number
  }
  wallet: Wallet
  series: Array<{
    date: string
    valid_clicks: number
    invalid_clicks: number
    billable_events: number
    candidate_clicks?: number
  }>
  recent_links: Shortlink[]
}

export interface WalletData {
  wallet: Wallet
  minimum_withdrawal_idr: string
  withdrawal_fee_idr: string
  publisher_cpm_idr?: string
  cpm_is_sample?: boolean
  candidate_clicks?: number
  awaiting_reconciliation_amount?: string | number
  awaiting_reconciliation_count?: number
  reconciliation_rejected_clicks?: number
  summary?: {
    candidate_clicks?: number
    awaiting_reconciliation_amount?: string | number
    awaiting_reconciliation_count?: number
    reconciliation_rejected_clicks?: number
  }
  earnings: Earning[]
  transactions: WalletTransaction[]
}

export interface AbuseReport {
  id: string
  reported_code: string | null
  reported_url: string
  category: string
  reporter_email: string | null
  description: string
  status: 'open' | 'reviewing' | 'resolved' | 'rejected'
  admin_notes: string | null
  shortlink: Shortlink | null
  created_at: string | null
}

export type SettingsMap = Record<string, string>

export interface Paginated<T> {
  data: T[]
  meta?: {
    current_page: number
    last_page: number
    per_page?: number
    total: number
  }
}

/* ---------- Admin ---------- */

export interface AdminUser extends User {
  links_count?: number
}

export interface AdminUserDetail {
  user: AdminUser
  wallet: Wallet | null
  stats: {
    raw_visits: number
    valid_clicks: number
    invalid_clicks: number
    billable_events: number
    total_links: number
  }
  links: Shortlink[]
  earnings: Earning[]
  withdrawals: Withdrawal[]
}

export interface AdminEarning extends Earning {
  user?: User | null
  shortlink: { id?: string; code: string; title: string | null } | null
}

export type AdPlacement = 'landing' | 'article_1' | 'article_2' | 'article_3' | 'final'

export type AdType =
  | 'banner'
  | 'native'
  | 'social_bar'
  | 'vignette'
  | 'in_page_push'
  | 'interstitial'
  | 'popunder'
  | 'direct_link'
  | 'iframe'
  | 'script'
  | 'html_sponsor'

export type AdPosition = 'top' | 'middle' | 'bottom' | 'sticky_bottom' | 'sidebar'

export type AdRenderMode = 'page_script' | 'iframe'

export interface AdSlot {
  id: string
  placement: AdPlacement
  name: string
  platform: string
  ad_type: AdType
  position: AdPosition
  render_mode: AdRenderMode
  code: string
  is_active: boolean
  is_placeholder: boolean
  sort_order: number
  notes: string | null
  created_at: string | null
  updated_at: string | null
}

export interface AdPresetItem {
  placement: AdPlacement
  name: string
  platform: string
  ad_type: AdType
  position: AdPosition
  sort_order: number
  notes: string
  status: 'missing' | 'awaiting_script' | 'filled' | 'active'
  slot_id: string | null
}

/* ---------- Bantuan ---------- */

export type HelpChannelType =
  | 'whatsapp_admin'
  | 'whatsapp_group'
  | 'whatsapp_channel'
  | 'email'
  | 'telegram'
  | 'custom_link'

export interface HelpChannel {
  id: string
  type: HelpChannelType
  label: string
  description: string | null
  button_text: string | null
  display_value: string | null
  action_url: string | null
  sort_order: number
  is_active: boolean
  /** Hanya dikirim ke panel admin untuk formulir. */
  value?: string | null
  url?: string | null
  prefilled_message?: string | null
  created_at?: string | null
  updated_at?: string | null
}

export interface HelpContent {
  help_title: string
  help_intro: string
  help_service_hours: string
}

export interface HelpData {
  content: HelpContent
  channels: HelpChannel[]
}

export interface Article {
  id: string
  stage: number
  slug: string
  title: string
  excerpt: string | null
  body: string
  cover_url: string | null
  author_name: string | null
  is_published: boolean
  published_at: string | null
}

export interface AuditLog {
  id: string
  action: string
  actor: { name: string; email: string } | null
  target_type: string | null
  target_id: string | number | null
  created_at: string | null
}

export interface AdPlacementStatus {
  placement: AdPlacement
  active_slots: number
  total_slots: number
}

export interface AdminOverview {
  summary: {
    total_users?: number
    active_users?: number
    suspended_users?: number
    total_members?: number
    active_members?: number
    suspended_members?: number
    total_links: number
    raw_visits: number
    valid_clicks: number
    invalid_clicks: number
    billable_events: number
    estimated_earnings: string
    estimated_earnings_count: number
    confirmed_earnings: string
    candidate_clicks?: number
    awaiting_reconciliation_amount?: string | number
    awaiting_reconciliation_count?: number
    reconciliation_rejected_clicks?: number
    pending_withdrawals: number
    paid_withdrawals_amount: string
    open_abuse_reports: number
    ad_placements?: AdPlacementStatus[]
    articles_published?: number
  }
  settings: SettingsMap
}

export interface SecurityConfig {
  require_email_verification: boolean
  require_admin_two_factor: boolean
  turnstile_enabled: boolean
  turnstile_site_key: string | null
  google_enabled: boolean
  google_client_id: string | null
}

/* ---------- Rekonsiliasi pendapatan provider ---------- */

/** Nilai pengaturan bisa datang sebagai string, number, atau boolean. */
export type ReconciliationSettings = Record<string, string | number | boolean | null | undefined>

export interface ReconciliationPeriod {
  date: string
  candidate_count?: number | null
  total_revenue_idr?: string | number | null
  average_per_click_idr?: string | number | null
  status?: string | null
  credit_per_click_idr?: string | number | null
  total_credited_idr?: string | number | null
  report_count?: number | null
  reconciliation_id?: string | number | null
  id?: string | number | null
}

export interface ProviderRevenueReport {
  id?: string | number
  platform?: string | null
  report_date?: string | null
  date?: string | null
  placement?: string | null
  impressions?: number | string | null
  provider_clicks?: number | string | null
  currency?: string | null
  revenue_amount?: string | number | null
  exchange_rate_idr?: string | number | null
  revenue_idr?: string | number | null
  total_revenue_idr?: string | number | null
  notes?: string | null
  source?: string | null
  created_at?: string | null
}

export interface ReconciliationRecord {
  id: string | number
  date?: string | null
  report_date?: string | null
  period_date?: string | null
  status?: string | null
  decision?: string | null
  candidate_count?: number | null
  total_revenue_idr?: string | number | null
  average_per_click_idr?: string | number | null
  credit_per_click_idr?: string | number | null
  total_credited_idr?: string | number | null
  processed_at?: string | null
  reversed_at?: string | null
  created_at?: string | null
}

export interface ProviderCredential {
  platform: string
  has_api_key?: boolean
  status?: string | null
}

export interface ReconciliationData {
  settings?: ReconciliationSettings
  periods?: ReconciliationPeriod[]
  reports?: ProviderRevenueReport[]
  reconciliations?: ReconciliationRecord[]
  credentials?: ProviderCredential[]
  csv_columns?: string[]
}
