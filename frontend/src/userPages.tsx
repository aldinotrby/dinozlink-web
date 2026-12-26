import { useCallback, useEffect, useMemo, useState } from 'react'
import type { FormEvent } from 'react'
import { Link } from 'react-router-dom'
import { QRCodeSVG } from 'qrcode.react'
import {
  ArrowRight,
  BadgeDollarSign,
  BarChart3,
  Check,
  Copy,
  ExternalLink,
  Eye,
  Link2,
  MousePointerClick,
  Pencil,
  Plus,
  QrCode,
  Search,
  ShieldAlert,
  Trash2,
  WalletCards,
  X,
} from 'lucide-react'
import { api, jsonBody } from './api'
import { AccountSecurityCard } from './security'
import type { DashboardData, Shortlink, User, WalletData, Withdrawal } from './types'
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

function useAsync<T>(loader: () => Promise<T>, deps: unknown[] = []) {
  const [data, setData] = useState<T | null>(null)
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(true)
  const load = useCallback(async () => {
    setLoading(true)
    setError('')
    try {
      setData(await loader())
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Data gagal dimuat.')
    } finally {
      setLoading(false)
    }
    // Loader identity is intentionally controlled by the caller through deps.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, deps)

  useEffect(() => {
    void load()
  }, [load])

  return { data, error, loading, reload: load, setData }
}

export function DashboardPage({ user }: { user: User }) {
  const { data, error, loading } = useAsync(async () => {
    const response = await api<DashboardData>('/api/dashboard')
    return response.data
  })

  if (loading) return <Loading label="Memuat dashboard..." />
  if (error || !data) return <ErrorBox message={error || 'Dashboard tidak tersedia.'} />

  const maxBillable = Math.max(1, ...data.series.map((item) => item.billable_events))

  return (
    <>
      <PageHeader
        eyebrow={`Halo, ${user.name}`}
        title="Dashboard publisher"
        description="Pantau kunjungan, earning estimasi, dan saldo yang siap ditarik. CPM MVP masih contoh sampai jaringan iklan final terhubung."
        action={
          <Link className={primaryButtonClass} to="/links">
            <Plus className="h-4 w-4" /> Buat shortlink
          </Link>
        }
      />

      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Saldo tersedia" value={formatIdr(data.wallet.available_balance)} hint="Sudah terkonfirmasi dan dapat diajukan untuk withdrawal." icon={<WalletCards className="h-5 w-5" />} />
        <StatCard label="Saldo pending" value={formatIdr(data.wallet.pending_balance)} hint="Earning estimasi yang menunggu konfirmasi/rekonsiliasi." icon={<BadgeDollarSign className="h-5 w-5" />} />
        <StatCard label="Billable event" value={formatNumber(data.summary.billable_events)} hint={`${formatNumber(data.summary.today_billable_events)} billable hari ini.`} icon={<MousePointerClick className="h-5 w-5" />} />
        <StatCard label="Klik tidak valid" value={formatNumber(data.summary.invalid_clicks)} hint="Bot, duplikat, self-click, atau token bermasalah." icon={<ShieldAlert className="h-5 w-5" />} />
      </div>

      <div className="mt-5 grid gap-5 xl:grid-cols-[1.35fr_0.65fr]">
        <Card>
          <div className="mb-6 flex items-center justify-between gap-4">
            <div>
              <h2 className="text-lg font-black text-slate-950 dark:text-white">Billable event 14 hari</h2>
              <p className="text-sm text-slate-500 dark:text-slate-400">Hanya kunjungan yang lolos validasi server.</p>
            </div>
            <BarChart3 className="h-6 w-6 text-violet-600 dark:text-violet-300" />
          </div>
          <div className="flex h-48 items-end gap-2">
            {data.series.map((item) => (
              <div key={item.date} className="group flex min-w-0 flex-1 flex-col items-center gap-2">
                <div className="flex h-36 w-full items-end rounded-t-xl bg-slate-100 dark:bg-white/5">
                  <div
                    className="w-full rounded-t-xl bg-gradient-to-t from-violet-600 to-pink-500 transition-all"
                    style={{ height: `${Math.max(4, (item.billable_events / maxBillable) * 100)}%` }}
                    title={`${item.date}: ${item.billable_events} billable`}
                  />
                </div>
                <span className="hidden text-[10px] font-bold text-slate-400 sm:block">
                  {new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short' }).format(new Date(`${item.date}T00:00:00`))}
                </span>
              </div>
            ))}
          </div>
        </Card>

        <Card>
          <h2 className="text-lg font-black text-slate-950 dark:text-white">Ringkasan earning</h2>
          <dl className="mt-5 space-y-4 text-sm">
            <div className="flex justify-between gap-4"><dt className="text-slate-500 dark:text-slate-400">Estimasi pending</dt><dd className="font-black">{formatIdr(data.summary.estimated_earnings)}</dd></div>
            <div className="flex justify-between gap-4"><dt className="text-slate-500 dark:text-slate-400">Terkonfirmasi</dt><dd className="font-black">{formatIdr(data.summary.confirmed_earnings)}</dd></div>
            <div className="flex justify-between gap-4"><dt className="text-slate-500 dark:text-slate-400">Total lifetime</dt><dd className="font-black">{formatIdr(data.summary.lifetime_earnings)}</dd></div>
            <div className="flex justify-between gap-4"><dt className="text-slate-500 dark:text-slate-400">CPM contoh</dt><dd className="font-black">{formatIdr(data.summary.publisher_cpm_idr)}</dd></div>
            <div className="flex justify-between gap-4"><dt className="text-slate-500 dark:text-slate-400">Raw visit</dt><dd className="font-black">{formatNumber(data.summary.raw_visits)}</dd></div>
            <div className="flex justify-between gap-4"><dt className="text-slate-500 dark:text-slate-400">Klik valid</dt><dd className="font-black">{formatNumber(data.summary.valid_clicks)}</dd></div>
          </dl>
          <Link className={`${secondaryButtonClass} mt-6 w-full`} to="/wallet">
            Lihat wallet <ArrowRight className="h-4 w-4" />
          </Link>
        </Card>
      </div>

      <Card className="mt-5">
        <div className="mb-5 flex items-center justify-between">
          <h2 className="text-lg font-black text-slate-950 dark:text-white">Shortlink terbaru</h2>
          <Link className="text-sm font-extrabold text-violet-700 dark:text-violet-300" to="/links">Lihat semua</Link>
        </div>
        {data.recent_links.length === 0 ? (
          <EmptyState title="Belum ada shortlink" description="Buat shortlink pertama Anda, lalu bagikan tautannya ke audiens." />
        ) : (
          <div className="divide-y divide-slate-100 dark:divide-white/10">
            {data.recent_links.map((link) => (
              <div key={link.id} className="flex flex-col gap-2 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div className="min-w-0">
                  <p className="truncate font-black text-slate-950 dark:text-white">{link.title || link.code}</p>
                  <p className="truncate text-sm text-slate-500 dark:text-slate-400">{link.short_url}</p>
                </div>
                <div className="flex items-center gap-3 text-sm">
                  <Badge tone={statusTone(link.status)}>{statusLabel(link.status)}</Badge>
                  <span className="font-bold text-slate-600 dark:text-slate-300">{formatNumber(link.billable_events_count)} billable</span>
                </div>
              </div>
            ))}
          </div>
        )}
      </Card>
    </>
  )
}

interface LinkFormState {
  destination_url: string
  alias: string
  title: string
  notes: string
  status: 'active' | 'disabled'
  expires_at: string
}

const emptyLinkForm: LinkFormState = {
  destination_url: '',
  alias: '',
  title: '',
  notes: '',
  status: 'active',
  expires_at: '',
}

export function LinksPage() {
  const [search, setSearch] = useState('')
  const [form, setForm] = useState<LinkFormState>(emptyLinkForm)
  const [editing, setEditing] = useState<Shortlink | null>(null)
  const [showForm, setShowForm] = useState(false)
  const [qrLink, setQrLink] = useState<Shortlink | null>(null)
  const [copied, setCopied] = useState('')
  const [message, setMessage] = useState('')
  const [formError, setFormError] = useState('')
  const [saving, setSaving] = useState(false)

  const { data, error, loading, reload } = useAsync(async () => {
    const params = new URLSearchParams({ per_page: '50' })
    if (search.trim()) params.set('search', search.trim())
    const response = await api<Shortlink[]>(`/api/shortlinks?${params.toString()}`)
    return response.data
  }, [search])

  const links = useMemo(() => data ?? [], [data])

  function openCreate() {
    setEditing(null)
    setForm(emptyLinkForm)
    setFormError('')
    setShowForm(true)
  }

  function openEdit(link: Shortlink) {
    setEditing(link)
    setForm({
      destination_url: link.destination_url,
      alias: link.code,
      title: link.title ?? '',
      notes: link.notes ?? '',
      status: link.status === 'disabled' ? 'disabled' : 'active',
      expires_at: link.expires_at ? link.expires_at.slice(0, 16) : '',
    })
    setFormError('')
    setShowForm(true)
  }

  async function submit(event: FormEvent) {
    event.preventDefault()
    setSaving(true)
    setFormError('')
    setMessage('')
    const payload = {
      destination_url: form.destination_url.trim(),
      alias: form.alias.trim() || null,
      title: form.title.trim() || null,
      notes: form.notes.trim() || null,
      status: form.status,
      expires_at: form.expires_at ? new Date(form.expires_at).toISOString() : null,
    }
    try {
      if (editing) {
        await api(`/api/shortlinks/${editing.id}`, { method: 'PATCH', body: jsonBody(payload) })
        setMessage('Shortlink berhasil diperbarui.')
      } else {
        await api('/api/shortlinks', { method: 'POST', body: jsonBody(payload) })
        setMessage('Shortlink berhasil dibuat.')
      }
      setShowForm(false)
      await reload()
    } catch (err) {
      setFormError(err instanceof Error ? err.message : 'Shortlink gagal disimpan.')
    } finally {
      setSaving(false)
    }
  }

  async function remove(link: Shortlink) {
    if (!window.confirm(`Hapus shortlink ${link.code}? Tautan tidak akan bisa dibuka lagi.`)) return
    try {
      await api(`/api/shortlinks/${link.id}`, { method: 'DELETE' })
      setMessage('Shortlink dihapus.')
      await reload()
    } catch (err) {
      setFormError(err instanceof Error ? err.message : 'Shortlink gagal dihapus.')
    }
  }

  async function copy(link: Shortlink) {
    await navigator.clipboard.writeText(link.short_url)
    setCopied(link.id)
    window.setTimeout(() => setCopied(''), 1800)
  }

  return (
    <>
      <PageHeader
        eyebrow="Publisher"
        title="Shortlink saya"
        description="Buat alias khusus, atur masa berlaku, salin tautan, dan unduh QR untuk dibagikan."
        action={<button className={primaryButtonClass} onClick={openCreate}><Plus className="h-4 w-4" /> Shortlink baru</button>}
      />
      {message && <SuccessBox message={message} />}
      {formError && <ErrorBox message={formError} />}
      {error && <ErrorBox message={error} />}

      <Card className="mb-5">
        <label className={labelClass} htmlFor="search-links">Cari shortlink</label>
        <div className="relative">
          <Search className="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
          <input id="search-links" className={`${inputClass} pl-12`} value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Kode, judul, atau URL tujuan..." />
        </div>
      </Card>

      {showForm && (
        <Card className="mb-5 border-violet-200 dark:border-violet-400/20">
          <div className="mb-5 flex items-start justify-between gap-4">
            <div>
              <h2 className="text-xl font-black text-slate-950 dark:text-white">{editing ? 'Edit shortlink' : 'Buat shortlink'}</h2>
              <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">URL tujuan hanya boleh http/https dan tidak boleh mengarah ke jaringan privat atau DinozLink sendiri.</p>
            </div>
            <button className={secondaryButtonClass} onClick={() => setShowForm(false)} aria-label="Tutup formulir"><X className="h-4 w-4" /></button>
          </div>
          <form className="grid gap-4 md:grid-cols-2" onSubmit={submit}>
            <div className="md:col-span-2">
              <label className={labelClass} htmlFor="destination">URL tujuan</label>
              <input id="destination" className={inputClass} required type="url" value={form.destination_url} onChange={(e) => setForm({ ...form, destination_url: e.target.value })} placeholder="https://example.com/artikel" />
            </div>
            <div>
              <label className={labelClass} htmlFor="alias">Alias khusus (opsional)</label>
              <input id="alias" className={inputClass} value={form.alias} onChange={(e) => setForm({ ...form, alias: e.target.value })} placeholder="promo-januari" pattern="[A-Za-z0-9][A-Za-z0-9_-]*" />
            </div>
            <div>
              <label className={labelClass} htmlFor="title">Judul</label>
              <input id="title" className={inputClass} value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} placeholder="Judul internal" />
            </div>
            <div>
              <label className={labelClass} htmlFor="status">Status</label>
              <select id="status" className={inputClass} value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value as LinkFormState['status'] })}>
                <option value="active">Aktif</option>
                <option value="disabled">Nonaktif</option>
              </select>
            </div>
            <div>
              <label className={labelClass} htmlFor="expires">Kedaluwarsa (opsional)</label>
              <input id="expires" className={inputClass} type="datetime-local" value={form.expires_at} onChange={(e) => setForm({ ...form, expires_at: e.target.value })} />
            </div>
            <div className="md:col-span-2">
              <label className={labelClass} htmlFor="notes">Catatan internal</label>
              <textarea id="notes" className={inputClass} rows={3} value={form.notes} onChange={(e) => setForm({ ...form, notes: e.target.value })} placeholder="Catatan hanya terlihat oleh Anda" />
            </div>
            <div className="flex gap-3 md:col-span-2">
              <button className={primaryButtonClass} disabled={saving}>{saving ? 'Menyimpan...' : editing ? 'Simpan perubahan' : 'Buat shortlink'}</button>
              <button type="button" className={secondaryButtonClass} onClick={() => setShowForm(false)}>Batal</button>
            </div>
          </form>
        </Card>
      )}

      {loading ? (
        <Loading label="Memuat shortlink..." />
      ) : links.length === 0 ? (
        <EmptyState title="Tidak ada shortlink" description="Buat shortlink pertama atau ubah kata pencarian Anda." />
      ) : (
        <div className="grid gap-4">
          {links.map((link) => (
            <Card key={link.id}>
              <div className="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div className="min-w-0 flex-1">
                  <div className="flex flex-wrap items-center gap-2">
                    <h2 className="truncate text-lg font-black text-slate-950 dark:text-white">{link.title || link.code}</h2>
                    <Badge tone={statusTone(link.is_expired ? 'disabled' : link.status)}>{link.is_expired ? 'Kedaluwarsa' : statusLabel(link.status)}</Badge>
                  </div>
                  <a className="mt-2 flex items-center gap-2 break-all font-bold text-violet-700 hover:underline dark:text-violet-300" href={link.short_url} target="_blank" rel="noreferrer">
                    {link.short_url} <ExternalLink className="h-4 w-4 shrink-0" />
                  </a>
                  <p className="mt-1 break-all text-sm text-slate-500 dark:text-slate-400">{link.destination_url}</p>
                  {link.notes && <p className="mt-2 text-sm text-slate-500 dark:text-slate-400">{link.notes}</p>}
                  <div className="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-600 dark:text-slate-300">
                    <span className="inline-flex items-center gap-1.5"><Eye className="h-4 w-4" /> {formatNumber(link.raw_visits_count)} raw</span>
                    <span>{formatNumber(link.valid_clicks_count)} valid</span>
                    <span>{formatNumber(link.invalid_clicks_count)} invalid</span>
                    <span className="font-black text-violet-700 dark:text-violet-300">{formatNumber(link.billable_events_count)} billable</span>
                    <span>Dibuat {formatDate(link.created_at)}</span>
                  </div>
                </div>
                <div className="flex flex-wrap gap-2">
                  <button className={secondaryButtonClass} onClick={() => void copy(link)}>
                    {copied === link.id ? <Check className="h-4 w-4" /> : <Copy className="h-4 w-4" />}
                    {copied === link.id ? 'Tersalin' : 'Salin'}
                  </button>
                  <button className={secondaryButtonClass} onClick={() => setQrLink(link)}><QrCode className="h-4 w-4" /> QR</button>
                  <button className={secondaryButtonClass} onClick={() => openEdit(link)}><Pencil className="h-4 w-4" /> Edit</button>
                  <button className={dangerButtonClass} onClick={() => void remove(link)}><Trash2 className="h-4 w-4" /> Hapus</button>
                </div>
              </div>
            </Card>
          ))}
        </div>
      )}

      {qrLink && (
        <div className="fixed inset-0 z-50 grid place-items-center bg-slate-950/60 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-label={`QR ${qrLink.code}`}>
          <Card className="w-full max-w-sm text-center">
            <div className="mb-4 flex items-start justify-between gap-4 text-left">
              <div>
                <h2 className="text-lg font-black text-slate-950 dark:text-white">QR shortlink</h2>
                <p className="break-all text-sm text-slate-500 dark:text-slate-400">{qrLink.short_url}</p>
              </div>
              <button className={secondaryButtonClass} onClick={() => setQrLink(null)} aria-label="Tutup QR"><X className="h-4 w-4" /></button>
            </div>
            <div className="mx-auto w-fit rounded-3xl bg-white p-4">
              <QRCodeSVG value={qrLink.short_url} size={220} />
            </div>
            <button className={`${primaryButtonClass} mt-5 w-full`} onClick={() => void copy(qrLink)}>
              <Copy className="h-4 w-4" /> Salin tautan
            </button>
          </Card>
        </div>
      )}
    </>
  )
}

