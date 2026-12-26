export interface User {
  id: string
  name: string
  email: string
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
  cpm_snapshot: string
  status: 'estimated' | 'confirmed' | 'rejected' | 'reversed'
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
    publisher_cpm_idr: string
    cpm_is_sample: boolean
  }
  wallet: Wallet
  series: Array<{
    date: string
    valid_clicks: number
    invalid_clicks: number
    billable_events: number
  }>
  recent_links: Shortlink[]
}

export interface WalletData {
  wallet: Wallet
  minimum_withdrawal_idr: string
  withdrawal_fee_idr: string
  publisher_cpm_idr: string
  cpm_is_sample: boolean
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

export interface SecurityConfig {
  require_email_verification: boolean
  require_admin_two_factor: boolean
  turnstile_enabled: boolean
  turnstile_site_key: string | null
}
