import { useCallback, useEffect, useState } from 'react'
import type { FormEvent } from 'react'
import {
  BadgeDollarSign,
  Ban,
  CheckCircle2,
  Flag,
  Link2,
  MousePointerClick,
  Settings,
  ShieldAlert,
  Users,
  WalletCards,
} from 'lucide-react'
import { api, jsonBody } from './api'
import type { AbuseReport, SettingsMap, Shortlink, User, Withdrawal } from './types'
import {
  Badge,
  Card,
  EmptyState,
  ErrorBox,
  Loading,
  PageHeader,
  StatCard,
  SuccessBox,
  dangerButtonClass,
  formatDate,
  formatIdr,
  formatNumber,
  inputClass,
  labelClass,
  primaryButtonClass,
  secondaryButtonClass,
  statusLabel,
  statusTone,
} from './components'

interface AdminOverview {
  summary: {
    total_users: number
    active_users: number
    suspended_users: number
    total_links: number
    raw_visits: number
    valid_clicks: number
    invalid_clicks: number
    billable_events: number
    estimated_earnings: string
    estimated_earnings_count: number
    confirmed_earnings: string
    pending_withdrawals: number
    paid_withdrawals_amount: string
    open_abuse_reports: number
  }
  settings: SettingsMap
}

type AdminTab = 'overview' | 'users' | 'links' | 'withdrawals' | 'reports' | 'settings'