export function WalletPage() {
  const { data, error, loading } = useAsync(async () => {
    const response = await api<WalletData>('/api/wallet')
    return response.data
  })

  if (loading) return <Loading label="Memuat wallet..." />
  if (error || !data) return <ErrorBox message={error || 'Wallet tidak tersedia.'} />

  return (
    <>
      <PageHeader
        eyebrow="Keuangan publisher"
        title="Wallet & earning"
        description="Earning estimasi masuk saldo pending. Setelah admin mengonfirmasi rekonsiliasi, saldo berpindah ke tersedia melalui ledger."
        action={<Link className={primaryButtonClass} to="/withdrawals">Ajukan withdrawal</Link>}
      />
      <div className="grid gap-4 sm:grid-cols-3">
        <StatCard label="Saldo tersedia" value={formatIdr(data.wallet.available_balance)} hint={`Minimum withdrawal ${formatIdr(data.minimum_withdrawal_idr)}`} icon={<WalletCards className="h-5 w-5" />} />
        <StatCard label="Saldo pending" value={formatIdr(data.wallet.pending_balance)} hint="Menunggu konfirmasi earning." icon={<BadgeDollarSign className="h-5 w-5" />} />
        <StatCard label="Saldo tereservasi" value={formatIdr(data.wallet.reserved_balance)} hint="Sedang diajukan untuk withdrawal." icon={<ShieldAlert className="h-5 w-5" />} />
      </div>

      <div className="mt-5 grid gap-5 xl:grid-cols-2">
        <Card>
          <h2 className="mb-5 text-lg font-black text-slate-950 dark:text-white">Earning terbaru</h2>
          {data.earnings.length === 0 ? (
            <EmptyState title="Belum ada earning" description="Billable event pertama akan muncul di sini sebagai estimasi." />
          ) : (
            <div className="divide-y divide-slate-100 dark:divide-white/10">
              {data.earnings.map((earning) => (
                <div key={earning.id} className="flex items-start justify-between gap-4 py-4">
                  <div>
                    <p className="font-black text-slate-950 dark:text-white">{formatIdr(earning.amount)}</p>
                    <p className="text-sm text-slate-500 dark:text-slate-400">
                      {earning.shortlink?.code ?? 'Shortlink'} · CPM {formatIdr(earning.cpm_snapshot)} · {formatDate(earning.created_at)}
                    </p>
                  </div>
                  <Badge tone={statusTone(earning.status)}>{statusLabel(earning.status)}</Badge>
                </div>
              ))}
            </div>
          )}
        </Card>

        <Card>
          <h2 className="mb-5 text-lg font-black text-slate-950 dark:text-white">Ledger wallet</h2>
          {data.transactions.length === 0 ? (
            <EmptyState title="Belum ada mutasi" description="Setiap perubahan saldo akan tercatat sebagai baris ledger append-only." />
          ) : (
            <div className="divide-y divide-slate-100 dark:divide-white/10">
              {data.transactions.map((transaction) => (
                <div key={transaction.id} className="py-4">
                  <div className="flex items-start justify-between gap-4">
                    <div>
                      <p className="font-black text-slate-950 dark:text-white">{transaction.description || transaction.type}</p>
                      <p className="text-xs font-bold uppercase tracking-wide text-slate-400">{transaction.type} · {formatDate(transaction.created_at)}</p>
                    </div>
                    <span className={transaction.direction === 'credit' ? 'font-black text-emerald-600' : 'font-black text-rose-600'}>
                      {transaction.direction === 'credit' ? '+' : '-'}{formatIdr(transaction.amount)}
                    </span>
                  </div>
                  <p className="mt-2 text-xs leading-5 text-slate-500 dark:text-slate-400">
                    Tersedia {formatIdr(transaction.balance_before)} → {formatIdr(transaction.balance_after)} · Pending {formatIdr(transaction.pending_before)} → {formatIdr(transaction.pending_after)} · Reservasi {formatIdr(transaction.reserved_before)} → {formatIdr(transaction.reserved_after)}
                  </p>
                </div>
              ))}
            </div>
          )}
        </Card>
      </div>
    </>
  )
}

