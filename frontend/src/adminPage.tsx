import { useCallback, useEffect, useMemo, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import type { FormEvent, ReactNode } from 'react'
import {
  BadgeDollarSign,
  Ban,
  CheckCircle2,
  Eye,
  FileText,
  Flag,
  KeyRound,
  Landmark,
  LayoutDashboard,
  LifeBuoy,
  ImagePlus,
  Link2,
  LogOut,
  MailCheck,
  Megaphone,
  MoreHorizontal,
  MousePointerClick,
  Newspaper,
  Pencil,
  Plus,
  Scale,
  ScrollText,
  Search,
  Settings,
  ShieldAlert,
  Trash2,
  Users,
  WalletCards,
  X,
} from 'lucide-react'
import { api, backendUrl, jsonBody, withQuery } from './api'
import { ReconciliationSection } from './reconciliation'
import { HelpAdminSection } from './help'
import type {
  AbuseReport,
  AdPlacement,
  AdPosition,
  AdRenderMode,
  AdPresetItem,
  AdSlot,
  AdType,
  AdminEarning,
  AdminOverview,
  AdminUser,
  AdminUserDetail,
  Article,
  AuditLog,
  SettingsMap,
  Shortlink,
  Withdrawal,
} from './types'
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

type AdminTab =
  | 'overview'
  | 'members'
  | 'links'
  | 'ads'
  | 'articles'
  | 'earnings'
  | 'reconciliation'
  | 'withdrawals'
  | 'reports'
  | 'help'
  | 'audit'
  | 'settings'

type Notify = (message: string, isError?: boolean) => void

interface SectionProps {
  notify: Notify
  refreshOverview: () => Promise<void>
}

function errMsg(err: unknown, fallback: string): string {
  return err instanceof Error ? err.message : fallback
}

function useDebounced(value: string, delay = 350): string {
  const [debounced, setDebounced] = useState(value)
  useEffect(() => {
    const timer = window.setTimeout(() => setDebounced(value), delay)
    return () => window.clearTimeout(timer)
  }, [value, delay])
  return debounced
}

function isOn(value: string | undefined): boolean {
  return value === '1' || value === 'true' || (value as unknown) === true || (value as unknown) === 1
}

function Toggle({
  label,
  hint,
  checked,
  onChange,
}: {
  label: string
  hint?: string
  checked: boolean
  onChange: (value: boolean) => void
}) {
  return (
    <label className="flex cursor-pointer items-start justify-between gap-4 rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-white/10 dark:bg-white/5">
      <span>
        <span className="block text-sm font-extrabold text-slate-900 dark:text-white">{label}</span>
        {hint && <span className="mt-1 block text-xs leading-5 text-slate-500 dark:text-slate-400">{hint}</span>}
      </span>
      <button
        type="button"
        role="switch"
        aria-checked={checked}
        aria-label={label}
        onClick={(event) => {
          event.preventDefault()
          onChange(!checked)
        }}
        className={`relative h-7 w-12 shrink-0 rounded-full transition ${checked ? 'bg-cyan-600' : 'bg-slate-300 dark:bg-white/20'}`}
      >
        <span
          className={`absolute top-1 h-5 w-5 rounded-full bg-white shadow transition-all ${checked ? 'left-6' : 'left-1'}`}
        />
      </button>
    </label>
  )
}

function FilterBar({ children }: { children: ReactNode }) {
  return <div className="mb-5 grid gap-3 sm:grid-cols-[1fr_220px]">{children}</div>
}

function SearchField({
  value,
  onChange,
  placeholder,
  label,
}: {
  value: string
  onChange: (value: string) => void
  placeholder: string
  label: string
}) {
  return (
    <div className="relative">
      <Search className="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
      <input
        aria-label={label}
        className={`${inputClass} pl-11`}
        value={value}
        onChange={(event) => onChange(event.target.value)}
        placeholder={placeholder}
      />
    </div>
  )
}

const PLACEMENTS: Array<{ id: AdPlacement; label: string; hint: string }> = [
  { id: 'landing', label: 'Landing', hint: 'Halaman awal sebelum artikel' },
  { id: 'article_1', label: 'Artikel 1', hint: 'Tahap artikel pertama' },
  { id: 'article_2', label: 'Artikel 2', hint: 'Tahap artikel kedua' },
  { id: 'article_3', label: 'Artikel 3', hint: 'Tahap artikel ketiga' },
  { id: 'final', label: 'Final', hint: 'Halaman countdown terakhir' },
]

function placementLabel(placement: string): string {
  return PLACEMENTS.find((item) => item.id === placement)?.label ?? placement
}

const MAX_ACTIVE_PER_PLACEMENT = 3

export function AdminPage({ onLogout }: { onLogout: () => Promise<void> }) {
  const navigate = useNavigate()
  const [showMoreMenu, setShowMoreMenu] = useState(false)
  const [tab, setTab] = useState<AdminTab>('overview')
  const [overview, setOverview] = useState<AdminOverview | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')

  const notify = useCallback<Notify>((text, isError = false) => {
    if (isError) {
      setError(text)
      setMessage('')
    } else {
      setMessage(text)
      setError('')
    }
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }, [])

  const refreshOverview = useCallback(async () => {
    try {
      const response = await api<AdminOverview>('/api/admin/overview')
      setOverview(response.data)
    } catch (err) {
      setError(errMsg(err, 'Data admin gagal dimuat.'))
    } finally {
      setLoading(false)
    }
  }, [])

  useEffect(() => {
    void refreshOverview()
  }, [refreshOverview])

  if (loading && !overview) return <Loading label="Memuat panel admin..." />
  if (!overview) {
    return (
      <>
        <ErrorBox message={error || 'Panel admin tidak tersedia.'} />
        <button className={primaryButtonClass} onClick={() => void refreshOverview()}>
          Coba lagi
        </button>
      </>
    )
  }

  const tabs: Array<{ id: AdminTab; label: string; icon: typeof LayoutDashboard }> = [
    { id: 'overview', label: 'Ringkasan', icon: LayoutDashboard },
    { id: 'members', label: 'Member', icon: Users },
    { id: 'links', label: 'Link', icon: Link2 },
    { id: 'ads', label: 'Iklan', icon: Megaphone },
    { id: 'articles', label: 'Artikel', icon: Newspaper },
    { id: 'earnings', label: 'Earning', icon: BadgeDollarSign },
    { id: 'reconciliation', label: 'Rekonsiliasi', icon: Scale },
    { id: 'withdrawals', label: 'Withdrawal', icon: Landmark },
    { id: 'reports', label: 'Laporan', icon: Flag },
    { id: 'help', label: 'Bantuan', icon: LifeBuoy },
    { id: 'audit', label: 'Audit', icon: ScrollText },
    { id: 'settings', label: 'Pengaturan', icon: Settings },
  ]

  const sectionProps: SectionProps = { notify, refreshOverview }

  return (
    <>
      <PageHeader
        eyebrow="Panel Admin DinozLink"
        title="Kontrol platform"
        description="Kelola member, moderasi link, slot iklan tiap placement, artikel bertahap, rekonsiliasi pendapatan provider, earning, payout manual, laporan, dan audit. Akun admin tidak ikut menerima earning."
      />
      {message && <SuccessBox message={message} />}
      {error && <ErrorBox message={error} />}

      <div className="scrollbar-thin mb-5 hidden gap-2 overflow-x-auto pb-1 lg:flex">
        {tabs.map((item) => {
          const Icon = item.icon
          return (
            <button
              key={item.id}
              onClick={() => setTab(item.id)}
              className={
                tab === item.id
                  ? 'flex shrink-0 items-center gap-2 rounded-full bg-cyan-600 px-4 py-2.5 text-sm font-extrabold text-white shadow-lg shadow-cyan-600/25'
                  : 'flex shrink-0 items-center gap-2 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 dark:border-white/10 dark:bg-white/5 dark:text-slate-200'
              }
            >
              <Icon className="h-4 w-4" /> {item.label}
            </button>
          )
        })}
      </div>

      {tab === 'overview' && (
        <OverviewSection overview={overview} goTab={setTab} {...sectionProps} />
      )}
      {tab === 'members' && <MembersSection {...sectionProps} />}
      {tab === 'links' && <LinksSection {...sectionProps} />}
      {tab === 'ads' && <AdsSection {...sectionProps} />}
      {tab === 'articles' && <ArticlesSection {...sectionProps} />}
      {tab === 'earnings' && <EarningsSection overview={overview} {...sectionProps} />}
      {tab === 'reconciliation' && <ReconciliationSection {...sectionProps} />}
      {tab === 'withdrawals' && <WithdrawalsSection {...sectionProps} />}
      {tab === 'reports' && <ReportsSection {...sectionProps} />}
      {tab === 'help' && <HelpAdminSection notify={notify} />}
      {tab === 'audit' && <AuditSection {...sectionProps} />}
      {tab === 'settings' && <SettingsSection initial={overview.settings} {...sectionProps} />}

      {/* Navigasi bawah melayang admin di mobile: 5 kolom seperti member,
          tengah tombol logo DinozLink untuk Withdrawal (WD). */}
      <nav
        aria-label="Navigasi admin"
        className="fixed inset-x-3 z-40 grid grid-cols-5 items-end rounded-[28px] border border-slate-200/90 bg-white/95 px-1 pb-2 pt-2 shadow-2xl shadow-slate-900/15 backdrop-blur-xl dark:border-white/10 dark:bg-[#07202f]/95 lg:hidden"
        style={{ bottom: 'max(0.75rem, env(safe-area-inset-bottom))' }}
      >
        {[
          { id: 'overview' as AdminTab, label: 'Ringkasan', icon: LayoutDashboard },
          { id: 'members' as AdminTab, label: 'Member', icon: Users },
        ].map((item) => {
          const Icon = item.icon
          return (
            <button key={item.id} type="button" onClick={() => setTab(item.id)}
              className={`flex min-w-0 flex-col items-center gap-1 rounded-2xl px-0.5 py-1.5 font-extrabold ${item.id === 'overview' ? 'text-[9px] tracking-tight' : 'text-[11px]'} ${tab === item.id ? 'text-cyan-700 dark:text-cyan-300' : 'text-slate-500 dark:text-slate-400'}`}>
              <Icon className="h-5 w-5" />{item.label}
            </button>
          )
        })}
        <div className="flex flex-col items-center">
          <button type="button" onClick={() => setTab('withdrawals')} aria-label="Withdrawal admin"
            className="relative -mt-9 grid h-16 w-16 place-items-center rounded-full border-4 border-white bg-cyan-600 shadow-xl shadow-cyan-600/40 transition active:scale-95 dark:border-[#07202f]">
            <img src="/logo-dinozlink.svg" alt="" className="h-11 w-11 rounded-full bg-white object-contain p-0.5" />
            {overview.summary.pending_withdrawals > 0 && (
              <span className="absolute -right-1 -top-1 grid min-h-6 min-w-6 place-items-center rounded-full bg-red-600 px-1 text-[11px] font-black text-white">
                {overview.summary.pending_withdrawals > 99 ? '99+' : overview.summary.pending_withdrawals}
              </span>
            )}
          </button>
          <span className={`mt-1 text-[11px] font-extrabold ${tab === 'withdrawals' ? 'text-cyan-700 dark:text-cyan-300' : 'text-slate-500 dark:text-slate-400'}`}>WD</span>
        </div>
        <button type="button" onClick={() => setTab('ads')}
          className={`flex flex-col items-center gap-1 rounded-2xl py-1.5 text-[11px] font-extrabold ${tab === 'ads' ? 'text-cyan-700 dark:text-cyan-300' : 'text-slate-500 dark:text-slate-400'}`}>
          <Megaphone className="h-5 w-5" />Iklan
        </button>
        <button type="button" onClick={() => setShowMoreMenu(true)}
          className={`relative flex flex-col items-center gap-1 rounded-2xl py-1.5 text-[11px] font-extrabold ${['links','articles','earnings','reconciliation','reports','help','audit','settings'].includes(tab) ? 'text-cyan-700 dark:text-cyan-300' : 'text-slate-500 dark:text-slate-400'}`}>
          <MoreHorizontal className="h-5 w-5" />Lainnya
          {overview.summary.open_abuse_reports > 0 && (
            <span className="absolute right-2 top-0 grid min-h-5 min-w-5 place-items-center rounded-full bg-red-600 px-1 text-[10px] font-black text-white">
              {overview.summary.open_abuse_reports > 99 ? '99+' : overview.summary.open_abuse_reports}
            </span>
          )}
        </button>
      </nav>

      {showMoreMenu && (
        <div className="fixed inset-0 z-50 bg-slate-950/55 backdrop-blur-sm lg:hidden" role="dialog" aria-modal="true" aria-label="Menu admin lainnya">
          <button type="button" aria-label="Tutup menu" className="absolute inset-0 h-full w-full cursor-default" onClick={() => setShowMoreMenu(false)} />
          <div className="absolute inset-x-3 max-h-[82vh] overflow-y-auto rounded-[28px] border border-slate-200 bg-white p-3 shadow-2xl dark:border-white/10 dark:bg-[#07202f]"
            style={{ bottom: 'max(0.75rem, env(safe-area-inset-bottom))' }}>
            <div className="mb-1 flex items-center justify-between px-2 py-1">
              <p className="text-sm font-black text-slate-950 dark:text-white">Menu admin lainnya</p>
              <button type="button" onClick={() => setShowMoreMenu(false)} aria-label="Tutup" className="rounded-full p-1.5 text-slate-500 hover:bg-slate-100 dark:hover:bg-white/10">
                <X className="h-5 w-5" />
              </button>
            </div>
            {tabs.filter((item) => ['links','articles','earnings','reconciliation','reports','help','audit','settings'].includes(item.id)).map((item) => {
              const Icon = item.icon
              return (
                <button key={item.id} type="button"
                  onClick={() => { setTab(item.id); setShowMoreMenu(false) }}
                  className={`flex w-full items-center gap-3 rounded-2xl px-3 py-3 text-left transition ${tab === item.id ? 'bg-cyan-50 dark:bg-cyan-400/10' : 'hover:bg-slate-100 dark:hover:bg-white/5'}`}>
                  <span className="relative grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-cyan-50 text-cyan-700 dark:bg-cyan-400/10 dark:text-cyan-300">
                    <Icon className="h-5 w-5" />
                    {item.id === 'reports' && overview.summary.open_abuse_reports > 0 && (
                      <span className="absolute -right-1 -top-1 grid min-h-5 min-w-5 place-items-center rounded-full bg-red-600 px-1 text-[10px] font-black text-white">{overview.summary.open_abuse_reports}</span>
                    )}
                  </span>
                  <span className="text-sm font-extrabold text-slate-950 dark:text-white">{item.label}</span>
                </button>
              )
            })}
            <button type="button" onClick={() => { setShowMoreMenu(false); navigate('/settings') }}
              className="flex w-full items-center gap-3 rounded-2xl px-3 py-3 text-left transition hover:bg-slate-100 dark:hover:bg-white/5">
              <span className="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-cyan-50 text-cyan-700 dark:bg-cyan-400/10 dark:text-cyan-300"><ShieldAlert className="h-5 w-5" /></span>
              <span className="text-sm font-extrabold text-slate-950 dark:text-white">Keamanan akun</span>
            </button>
            <button type="button" onClick={() => { setShowMoreMenu(false); void onLogout() }}
              className="flex w-full items-center gap-3 rounded-2xl px-3 py-3 text-left transition hover:bg-red-50 dark:hover:bg-red-400/10">
              <span className="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-red-50 text-red-600 dark:bg-red-400/10 dark:text-red-300"><LogOut className="h-5 w-5" /></span>
              <span className="text-sm font-extrabold text-red-600 dark:text-red-300">Keluar</span>
            </button>
          </div>
        </div>
      )}
    </>
  )
}

/* ---------------- Ringkasan ---------------- */

function OverviewSection({
  overview,
  goTab,
  notify,
  refreshOverview,
}: SectionProps & { overview: AdminOverview; goTab: (tab: AdminTab) => void }) {
  const summary = overview.summary
  const totalMembers = summary.total_members ?? summary.total_users ?? 0
  const activeMembers = summary.active_members ?? summary.active_users ?? 0
  const suspendedMembers = summary.suspended_members ?? summary.suspended_users ?? 0
  const placements = PLACEMENTS.map((placement) => {
    const found = summary.ad_placements?.find((item) => item.placement === placement.id)
    return { ...placement, active: found?.active_slots ?? 0, total: found?.total_slots ?? 0 }
  })

  async function confirmEarnings() {
    if (!window.confirm('Konfirmasi semua earning pending yang sudah direkonsiliasi? Saldo pending member akan berpindah ke saldo tersedia. Klik kandidat yang menunggu rekonsiliasi tidak ikut terkonfirmasi.')) return
    try {
      await api('/api/admin/earnings/confirm', { method: 'POST', body: jsonBody({}) })
      notify('Earning pending hasil rekonsiliasi berhasil dikonfirmasi.')
      await refreshOverview()
    } catch (err) {
      notify(errMsg(err, 'Konfirmasi earning gagal.'), true)
    }
  }

  return (
    <>
      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <StatCard label="Total member" value={formatNumber(totalMembers)} hint={`${formatNumber(activeMembers)} aktif · ${formatNumber(suspendedMembers)} ditangguhkan`} icon={<Users className="h-5 w-5" />} />
        <StatCard label="Total shortlink" value={formatNumber(summary.total_links)} hint={`${formatNumber(summary.raw_visits)} raw visit`} icon={<Link2 className="h-5 w-5" />} />
        <StatCard label="Klik kandidat" value={formatNumber(summary.candidate_clicks ?? summary.billable_events)} hint={`${formatNumber(summary.valid_clicks)} valid · ${formatNumber(summary.invalid_clicks)} invalid. Kandidat belum earning sampai direkonsiliasi (H+1).`} icon={<MousePointerClick className="h-5 w-5" />} />
        <StatCard label="Laporan terbuka" value={formatNumber(summary.open_abuse_reports)} hint="Perlu ditinjau di tab Laporan." icon={<Flag className="h-5 w-5" />} />
        <StatCard label="Menunggu rekonsiliasi" value={summary.awaiting_reconciliation_amount !== undefined ? formatIdr(Number(summary.awaiting_reconciliation_amount)) : formatNumber(summary.awaiting_reconciliation_count ?? summary.candidate_clicks ?? 0)} hint={`${formatNumber(summary.awaiting_reconciliation_count ?? summary.candidate_clicks ?? 0)} klik kandidat; nominal ditentukan pool pendapatan provider (biasanya H+1).`} icon={<Scale className="h-5 w-5" />} />
        <StatCard label="Saldo pending member" value={formatIdr(summary.estimated_earnings)} hint={`${formatNumber(summary.estimated_earnings_count)} earning sudah direkonsiliasi, menunggu konfirmasi ke saldo tersedia.`} icon={<BadgeDollarSign className="h-5 w-5" />} />
        <StatCard label="Earning terkonfirmasi" value={formatIdr(summary.confirmed_earnings)} hint="Sudah menjadi saldo tersedia member." icon={<CheckCircle2 className="h-5 w-5" />} />
        <StatCard label="Withdrawal menunggu" value={formatNumber(summary.pending_withdrawals)} hint="Pending, approved, atau processing." icon={<WalletCards className="h-5 w-5" />} />
        <StatCard label="Total payout dibayar" value={formatIdr(summary.paid_withdrawals_amount)} hint="Nilai bersih withdrawal berstatus paid." icon={<Landmark className="h-5 w-5" />} />
      </div>

      <div className="mt-5 grid gap-5 xl:grid-cols-[1.4fr_1fr]">
        <Card>
          <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 className="text-lg font-black text-slate-950 dark:text-white">Status slot iklan per placement</h2>
              <p className="text-sm text-slate-500 dark:text-slate-400">Maksimal {MAX_ACTIVE_PER_PLACEMENT} slot aktif di setiap placement.</p>
            </div>
            <button className={secondaryButtonClass} onClick={() => goTab('ads')}>
              <Megaphone className="h-4 w-4" /> Kelola iklan
            </button>
          </div>
          <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            {placements.map((placement) => (
              <div key={placement.id} className="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-white/10 dark:bg-white/5">
                <div className="flex items-center justify-between gap-2">
                  <p className="font-black text-slate-950 dark:text-white">{placement.label}</p>
                  <Badge tone={placement.active > 0 ? 'green' : 'slate'}>
                    {placement.active}/{MAX_ACTIVE_PER_PLACEMENT} aktif
                  </Badge>
                </div>
                <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                  {placement.hint} · {formatNumber(placement.total)} slot tersimpan
                </p>
                <div className="mt-3 flex gap-1.5">
                  {Array.from({ length: MAX_ACTIVE_PER_PLACEMENT }, (_, index) => (
                    <span
                      key={index}
                      className={`h-2 flex-1 rounded-full ${index < placement.active ? 'bg-teal-500' : 'bg-slate-200 dark:bg-white/15'}`}
                    />
                  ))}
                </div>
              </div>
            ))}
            <div className="rounded-2xl border border-cyan-200 bg-cyan-50 p-4 dark:border-cyan-400/20 dark:bg-cyan-400/10">
              <div className="flex items-center justify-between gap-2">
                <p className="font-black text-slate-950 dark:text-white">Artikel terbit</p>
                <Badge tone={(summary.articles_published ?? 0) > 0 ? 'green' : 'slate'}>
                  {summary.articles_published ?? 0}/3 tahap
                </Badge>
              </div>
              <p className="mt-1 text-xs text-slate-600 dark:text-slate-300">Artikel tahap 1–3 yang sudah diterbitkan untuk pengunjung.</p>
              <button className={`${secondaryButtonClass} mt-3`} onClick={() => goTab('articles')}>
                <Newspaper className="h-4 w-4" /> Kelola artikel
              </button>
            </div>
          </div>
        </Card>

        <Card>
          <h2 className="text-lg font-black text-slate-950 dark:text-white">Rekonsiliasi dulu, baru konfirmasi</h2>
          <p className="mt-2 text-sm leading-6 text-slate-500 dark:text-slate-400">
            Klik kandidat belum earning. Input laporan pendapatan agregat provider (biasanya H+1) dan proses periodenya
            di tab Rekonsiliasi; hasil lolos masuk saldo pending member. Konfirmasi di sini hanya memindahkan saldo
            pending yang sudah direkonsiliasi ke saldo tersedia melalui ledger.
          </p>
          <button className={`${secondaryButtonClass} mt-4 w-full`} onClick={() => goTab('reconciliation')}>
            <Scale className="h-4 w-4" /> Buka tab Rekonsiliasi
          </button>
          <button
            className={`${primaryButtonClass} mt-4 w-full`}
            disabled={summary.estimated_earnings_count === 0}
            onClick={() => void confirmEarnings()}
          >
            Konfirmasi {formatNumber(summary.estimated_earnings_count)} earning pending ({formatIdr(summary.estimated_earnings)})
          </button>
          <button className={`${secondaryButtonClass} mt-3 w-full`} onClick={() => goTab('earnings')}>
            Lihat rincian earning
          </button>
        </Card>
      </div>
    </>
  )
}

/* ---------------- Member ---------------- */

function MembersSection({ notify, refreshOverview }: SectionProps) {
  const [search, setSearch] = useState('')
  const [status, setStatus] = useState('')
  const [role, setRole] = useState('')
  const [users, setUsers] = useState<AdminUser[]>([])
  const [loading, setLoading] = useState(true)
  const [detail, setDetail] = useState<AdminUserDetail | null>(null)
  const [detailLoading, setDetailLoading] = useState(false)
  const [suspendReason, setSuspendReason] = useState('')
  const debouncedSearch = useDebounced(search)

  const load = useCallback(async () => {
    setLoading(true)
    try {
      const response = await api<AdminUser[]>(
        withQuery('/api/admin/users', { search: debouncedSearch, status, role }),
      )
      setUsers(response.data)
    } catch (err) {
      notify(errMsg(err, 'Daftar member gagal dimuat.'), true)
    } finally {
      setLoading(false)
    }
  }, [debouncedSearch, status, role, notify])

  useEffect(() => {
    void load()
  }, [load])

  const openDetail = useCallback(
    async (id: string) => {
      setDetailLoading(true)
      try {
        const response = await api<AdminUserDetail>(`/api/admin/users/${id}`)
        setDetail(response.data)
        setSuspendReason('')
      } catch (err) {
        notify(errMsg(err, 'Detail member gagal dimuat.'), true)
      } finally {
        setDetailLoading(false)
      }
    },
    [notify],
  )

  async function act(action: () => Promise<unknown>, success: string) {
    try {
      await action()
      notify(success)
      await load()
      if (detail) await openDetail(detail.user.id)
      await refreshOverview()
    } catch (err) {
      notify(errMsg(err, 'Aksi member gagal.'), true)
    }
  }

  return (
    <>
      <Card>
        <h2 className="mb-1 text-lg font-black text-slate-950 dark:text-white">Member publisher</h2>
        <p className="mb-5 text-sm text-slate-500 dark:text-slate-400">
          Cari berdasarkan nama/email/domisili, saring status, lalu buka detail untuk wallet, statistik, dan aksi akun.
        </p>
        <div className="mb-5 grid gap-3 sm:grid-cols-[1fr_190px_190px]">
          <SearchField value={search} onChange={setSearch} label="Cari member" placeholder="Cari nama, email, atau domisili member..." />
          <select aria-label="Filter status member" className={inputClass} value={status} onChange={(e) => setStatus(e.target.value)}>
            <option value="">Semua status</option>
            <option value="active">Aktif</option>
            <option value="suspended">Ditangguhkan</option>
          </select>
          <select aria-label="Filter peran" className={inputClass} value={role} onChange={(e) => setRole(e.target.value)}>
            <option value="">Semua peran</option>
            <option value="user">Member</option>
            <option value="admin">Admin</option>
          </select>
        </div>

        {loading ? (
          <Loading label="Memuat member..." />
        ) : users.length === 0 ? (
          <EmptyState title="Tidak ada member yang cocok" description="Ubah kata kunci atau filter untuk melihat member lain." />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[720px] text-left text-sm">
              <thead>
                <tr className="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-400 dark:border-white/10">
                  <th className="py-3 pr-4 font-extrabold">Member</th>
                  <th className="py-3 pr-4 font-extrabold">Domisili</th>
                  <th className="py-3 pr-4 font-extrabold">Peran</th>
                  <th className="py-3 pr-4 font-extrabold">Status</th>
                  <th className="py-3 pr-4 font-extrabold">Link</th>
                  <th className="py-3 pr-4 font-extrabold">Email</th>
                  <th className="py-3 pr-4 font-extrabold">Terdaftar</th>
                  <th className="py-3 font-extrabold">Aksi</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100 dark:divide-white/10">
                {users.map((user) => (
                  <tr key={user.id} className={detail?.user.id === user.id ? 'bg-cyan-50/70 dark:bg-cyan-400/5' : ''}>
                    <td className="py-3 pr-4">
                      <p className="font-black text-slate-950 dark:text-white">{user.name}</p>
                      <p className="text-slate-500 dark:text-slate-400">{user.email}</p>
                      {user.suspended_reason && <p className="text-xs text-red-600 dark:text-red-300">{user.suspended_reason}</p>}
                    </td>
                    <td className="py-3 pr-4 font-semibold text-slate-700 dark:text-slate-200">{user.city || '—'}</td>
                    <td className="py-3 pr-4">
                      <Badge tone={user.role === 'admin' ? 'cyan' : 'slate'}>{user.role === 'admin' ? 'Admin' : 'Member'}</Badge>
                    </td>
                    <td className="py-3 pr-4">
                      <Badge tone={statusTone(user.status)}>{statusLabel(user.status)}</Badge>
                    </td>
                    <td className="py-3 pr-4 font-bold text-slate-700 dark:text-slate-200">{formatNumber(user.links_count ?? 0)}</td>
                    <td className="py-3 pr-4">
                      <Badge tone={user.email_verified ? 'green' : 'sky'}>{user.email_verified ? 'Terverifikasi' : 'Belum'}</Badge>
                    </td>
                    <td className="py-3 pr-4 text-slate-500 dark:text-slate-400">{formatDate(user.created_at)}</td>
                    <td className="py-3">
                      <button className={secondaryButtonClass} onClick={() => void openDetail(user.id)}>
                        <Eye className="h-4 w-4" /> Detail
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Card>

      {detailLoading && <div className="mt-5"><Loading label="Memuat detail member..." /></div>}

      {detail && !detailLoading && (
        <Card className="mt-5">
          <div className="flex flex-wrap items-start justify-between gap-3">
            <div>
              <h2 className="text-xl font-black text-slate-950 dark:text-white">
                {detail.user.name}{' '}
                <Badge tone={detail.user.role === 'admin' ? 'cyan' : 'slate'}>
                  {detail.user.role === 'admin' ? 'Admin' : 'Member'}
                </Badge>{' '}
                <Badge tone={statusTone(detail.user.status)}>{statusLabel(detail.user.status)}</Badge>
              </h2>
              <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {detail.user.email} · Domisili {detail.user.city || 'belum diisi'} · Masuk via {detail.user.auth_provider === 'google' ? 'Google' : 'email'} · Terdaftar {formatDate(detail.user.created_at)} ·{' '}
                {detail.user.email_verified ? 'Email terverifikasi' : 'Email belum terverifikasi'} ·{' '}
                {detail.user.two_factor_enabled ? '2FA aktif' : '2FA belum aktif'}
              </p>
              {detail.user.suspended_reason && (
                <p className="mt-1 text-sm font-semibold text-red-600 dark:text-red-300">
                  Alasan penangguhan: {detail.user.suspended_reason}
                </p>
              )}
            </div>
            <button className={secondaryButtonClass} onClick={() => setDetail(null)} aria-label="Tutup detail member">
              <X className="h-4 w-4" /> Tutup
            </button>
          </div>

          <div className="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            {[
              ['Total link', formatNumber(detail.stats.total_links)],
              ['Raw visit', formatNumber(detail.stats.raw_visits)],
              ['Klik valid', formatNumber(detail.stats.valid_clicks)],
              ['Klik invalid', formatNumber(detail.stats.invalid_clicks)],
              ['Klik kandidat', formatNumber(detail.stats.billable_events)],
            ].map(([label, value]) => (
              <div key={label} className="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-white/10 dark:bg-white/5">
                <p className="text-xs font-bold uppercase tracking-wide text-slate-400">{label}</p>
                <p className="mt-1 text-xl font-black text-slate-950 dark:text-white">{value}</p>
              </div>
            ))}
          </div>

          <div className="mt-4 grid gap-3 sm:grid-cols-3">
            {[
              ['Saldo tersedia', detail.wallet?.available_balance],
              ['Saldo pending', detail.wallet?.pending_balance],
              ['Saldo tereservasi (WD)', detail.wallet?.reserved_balance],
            ].map(([label, value]) => (
              <div key={label as string} className="rounded-2xl border border-cyan-200 bg-cyan-50 p-4 dark:border-cyan-400/20 dark:bg-cyan-400/10">
                <p className="text-xs font-bold uppercase tracking-wide text-cyan-700 dark:text-cyan-300">{label}</p>
                <p className="mt-1 text-xl font-black text-slate-950 dark:text-white">{formatIdr(value ?? '0')}</p>
              </div>
            ))}
          </div>

          <div className="mt-6 rounded-3xl border border-slate-200 p-4 dark:border-white/10">
            <h3 className="font-black text-slate-950 dark:text-white">Aksi akun</h3>
            {detail.user.role === 'admin' ? (
              <p className="mt-2 text-sm text-slate-500 dark:text-slate-400">
                Ini akun admin platform. Penangguhan tidak tersedia dari panel ini.
              </p>
            ) : detail.user.status === 'active' ? (
              <div className="mt-3 grid gap-3 sm:grid-cols-[1fr_auto]">
                <input
                  aria-label="Alasan penangguhan"
                  className={inputClass}
                  value={suspendReason}
                  onChange={(e) => setSuspendReason(e.target.value)}
                  placeholder="Alasan penangguhan, mis. trafik tidak valid / self-click"
                />
                <button
                  className={dangerButtonClass}
                  onClick={() => {
                    if (!suspendReason.trim()) {
                      notify('Isi alasan penangguhan terlebih dahulu.', true)
                      return
                    }
                    if (!window.confirm(`Tangguhkan akun ${detail.user.email}? Member tidak bisa login dan link-nya berhenti menghasilkan earning.`)) return
                    void act(
                      () => api(`/api/admin/users/${detail.user.id}/status`, {
                        method: 'PATCH',
                        body: jsonBody({ status: 'suspended', reason: suspendReason.trim() }),
                      }),
                      'Akun member ditangguhkan.',
                    )
                  }}
                >
                  <Ban className="h-4 w-4" /> Tangguhkan akun
                </button>
              </div>
            ) : (
              <button
                className={`${secondaryButtonClass} mt-3`}
                onClick={() => {
                  if (!window.confirm(`Aktifkan kembali akun ${detail.user.email}?`)) return
                  void act(
                    () => api(`/api/admin/users/${detail.user.id}/status`, {
                      method: 'PATCH',
                      body: jsonBody({ status: 'active', reason: '' }),
                    }),
                    'Akun member diaktifkan kembali.',
                  )
                }}
              >
                <CheckCircle2 className="h-4 w-4" /> Aktifkan kembali
              </button>
            )}
            <div className="mt-3 flex flex-wrap gap-2">
              <button
                className={secondaryButtonClass}
                disabled={detail.user.email_verified}
                onClick={() => {
                  if (!window.confirm(`Tandai email ${detail.user.email} sebagai terverifikasi secara manual?`)) return
                  void act(
                    () => api(`/api/admin/users/${detail.user.id}/verify-email`, { method: 'POST', body: jsonBody({}) }),
                    'Email member ditandai terverifikasi.',
                  )
                }}
              >
                <MailCheck className="h-4 w-4" /> Verifikasi email manual
              </button>
              <button
                className={secondaryButtonClass}
                onClick={() => {
                  if (!window.confirm(`Kirim email reset kata sandi ke ${detail.user.email}?`)) return
                  void act(
                    () => api(`/api/admin/users/${detail.user.id}/send-password-reset`, { method: 'POST', body: jsonBody({}) }),
                    'Email reset kata sandi dikirim ke member.',
                  )
                }}
              >
                <KeyRound className="h-4 w-4" /> Kirim reset kata sandi
              </button>
            </div>
          </div>

          <div className="mt-6 grid gap-6 xl:grid-cols-3">
            <div>
              <h3 className="mb-3 font-black text-slate-950 dark:text-white">Shortlink ({detail.links.length})</h3>
              {detail.links.length === 0 ? (
                <p className="text-sm text-slate-500 dark:text-slate-400">Belum ada shortlink.</p>
              ) : (
                <ul className="space-y-3">
                  {detail.links.map((link) => (
                    <li key={link.id} className="rounded-2xl border border-slate-200 p-3 dark:border-white/10">
                      <p className="truncate font-bold text-slate-900 dark:text-white">{link.title || link.code}</p>
                      <p className="break-all text-xs font-bold text-cyan-700 dark:text-cyan-300">{link.short_url}</p>
                      <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        {formatNumber(link.billable_events_count)} kandidat · {formatNumber(link.invalid_clicks_count)} invalid
                      </p>
                      <span className="mt-2 inline-block"><Badge tone={statusTone(link.status)}>{statusLabel(link.status)}</Badge></span>
                    </li>
                  ))}
                </ul>
              )}
            </div>
            <div>
              <h3 className="mb-3 font-black text-slate-950 dark:text-white">Earning terakhir ({detail.earnings.length})</h3>
              {detail.earnings.length === 0 ? (
                <p className="text-sm text-slate-500 dark:text-slate-400">Belum ada earning.</p>
              ) : (
                <ul className="space-y-3">
                  {detail.earnings.map((earning) => (
                    <li key={earning.id} className="rounded-2xl border border-slate-200 p-3 dark:border-white/10">
                      <p className="font-black text-slate-950 dark:text-white">{formatIdr(earning.amount)}</p>
                      <p className="text-xs text-slate-500 dark:text-slate-400">
                        /{earning.shortlink?.code ?? '-'} · {formatDate(earning.created_at)}
                      </p>
                      <span className="mt-2 inline-block"><Badge tone={statusTone(earning.status)}>{statusLabel(earning.status)}</Badge></span>
                    </li>
                  ))}
                </ul>
              )}
            </div>
            <div>
              <h3 className="mb-3 font-black text-slate-950 dark:text-white">Withdrawal ({detail.withdrawals.length})</h3>
              {detail.withdrawals.length === 0 ? (
                <p className="text-sm text-slate-500 dark:text-slate-400">Belum ada withdrawal.</p>
              ) : (
                <ul className="space-y-3">
                  {detail.withdrawals.map((withdrawal) => (
                    <li key={withdrawal.id} className="rounded-2xl border border-slate-200 p-3 dark:border-white/10">
                      <p className="font-black text-slate-950 dark:text-white">{formatIdr(withdrawal.net_amount)}</p>
                      <p className="text-xs text-slate-500 dark:text-slate-400">
                        {withdrawal.provider} · {formatDate(withdrawal.created_at)}
                      </p>
                      <span className="mt-2 inline-block"><Badge tone={statusTone(withdrawal.status)}>{statusLabel(withdrawal.status)}</Badge></span>
                    </li>
                  ))}
                </ul>
              )}
            </div>
          </div>
        </Card>
      )}
    </>
  )
}

/* ---------------- Link ---------------- */

function LinksSection({ notify, refreshOverview }: SectionProps) {
  const [search, setSearch] = useState('')
  const [status, setStatus] = useState('')
  const [links, setLinks] = useState<Shortlink[]>([])
  const [loading, setLoading] = useState(true)
  const debouncedSearch = useDebounced(search)

  const load = useCallback(async () => {
    setLoading(true)
    try {
      const response = await api<Shortlink[]>(withQuery('/api/admin/shortlinks', { search: debouncedSearch, status }))
      setLinks(response.data)
    } catch (err) {
      notify(errMsg(err, 'Daftar shortlink gagal dimuat.'), true)
    } finally {
      setLoading(false)
    }
  }, [debouncedSearch, status, notify])

  useEffect(() => {
    void load()
  }, [load])

  async function setLinkStatus(link: Shortlink, next: Shortlink['status'], success: string) {
    try {
      await api(`/api/admin/shortlinks/${link.id}/status`, { method: 'PATCH', body: jsonBody({ status: next }) })
      notify(success)
      await load()
      await refreshOverview()
    } catch (err) {
      notify(errMsg(err, 'Status shortlink gagal diubah.'), true)
    }
  }

  return (
    <Card>
      <h2 className="mb-1 text-lg font-black text-slate-950 dark:text-white">Semua shortlink member</h2>
      <p className="mb-5 text-sm text-slate-500 dark:text-slate-400">
        Moderasi link bermasalah: nonaktifkan, tandai untuk ditinjau, atau aktifkan kembali.
      </p>
      <FilterBar>
        <SearchField value={search} onChange={setSearch} label="Cari shortlink" placeholder="Cari kode, judul, tujuan, atau pemilik..." />
        <select aria-label="Filter status link" className={inputClass} value={status} onChange={(e) => setStatus(e.target.value)}>
          <option value="">Semua status</option>
          <option value="active">Aktif</option>
          <option value="flagged">Ditandai</option>
          <option value="disabled">Nonaktif</option>
        </select>
      </FilterBar>

      {loading ? (
        <Loading label="Memuat shortlink..." />
      ) : links.length === 0 ? (
        <EmptyState title="Tidak ada shortlink yang cocok" description="Ubah kata kunci atau filter status." />
      ) : (
        <div className="divide-y divide-slate-100 dark:divide-white/10">
          {links.map((link) => (
            <div key={link.id} className="flex flex-col gap-3 py-4 lg:flex-row lg:items-center lg:justify-between">
              <div className="min-w-0">
                <p className="truncate font-black text-slate-950 dark:text-white">{link.title || link.code}</p>
                <p className="break-all text-sm font-bold text-cyan-700 dark:text-cyan-300">{link.short_url}</p>
                <p className="break-all text-sm text-slate-500 dark:text-slate-400">{link.destination_url}</p>
                <p className="mt-1 text-xs text-slate-400">
                  Pemilik {link.owner ? `${link.owner.name} (${link.owner.email})` : '-'} ·{' '}
                  {formatNumber(link.raw_visits_count)} raw · {formatNumber(link.valid_clicks_count)} valid ·{' '}
                  {formatNumber(link.invalid_clicks_count)} invalid · {formatNumber(link.billable_events_count)} kandidat ·{' '}
                  Dibuat {formatDate(link.created_at)}
                </p>
              </div>
              <div className="flex flex-wrap items-center gap-2">
                <Badge tone={statusTone(link.status)}>{statusLabel(link.status)}</Badge>
                {link.status !== 'active' && (
                  <button className={secondaryButtonClass} onClick={() => void setLinkStatus(link, 'active', 'Shortlink diaktifkan.')}>
                    Aktifkan
                  </button>
                )}
                {link.status !== 'flagged' && (
                  <button className={secondaryButtonClass} onClick={() => void setLinkStatus(link, 'flagged', 'Shortlink ditandai untuk ditinjau.')}>
                    <Flag className="h-4 w-4" /> Tandai
                  </button>
                )}
                {link.status !== 'disabled' && (
                  <button
                    className={dangerButtonClass}
                    onClick={() => {
                      if (!window.confirm(`Nonaktifkan shortlink /${link.code}? Pengunjung tidak bisa lagi melewatinya.`)) return
                      void setLinkStatus(link, 'disabled', 'Shortlink dinonaktifkan.')
                    }}
                  >
                    <Ban className="h-4 w-4" /> Nonaktifkan
                  </button>
                )}
              </div>
            </div>
          ))}
        </div>
      )}
    </Card>
  )
}

/* ---------------- Iklan ---------------- */

const AD_TYPES: Array<{ id: AdType; label: string }> = [
  { id: 'banner', label: 'Banner' },
  { id: 'native', label: 'Native banner' },
  { id: 'social_bar', label: 'Social bar' },
  { id: 'vignette', label: 'Vignette (layar penuh)' },
  { id: 'in_page_push', label: 'In-Page Push' },
  { id: 'interstitial', label: 'Interstitial' },
  { id: 'popunder', label: 'Popunder' },
  { id: 'direct_link', label: 'Direct Link/Smartlink' },
  { id: 'iframe', label: 'Iframe' },
  { id: 'script', label: 'Script umum' },
  { id: 'html_sponsor', label: 'HTML sponsor langsung' },
]

const AD_POSITIONS: Array<{ id: AdPosition; label: string }> = [
  { id: 'top', label: 'Atas' },
  { id: 'middle', label: 'Tengah' },
  { id: 'bottom', label: 'Bawah' },
  { id: 'sticky_bottom', label: 'Menempel di bawah (sticky)' },
  { id: 'sidebar', label: 'Samping (sidebar)' },
]

const AD_PLATFORMS = ['Adsterra', 'Monetag', 'HilltopAds', 'Clickadu', 'Sponsor langsung', 'Lainnya']

function adTypeLabel(type: string): string {
  return AD_TYPES.find((item) => item.id === type)?.label ?? type
}

function adPositionLabel(position: string): string {
  return AD_POSITIONS.find((item) => item.id === position)?.label ?? position
}

interface AdSlotForm {
  name: string
  platform: string
  platformCustom: string
  ad_type: AdType
  position: AdPosition
  render_mode: AdRenderMode
  code: string
  is_active: boolean
  sort_order: string
  notes: string
}

const EMPTY_AD_FORM: AdSlotForm = {
  name: '',
  platform: 'Adsterra',
  platformCustom: '',
  ad_type: 'banner',
  position: 'middle',
  render_mode: 'page_script',
  code: '',
  is_active: true,
  sort_order: '0',
  notes: '',
}

function AdsSection({ notify, refreshOverview }: SectionProps) {
  const [slots, setSlots] = useState<AdSlot[]>([])
  const [placement, setPlacement] = useState<AdPlacement>('landing')
  const [loading, setLoading] = useState(true)
  const [form, setForm] = useState<AdSlotForm>(EMPTY_AD_FORM)
  const [editingId, setEditingId] = useState<string | null>(null)
  const [showForm, setShowForm] = useState(false)
  const [saving, setSaving] = useState(false)
  const [preset, setPreset] = useState<AdPresetItem[]>([])
  const [creatingPreset, setCreatingPreset] = useState(false)

  const load = useCallback(async () => {
    setLoading(true)
    try {
      const response = await api<AdSlot[]>('/api/admin/ad-slots')
      setSlots(response.data)
      const meta = response.meta as { preset?: AdPresetItem[] } | undefined
      setPreset(meta?.preset ?? [])
    } catch (err) {
      notify(errMsg(err, 'Slot iklan gagal dimuat.'), true)
    } finally {
      setLoading(false)
    }
  }, [notify])

  useEffect(() => {
    void load()
  }, [load])

  const counts = useMemo(() => {
    const map = new Map<AdPlacement, { active: number; total: number }>()
    for (const item of PLACEMENTS) map.set(item.id, { active: 0, total: 0 })
    for (const slot of slots) {
      const entry = map.get(slot.placement)
      if (!entry) continue
      entry.total += 1
      if (slot.is_active) entry.active += 1
    }
    return map
  }, [slots])

  const placementSlots = slots
    .filter((slot) => slot.placement === placement)
    .sort((a, b) => a.sort_order - b.sort_order || a.name.localeCompare(b.name))

  const activeOthers = placementSlots.filter((slot) => slot.is_active && slot.id !== editingId).length
  const placementFull = activeOthers >= MAX_ACTIVE_PER_PLACEMENT

  function startNew() {
    setEditingId(null)
    setForm(EMPTY_AD_FORM)
    setShowForm(true)
  }

  function startEdit(slot: AdSlot) {
    const known = AD_PLATFORMS.includes(slot.platform)
    setEditingId(slot.id)
    setPlacement(slot.placement)
    setForm({
      name: slot.name,
      platform: known ? slot.platform : 'Lainnya',
      platformCustom: known ? '' : slot.platform,
      ad_type: slot.ad_type,
      position: slot.position,
      render_mode: slot.render_mode,
      code: slot.code,
      is_active: slot.is_active,
      sort_order: String(slot.sort_order),
      notes: slot.notes ?? '',
    })
    setShowForm(true)
  }

  function payloadFromForm() {
    return {
      placement,
      name: form.name.trim(),
      platform: form.platform === 'Lainnya' ? form.platformCustom.trim() : form.platform,
      ad_type: form.ad_type,
      position: form.position,
      render_mode: form.render_mode,
      code: form.code,
      is_active: form.is_active,
      sort_order: Number(form.sort_order || 0),
      notes: form.notes.trim() || null,
    }
  }

  async function save(event: FormEvent) {
    event.preventDefault()
    const payload = payloadFromForm()
    if (!payload.name) return notify('Nama slot wajib diisi.', true)
    if (!payload.platform) return notify('Platform iklan wajib diisi.', true)
    if (!payload.code.trim()) return notify('Kode/script iklan wajib ditempel.', true)
    if (payload.is_active && placementFull) {
      const proceed = window.confirm(
        `Placement ${placementLabel(placement)} sudah punya ${activeOthers}/${MAX_ACTIVE_PER_PLACEMENT} slot aktif. ` +
          'Backend akan menolak slot aktif keempat (422). Tetap coba simpan? Nonaktifkan slot lain dulu bila ingin slot ini aktif.',
      )
      if (!proceed) return
    }
    setSaving(true)
    try {
      if (editingId) {
        await api(`/api/admin/ad-slots/${editingId}`, { method: 'PATCH', body: jsonBody(payload) })
        notify(`Slot iklan "${payload.name}" diperbarui.`)
      } else {
        await api('/api/admin/ad-slots', { method: 'POST', body: jsonBody(payload) })
        notify(`Slot iklan "${payload.name}" ditambahkan di placement ${placementLabel(placement)}.`)
      }
      setShowForm(false)
      setEditingId(null)
      setForm(EMPTY_AD_FORM)
      await load()
      await refreshOverview()
    } catch (err) {
      // Error 422 backend ditampilkan apa adanya.
      notify(errMsg(err, 'Slot iklan gagal disimpan.'), true)
    } finally {
      setSaving(false)
    }
  }

  async function createPreset() {
    setCreatingPreset(true)
    try {
      const response = await api<{ created_count: number; skipped_count: number }>('/api/admin/ad-slots/preset', {
        method: 'POST',
        body: jsonBody({}),
      })
      notify(
        response.message ??
          `Preset dibuat: ${response.data.created_count} slot baru, ${response.data.skipped_count} dilewati.`,
      )
      await load()
      await refreshOverview()
    } catch (err) {
      notify(errMsg(err, 'Preset iklan gagal dibuat.'), true)
    } finally {
      setCreatingPreset(false)
    }
  }

  async function toggleActive(slot: AdSlot) {
    if (!slot.is_active && slot.is_placeholder) {
      notify('Slot preset belum bisa diaktifkan: klik Edit, tempel script asli penyedia menggantikan placeholder, lalu aktifkan.', true)
      return
    }
    const activeCount = slots.filter((item) => item.placement === slot.placement && item.is_active).length
    if (!slot.is_active && activeCount >= MAX_ACTIVE_PER_PLACEMENT) {
      const proceed = window.confirm(
        `Placement ${placementLabel(slot.placement)} sudah ${activeCount}/${MAX_ACTIVE_PER_PLACEMENT} aktif. ` +
          'Mengaktifkan slot ini akan ditolak backend (422). Tetap coba?',
      )
      if (!proceed) return
    }
    try {
      await api(`/api/admin/ad-slots/${slot.id}`, {
        method: 'PATCH',
        body: jsonBody({
          placement: slot.placement,
          name: slot.name,
          platform: slot.platform,
          ad_type: slot.ad_type,
          position: slot.position,
          render_mode: slot.render_mode,
          code: slot.code,
          is_active: !slot.is_active,
          sort_order: slot.sort_order,
          notes: slot.notes,
        }),
      })
      notify(slot.is_active ? `Slot "${slot.name}" dinonaktifkan.` : `Slot "${slot.name}" diaktifkan.`)
      await load()
      await refreshOverview()
    } catch (err) {
      notify(errMsg(err, 'Status slot gagal diubah.'), true)
    }
  }

  async function remove(slot: AdSlot) {
    if (!window.confirm(`Hapus slot iklan "${slot.name}" dari placement ${placementLabel(slot.placement)}? Tindakan ini tidak bisa dibatalkan.`)) return
    try {
      await api(`/api/admin/ad-slots/${slot.id}`, { method: 'DELETE' })
      notify(`Slot iklan "${slot.name}" dihapus.`)
      if (editingId === slot.id) {
        setShowForm(false)
        setEditingId(null)
      }
      await load()
      await refreshOverview()
    } catch (err) {
      notify(errMsg(err, 'Slot iklan gagal dihapus.'), true)
    }
  }

  return (
    <>
      <Card>
        <div className="flex flex-wrap items-start justify-between gap-3">
          <div>
            <h2 className="text-lg font-black text-slate-950 dark:text-white">Slot iklan per placement</h2>
            <p className="mt-1 max-w-2xl text-sm leading-6 text-slate-500 dark:text-slate-400">
              Tempel script dari jaringan iklan (Adsterra, Monetag, HilltopAds, Clickadu) atau HTML sponsor langsung.
              Setiap placement maksimal {MAX_ACTIVE_PER_PLACEMENT} slot aktif.
            </p>
          </div>
          <div className="flex flex-wrap gap-2">
            <a
              className={secondaryButtonClass}
              href={backendUrl(`/preview-iklan/${placement}`)}
              target="_blank"
              rel="noreferrer"
            >
              <Eye className="h-4 w-4" /> Pratinjau {placementLabel(placement)}
            </a>
            <button className={primaryButtonClass} onClick={startNew}>
              <Plus className="h-4 w-4" /> Tambah slot
            </button>
          </div>
        </div>

        <div className="mt-5 rounded-3xl border border-cyan-200 bg-cyan-50 p-4 dark:border-cyan-400/20 dark:bg-cyan-400/10">
          <div className="flex flex-wrap items-start justify-between gap-3">
            <div className="min-w-0">
              <h3 className="font-black text-slate-950 dark:text-white">Preset rekomendasi 4 halaman + landing</h3>
              <p className="mt-1 max-w-2xl text-sm leading-6 text-slate-600 dark:text-slate-300">
                Satu klik membuat 11 slot nonaktif siap tempel script: Artikel 1 Monetag Popunder + Adsterra Social Bar
                + Native Banner, Artikel 2 Monetag Vignette + In-Page Push + Adsterra Native Banner, Artikel 3 Monetag
                In-Page Push + Adsterra Social Bar + Native Banner, Final Adsterra Direct Link/Smartlink sebagai slot
                sponsor terpisah dari tombol tujuan, dan Landing tepat 1 Monetag Popunder skala ringan (frequency cap
                paling ringan, disarankan maksimal 1 kali per pengunjung per 24 jam). HilltopAds tidak dipakai di preset
                ini, tetapi tetap bisa dipilih manual. Slot yang sudah ada tidak ditimpa, dan slot preset tidak bisa
                diaktifkan sebelum script asli ditempel.
              </p>
            </div>
            <button className={primaryButtonClass} disabled={creatingPreset} onClick={() => void createPreset()}>
              <Plus className="h-4 w-4" /> {creatingPreset ? 'Membuat preset...' : 'Buat preset rekomendasi'}
            </button>
          </div>
          {preset.length > 0 && (
            <div className="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
              {PLACEMENTS.map((placementItem) => {
                const items = preset.filter((item) => item.placement === placementItem.id)
                if (items.length === 0) return null
                return (
                  <div key={placementItem.id} className="rounded-2xl bg-white p-3 dark:bg-white/5">
                    <p className="text-sm font-extrabold text-slate-950 dark:text-white">{placementItem.label}</p>
                    <ul className="mt-2 space-y-1.5">
                      {items.map((item) => (
                        <li key={item.name} className="flex items-center justify-between gap-2 text-xs">
                          <span className="min-w-0 truncate font-bold text-slate-600 dark:text-slate-300">
                            {item.platform} · {adTypeLabel(item.ad_type)}
                          </span>
                          <Badge
                            tone={
                              item.status === 'active'
                                ? 'green'
                                : item.status === 'filled'
                                  ? 'cyan'
                                  : item.status === 'awaiting_script'
                                    ? 'sky'
                                    : 'slate'
                            }
                          >
                            {item.status === 'active'
                              ? 'Aktif'
                              : item.status === 'filled'
                                ? 'Script terisi'
                                : item.status === 'awaiting_script'
                                  ? 'Menunggu script'
                                  : 'Belum dibuat'}
                          </Badge>
                        </li>
                      ))}
                    </ul>
                  </div>
                )
              })}
            </div>
          )}
          <p className="mt-3 text-xs leading-5 text-slate-500 dark:text-slate-400">
            Cara pakai: buat preset, lalu di tiap slot klik Edit, tempel script asli dari dashboard penyedia
            menggantikan placeholder, simpan, dan aktifkan. Script asli baru menghasilkan uang setelah domain
            produksi terverifikasi di penyedia.
          </p>
        </div>

        <div className="scrollbar-thin mt-5 flex gap-2 overflow-x-auto pb-1">
          {PLACEMENTS.map((item) => {
            const count = counts.get(item.id) ?? { active: 0, total: 0 }
            return (
              <button
                key={item.id}
                onClick={() => setPlacement(item.id)}
                className={
                  placement === item.id
                    ? 'shrink-0 rounded-2xl bg-teal-600 px-4 py-3 text-left text-white shadow-lg shadow-teal-600/25'
                    : 'shrink-0 rounded-2xl border border-slate-300 bg-white px-4 py-3 text-left dark:border-white/10 dark:bg-white/5'
                }
              >
                <span className="block text-sm font-extrabold">{item.label}</span>
                <span className={`block text-xs font-bold ${placement === item.id ? 'text-teal-50' : 'text-slate-500 dark:text-slate-400'}`}>
                  {count.active}/{MAX_ACTIVE_PER_PLACEMENT} aktif · {count.total} slot
                </span>
              </button>
            )
          })}
        </div>

        <div className="mt-4 flex gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-900 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-100">
          <ShieldAlert className="mt-0.5 h-5 w-5 shrink-0" />
          <p>
            <strong>Peringatan keamanan:</strong> hanya tempel script dari penyedia iklan tepercaya yang akunnya Anda
            kendalikan. Script berjalan di browser pengunjung, jadi script jahat bisa membahayakan pengunjung dan
            reputasi domain. Jangan tempel script yang menyerupai tombol “Lanjut” atau menipu pengunjung untuk mengklik.
          </p>
        </div>

        {loading ? (
          <Loading label="Memuat slot iklan..." />
        ) : placementSlots.length === 0 ? (
          <div className="mt-5">
            <EmptyState
              title={`Belum ada slot di placement ${placementLabel(placement)}`}
              description="Klik Tambah slot, pilih platform dan jenis iklan, lalu tempel script dari jaringan iklan Anda."
            />
          </div>
        ) : (
          <div className="mt-5 grid gap-4 lg:grid-cols-2">
            {placementSlots.map((slot) => (
              <article key={slot.id} className="rounded-3xl border border-slate-200 p-4 dark:border-white/10">
                <div className="flex flex-wrap items-start justify-between gap-2">
                  <div className="min-w-0">
                    <h3 className="truncate font-black text-slate-950 dark:text-white">{slot.name}</h3>
                    <p className="text-sm text-slate-500 dark:text-slate-400">
                      {slot.platform} · {adTypeLabel(slot.ad_type)} · Posisi {adPositionLabel(slot.position)}
                    </p>
                  </div>
                  <div className="flex flex-wrap gap-1.5">
                    {slot.is_placeholder && <Badge tone="sky">Belum ada script</Badge>}
                    <Badge tone={slot.is_active ? 'green' : 'slate'}>{slot.is_active ? 'Aktif' : 'Nonaktif'}</Badge>
                  </div>
                </div>
                <p className="mt-2 text-xs font-bold text-slate-500 dark:text-slate-400">
                  Mode: {slot.render_mode === 'page_script' ? 'Script halaman' : 'Iframe terisolasi'} · Urutan {slot.sort_order}
                  {slot.notes ? ` · ${slot.notes}` : ''}
                </p>
                <pre className="mt-3 max-h-28 overflow-auto whitespace-pre-wrap break-all rounded-2xl bg-slate-950 p-3 font-mono text-[11px] leading-5 text-teal-100">
                  {slot.code}
                </pre>
                <div className="mt-3 flex flex-wrap gap-2">
                  <button className={secondaryButtonClass} onClick={() => startEdit(slot)}>
                    <Pencil className="h-4 w-4" /> Edit
                  </button>
                  <button className={secondaryButtonClass} onClick={() => void toggleActive(slot)}>
                    {slot.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                  </button>
                  <button className={dangerButtonClass} onClick={() => void remove(slot)}>
                    <Trash2 className="h-4 w-4" /> Hapus
                  </button>
                </div>
              </article>
            ))}
          </div>
        )}
      </Card>

      {showForm && (
        <Card className="mt-5">
          <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 className="text-lg font-black text-slate-950 dark:text-white">
                {editingId ? 'Edit slot iklan' : 'Tambah slot iklan'} — {placementLabel(placement)}
              </h2>
              <p className="text-sm text-slate-500 dark:text-slate-400">
                Placement ini saat ini {counts.get(placement)?.active ?? 0}/{MAX_ACTIVE_PER_PLACEMENT} aktif.
              </p>
            </div>
            <button
              className={secondaryButtonClass}
              onClick={() => {
                setShowForm(false)
                setEditingId(null)
              }}
            >
              <X className="h-4 w-4" /> Batal
            </button>
          </div>

          <form className="grid gap-4 md:grid-cols-2" onSubmit={save}>
            <div>
              <label className={labelClass} htmlFor="ad-name">Nama slot</label>
              <input
                id="ad-name"
                className={inputClass}
                required
                value={form.name}
                onChange={(e) => setForm({ ...form, name: e.target.value })}
                placeholder="mis. Adsterra Banner 300x250 Landing"
              />
            </div>
            <div>
              <label className={labelClass} htmlFor="ad-placement">Placement</label>
              <select
                id="ad-placement"
                className={inputClass}
                value={placement}
                onChange={(e) => setPlacement(e.target.value as AdPlacement)}
              >
                {PLACEMENTS.map((item) => (
                  <option key={item.id} value={item.id}>
                    {item.label} ({counts.get(item.id)?.active ?? 0}/{MAX_ACTIVE_PER_PLACEMENT} aktif)
                  </option>
                ))}
              </select>
            </div>
            <div>
              <label className={labelClass} htmlFor="ad-platform">Platform / jaringan iklan</label>
              <select
                id="ad-platform"
                className={inputClass}
                value={form.platform}
                onChange={(e) => setForm({ ...form, platform: e.target.value })}
              >
                {AD_PLATFORMS.map((platform) => (
                  <option key={platform} value={platform}>{platform}</option>
                ))}
              </select>
            </div>
            <div>
              <label className={labelClass} htmlFor="ad-platform-custom">Nama platform lain (bila memilih Lainnya)</label>
              <input
                id="ad-platform-custom"
                className={inputClass}
                disabled={form.platform !== 'Lainnya'}
                value={form.platformCustom}
                onChange={(e) => setForm({ ...form, platformCustom: e.target.value })}
                placeholder="mis. PropellerAds"
              />
            </div>
            <div>
              <label className={labelClass} htmlFor="ad-type">Jenis iklan</label>
              <select
                id="ad-type"
                className={inputClass}
                value={form.ad_type}
                onChange={(e) => setForm({ ...form, ad_type: e.target.value as AdType })}
              >
                {AD_TYPES.map((type) => (
                  <option key={type.id} value={type.id}>{type.label}</option>
                ))}
              </select>
            </div>
            <div>
              <label className={labelClass} htmlFor="ad-position">Posisi di halaman</label>
              <select
                id="ad-position"
                className={inputClass}
                value={form.position}
                onChange={(e) => setForm({ ...form, position: e.target.value as AdPosition })}
              >
                {AD_POSITIONS.map((position) => (
                  <option key={position.id} value={position.id}>{position.label}</option>
                ))}
              </select>
            </div>

            <fieldset className="md:col-span-2">
              <legend className={labelClass}>Mode render</legend>
              <div className="grid gap-3 md:grid-cols-2">
                <label
                  className={`cursor-pointer rounded-2xl border p-4 ${
                    form.render_mode === 'page_script'
                      ? 'border-cyan-500 bg-cyan-50 dark:bg-cyan-400/10'
                      : 'border-slate-200 dark:border-white/10'
                  }`}
                >
                  <span className="flex items-center gap-2 font-extrabold text-slate-950 dark:text-white">
                    <input
                      type="radio"
                      name="render-mode"
                      checked={form.render_mode === 'page_script'}
                      onChange={() => setForm({ ...form, render_mode: 'page_script' })}
                    />
                    Script halaman
                  </span>
                  <span className="mt-1 block text-sm leading-6 text-slate-500 dark:text-slate-400">
                    Untuk jaringan iklan seperti Adsterra/Monetag (banner, native, social bar, vignette, popunder).
                    Script dimuat langsung di halaman pengunjung.
                  </span>
                </label>
                <label
                  className={`cursor-pointer rounded-2xl border p-4 ${
                    form.render_mode === 'iframe'
                      ? 'border-cyan-500 bg-cyan-50 dark:bg-cyan-400/10'
                      : 'border-slate-200 dark:border-white/10'
                  }`}
                >
                  <span className="flex items-center gap-2 font-extrabold text-slate-950 dark:text-white">
                    <input
                      type="radio"
                      name="render-mode"
                      checked={form.render_mode === 'iframe'}
                      onChange={() => setForm({ ...form, render_mode: 'iframe' })}
                    />
                    Iframe terisolasi
                  </span>
                  <span className="mt-1 block text-sm leading-6 text-slate-500 dark:text-slate-400">
                    Untuk HTML/banner sponsor langsung. Kode berjalan terpisah di dalam iframe sehingga tidak
                    mengganggu tampilan dan tombol halaman utama.
                  </span>
                </label>
              </div>
            </fieldset>

            <div className="md:col-span-2">
              <label className={labelClass} htmlFor="ad-code">Tempel script / kode iklan</label>
              <textarea
                id="ad-code"
                className={`${inputClass} min-h-44 font-mono text-xs leading-5`}
                required
                value={form.code}
                onChange={(e) => setForm({ ...form, code: e.target.value })}
                placeholder={'<script type="text/javascript">\n  atOptions = { ... };\n</script>\n<script src="//..."></script>'}
                spellCheck={false}
              />
              <p className="mt-2 text-xs leading-5 text-slate-500 dark:text-slate-400">
                Salin persis kode dari dashboard jaringan iklan. Jangan mengubah ID/zone di dalam script.
              </p>
            </div>

            <div>
              <label className={labelClass} htmlFor="ad-sort">Urutan tampil</label>
              <input
                id="ad-sort"
                className={inputClass}
                type="number"
                step="1"
                value={form.sort_order}
                onChange={(e) => setForm({ ...form, sort_order: e.target.value })}
              />
              <p className="mt-2 text-xs text-slate-500 dark:text-slate-400">Angka kecil tampil lebih dulu.</p>
            </div>
            <div>
              <label className={labelClass} htmlFor="ad-notes">Catatan internal</label>
              <input
                id="ad-notes"
                className={inputClass}
                value={form.notes}
                onChange={(e) => setForm({ ...form, notes: e.target.value })}
                placeholder="mis. zone 123456, dibuat 28 Des"
              />
            </div>

            <div className="md:col-span-2">
              <Toggle
                label="Slot aktif"
                hint={`Placement ${placementLabel(placement)}: ${activeOthers}/${MAX_ACTIVE_PER_PLACEMENT} slot aktif lain. Slot nonaktif tersimpan tapi tidak ditampilkan ke pengunjung.`}
                checked={form.is_active}
                onChange={(value) => setForm({ ...form, is_active: value })}
              />
              {form.is_active && placementFull && (
                <p className="mt-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm font-semibold leading-6 text-red-800 dark:border-red-400/20 dark:bg-red-400/10 dark:text-red-100">
                  Placement ini sudah penuh ({activeOthers}/{MAX_ACTIVE_PER_PLACEMENT} aktif). Menyimpan slot ini dalam
                  keadaan aktif akan ditolak backend. Nonaktifkan slot lain dulu, atau simpan slot ini sebagai nonaktif.
                </p>
              )}
            </div>

            <div className="flex flex-wrap gap-2 md:col-span-2">
              <button className={primaryButtonClass} disabled={saving}>
                {saving ? 'Menyimpan...' : editingId ? 'Simpan perubahan slot' : 'Tambah slot iklan'}
              </button>
              <a
                className={secondaryButtonClass}
                href={backendUrl(`/preview-iklan/${placement}`)}
                target="_blank"
                rel="noreferrer"
              >
                <Eye className="h-4 w-4" /> Pratinjau placement ini
              </a>
            </div>
          </form>
        </Card>
      )}
    </>
  )
}

/* ---------------- Artikel ---------------- */

function ArticlesSection({ notify, refreshOverview }: SectionProps) {
  const [articles, setArticles] = useState<Article[]>([])
  const [loading, setLoading] = useState(true)

  const load = useCallback(async () => {
    setLoading(true)
    try {
      const response = await api<Article[]>('/api/admin/articles')
      setArticles([...response.data].sort((a, b) => a.stage - b.stage))
    } catch (err) {
      notify(errMsg(err, 'Artikel gagal dimuat.'), true)
    } finally {
      setLoading(false)
    }
  }, [notify])

  useEffect(() => {
    void load()
  }, [load])

  if (loading) return <Loading label="Memuat artikel..." />
  if (articles.length === 0) {
    return (
      <EmptyState
        title="Belum ada artikel tahap 1–3"
        description="Backend belum menyediakan artikel. Setelah artikel dibuat di server, form editnya akan muncul di sini."
      />
    )
  }

  return (
    <>
      <Card className="mb-5">
        <h2 className="text-lg font-black text-slate-950 dark:text-white">Artikel bertahap untuk pengunjung</h2>
        <p className="mt-1 max-w-3xl text-sm leading-6 text-slate-500 dark:text-slate-400">
          Pengunjung membaca artikel tahap demi tahap sebelum sampai ke tautan tujuan. Jumlah tahap yang dipakai diatur
          di tab Pengaturan. Tulis artikel yang benar-benar bermanfaat — jangan artikel asal panjang demi iklan.
        </p>
      </Card>
      <div className="grid gap-5 xl:grid-cols-3">
        {articles.map((article) => (
          <ArticleCard key={article.id} article={article} notify={notify} onSaved={async () => {
            await load()
            await refreshOverview()
          }} />
        ))}
      </div>
    </>
  )
}

function ArticleCard({
  article,
  notify,
  onSaved,
}: {
  article: Article
  notify: Notify
  onSaved: () => Promise<void>
}) {
  const [form, setForm] = useState({
    title: article.title,
    slug: article.slug,
    excerpt: article.excerpt ?? '',
    body: article.body,
    cover_url: article.cover_url ?? '',
    author_name: article.author_name ?? '',
    is_published: article.is_published,
  })
  const [saving, setSaving] = useState(false)
  // Tepat 2 opsi sampul: upload gambar atau URL gambar.
  const isUploadedCover = (article.cover_url ?? '').includes('/storage/article-covers/')
  const [coverMode, setCoverMode] = useState<'upload' | 'url'>(isUploadedCover || !article.cover_url ? 'upload' : 'url')
  const [coverFile, setCoverFile] = useState<File | null>(null)
  const [coverPreview, setCoverPreview] = useState<string | null>(null)
  const [coverBroken, setCoverBroken] = useState(false)
  const [coverBusy, setCoverBusy] = useState(false)

  function pickCoverFile(file: File | null) {
    setCoverFile(file)
    setCoverBroken(false)
    setCoverPreview((old) => {
      if (old) URL.revokeObjectURL(old)
      return file ? URL.createObjectURL(file) : null
    })
  }

  async function uploadCover() {
    if (!coverFile) return
    setCoverBusy(true)
    try {
      const body = new FormData()
      body.append('cover', coverFile)
      const response = await api<Article>(`/api/admin/articles/${article.id}/cover`, { method: 'POST', body })
      setForm({ ...form, cover_url: response.data.cover_url ?? '' })
      pickCoverFile(null)
      notify(`Sampul artikel tahap ${article.stage} terupload.`)
      await onSaved()
    } catch (err) {
      notify(errMsg(err, 'Upload sampul gagal.'), true)
    } finally {
      setCoverBusy(false)
    }
  }

  async function deleteCover() {
    if (!window.confirm(`Hapus gambar sampul artikel tahap ${article.stage}?`)) return
    setCoverBusy(true)
    try {
      await api(`/api/admin/articles/${article.id}/cover`, { method: 'DELETE' })
      setForm({ ...form, cover_url: '' })
      pickCoverFile(null)
      notify(`Sampul artikel tahap ${article.stage} dihapus.`)
      await onSaved()
    } catch (err) {
      notify(errMsg(err, 'Sampul gagal dihapus.'), true)
    } finally {
      setCoverBusy(false)
    }
  }

  async function save(event: FormEvent) {
    event.preventDefault()
    setSaving(true)
    try {
      await api(`/api/admin/articles/${article.id}`, {
        method: 'PATCH',
        body: jsonBody({
          title: form.title.trim(),
          slug: form.slug.trim(),
          excerpt: form.excerpt.trim() || null,
          body: form.body,
          cover_url: coverMode === 'url' ? form.cover_url.trim() || null : article.cover_url,
          author_name: form.author_name.trim() || null,
          is_published: form.is_published,
        }),
      })
      notify(`Artikel tahap ${article.stage} disimpan${form.is_published ? ' dan diterbitkan' : ' sebagai draf'}.`)
      await onSaved()
    } catch (err) {
      notify(errMsg(err, 'Artikel gagal disimpan.'), true)
    } finally {
      setSaving(false)
    }
  }

  return (
    <Card>
      <div className="mb-4 flex items-center justify-between gap-2">
        <h3 className="flex items-center gap-2 font-black text-slate-950 dark:text-white">
          <FileText className="h-5 w-5 text-cyan-600 dark:text-cyan-300" /> Tahap {article.stage}
        </h3>
        <Badge tone={article.is_published ? 'green' : 'slate'}>
          {article.is_published ? 'Terbit' : 'Draf'}
        </Badge>
      </div>
      {article.published_at && (
        <p className="mb-4 text-xs text-slate-400">Terbit {formatDate(article.published_at)}</p>
      )}
      <form className="space-y-4" onSubmit={save}>
        <div>
          <label className={labelClass} htmlFor={`article-title-${article.id}`}>Judul</label>
          <input
            id={`article-title-${article.id}`}
            className={inputClass}
            required
            value={form.title}
            onChange={(e) => setForm({ ...form, title: e.target.value })}
          />
        </div>
        <div>
          <label className={labelClass} htmlFor={`article-slug-${article.id}`}>Slug URL</label>
          <input
            id={`article-slug-${article.id}`}
            className={inputClass}
            required
            value={form.slug}
            onChange={(e) => setForm({ ...form, slug: e.target.value })}
            placeholder="judul-artikel-anda"
          />
        </div>
        <div>
          <label className={labelClass} htmlFor={`article-excerpt-${article.id}`}>Ringkasan (excerpt)</label>
          <textarea
            id={`article-excerpt-${article.id}`}
            className={`${inputClass} min-h-20`}
            value={form.excerpt}
            onChange={(e) => setForm({ ...form, excerpt: e.target.value })}
            placeholder="Satu-dua kalimat pembuka yang membuat pengunjung ingin membaca."
          />
        </div>
        <div>
          <label className={labelClass} htmlFor={`article-body-${article.id}`}>Isi artikel</label>
          <textarea
            id={`article-body-${article.id}`}
            className={`${inputClass} min-h-64 leading-6`}
            required
            value={form.body}
            onChange={(e) => setForm({ ...form, body: e.target.value })}
            placeholder={'Paragraf pembuka...\n\n## Subjudul bagian\n\nParagraf berikutnya...'}
          />
          <p className="mt-2 text-xs leading-5 text-slate-500 dark:text-slate-400">
            Pisahkan paragraf dengan satu baris kosong. Awali subjudul dengan <code>## </code>, contoh:{' '}
            <code>## Cara memulainya</code>.
          </p>
        </div>
        <div>
          <span className={labelClass}>Gambar sampul</span>
          <div className="grid grid-cols-2 gap-2" role="radiogroup" aria-label="Opsi gambar sampul">
            {([
              { value: 'upload', label: 'Upload gambar' },
              { value: 'url', label: 'URL gambar' },
            ] as const).map((option) => (
              <button
                key={option.value}
                type="button"
                role="radio"
                aria-checked={coverMode === option.value}
                onClick={() => { setCoverMode(option.value); setCoverBroken(false) }}
                className={`rounded-2xl border px-3 py-2.5 text-sm font-black transition ${coverMode === option.value ? 'border-cyan-600 bg-cyan-600 text-white dark:border-cyan-400 dark:bg-cyan-500' : 'border-slate-200 bg-white text-slate-600 hover:border-cyan-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300'}`}
              >
                {option.label}
              </button>
            ))}
          </div>

          {coverMode === 'upload' ? (
            <div className="mt-3 space-y-3">
              <label className={`${secondaryButtonClass} flex w-full cursor-pointer items-center justify-center gap-2`}>
                <ImagePlus className="h-4 w-4" />
                {coverFile ? coverFile.name : 'Pilih gambar dari komputer/HP'}
                <input
                  type="file"
                  accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                  className="sr-only"
                  onChange={(e) => pickCoverFile(e.target.files?.[0] ?? null)}
                />
              </label>
              <p className="text-xs leading-5 text-slate-500 dark:text-slate-400">
                JPG, PNG, atau WebP, maksimal 5 MB. Pratinjau tampil sebelum diupload.
              </p>
              {coverFile && (
                <button type="button" className={`${primaryButtonClass} w-full`} disabled={coverBusy} onClick={() => void uploadCover()}>
                  {coverBusy ? 'Mengupload...' : 'Upload gambar ini'}
                </button>
              )}
            </div>
          ) : (
            <div className="mt-3">
              <label className={labelClass} htmlFor={`article-cover-${article.id}`}>URL gambar sampul</label>
              <input
                id={`article-cover-${article.id}`}
                className={inputClass}
                type="url"
                value={form.cover_url}
                onChange={(e) => { setForm({ ...form, cover_url: e.target.value }); setCoverBroken(false) }}
                placeholder="https://.../sampul.jpg"
              />
              <p className="mt-2 text-xs leading-5 text-slate-500 dark:text-slate-400">
                Harus alamat file gambar langsung berakhiran .jpg, .png, atau .webp — bukan halaman
                pencarian gambar. Klik kanan gambarnya lalu pilih &quot;Salin alamat gambar&quot;.
              </p>
            </div>
          )}

          {(coverPreview || form.cover_url) && !coverBroken ? (
            <img
              src={coverPreview ?? form.cover_url}
              alt={`Sampul artikel tahap ${article.stage}`}
              className="mt-3 aspect-video w-full rounded-2xl object-cover"
              loading="lazy"
              onError={() => setCoverBroken(true)}
            />
          ) : (coverPreview || form.cover_url) ? (
            <div className="mt-3 flex aspect-video w-full flex-col items-center justify-center gap-2 rounded-2xl border border-dashed border-slate-300 bg-sky-50 text-sm font-bold text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
              <img src="/logo-dinozlink.svg" alt="" className="h-14 w-auto object-contain" />
              Sampul belum tersedia
            </div>
          ) : null}

          {article.cover_url && (
            <button type="button" className={`${dangerButtonClass} mt-3 w-full`} disabled={coverBusy} onClick={() => void deleteCover()}>
              Hapus sampul
            </button>
          )}
        </div>
        <div>
          <label className={labelClass} htmlFor={`article-author-${article.id}`}>Nama penulis</label>
          <input
            id={`article-author-${article.id}`}
            className={inputClass}
            value={form.author_name}
            onChange={(e) => setForm({ ...form, author_name: e.target.value })}
            placeholder="Tim DinozLink"
          />
        </div>
        <Toggle
          label="Terbitkan artikel"
          hint="Artikel draf tidak ditampilkan ke pengunjung."
          checked={form.is_published}
          onChange={(value) => setForm({ ...form, is_published: value })}
        />
        <button className={`${primaryButtonClass} w-full`} disabled={saving}>
          {saving ? 'Menyimpan...' : `Simpan artikel tahap ${article.stage}`}
        </button>
      </form>
    </Card>
  )
}

/* ---------------- Earning ---------------- */

function EarningsSection({
  overview,
  notify,
  refreshOverview,
}: SectionProps & { overview: AdminOverview }) {
  const [status, setStatus] = useState('')
  const [earnings, setEarnings] = useState<AdminEarning[]>([])
  const [loading, setLoading] = useState(true)

  const load = useCallback(async () => {
    setLoading(true)
    try {
      const response = await api<AdminEarning[]>(withQuery('/api/admin/earnings', { status }))
      setEarnings(response.data)
    } catch (err) {
      notify(errMsg(err, 'Daftar earning gagal dimuat.'), true)
    } finally {
      setLoading(false)
    }
  }, [status, notify])

  useEffect(() => {
    void load()
  }, [load])

  async function confirm(userId?: string, label?: string) {
    const question = userId
      ? `Konfirmasi semua earning pending (sudah direkonsiliasi) milik ${label ?? 'member ini'}? Saldo pending-nya berpindah ke saldo tersedia.`
      : 'Konfirmasi SEMUA earning pending semua member? Hanya earning yang sudah lolos rekonsiliasi pendapatan provider yang terkonfirmasi; klik kandidat yang menunggu rekonsiliasi tidak ikut.'
    if (!window.confirm(question)) return
    try {
      await api('/api/admin/earnings/confirm', {
        method: 'POST',
        body: jsonBody(userId ? { user_id: userId } : {}),
      })
      notify(userId ? `Earning pending ${label ?? 'member'} dikonfirmasi.` : 'Semua earning pending hasil rekonsiliasi dikonfirmasi.')
      await load()
      await refreshOverview()
    } catch (err) {
      notify(errMsg(err, 'Konfirmasi earning gagal.'), true)
    }
  }

  return (
    <Card>
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h2 className="text-lg font-black text-slate-950 dark:text-white">Earning member</h2>
          <p className="mt-1 max-w-2xl text-sm leading-6 text-slate-500 dark:text-slate-400">
            Pending hasil rekonsiliasi: {formatNumber(overview.summary.estimated_earnings_count)} record senilai{' '}
            {formatIdr(overview.summary.estimated_earnings)}. Konfirmasi memindahkan saldo pending ke saldo tersedia.
            Klik kandidat yang masih menunggu rekonsiliasi belum punya nominal dan diproses di tab Rekonsiliasi.
          </p>
        </div>
        <button
          className={primaryButtonClass}
          disabled={overview.summary.estimated_earnings_count === 0}
          onClick={() => void confirm()}
        >
          <CheckCircle2 className="h-4 w-4" /> Konfirmasi semua pending
        </button>
      </div>

      <div className="mt-5 max-w-xs">
        <select aria-label="Filter status earning" className={inputClass} value={status} onChange={(e) => setStatus(e.target.value)}>
          <option value="">Semua status</option>
          <option value="awaiting_reconciliation">Menunggu rekonsiliasi</option>
          <option value="estimated">Pending (sudah direkonsiliasi)</option>
          <option value="confirmed">Terkonfirmasi</option>
          <option value="reconciliation_rejected">Ditolak rekonsiliasi</option>
          <option value="rejected">Ditolak</option>
          <option value="reversed">Dibalikkan</option>
        </select>
      </div>

      {loading ? (
        <Loading label="Memuat earning..." />
      ) : earnings.length === 0 ? (
        <div className="mt-5">
          <EmptyState title="Tidak ada earning" description="Belum ada earning dengan status tersebut." />
        </div>
      ) : (
        <div className="mt-2 divide-y divide-slate-100 dark:divide-white/10">
          {earnings.map((earning) => (
            <div key={earning.id} className="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
              <div>
                <p className="text-lg font-black text-slate-950 dark:text-white">
                  {formatIdr(earning.amount)}{' '}
                  {Number(earning.cpm_snapshot ?? 0) > 0 && earning.status !== 'awaiting_reconciliation' && (
                    <span className="text-xs font-bold text-slate-400">CPM snapshot {formatIdr(earning.cpm_snapshot ?? 0)}</span>
                  )}
                </p>
                <p className="text-sm text-slate-500 dark:text-slate-400">
                  {earning.user ? `${earning.user.name} (${earning.user.email})` : 'Member tidak diketahui'} · Link /
                  {earning.shortlink?.code ?? '-'}
                  {earning.shortlink?.title ? ` — ${earning.shortlink.title}` : ''} · {formatDate(earning.created_at)}
                </p>
              </div>
              <div className="flex items-center gap-2">
                <Badge tone={statusTone(earning.status)}>{statusLabel(earning.status)}</Badge>
                {earning.status === 'estimated' && earning.user && (
                  <button
                    className={secondaryButtonClass}
                    onClick={() => void confirm(earning.user?.id, earning.user?.name)}
                  >
                    Konfirmasi member ini
                  </button>
                )}
              </div>
            </div>
          ))}
        </div>
      )}
    </Card>
  )
}

/* ---------------- Withdrawal ---------------- */

function WithdrawalsSection({ notify, refreshOverview }: SectionProps) {
  const [status, setStatus] = useState('')
  const [withdrawals, setWithdrawals] = useState<Withdrawal[]>([])
  const [loading, setLoading] = useState(true)

  const load = useCallback(async () => {
    setLoading(true)
    try {
      const response = await api<Withdrawal[]>(withQuery('/api/admin/withdrawals', { status }))
      setWithdrawals(response.data)
    } catch (err) {
      notify(errMsg(err, 'Daftar withdrawal gagal dimuat.'), true)
    } finally {
      setLoading(false)
    }
  }, [status, notify])

  useEffect(() => {
    void load()
  }, [load])

  async function update(withdrawal: Withdrawal, next: string, defaultNotes: string, success: string, notes: string) {
    try {
      await api(`/api/admin/withdrawals/${withdrawal.id}`, {
        method: 'PATCH',
        body: jsonBody({ status: next, admin_notes: notes.trim() || defaultNotes }),
      })
      notify(success)
      await load()
      await refreshOverview()
    } catch (err) {
      notify(errMsg(err, 'Withdrawal gagal diperbarui.'), true)
    }
  }

  return (
    <Card>
      <h2 className="mb-1 text-lg font-black text-slate-950 dark:text-white">Antrean withdrawal manual</h2>
      <p className="mb-5 text-sm text-slate-500 dark:text-slate-400">
        Transfer manual ke rekening/e-wallet member, lalu tandai dibayar. Penolakan dan kegagalan mengembalikan dana ke saldo member.
      </p>
      <div className="mb-5 max-w-xs">
        <select aria-label="Filter status withdrawal" className={inputClass} value={status} onChange={(e) => setStatus(e.target.value)}>
          <option value="">Semua status</option>
          <option value="pending">Menunggu</option>
          <option value="approved">Disetujui</option>
          <option value="processing">Diproses</option>
          <option value="paid">Dibayar</option>
          <option value="rejected">Ditolak</option>
          <option value="failed">Gagal</option>
          <option value="cancelled">Dibatalkan</option>
        </select>
      </div>

      {loading ? (
        <Loading label="Memuat withdrawal..." />
      ) : withdrawals.length === 0 ? (
        <EmptyState title="Tidak ada withdrawal" description="Belum ada pengajuan payout dengan status tersebut." />
      ) : (
        <div className="divide-y divide-slate-100 dark:divide-white/10">
          {withdrawals.map((withdrawal) => (
            <WithdrawalRow key={withdrawal.id} withdrawal={withdrawal} onUpdate={update} />
          ))}
        </div>
      )}
    </Card>
  )
}

function WithdrawalRow({
  withdrawal,
  onUpdate,
}: {
  withdrawal: Withdrawal
  onUpdate: (withdrawal: Withdrawal, next: string, defaultNotes: string, success: string, notes: string) => Promise<void>
}) {
  const [notes, setNotes] = useState(withdrawal.admin_notes ?? '')
  const confirmThen = (question: string, run: () => void) => {
    if (window.confirm(question)) run()
  }

  return (
    <div className="py-4">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <p className="text-lg font-black text-slate-950 dark:text-white">
            {formatIdr(withdrawal.net_amount)}{' '}
            <span className="text-sm font-bold text-slate-400">
              dari {formatIdr(withdrawal.amount)} · biaya {formatIdr(withdrawal.fee)}
            </span>
          </p>
          <p className="text-sm text-slate-500 dark:text-slate-400">
            {withdrawal.user ? `${withdrawal.user.name} · ${withdrawal.user.email}` : 'Member tidak diketahui'}
          </p>
          <p className="text-sm font-bold text-slate-700 dark:text-slate-200">
            {withdrawal.method === 'bank' ? 'Bank' : 'E-wallet'} {withdrawal.provider} · {withdrawal.account_name} ·{' '}
            {withdrawal.account_number ?? withdrawal.account_number_masked}
          </p>
          <p className="text-xs text-slate-400">
            Diajukan {formatDate(withdrawal.created_at)}
            {withdrawal.paid_at ? ` · Dibayar ${formatDate(withdrawal.paid_at)}` : ''}
          </p>
          {withdrawal.admin_notes && (
            <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">Catatan admin: {withdrawal.admin_notes}</p>
          )}
        </div>
        <Badge tone={statusTone(withdrawal.status)}>{statusLabel(withdrawal.status)}</Badge>
      </div>

      {['pending', 'approved', 'processing'].includes(withdrawal.status) && (
        <>
          <input
            aria-label="Catatan admin withdrawal"
            className={`${inputClass} mt-3`}
            value={notes}
            onChange={(e) => setNotes(e.target.value)}
            placeholder="Catatan admin (opsional, terlihat member), mis. bukti transfer 28 Des"
          />
          <div className="mt-3 flex flex-wrap gap-2">
            {withdrawal.status === 'pending' && (
              <>
                <button className={secondaryButtonClass} onClick={() => void onUpdate(withdrawal, 'approved', 'Withdrawal disetujui.', 'Withdrawal disetujui.', notes)}>
                  Setujui
                </button>
                <button
                  className={dangerButtonClass}
                  onClick={() => confirmThen('Tolak withdrawal ini dan kembalikan dana ke saldo member?', () =>
                    void onUpdate(withdrawal, 'rejected', 'Ditolak admin; dana dikembalikan.', 'Withdrawal ditolak dan dana dikembalikan.', notes),
                  )}
                >
                  Tolak + kembalikan dana
                </button>
              </>
            )}
            {withdrawal.status === 'approved' && (
              <button className={secondaryButtonClass} onClick={() => void onUpdate(withdrawal, 'processing', 'Withdrawal sedang diproses payout.', 'Withdrawal masuk proses payout.', notes)}>
                Mulai proses payout
              </button>
            )}
            {['approved', 'processing'].includes(withdrawal.status) && (
              <>
                <button
                  className={primaryButtonClass}
                  onClick={() => confirmThen(`Sudah transfer ${formatIdr(withdrawal.net_amount)} ke ${withdrawal.provider} ${withdrawal.account_number ?? withdrawal.account_number_masked}? Tandai dibayar hanya setelah transfer berhasil.`, () =>
                    void onUpdate(withdrawal, 'paid', 'Payout manual selesai.', 'Withdrawal ditandai dibayar.', notes),
                  )}
                >
                  Tandai sudah dibayar
                </button>
                <button
                  className={dangerButtonClass}
                  onClick={() => confirmThen('Tandai payout gagal dan kembalikan dana ke saldo member?', () =>
                    void onUpdate(withdrawal, 'failed', 'Payout gagal; dana dikembalikan.', 'Withdrawal gagal dan dana dikembalikan.', notes),
                  )}
                >
                  Gagal + kembalikan dana
                </button>
              </>
            )}
          </div>
        </>
      )}
    </div>
  )
}

/* ---------------- Laporan abuse ---------------- */

function ReportsSection({ notify, refreshOverview }: SectionProps) {
  const [status, setStatus] = useState('')
  const [reports, setReports] = useState<AbuseReport[]>([])
  const [loading, setLoading] = useState(true)

  const load = useCallback(async () => {
    setLoading(true)
    try {
      const response = await api<AbuseReport[]>(withQuery('/api/admin/abuse-reports', { status }))
      setReports(response.data)
    } catch (err) {
      notify(errMsg(err, 'Laporan abuse gagal dimuat.'), true)
    } finally {
      setLoading(false)
    }
  }, [status, notify])

  useEffect(() => {
    void load()
  }, [load])

  async function update(report: AbuseReport, payload: Record<string, unknown>, success: string) {
    try {
      await api(`/api/admin/abuse-reports/${report.id}`, { method: 'PATCH', body: jsonBody(payload) })
      notify(success)
      await load()
      await refreshOverview()
    } catch (err) {
      notify(errMsg(err, 'Laporan gagal diperbarui.'), true)
    }
  }

  return (
    <Card>
      <h2 className="mb-1 text-lg font-black text-slate-950 dark:text-white">Laporan abuse</h2>
      <p className="mb-5 text-sm text-slate-500 dark:text-slate-400">
        Laporan publik tentang tautan berbahaya atau melanggar. Selesaikan sekaligus nonaktifkan link bila terbukti.
      </p>
      <div className="mb-5 max-w-xs">
        <select aria-label="Filter status laporan" className={inputClass} value={status} onChange={(e) => setStatus(e.target.value)}>
          <option value="">Semua status</option>
          <option value="open">Terbuka</option>
          <option value="reviewing">Ditinjau</option>
          <option value="resolved">Selesai</option>
          <option value="rejected">Ditolak</option>
        </select>
      </div>

      {loading ? (
        <Loading label="Memuat laporan..." />
      ) : reports.length === 0 ? (
        <EmptyState title="Tidak ada laporan" description="Belum ada laporan dengan status tersebut." />
      ) : (
        <div className="divide-y divide-slate-100 dark:divide-white/10">
          {reports.map((report) => (
            <ReportRow key={report.id} report={report} onUpdate={update} />
          ))}
        </div>
      )}
    </Card>
  )
}

function ReportRow({
  report,
  onUpdate,
}: {
  report: AbuseReport
  onUpdate: (report: AbuseReport, payload: Record<string, unknown>, success: string) => Promise<void>
}) {
  const [notes, setNotes] = useState(report.admin_notes ?? '')

  return (
    <div className="py-4">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div className="min-w-0">
          <p className="font-black capitalize text-slate-950 dark:text-white">{report.category.replaceAll('_', ' ')}</p>
          <p className="break-all text-sm font-bold text-cyan-700 dark:text-cyan-300">{report.reported_url}</p>
          {report.shortlink && (
            <p className="break-all text-sm text-slate-500 dark:text-slate-400">
              Tujuan: {report.shortlink.destination_url} · Pemilik {report.shortlink.owner?.email ?? '-'}
            </p>
          )}
          <p className="mt-1 text-sm leading-6 text-slate-600 dark:text-slate-300">{report.description}</p>
          <p className="text-xs text-slate-400">
            {report.reporter_email ?? 'Tanpa email pelapor'} · {formatDate(report.created_at)}
          </p>
          {report.admin_notes && (
            <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">Catatan admin: {report.admin_notes}</p>
          )}
        </div>
        <Badge tone={statusTone(report.status)}>{statusLabel(report.status)}</Badge>
      </div>
      <input
        aria-label="Catatan admin laporan"
        className={`${inputClass} mt-3`}
        value={notes}
        onChange={(e) => setNotes(e.target.value)}
        placeholder="Catatan admin (opsional)"
      />
      <div className="mt-3 flex flex-wrap gap-2">
        <button className={secondaryButtonClass} onClick={() => void onUpdate(report, { status: 'reviewing', admin_notes: notes }, 'Laporan ditandai sedang ditinjau.')}>
          Sedang ditinjau
        </button>
        <button className={secondaryButtonClass} onClick={() => void onUpdate(report, { status: 'resolved', admin_notes: notes }, 'Laporan diselesaikan.')}>
          Selesaikan
        </button>
        <button
          className={dangerButtonClass}
          onClick={() => {
            if (!window.confirm('Selesaikan laporan ini DAN nonaktifkan shortlink yang dilaporkan?')) return
            void onUpdate(
              report,
              { status: 'resolved', disable_link: true, admin_notes: notes.trim() || 'Shortlink dinonaktifkan dari laporan abuse.' },
              'Laporan diselesaikan dan shortlink dinonaktifkan.',
            )
          }}
        >
          <ShieldAlert className="h-4 w-4" /> Selesaikan + nonaktifkan link
        </button>
        <button className={secondaryButtonClass} onClick={() => void onUpdate(report, { status: 'rejected', admin_notes: notes }, 'Laporan ditolak.')}>
          Tolak laporan
        </button>
      </div>
    </div>
  )
}

/* ---------------- Audit ---------------- */

function AuditSection({ notify }: SectionProps) {
  const [search, setSearch] = useState('')
  const [logs, setLogs] = useState<AuditLog[]>([])
  const [loading, setLoading] = useState(true)
  const debouncedSearch = useDebounced(search)

  useEffect(() => {
    let active = true
    setLoading(true)
    api<AuditLog[]>(withQuery('/api/admin/audit-logs', { search: debouncedSearch }))
      .then((response) => {
        if (active) setLogs(response.data)
      })
      .catch((err) => {
        if (active) notify(errMsg(err, 'Log audit gagal dimuat.'), true)
      })
      .finally(() => {
        if (active) setLoading(false)
      })
    return () => {
      active = false
    }
  }, [debouncedSearch, notify])

  return (
    <Card>
      <h2 className="mb-1 text-lg font-black text-slate-950 dark:text-white">Log audit admin</h2>
      <p className="mb-5 text-sm text-slate-500 dark:text-slate-400">
        Jejak aksi penting di panel admin: siapa melakukan apa, ke target mana, dan kapan.
      </p>
      <div className="mb-5 max-w-xl">
        <SearchField value={search} onChange={setSearch} label="Cari log audit" placeholder="Cari aksi, nama/email admin, atau target..." />
      </div>

      {loading ? (
        <Loading label="Memuat log audit..." />
      ) : logs.length === 0 ? (
        <EmptyState title="Tidak ada log audit" description="Belum ada aksi admin yang tercatat untuk pencarian ini." />
      ) : (
        <div className="overflow-x-auto">
          <table className="w-full min-w-[680px] text-left text-sm">
            <thead>
              <tr className="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-400 dark:border-white/10">
                <th className="py-3 pr-4 font-extrabold">Waktu</th>
                <th className="py-3 pr-4 font-extrabold">Aksi</th>
                <th className="py-3 pr-4 font-extrabold">Pelaku</th>
                <th className="py-3 font-extrabold">Target</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100 dark:divide-white/10">
              {logs.map((log) => (
                <tr key={log.id}>
                  <td className="whitespace-nowrap py-3 pr-4 text-slate-500 dark:text-slate-400">{formatDate(log.created_at)}</td>
                  <td className="py-3 pr-4 font-bold text-slate-900 dark:text-white">{log.action}</td>
                  <td className="py-3 pr-4 text-slate-600 dark:text-slate-300">
                    {log.actor ? `${log.actor.name} (${log.actor.email})` : 'Sistem'}
                  </td>
                  <td className="py-3 text-slate-600 dark:text-slate-300">
                    {log.target_type ? `${log.target_type}${log.target_id !== null && log.target_id !== undefined ? ` #${log.target_id}` : ''}` : '-'}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </Card>
  )
}

/* ---------------- Pengaturan platform ---------------- */

function SettingsSection({
  initial,
  notify,
  refreshOverview,
}: SectionProps & { initial: SettingsMap }) {
  // Nilai awal dari overview; tab ini remount tiap dibuka sehingga selalu segar.
  const [settings, setSettings] = useState<SettingsMap>(() => ({
    article_1_seconds: '25',
    article_2_seconds: '15',
    article_3_seconds: '15',
    final_countdown_seconds: '5',
    reconciliation_valid_threshold_idr: '35',
    reconciliation_partial_divisor_idr: '70',
    publisher_revenue_share_percent: '70',
    reconciliation_include_landing: '0',
    ...initial,
  }))
  const [saving, setSaving] = useState(false)

  const cpm = Number(settings.publisher_cpm_idr ?? 0)
  const perClick = Number.isFinite(cpm) ? cpm / 1000 : 0

  function set(key: string, value: string) {
    setSettings((current) => ({ ...current, [key]: value }))
  }

  async function save(event: FormEvent) {
    event.preventDefault()
    setSaving(true)
    try {
      await api('/api/admin/settings', {
        method: 'PATCH',
        body: jsonBody({
          publisher_cpm_idr: Number(settings.publisher_cpm_idr ?? 0),
          minimum_withdrawal_idr: Number(settings.minimum_withdrawal_idr ?? 0),
          withdrawal_fee_idr: Number(settings.withdrawal_fee_idr ?? 0),
          countdown_seconds: Number(settings.countdown_seconds ?? 5),
          duplicate_window_hours: Number(settings.duplicate_window_hours ?? 24),
          article_stages_count: Number(settings.article_stages_count ?? 1),
          article_1_seconds: Number(settings.article_1_seconds ?? 25),
          article_2_seconds: Number(settings.article_2_seconds ?? 15),
          article_3_seconds: Number(settings.article_3_seconds ?? 15),
          final_countdown_seconds: Number(settings.final_countdown_seconds ?? 5),
          reconciliation_valid_threshold_idr: Number(settings.reconciliation_valid_threshold_idr ?? 35),
          reconciliation_partial_divisor_idr: Number(settings.reconciliation_partial_divisor_idr ?? 70),
          publisher_revenue_share_percent: Number(settings.publisher_revenue_share_percent ?? 70),
          reconciliation_include_landing: isOn(settings.reconciliation_include_landing) ? '1' : '0',
          scroll_required: isOn(settings.scroll_required) ? '1' : '0',
          landing_ads_enabled: isOn(settings.landing_ads_enabled) ? '1' : '0',
          final_ads_enabled: isOn(settings.final_ads_enabled) ? '1' : '0',
        }),
      })
      notify('Pengaturan platform diperbarui.')
      await refreshOverview()
    } catch (err) {
      notify(errMsg(err, 'Pengaturan gagal disimpan.'), true)
    } finally {
      setSaving(false)
    }
  }

  const numberField = (
    key: string,
    label: string,
    hint: string,
    options: { min?: number; max?: number; step?: string } = {},
  ) => (
    <div>
      <label className={labelClass} htmlFor={`setting-${key}`}>{label}</label>
      <input
        id={`setting-${key}`}
        className={inputClass}
        type="number"
        step={options.step ?? '1'}
        min={options.min}
        max={options.max}
        value={settings[key] ?? ''}
        onChange={(e) => set(key, e.target.value)}
      />
      <p className="mt-2 text-xs leading-5 text-slate-500 dark:text-slate-400">{hint}</p>
    </div>
  )

  return (
    <Card className="max-w-5xl">
      <div className="mb-5 flex items-center gap-3">
        <Settings className="h-6 w-6 text-cyan-600 dark:text-cyan-300" />
        <div>
          <h2 className="text-lg font-black text-slate-950 dark:text-white">Pengaturan monetisasi & alur pengunjung</h2>
          <p className="text-sm text-slate-500 dark:text-slate-400">
            Slot iklannya sendiri diatur di tab Iklan. Di sini tarif, tahap artikel, countdown, dan saklar iklan.
          </p>
        </div>
      </div>

      <form className="grid gap-5 md:grid-cols-2" onSubmit={save}>
        <div className="rounded-3xl border border-cyan-200 bg-cyan-50 p-4 dark:border-cyan-400/20 dark:bg-cyan-400/10 md:col-span-2">
          <label className={labelClass} htmlFor="setting-publisher_cpm_idr">
            CPM member (Rp per 1.000 klik valid hasil rekonsiliasi)
          </label>
          <input
            id="setting-publisher_cpm_idr"
            className={inputClass}
            type="number"
            min="0"
            step="1"
            value={settings.publisher_cpm_idr ?? ''}
            onChange={(e) => set('publisher_cpm_idr', e.target.value)}
          />
          <p className="mt-3 text-sm leading-6 text-slate-700 dark:text-slate-200">
            Padanan: <strong>{formatIdr(perClick)} per klik valid</strong> (CPM ÷ 1.000).
            Tarif bawaan {formatIdr(35000)} berarti member menerima {formatIdr(35)}/klik valid; sisanya bagian platform.
          </p>
          <p className="mt-1 text-xs leading-5 text-slate-500 dark:text-slate-400">
            Tarif bawaan member tetap Rp35 untuk setiap klik yang disetujui.
            Rata-rata pool di atas Rp35/klik menyetujui semua klik; rata-rata Rp35 atau lebih rendah memakai kuota sebagian proporsional floor(pool / Rp70), minimal 1 klik bila pool positif.
          </p>
        </div>

        {numberField('minimum_withdrawal_idr', 'Minimum withdrawal (Rp)', 'Saldo tersedia minimum agar member bisa mengajukan payout. Bawaan Rp50.000 dan dapat diubah admin.', { min: 1 })}
        {numberField('withdrawal_fee_idr', 'Biaya withdrawal (Rp)', 'Dipotong dari nominal payout member.', { min: 0 })}
        {numberField('countdown_seconds', 'Countdown halaman landing (detik)', 'Waktu tunggu di halaman awal sebelum tombol lanjut aktif.', { min: 0, max: 60 })}
        {numberField('article_1_seconds', 'Artikel 1 — detik minimum', 'Pengunjung harus berada di artikel tahap 1 minimal selama ini sebelum bisa lanjut. Bawaan 25 detik.', { min: 0, max: 300 })}
        {numberField('article_2_seconds', 'Artikel 2 — detik minimum', 'Pengunjung harus berada di artikel tahap 2 minimal selama ini sebelum bisa lanjut. Bawaan 15 detik.', { min: 0, max: 300 })}
        {numberField('article_3_seconds', 'Artikel 3 — detik minimum', 'Pengunjung harus berada di artikel tahap 3 minimal selama ini sebelum bisa lanjut. Bawaan 15 detik.', { min: 0, max: 300 })}
        {numberField('final_countdown_seconds', 'Countdown halaman final (detik)', 'Waktu tunggu terakhir sebelum tautan tujuan dibuka. Bawaan 5 detik.', { min: 0, max: 60 })}
        {numberField('duplicate_window_hours', 'Jendela duplikat visitor (jam)', 'Kunjungan berulang dari visitor yang sama dalam jendela ini tidak menjadi klik kandidat lagi.', { min: 1, max: 720 })}

        <div className="rounded-3xl border border-cyan-200 bg-cyan-50 p-4 dark:border-cyan-400/20 dark:bg-cyan-400/10 md:col-span-2">
          <h3 className="font-black text-slate-950 dark:text-white">Aturan rekonsiliasi pendapatan provider</h3>
          <p className="mt-1 text-xs leading-5 text-slate-600 dark:text-slate-300">
            Rata-rata pool di atas ambang persetujuan penuh menyetujui semua klik kandidat. Bila rata-rata
            sama dengan atau di bawah ambang, kuota adalah floor(total pool / pembagi kuota sebagian),
            minimal 1 klik selama pool positif, dibagi proporsional per member. Pool Rp0 berarti kuota 0.
          </p>
          <div className="mt-4 grid gap-4 md:grid-cols-2">
            {numberField('reconciliation_valid_threshold_idr', 'Ambang semua disetujui (Rp/klik kandidat)', 'Rata-rata pool harus di atas nilai ini agar semua klik disetujui. Bawaan Rp35.', { min: 0, step: 'any' })}
            {numberField('reconciliation_partial_divisor_idr', 'Pembagi kuota sebagian (Rp)', 'Kuota sebagian = floor(total pool / nilai ini). Bawaan Rp70.', { min: 0, step: 'any' })}
            {numberField('publisher_revenue_share_percent', 'Bagian publisher (%)', 'Persentase untuk batas kredit member pada tarif khusus. Bawaan 70%; tarif bawaan tetap Rp35/klik disetujui.', { min: 0, max: 100, step: 'any' })}
          </div>
          <div className="mt-4">
            <Toggle
              label="Sertakan placement landing dalam rekonsiliasi"
              hint="Bila aktif, pendapatan placement landing ikut pool dan klik kandidat dari landing ikut dihitung. Bawaan nonaktif."
              checked={isOn(settings.reconciliation_include_landing)}
              onChange={(value) => set('reconciliation_include_landing', value ? '1' : '0')}
            />
          </div>
        </div>

        <div>
          <label className={labelClass} htmlFor="setting-article_stages_count">Jumlah tahap artikel</label>
          <select
            id="setting-article_stages_count"
            className={inputClass}
            value={settings.article_stages_count ?? '1'}
            onChange={(e) => set('article_stages_count', e.target.value)}
          >
            <option value="1">1 tahap</option>
            <option value="2">2 tahap</option>
            <option value="3">3 tahap</option>
          </select>
          <p className="mt-2 text-xs leading-5 text-slate-500 dark:text-slate-400">
            Pastikan artikel tahap yang dipakai sudah diterbitkan di tab Artikel. Makin banyak tahap, makin banyak
            ruang iklan — tapi makin banyak pengunjung yang menyerah di tengah.
          </p>
        </div>

        <div className="space-y-3">
          <Toggle
            label="Scroll wajib di artikel"
            hint="Pengunjung harus menggulir sampai bawah artikel sebelum tombol lanjut aktif."
            checked={isOn(settings.scroll_required)}
            onChange={(value) => set('scroll_required', value ? '1' : '0')}
          />
          <Toggle
            label="Iklan di halaman landing"
            hint="Tampilkan slot placement Landing ke pengunjung."
            checked={isOn(settings.landing_ads_enabled)}
            onChange={(value) => set('landing_ads_enabled', value ? '1' : '0')}
          />
          <Toggle
            label="Iklan di halaman final"
            hint="Tampilkan slot placement Final ke pengunjung."
            checked={isOn(settings.final_ads_enabled)}
            onChange={(value) => set('final_ads_enabled', value ? '1' : '0')}
          />
        </div>

        <div className="md:col-span-2">
          <button className={primaryButtonClass} disabled={saving}>
            {saving ? 'Menyimpan...' : 'Simpan pengaturan platform'}
          </button>
        </div>
      </form>
    </Card>
  )
}