export function AdminPage() {
  const [tab, setTab] = useState<AdminTab>('overview')
  const [overview, setOverview] = useState<AdminOverview | null>(null)
  const [users, setUsers] = useState<User[]>([])
  const [links, setLinks] = useState<Shortlink[]>([])
  const [withdrawals, setWithdrawals] = useState<Withdrawal[]>([])
  const [reports, setReports] = useState<AbuseReport[]>([])
  const [settings, setSettings] = useState<SettingsMap>({})
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')

  const load = useCallback(async () => {
    setLoading(true)
    setError('')
    try {
      const [overviewRes, usersRes, linksRes, withdrawalsRes, reportsRes, settingsRes] = await Promise.all([
        api<AdminOverview>('/api/admin/overview'),
        api<User[]>('/api/admin/users'),
        api<Shortlink[]>('/api/admin/shortlinks'),
        api<Withdrawal[]>('/api/admin/withdrawals'),
        api<AbuseReport[]>('/api/admin/abuse-reports'),
        api<SettingsMap>('/api/admin/settings'),
      ])
      setOverview(overviewRes.data)
      setUsers(usersRes.data)
      setLinks(linksRes.data)
      setWithdrawals(withdrawalsRes.data)
      setReports(reportsRes.data)
      setSettings(settingsRes.data)
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Data admin gagal dimuat.')
    } finally {
      setLoading(false)
    }
  }, [])

  useEffect(() => {
    void load()
  }, [load])

  async function run(action: () => Promise<unknown>, success: string) {
    setError('')
    setMessage('')
    try {
      await action()
      setMessage(success)
      await load()
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Aksi admin gagal.')
    }
  }

  async function saveSettings(event: FormEvent) {
    event.preventDefault()
    await run(
      () =>
        api('/api/admin/settings', {
          method: 'PATCH',
          body: jsonBody({
            publisher_cpm_idr: Number(settings.publisher_cpm_idr ?? 0),
            minimum_withdrawal_idr: Number(settings.minimum_withdrawal_idr ?? 0),
            withdrawal_fee_idr: Number(settings.withdrawal_fee_idr ?? 0),
            countdown_seconds: Number(settings.countdown_seconds ?? 5),
            duplicate_window_hours: Number(settings.duplicate_window_hours ?? 24),
            ad_slot_mode: settings.ad_slot_mode ?? 'null',
            ad_slot_label: settings.ad_slot_label ?? 'Ruang iklan pengujian',
          }),
        }),
      'Pengaturan platform diperbarui.',
    )
  }

  if (loading && !overview) return <Loading label="Memuat panel admin..." />
  if (error && !overview) return <ErrorBox message={error} />
  if (!overview) return <ErrorBox message="Panel admin tidak tersedia." />

  const tabs: Array<{ id: AdminTab; label: string }> = [
    { id: 'overview', label: 'Overview' },
    { id: 'users', label: 'Pengguna' },
    { id: 'links', label: 'Shortlink' },
    { id: 'withdrawals', label: 'Withdrawal' },
    { id: 'reports', label: 'Report abuse' },
    { id: 'settings', label: 'Pengaturan' },
  ]

  return (
    <>
      <PageHeader
        eyebrow="Admin DinozLink"
        title="Panel operasional"
        description="Kelola publisher, moderasi shortlink, konfirmasi earning, payout manual, laporan abuse, dan konfigurasi CPM contoh."
      />
      {message && <SuccessBox message={message} />}
      {error && <ErrorBox message={error} />}

      <div className="scrollbar-thin mb-5 flex gap-2 overflow-x-auto pb-1">
        {tabs.map((item) => (
          <button
            key={item.id}
            onClick={() => setTab(item.id)}
            className={
              tab === item.id
                ? 'shrink-0 rounded-full bg-slate-950 px-4 py-2.5 text-sm font-extrabold text-white dark:bg-white dark:text-slate-950'
                : 'shrink-0 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 dark:border-white/10 dark:bg-white/5 dark:text-slate-200'
            }
          >
            {item.label}
          </button>
        ))}
      </div>

      {tab === 'overview' && (
        <>
          <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Total pengguna" value={formatNumber(overview.summary.total_users)} hint={`${formatNumber(overview.summary.active_users)} aktif · ${formatNumber(overview.summary.suspended_users)} ditangguhkan`} icon={<Users className="h-5 w-5" />} />
            <StatCard label="Total shortlink" value={formatNumber(overview.summary.total_links)} hint={`${formatNumber(overview.summary.raw_visits)} raw visit`} icon={<Link2 className="h-5 w-5" />} />
            <StatCard label="Billable event" value={formatNumber(overview.summary.billable_events)} hint={`${formatNumber(overview.summary.valid_clicks)} valid · ${formatNumber(overview.summary.invalid_clicks)} invalid`} icon={<MousePointerClick className="h-5 w-5" />} />
            <StatCard label="Report terbuka" value={formatNumber(overview.summary.open_abuse_reports)} hint="Perlu ditinjau moderator/admin." icon={<Flag className="h-5 w-5" />} />
            <StatCard label="Earning estimasi" value={formatIdr(overview.summary.estimated_earnings)} hint={`${formatNumber(overview.summary.estimated_earnings_count)} record menunggu konfirmasi`} icon={<BadgeDollarSign className="h-5 w-5" />} />
            <StatCard label="Earning terkonfirmasi" value={formatIdr(overview.summary.confirmed_earnings)} hint="Sudah berpindah ke saldo tersedia publisher." icon={<CheckCircle2 className="h-5 w-5" />} />
            <StatCard label="Withdrawal menunggu" value={formatNumber(overview.summary.pending_withdrawals)} hint="Pending, approved, atau processing." icon={<WalletCards className="h-5 w-5" />} />
            <StatCard label="Total payout dibayar" value={formatIdr(overview.summary.paid_withdrawals_amount)} hint="Nilai bersih withdrawal berstatus paid." icon={<WalletCards className="h-5 w-5" />} />
          </div>
          <Card className="mt-5">
            <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
              <div>
                <h2 className="text-lg font-black text-slate-950 dark:text-white">Konfirmasi earning estimasi</h2>
                <p className="mt-1 max-w-2xl text-sm leading-6 text-slate-500 dark:text-slate-400">
                  Gunakan hanya setelah pendapatan iklan direkonsiliasi. Aksi ini memindahkan saldo pending publisher ke saldo tersedia melalui ledger.
                </p>
              </div>
              <button
                className={primaryButtonClass}
                disabled={overview.summary.estimated_earnings_count === 0}
                onClick={() => {
                  if (window.confirm('Konfirmasi semua earning estimasi yang menunggu?')) {
                    void run(() => api('/api/admin/earnings/confirm', { method: 'POST', body: jsonBody({}) }), 'Earning estimasi berhasil dikonfirmasi.')
                  }
                }}
              >
                Konfirmasi {formatNumber(overview.summary.estimated_earnings_count)} earning
              </button>
            </div>
          </Card>
        </>
      )}

      {tab === 'users' && (
        <Card>
          <h2 className="mb-5 text-lg font-black text-slate-950 dark:text-white">Pengguna</h2>
          {users.length === 0 ? <EmptyState title="Belum ada pengguna" description="Publisher yang mendaftar akan muncul di sini." /> : (
            <div className="divide-y divide-slate-100 dark:divide-white/10">
              {users.map((user) => (
                <div key={user.id} className="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                  <div>
                    <p className="font-black text-slate-950 dark:text-white">{user.name} <span className="ml-2"><Badge tone={user.role === 'admin' ? 'violet' : 'slate'}>{user.role}</Badge></span></p>
                    <p className="text-sm text-slate-500 dark:text-slate-400">{user.email} · Terdaftar {formatDate(user.created_at)}</p>
                    {user.suspended_reason && <p className="text-sm text-rose-600 dark:text-rose-300">{user.suspended_reason}</p>}
                  </div>
                  <div className="flex items-center gap-2">
                    <Badge tone={statusTone(user.status)}>{statusLabel(user.status)}</Badge>
                    {user.role !== 'admin' && (
                      user.status === 'active' ? (
                        <button className={dangerButtonClass} onClick={() => {
                          const reason = window.prompt('Alasan penangguhan akun:', 'Trafik tidak valid')
                          if (reason !== null) void run(() => api(`/api/admin/users/${user.id}/status`, { method: 'PATCH', body: jsonBody({ status: 'suspended', reason }) }), 'Pengguna ditangguhkan.')
                        }}><Ban className="h-4 w-4" /> Suspend</button>
                      ) : (
                        <button className={secondaryButtonClass} onClick={() => void run(() => api(`/api/admin/users/${user.id}/status`, { method: 'PATCH', body: jsonBody({ status: 'active' }) }), 'Pengguna diaktifkan kembali.')}>Aktifkan</button>
                      )
                    )}
                  </div>
                </div>
              ))}
            </div>
          )}
        </Card>
      )}

      {tab === 'links' && (
        <Card>
          <h2 className="mb-5 text-lg font-black text-slate-950 dark:text-white">Semua shortlink</h2>
          {links.length === 0 ? <EmptyState title="Belum ada shortlink" description="Shortlink publisher akan muncul di sini." /> : (
            <div className="divide-y divide-slate-100 dark:divide-white/10">
              {links.map((link) => (
                <div key={link.id} className="flex flex-col gap-3 py-4 lg:flex-row lg:items-center lg:justify-between">
                  <div className="min-w-0">
                    <p className="truncate font-black text-slate-950 dark:text-white">{link.title || link.code}</p>
                    <p className="break-all text-sm font-bold text-violet-700 dark:text-violet-300">{link.short_url}</p>
                    <p className="break-all text-sm text-slate-500 dark:text-slate-400">{link.destination_url}</p>
                    <p className="text-xs text-slate-400">Pemilik {link.owner?.email ?? '-'} · {formatNumber(link.billable_events_count)} billable · {formatNumber(link.invalid_clicks_count)} invalid</p>
                  </div>
                  <div className="flex flex-wrap items-center gap-2">
                    <Badge tone={statusTone(link.status)}>{statusLabel(link.status)}</Badge>
                    {link.status !== 'disabled' ? (
                      <button className={dangerButtonClass} onClick={() => void run(() => api(`/api/admin/shortlinks/${link.id}/status`, { method: 'PATCH', body: jsonBody({ status: 'disabled' }) }), 'Shortlink dinonaktifkan.')}>Disable</button>
                    ) : (
                      <button className={secondaryButtonClass} onClick={() => void run(() => api(`/api/admin/shortlinks/${link.id}/status`, { method: 'PATCH', body: jsonBody({ status: 'active' }) }), 'Shortlink diaktifkan.')}>Aktifkan</button>
                    )}
                    {link.status !== 'flagged' && (
                      <button className={secondaryButtonClass} onClick={() => void run(() => api(`/api/admin/shortlinks/${link.id}/status`, { method: 'PATCH', body: jsonBody({ status: 'flagged' }) }), 'Shortlink ditandai.')}>Flag</button>
                    )}
                  </div>
                </div>
              ))}
            </div>
          )}
        </Card>
      )}

      {tab === 'withdrawals' && (
        <Card>
          <h2 className="mb-5 text-lg font-black text-slate-950 dark:text-white">Antrean withdrawal manual</h2>
          {withdrawals.length === 0 ? <EmptyState title="Belum ada withdrawal" description="Pengajuan payout publisher akan muncul di sini." /> : (
            <div className="divide-y divide-slate-100 dark:divide-white/10">
              {withdrawals.map((withdrawal) => (
                <div key={withdrawal.id} className="py-4">
                  <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                      <p className="text-lg font-black text-slate-950 dark:text-white">{formatIdr(withdrawal.net_amount)} <span className="text-sm font-bold text-slate-400">dari {formatIdr(withdrawal.amount)}</span></p>
                      <p className="text-sm text-slate-500 dark:text-slate-400">{withdrawal.user?.name} · {withdrawal.user?.email}</p>
                      <p className="text-sm font-bold text-slate-700 dark:text-slate-200">{withdrawal.provider} · {withdrawal.account_name} · {withdrawal.account_number ?? withdrawal.account_number_masked}</p>
                      <p className="text-xs text-slate-400">{formatDate(withdrawal.created_at)}</p>
                    </div>
                    <Badge tone={statusTone(withdrawal.status)}>{statusLabel(withdrawal.status)}</Badge>
                  </div>
                  <div className="mt-3 flex flex-wrap gap-2">
                    {withdrawal.status === 'pending' && (
                      <>
                        <button className={secondaryButtonClass} onClick={() => void run(() => api(`/api/admin/withdrawals/${withdrawal.id}`, { method: 'PATCH', body: jsonBody({ status: 'approved' }) }), 'Withdrawal disetujui.')}>Approve</button>
                        <button className={dangerButtonClass} onClick={() => void run(() => api(`/api/admin/withdrawals/${withdrawal.id}`, { method: 'PATCH', body: jsonBody({ status: 'rejected', admin_notes: 'Ditolak admin; dana dikembalikan.' }) }), 'Withdrawal ditolak dan dana dikembalikan.')}>Reject + refund</button>
                      </>
                    )}
                    {withdrawal.status === 'approved' && (
                      <>
                        <button className={secondaryButtonClass} onClick={() => void run(() => api(`/api/admin/withdrawals/${withdrawal.id}`, { method: 'PATCH', body: jsonBody({ status: 'processing' }) }), 'Withdrawal masuk proses payout.')}>Processing</button>
                        <button className={primaryButtonClass} onClick={() => void run(() => api(`/api/admin/withdrawals/${withdrawal.id}`, { method: 'PATCH', body: jsonBody({ status: 'paid', admin_notes: 'Payout manual selesai.' }) }), 'Withdrawal ditandai dibayar.')}>Mark paid</button>
                        <button className={dangerButtonClass} onClick={() => void run(() => api(`/api/admin/withdrawals/${withdrawal.id}`, { method: 'PATCH', body: jsonBody({ status: 'failed', admin_notes: 'Payout gagal; dana dikembalikan.' }) }), 'Withdrawal gagal dan dana dikembalikan.')}>Mark failed + refund</button>
                      </>
                    )}
                    {withdrawal.status === 'processing' && (
                      <>
                        <button className={primaryButtonClass} onClick={() => void run(() => api(`/api/admin/withdrawals/${withdrawal.id}`, { method: 'PATCH', body: jsonBody({ status: 'paid', admin_notes: 'Payout manual selesai.' }) }), 'Withdrawal ditandai dibayar.')}>Mark paid</button>
                        <button className={dangerButtonClass} onClick={() => void run(() => api(`/api/admin/withdrawals/${withdrawal.id}`, { method: 'PATCH', body: jsonBody({ status: 'failed', admin_notes: 'Payout gagal; dana dikembalikan.' }) }), 'Withdrawal gagal dan dana dikembalikan.')}>Mark failed + refund</button>
                      </>
                    )}
                  </div>
                </div>
              ))}
            </div>
          )}
        </Card>
      )}

      {tab === 'reports' && (
        <Card>
          <h2 className="mb-5 text-lg font-black text-slate-950 dark:text-white">Report abuse</h2>
          {reports.length === 0 ? <EmptyState title="Tidak ada laporan" description="Laporan publik tentang tautan berbahaya akan muncul di sini." /> : (
            <div className="divide-y divide-slate-100 dark:divide-white/10">
              {reports.map((report) => (
                <div key={report.id} className="py-4">
                  <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="min-w-0">
                      <p className="font-black capitalize text-slate-950 dark:text-white">{report.category.replaceAll('_', ' ')}</p>
                      <p className="break-all text-sm font-bold text-violet-700 dark:text-violet-300">{report.reported_url}</p>
                      <p className="mt-1 text-sm leading-6 text-slate-600 dark:text-slate-300">{report.description}</p>
                      <p className="text-xs text-slate-400">{report.reporter_email ?? 'Tanpa email'} · {formatDate(report.created_at)}</p>
                    </div>
                    <Badge tone={statusTone(report.status)}>{statusLabel(report.status)}</Badge>
                  </div>
                  <div className="mt-3 flex flex-wrap gap-2">
                    <button className={secondaryButtonClass} onClick={() => void run(() => api(`/api/admin/abuse-reports/${report.id}`, { method: 'PATCH', body: jsonBody({ status: 'reviewing' }) }), 'Laporan ditandai sedang ditinjau.')}>Reviewing</button>
                    <button className={secondaryButtonClass} onClick={() => void run(() => api(`/api/admin/abuse-reports/${report.id}`, { method: 'PATCH', body: jsonBody({ status: 'resolved' }) }), 'Laporan diselesaikan.')}>Resolved</button>
                    <button className={dangerButtonClass} onClick={() => void run(() => api(`/api/admin/abuse-reports/${report.id}`, { method: 'PATCH', body: jsonBody({ status: 'resolved', disable_link: true, admin_notes: 'Shortlink dinonaktifkan dari report abuse.' }) }), 'Laporan diselesaikan dan shortlink dinonaktifkan.')}><ShieldAlert className="h-4 w-4" /> Resolve + disable link</button>
                    <button className={secondaryButtonClass} onClick={() => void run(() => api(`/api/admin/abuse-reports/${report.id}`, { method: 'PATCH', body: jsonBody({ status: 'rejected' }) }), 'Laporan ditolak.')}>Reject</button>
                  </div>
                </div>
              ))}
            </div>
          )}
        </Card>
      )}

      {tab === 'settings' && (
        <Card className="max-w-4xl">
          <div className="mb-5 flex items-center gap-3">
            <Settings className="h-6 w-6 text-violet-600 dark:text-violet-300" />
            <div>
              <h2 className="text-lg font-black text-slate-950 dark:text-white">Pengaturan platform</h2>
              <p className="text-sm text-slate-500 dark:text-slate-400">CPM adalah contoh MVP. Jangan umumkan sebagai tarif final sebelum jaringan iklan terhubung.</p>
            </div>
          </div>
          <form className="grid gap-4 md:grid-cols-2" onSubmit={saveSettings}>
            <div>
              <label className={labelClass} htmlFor="cpm">CPM publisher contoh (Rp / 1.000 billable)</label>
              <input id="cpm" className={inputClass} type="number" min="0" step="1" value={settings.publisher_cpm_idr ?? ''} onChange={(e) => setSettings({ ...settings, publisher_cpm_idr: e.target.value })} />
            </div>
            <div>
              <label className={labelClass} htmlFor="minimum">Minimum withdrawal (Rp)</label>
              <input id="minimum" className={inputClass} type="number" min="1" step="1" value={settings.minimum_withdrawal_idr ?? ''} onChange={(e) => setSettings({ ...settings, minimum_withdrawal_idr: e.target.value })} />
            </div>
            <div>
              <label className={labelClass} htmlFor="fee">Biaya withdrawal (Rp)</label>
              <input id="fee" className={inputClass} type="number" min="0" step="1" value={settings.withdrawal_fee_idr ?? ''} onChange={(e) => setSettings({ ...settings, withdrawal_fee_idr: e.target.value })} />
            </div>
            <div>
              <label className={labelClass} htmlFor="countdown">Countdown interstitial (detik)</label>
              <input id="countdown" className={inputClass} type="number" min="0" max="60" step="1" value={settings.countdown_seconds ?? ''} onChange={(e) => setSettings({ ...settings, countdown_seconds: e.target.value })} />
            </div>
            <div>
              <label className={labelClass} htmlFor="duplicate">Jendela duplikat visitor (jam)</label>
              <input id="duplicate" className={inputClass} type="number" min="1" max="720" step="1" value={settings.duplicate_window_hours ?? ''} onChange={(e) => setSettings({ ...settings, duplicate_window_hours: e.target.value })} />
            </div>
            <div>
              <label className={labelClass} htmlFor="ad-mode">Adapter slot iklan</label>
              <select id="ad-mode" className={inputClass} value={settings.ad_slot_mode ?? 'null'} onChange={(e) => setSettings({ ...settings, ad_slot_mode: e.target.value })}>
                <option value="null">Null / placeholder pengujian</option>
                <option value="manual">Manual / sponsor langsung via env</option>
              </select>
            </div>
            <div className="md:col-span-2">
              <label className={labelClass} htmlFor="ad-label">Label slot iklan</label>
              <input id="ad-label" className={inputClass} value={settings.ad_slot_label ?? ''} onChange={(e) => setSettings({ ...settings, ad_slot_label: e.target.value })} />
              <p className="mt-2 text-xs leading-5 text-slate-500 dark:text-slate-400">
                HTML manual hanya dibaca dari <code>DINOZLINK_MANUAL_AD_SLOT_HTML</code> di server. Jangan memasang AdSense pada halaman interstitial.
              </p>
            </div>
            <div className="md:col-span-2">
              <button className={primaryButtonClass}>Simpan pengaturan</button>
            </div>
          </form>
        </Card>
      )}
    </>
  )
}