export function WithdrawalsPage() {
  const [form, setForm] = useState({
    amount: '',
    method: 'ewallet' as 'bank' | 'ewallet',
    provider: 'DANA',
    account_name: '',
    account_number: '',
  })
  const [message, setMessage] = useState('')
  const [formError, setFormError] = useState('')
  const [saving, setSaving] = useState(false)

  const { data, error, loading, reload } = useAsync(async () => {
    const [walletResponse, withdrawalResponse] = await Promise.all([
      api<WalletData>('/api/wallet'),
      api<Withdrawal[]>('/api/withdrawals'),
    ])
    return { wallet: walletResponse.data, withdrawals: withdrawalResponse.data }
  })

  async function submit(event: FormEvent) {
    event.preventDefault()
    setSaving(true)
    setFormError('')
    setMessage('')
    try {
      await api('/api/withdrawals', {
        method: 'POST',
        body: jsonBody({
          amount: Number(form.amount),
          method: form.method,
          provider: form.provider,
          account_name: form.account_name,
          account_number: form.account_number,
          idempotency_key: crypto.randomUUID(),
        }),
      })
      setMessage('Withdrawal diajukan. Dana Anda sudah direservasi.')
      setForm({ ...form, amount: '', account_number: '' })
      await reload()
    } catch (err) {
      setFormError(err instanceof Error ? err.message : 'Withdrawal gagal diajukan.')
    } finally {
      setSaving(false)
    }
  }

  async function cancel(withdrawal: Withdrawal) {
    if (!window.confirm('Batalkan withdrawal ini? Dana akan kembali ke saldo tersedia.')) return
    try {
      await api(`/api/withdrawals/${withdrawal.id}/cancel`, { method: 'POST', body: jsonBody({}) })
      setMessage('Withdrawal dibatalkan dan dana dikembalikan.')
      await reload()
    } catch (err) {
      setFormError(err instanceof Error ? err.message : 'Withdrawal gagal dibatalkan.')
    }
  }

  if (loading) return <Loading label="Memuat withdrawal..." />
  if (error || !data) return <ErrorBox message={error || 'Withdrawal tidak tersedia.'} />

  return (
    <>
      <PageHeader
        eyebrow="Payout manual"
        title="Withdrawal"
        description={`Saldo tersedia ${formatIdr(data.wallet.wallet.available_balance)}. Minimum ${formatIdr(data.wallet.minimum_withdrawal_idr)}, biaya ${formatIdr(data.wallet.withdrawal_fee_idr)}.`}
      />
      {message && <SuccessBox message={message} />}
      {formError && <ErrorBox message={formError} />}

      <div className="grid gap-5 xl:grid-cols-[0.85fr_1.15fr]">
        <Card>
          <h2 className="mb-5 text-lg font-black text-slate-950 dark:text-white">Ajukan pencairan</h2>
          <form className="space-y-4" onSubmit={submit}>
            <div>
              <label className={labelClass} htmlFor="withdrawal-amount">Nominal (Rp)</label>
              <input id="withdrawal-amount" className={inputClass} type="number" min="1" step="1" required value={form.amount} onChange={(e) => setForm({ ...form, amount: e.target.value })} placeholder="20000" />
            </div>
            <div className="grid gap-4 sm:grid-cols-2">
              <div>
                <label className={labelClass} htmlFor="withdrawal-method">Metode</label>
                <select id="withdrawal-method" className={inputClass} value={form.method} onChange={(e) => setForm({ ...form, method: e.target.value as 'bank' | 'ewallet', provider: e.target.value === 'bank' ? 'BCA' : 'DANA' })}>
                  <option value="ewallet">E-wallet</option>
                  <option value="bank">Transfer bank</option>
                </select>
              </div>
              <div>
                <label className={labelClass} htmlFor="withdrawal-provider">Penyedia</label>
                <select id="withdrawal-provider" className={inputClass} value={form.provider} onChange={(e) => setForm({ ...form, provider: e.target.value })}>
                  {(form.method === 'bank' ? ['BCA', 'BRI', 'BNI', 'Mandiri', 'SeaBank', 'Jago', 'Lainnya'] : ['DANA', 'OVO', 'GoPay', 'ShopeePay']).map((provider) => (
                    <option key={provider} value={provider}>{provider}</option>
                  ))}
                </select>
              </div>
            </div>
            <div>
              <label className={labelClass} htmlFor="account-name">Nama pemilik</label>
              <input id="account-name" className={inputClass} required value={form.account_name} onChange={(e) => setForm({ ...form, account_name: e.target.value })} placeholder="Nama sesuai rekening/e-wallet" />
            </div>
            <div>
              <label className={labelClass} htmlFor="account-number">Nomor rekening / e-wallet</label>
              <input id="account-number" className={inputClass} required inputMode="numeric" value={form.account_number} onChange={(e) => setForm({ ...form, account_number: e.target.value })} placeholder="08xxxxxxxxxx" />
              <p className="mt-2 text-xs leading-5 text-slate-500 dark:text-slate-400">Nomor disimpan terenkripsi dan hanya ditampilkan penuh kepada admin payout.</p>
            </div>
            <button className={`${primaryButtonClass} w-full`} disabled={saving}>{saving ? 'Mengajukan...' : 'Ajukan withdrawal'}</button>
          </form>
        </Card>

        <Card>
          <h2 className="mb-5 text-lg font-black text-slate-950 dark:text-white">Riwayat withdrawal</h2>
          {data.withdrawals.length === 0 ? (
            <EmptyState title="Belum ada withdrawal" description="Pengajuan pencairan Anda akan muncul di sini." />
          ) : (
            <div className="divide-y divide-slate-100 dark:divide-white/10">
              {data.withdrawals.map((withdrawal) => (
                <div key={withdrawal.id} className="py-4">
                  <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                      <p className="text-lg font-black text-slate-950 dark:text-white">{formatIdr(withdrawal.net_amount)}</p>
                      <p className="text-sm text-slate-500 dark:text-slate-400">
                        {withdrawal.provider} · {withdrawal.account_name} · {withdrawal.account_number_masked}
                      </p>
                      <p className="text-xs text-slate-400">{formatDate(withdrawal.created_at)} · Nominal {formatIdr(withdrawal.amount)} · Biaya {formatIdr(withdrawal.fee)}</p>
                    </div>
                    <Badge tone={statusTone(withdrawal.status)}>{statusLabel(withdrawal.status)}</Badge>
                  </div>
                  {withdrawal.admin_notes && <p className="mt-2 rounded-xl bg-slate-50 p-3 text-sm text-slate-600 dark:bg-white/5 dark:text-slate-300">{withdrawal.admin_notes}</p>}
                  {withdrawal.status === 'pending' && (
                    <button className={`${dangerButtonClass} mt-3`} onClick={() => void cancel(withdrawal)}>Batalkan pengajuan</button>
                  )}
                </div>
              ))}
            </div>
          )}
        </Card>
      </div>
    </>
  )
}

export function SettingsPage({ user, onUserChange }: { user: User; onUserChange: (user: User) => void }) {
  const [form, setForm] = useState({
    name: user.name,
    timezone: user.timezone,
    locale: user.locale,
    current_password: '',
    password: '',
    password_confirmation: '',
  })
  const [message, setMessage] = useState('')
  const [error, setError] = useState('')
  const [saving, setSaving] = useState(false)

  async function submit(event: FormEvent) {
    event.preventDefault()
    setSaving(true)
    setError('')
    setMessage('')
    const payload: Record<string, string> = {
      name: form.name,
      timezone: form.timezone,
      locale: form.locale,
    }
    if (form.password) {
      payload.current_password = form.current_password
      payload.password = form.password
      payload.password_confirmation = form.password_confirmation
    }
    try {
      const response = await api<{ user: User }>('/api/auth/profile', {
        method: 'PATCH',
        body: jsonBody(payload),
      })
      onUserChange(response.data.user)
      setMessage('Profil berhasil diperbarui.')
      setForm({ ...form, current_password: '', password: '', password_confirmation: '' })
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Profil gagal diperbarui.')
    } finally {
      setSaving(false)
    }
  }

  return (
    <>
      <PageHeader eyebrow="Akun" title="Pengaturan profil" description="Perbarui nama, zona waktu, bahasa, dan kata sandi akun DinozLink Anda." />
      {message && <SuccessBox message={message} />}
      {error && <ErrorBox message={error} />}
      <Card className="max-w-3xl">
        <form className="grid gap-4 md:grid-cols-2" onSubmit={submit}>
          <div>
            <label className={labelClass} htmlFor="profile-name">Nama</label>
            <input id="profile-name" className={inputClass} required value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} />
          </div>
          <div>
            <label className={labelClass} htmlFor="profile-email">Email</label>
            <input id="profile-email" className={inputClass} value={user.email} disabled />
          </div>
          <div>
            <label className={labelClass} htmlFor="profile-timezone">Zona waktu</label>
            <select id="profile-timezone" className={inputClass} value={form.timezone} onChange={(e) => setForm({ ...form, timezone: e.target.value })}>
              <option value="Asia/Jakarta">Asia/Jakarta (WIB)</option>
              <option value="Asia/Makassar">Asia/Makassar (WITA)</option>
              <option value="Asia/Jayapura">Asia/Jayapura (WIT)</option>
              <option value="UTC">UTC</option>
            </select>
          </div>
          <div>
            <label className={labelClass} htmlFor="profile-locale">Bahasa</label>
            <select id="profile-locale" className={inputClass} value={form.locale} onChange={(e) => setForm({ ...form, locale: e.target.value })}>
              <option value="id">Bahasa Indonesia</option>
              <option value="en">English (segera)</option>
            </select>
          </div>
          <div className="md:col-span-2">
            <div className="my-2 border-t border-slate-100 dark:border-white/10" />
            <h2 className="font-black text-slate-950 dark:text-white">Ganti kata sandi</h2>
            <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">Kosongkan bila tidak ingin mengubah kata sandi.</p>
          </div>
          <div>
            <label className={labelClass} htmlFor="current-password">Kata sandi saat ini</label>
            <input id="current-password" className={inputClass} type="password" autoComplete="current-password" value={form.current_password} onChange={(e) => setForm({ ...form, current_password: e.target.value })} />
          </div>
          <div>
            <label className={labelClass} htmlFor="new-password">Kata sandi baru</label>
            <input id="new-password" className={inputClass} type="password" autoComplete="new-password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} />
          </div>
          <div>
            <label className={labelClass} htmlFor="confirm-password">Ulangi kata sandi baru</label>
            <input id="confirm-password" className={inputClass} type="password" autoComplete="new-password" value={form.password_confirmation} onChange={(e) => setForm({ ...form, password_confirmation: e.target.value })} />
          </div>
          <div className="flex items-end">
            <button className={primaryButtonClass} disabled={saving}>{saving ? 'Menyimpan...' : 'Simpan profil'}</button>
          </div>
        </form>
      </Card>
      <AccountSecurityCard user={user} onUserChange={onUserChange} />
      <Card className="mt-5 max-w-3xl">
        <div className="flex gap-3">
          <Link2 className="mt-1 h-5 w-5 shrink-0 text-violet-600 dark:text-violet-300" />
          <div>
            <h2 className="font-black text-slate-950 dark:text-white">Status akun: {statusLabel(user.status)}</h2>
            <p className="mt-1 text-sm leading-6 text-slate-500 dark:text-slate-400">
              Peran {user.role === 'admin' ? 'admin' : 'publisher'} · Terdaftar {formatDate(user.created_at)}
            </p>
          </div>
        </div>
      </Card>
    </>
  )
}
