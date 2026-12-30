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
  Hourglass,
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
import { ApiError, api, jsonBody } from './api'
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

  const candidateClicks = data.summary.candidate_clicks ?? data.summary.billable_events
  const awaitingCount = data.summary.awaiting_reconciliation_count ?? candidateClicks
  const awaitingAmount = data.summary.awaiting_reconciliation_amount
  const rejectedClicks = data.summary.reconciliation_rejected_clicks ?? 0
  const maxCandidate = Math.max(1, ...data.series.map((item) => item.candidate_clicks ?? item.billable_events))

  return (
    <>
      <PageHeader
        eyebrow={`Halo, ${user.name}`}
        title="Dashboard publisher"
        description="Pantau klik kandidat, earning yang menunggu rekonsiliasi pendapatan provider, saldo pending, dan saldo yang siap ditarik."
        action={
          <Link className={primaryButtonClass} to="/links">
            <Plus className="h-4 w-4" /> Buat shortlink
          </Link>
        }
      />

      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Saldo tersedia" value={formatIdr(data.wallet.available_balance)} hint="Sudah terkonfirmasi dan dapat diajukan untuk withdrawal." icon={<WalletCards className="h-5 w-5" />} />
        <StatCard label="Saldo pending" value={formatIdr(data.wallet.pending_balance)} hint="Sudah lolos rekonsiliasi pendapatan provider, menunggu konfirmasi admin ke saldo tersedia." icon={<BadgeDollarSign className="h-5 w-5" />} />
        <StatCard label="Menunggu rekonsiliasi" value={awaitingAmount !== undefined ? formatIdr(Number(awaitingAmount)) : `${formatNumber(awaitingCount)} klik`} hint={`${formatNumber(awaitingCount)} klik kandidat. Nominalnya ditentukan setelah laporan pendapatan provider direkonsiliasi, biasanya H+1 — belum masuk saldo.`} icon={<Hourglass className="h-5 w-5" />} />
        <StatCard label="Klik kandidat" value={formatNumber(candidateClicks)} hint={`${formatNumber(data.summary.today_billable_events)} kandidat hari ini. Kandidat belum earning sampai rekonsiliasi lolos.`} icon={<MousePointerClick className="h-5 w-5" />} />
      </div>

      <Card className="mt-5 border-cyan-200 bg-cyan-50 dark:border-cyan-400/20 dark:bg-cyan-400/10">
        <h2 className="font-black text-slate-950 dark:text-white">Bagaimana earning dihitung?</h2>
        <p className="mt-2 text-sm leading-6 text-slate-700 dark:text-slate-200">
          Klik valid menjadi <strong>klik kandidat</strong>, bukan earning langsung. Jaringan iklan hanya melaporkan
          pendapatan agregat harian, biasanya tersedia <strong>H+1</strong>. Setelah pendapatan itu direkonsiliasi dan
          lolos ambang, bagian Anda masuk <strong>saldo pending</strong>, lalu berpindah ke{' '}
          <strong>saldo tersedia</strong> setelah konfirmasi admin. Bila rata-rata pendapatan hari itu di bawah ambang,
          klik kandidat dapat ditolak rekonsiliasi dan tidak menghasilkan earning.
        </p>
      </Card>

      <div className="mt-5 grid gap-5 xl:grid-cols-[1.35fr_0.65fr]">
        <Card>
          <div className="mb-6 flex items-center justify-between gap-4">
            <div>
              <h2 className="text-lg font-black text-slate-950 dark:text-white">Klik kandidat 14 hari</h2>
              <p className="text-sm text-slate-500 dark:text-slate-400">Kunjungan yang lolos validasi server; earning-nya menunggu rekonsiliasi H+1.</p>
            </div>
            <BarChart3 className="h-6 w-6 text-cyan-600 dark:text-cyan-300" />
          </div>
          <div className="flex h-48 items-end gap-2">
            {data.series.map((item) => (
              <div key={item.date} className="group flex min-w-0 flex-1 flex-col items-center gap-2">
                <div className="flex h-36 w-full items-end rounded-t-xl bg-slate-100 dark:bg-white/5">
                  <div
                    className="w-full rounded-t-xl bg-cyan-500 transition-all"
                    style={{ height: `${Math.max(4, ((item.candidate_clicks ?? item.billable_events) / maxCandidate) * 100)}%` }}
                    title={`${item.date}: ${item.candidate_clicks ?? item.billable_events} klik kandidat`}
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
            <div className="flex justify-between gap-4"><dt className="text-slate-500 dark:text-slate-400">Menunggu rekonsiliasi</dt><dd className="font-black">{awaitingAmount !== undefined ? formatIdr(Number(awaitingAmount)) : `${formatNumber(awaitingCount)} klik`}</dd></div>
            <div className="flex justify-between gap-4"><dt className="text-slate-500 dark:text-slate-400">Pending (sudah direkonsiliasi)</dt><dd className="font-black">{formatIdr(data.summary.estimated_earnings)}</dd></div>
            <div className="flex justify-between gap-4"><dt className="text-slate-500 dark:text-slate-400">Terkonfirmasi</dt><dd className="font-black">{formatIdr(data.summary.confirmed_earnings)}</dd></div>
            {rejectedClicks > 0 && (
              <div className="flex justify-between gap-4"><dt className="text-slate-500 dark:text-slate-400">Ditolak rekonsiliasi</dt><dd className="font-black">{formatNumber(rejectedClicks)} klik</dd></div>
            )}
            <div className="flex justify-between gap-4"><dt className="text-slate-500 dark:text-slate-400">Total lifetime</dt><dd className="font-black">{formatIdr(data.summary.lifetime_earnings)}</dd></div>
            <div className="flex justify-between gap-4"><dt className="text-slate-500 dark:text-slate-400">Raw visit</dt><dd className="font-black">{formatNumber(data.summary.raw_visits)}</dd></div>
            <div className="flex justify-between gap-4"><dt className="text-slate-500 dark:text-slate-400">Klik valid</dt><dd className="font-black">{formatNumber(data.summary.valid_clicks)}</dd></div>
            <div className="flex justify-between gap-4"><dt className="text-slate-500 dark:text-slate-400">Klik tidak valid</dt><dd className="font-black">{formatNumber(data.summary.invalid_clicks)}</dd></div>
          </dl>
          <Link className={`${secondaryButtonClass} mt-6 w-full`} to="/wallet">
            Lihat wallet <ArrowRight className="h-4 w-4" />
          </Link>
        </Card>
      </div>

      <Card className="mt-5">
        <div className="mb-5 flex items-center justify-between">
          <h2 className="text-lg font-black text-slate-950 dark:text-white">Shortlink terbaru</h2>
          <Link className="text-sm font-extrabold text-cyan-700 dark:text-cyan-300" to="/links">Lihat semua</Link>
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
                  <span className="font-bold text-slate-600 dark:text-slate-300">{formatNumber(link.billable_events_count)} kandidat</span>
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

type LinkFieldErrors = Partial<Record<keyof LinkFormState, string>>

const ALIAS_HINT = '3–64 karakter, huruf/angka/-/_ , diawali huruf atau angka. Kosongkan untuk kode acak.'

/** Validasi formulir shortlink di frontend sebelum dikirim ke server. */
function validateLinkForm(form: LinkFormState): LinkFieldErrors {
  const errors: LinkFieldErrors = {}
  const destination = form.destination_url.trim()
  if (!destination) {
    errors.destination_url = 'URL tujuan wajib diisi.'
  } else if (destination.length > 2048) {
    errors.destination_url = 'URL tujuan maksimal 2048 karakter.'
  } else {
    try {
      const parsed = new URL(destination)
      if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') {
        errors.destination_url = 'URL tujuan hanya boleh diawali http:// atau https://.'
      }
    } catch {
      errors.destination_url = 'URL tujuan harus berupa URL yang valid, contoh https://example.com/artikel.'
    }
  }
  const alias = form.alias.trim()
  if (alias) {
    if (alias.length < 3) {
      errors.alias = 'Alias minimal 3 karakter.'
    } else if (alias.length > 64) {
      errors.alias = 'Alias maksimal 64 karakter.'
    } else if (!/^[A-Za-z0-9][A-Za-z0-9_-]*$/.test(alias)) {
      errors.alias = 'Alias hanya boleh berisi huruf, angka, tanda hubung (-), dan garis bawah (_), serta diawali huruf atau angka.'
    }
  }
  if (form.title.trim().length > 160) {
    errors.title = 'Judul maksimal 160 karakter.'
  }
  if (form.notes.trim().length > 2000) {
    errors.notes = 'Catatan internal maksimal 2000 karakter.'
  }
  if (form.status !== 'active' && form.status !== 'disabled') {
    errors.status = 'Pilihan status tidak valid.'
  }
  if (form.expires_at) {
    const expires = new Date(form.expires_at)
    if (Number.isNaN(expires.getTime())) {
      errors.expires_at = 'Tanggal kedaluwarsa tidak valid.'
    } else if (expires.getTime() <= Date.now()) {
      errors.expires_at = 'Tanggal kedaluwarsa harus setelah waktu sekarang.'
    }
  }
  return errors
}

/** Ambil error per field dari respons API (422) untuk ditampilkan di dekat field. */
function linkFieldErrorsFrom(err: unknown): LinkFieldErrors {
  if (!(err instanceof ApiError)) return {}
  const fields: (keyof LinkFormState)[] = ['destination_url', 'alias', 'title', 'notes', 'status', 'expires_at']
  const result: LinkFieldErrors = {}
  for (const field of fields) {
    const message = err.errors[field]?.[0]
    if (message) result[field] = message
  }
  return result
}

function FieldError({ message }: { message?: string }) {
  if (!message) return null
  return (
    <p role="alert" className="mt-1.5 text-sm font-semibold text-red-600 dark:text-red-300">
      {message}
    </p>
  )
}

function FieldHint({ children }: { children: string }) {
  return <p className="mt-1.5 text-xs leading-5 text-slate-500 dark:text-slate-400">{children}</p>
}


/**
 * Formulir buat shortlink baru, dipakai tombol tengah navigasi bawah
 * mobile. Menu Shortlink sendiri khusus daftar link yang sudah dibuat.
 */
export function CreateLinkForm({ onCreated, onCancel }: { onCreated: () => void; onCancel: () => void }) {
  const [form, setForm] = useState<LinkFormState>(emptyLinkForm)
  const [error, setError] = useState('')
  const [fieldErrors, setFieldErrors] = useState<LinkFieldErrors>({})
  const [saving, setSaving] = useState(false)

  async function submit(event: FormEvent) {
    event.preventDefault()
    const errors = validateLinkForm(form)
    setFieldErrors(errors)
    if (Object.keys(errors).length > 0) {
      setError('')
      return
    }
    setSaving(true)
    setError('')
    try {
      await api('/api/shortlinks', {
        method: 'POST',
        body: jsonBody({
          destination_url: form.destination_url.trim(),
          alias: form.alias.trim() || null,
          title: form.title.trim() || null,
          notes: form.notes.trim() || null,
          status: form.status,
          expires_at: form.expires_at ? new Date(form.expires_at).toISOString() : null,
        }),
      })
      onCreated()
    } catch (err) {
      const errors = linkFieldErrorsFrom(err)
      setFieldErrors(errors)
      setError(Object.keys(errors).length > 0 ? '' : err instanceof Error ? err.message : 'Shortlink gagal dibuat.')
    } finally {
      setSaving(false)
    }
  }

  return (
    <form className="grid gap-4" onSubmit={submit} noValidate>
      {error && <ErrorBox message={error} />}
      <div>
        <label className={labelClass} htmlFor="create-destination">URL tujuan</label>
        <input id="create-destination" className={inputClass} required type="url" autoFocus value={form.destination_url} onChange={(e) => setForm({ ...form, destination_url: e.target.value })} placeholder="https://example.com/artikel" aria-invalid={Boolean(fieldErrors.destination_url)} />
        <FieldError message={fieldErrors.destination_url} />
      </div>
      <div>
        <label className={labelClass} htmlFor="create-alias">Alias khusus (opsional)</label>
        <input id="create-alias" className={inputClass} value={form.alias} onChange={(e) => setForm({ ...form, alias: e.target.value })} placeholder="promo-januari" aria-invalid={Boolean(fieldErrors.alias)} />
        <FieldHint>{ALIAS_HINT}</FieldHint>
        <FieldError message={fieldErrors.alias} />
      </div>
      <div>
        <label className={labelClass} htmlFor="create-title">Judul</label>
        <input id="create-title" className={inputClass} value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} placeholder="Judul internal" aria-invalid={Boolean(fieldErrors.title)} />
        <FieldError message={fieldErrors.title} />
      </div>
      <div className="grid grid-cols-2 gap-3">
        <div>
          <label className={labelClass} htmlFor="create-status">Status</label>
          <select id="create-status" className={inputClass} value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value as LinkFormState['status'] })} aria-invalid={Boolean(fieldErrors.status)}>
            <option value="active">Aktif</option>
            <option value="disabled">Nonaktif</option>
          </select>
          <FieldError message={fieldErrors.status} />
        </div>
        <div>
          <label className={labelClass} htmlFor="create-expires">Kedaluwarsa</label>
          <input id="create-expires" className={inputClass} type="datetime-local" value={form.expires_at} onChange={(e) => setForm({ ...form, expires_at: e.target.value })} aria-invalid={Boolean(fieldErrors.expires_at)} />
          <FieldError message={fieldErrors.expires_at} />
        </div>
      </div>
      <div>
        <label className={labelClass} htmlFor="create-notes">Catatan internal</label>
        <textarea id="create-notes" className={inputClass} rows={2} value={form.notes} onChange={(e) => setForm({ ...form, notes: e.target.value })} placeholder="Catatan hanya terlihat oleh Anda" aria-invalid={Boolean(fieldErrors.notes)} />
        <FieldError message={fieldErrors.notes} />
      </div>
      <div className="flex gap-3">
        <button className={`${primaryButtonClass} flex-1`} disabled={saving}>{saving ? 'Membuat...' : 'Buat shortlink'}</button>
        <button type="button" className={secondaryButtonClass} onClick={onCancel}>Batal</button>
      </div>
    </form>
  )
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
  const [fieldErrors, setFieldErrors] = useState<LinkFieldErrors>({})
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
    setFieldErrors({})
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
    setFieldErrors({})
    setShowForm(true)
  }

  async function submit(event: FormEvent) {
    event.preventDefault()
    const errors = validateLinkForm(form)
    setFieldErrors(errors)
    if (Object.keys(errors).length > 0) {
      setFormError('')
      return
    }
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
      const errors = linkFieldErrorsFrom(err)
      setFieldErrors(errors)
      setFormError(Object.keys(errors).length > 0 ? '' : err instanceof Error ? err.message : 'Shortlink gagal disimpan.')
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
        <Card className="mb-5 border-cyan-200 dark:border-cyan-400/20">
          <div className="mb-5 flex items-start justify-between gap-4">
            <div>
              <h2 className="text-xl font-black text-slate-950 dark:text-white">{editing ? 'Edit shortlink' : 'Buat shortlink'}</h2>
              <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">URL tujuan hanya boleh http/https dan tidak boleh mengarah ke jaringan privat atau DinozLink sendiri.</p>
            </div>
            <button className={secondaryButtonClass} onClick={() => setShowForm(false)} aria-label="Tutup formulir"><X className="h-4 w-4" /></button>
          </div>
          <form className="grid gap-4 md:grid-cols-2" onSubmit={submit} noValidate>
            <div className="md:col-span-2">
              <label className={labelClass} htmlFor="destination">URL tujuan</label>
              <input id="destination" className={inputClass} required type="url" value={form.destination_url} onChange={(e) => setForm({ ...form, destination_url: e.target.value })} placeholder="https://example.com/artikel" aria-invalid={Boolean(fieldErrors.destination_url)} />
              <FieldError message={fieldErrors.destination_url} />
            </div>
            <div>
              <label className={labelClass} htmlFor="alias">Alias khusus (opsional)</label>
              <input id="alias" className={inputClass} value={form.alias} onChange={(e) => setForm({ ...form, alias: e.target.value })} placeholder="promo-januari" aria-invalid={Boolean(fieldErrors.alias)} />
              <FieldHint>{ALIAS_HINT}</FieldHint>
              <FieldError message={fieldErrors.alias} />
            </div>
            <div>
              <label className={labelClass} htmlFor="title">Judul</label>
              <input id="title" className={inputClass} value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} placeholder="Judul internal" aria-invalid={Boolean(fieldErrors.title)} />
              <FieldError message={fieldErrors.title} />
            </div>
            <div>
              <label className={labelClass} htmlFor="status">Status</label>
              <select id="status" className={inputClass} value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value as LinkFormState['status'] })} aria-invalid={Boolean(fieldErrors.status)}>
                <option value="active">Aktif</option>
                <option value="disabled">Nonaktif</option>
              </select>
              <FieldError message={fieldErrors.status} />
            </div>
            <div>
              <label className={labelClass} htmlFor="expires">Kedaluwarsa (opsional)</label>
              <input id="expires" className={inputClass} type="datetime-local" value={form.expires_at} onChange={(e) => setForm({ ...form, expires_at: e.target.value })} aria-invalid={Boolean(fieldErrors.expires_at)} />
              <FieldError message={fieldErrors.expires_at} />
            </div>
            <div className="md:col-span-2">
              <label className={labelClass} htmlFor="notes">Catatan internal</label>
              <textarea id="notes" className={inputClass} rows={3} value={form.notes} onChange={(e) => setForm({ ...form, notes: e.target.value })} placeholder="Catatan hanya terlihat oleh Anda" aria-invalid={Boolean(fieldErrors.notes)} />
              <FieldError message={fieldErrors.notes} />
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
                  <a className="mt-2 flex items-center gap-2 break-all font-bold text-cyan-700 hover:underline dark:text-cyan-300" href={link.short_url} target="_blank" rel="noreferrer">
                    {link.short_url} <ExternalLink className="h-4 w-4 shrink-0" />
                  </a>
                  <p className="mt-1 break-all text-sm text-slate-500 dark:text-slate-400">{link.destination_url}</p>
                  {link.notes && <p className="mt-2 text-sm text-slate-500 dark:text-slate-400">{link.notes}</p>}
                  <div className="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-600 dark:text-slate-300">
                    <span className="inline-flex items-center gap-1.5"><Eye className="h-4 w-4" /> {formatNumber(link.raw_visits_count)} raw</span>
                    <span>{formatNumber(link.valid_clicks_count)} valid</span>
                    <span>{formatNumber(link.invalid_clicks_count)} invalid</span>
                    <span className="font-black text-cyan-700 dark:text-cyan-300">{formatNumber(link.billable_events_count)} kandidat</span>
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

  const awaitingEarnings = data.earnings.filter((earning) => earning.status === 'awaiting_reconciliation')
  const awaitingCount =
    data.awaiting_reconciliation_count ?? data.summary?.awaiting_reconciliation_count ?? awaitingEarnings.length
  const awaitingAmount = data.awaiting_reconciliation_amount ?? data.summary?.awaiting_reconciliation_amount
  const rejectedClicks =
    data.reconciliation_rejected_clicks ??
    data.summary?.reconciliation_rejected_clicks ??
    data.earnings.filter((earning) => earning.status === 'reconciliation_rejected').length

  return (
    <>
      <PageHeader
        eyebrow="Keuangan publisher"
        title="Wallet & earning"
        description="Klik kandidat menunggu rekonsiliasi pendapatan provider (biasanya H+1). Yang lolos masuk saldo pending, lalu ke saldo tersedia setelah konfirmasi admin melalui ledger."
        action={<Link className={primaryButtonClass} to="/withdrawals">Ajukan withdrawal</Link>}
      />
      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Saldo tersedia" value={formatIdr(data.wallet.available_balance)} hint={`Minimum withdrawal ${formatIdr(data.minimum_withdrawal_idr)}`} icon={<WalletCards className="h-5 w-5" />} />
        <StatCard label="Saldo pending" value={formatIdr(data.wallet.pending_balance)} hint="Sudah lolos rekonsiliasi, menunggu konfirmasi admin." icon={<BadgeDollarSign className="h-5 w-5" />} />
        <StatCard label="Menunggu rekonsiliasi" value={awaitingAmount !== undefined ? formatIdr(Number(awaitingAmount)) : `${formatNumber(awaitingCount)} klik`} hint={`${formatNumber(awaitingCount)} klik kandidat; nominal ditentukan setelah laporan pendapatan provider direkonsiliasi, biasanya H+1. Terpisah dari saldo pending dan belum bisa ditarik.`} icon={<Hourglass className="h-5 w-5" />} />
        <StatCard label="Saldo tereservasi" value={formatIdr(data.wallet.reserved_balance)} hint="Sedang diajukan untuk withdrawal." icon={<ShieldAlert className="h-5 w-5" />} />
      </div>

      <Card className="mt-5 border-cyan-200 bg-cyan-50 dark:border-cyan-400/20 dark:bg-cyan-400/10">
        <p className="text-sm leading-6 text-slate-700 dark:text-slate-200">
          <strong>Menunggu rekonsiliasi ≠ saldo pending.</strong> Klik kandidat belum punya nominal pasti karena
          jaringan iklan melaporkan pendapatan secara agregat harian, biasanya baru tersedia H+1. Setelah
          direkonsiliasi dan lolos ambang, earning masuk saldo pending; setelah admin mengonfirmasi, barulah menjadi
          saldo tersedia yang bisa ditarik.
          {rejectedClicks > 0 && <> Saat ini {formatNumber(rejectedClicks)} klik tercatat ditolak rekonsiliasi.</>}
        </p>
      </Card>

      <div className="mt-5 grid gap-5 xl:grid-cols-2">
        <Card>
          <h2 className="mb-5 text-lg font-black text-slate-950 dark:text-white">Earning terbaru</h2>
          {data.earnings.length === 0 ? (
            <EmptyState title="Belum ada earning" description="Klik kandidat pertama akan muncul di sini berstatus menunggu rekonsiliasi, lalu menjadi pending setelah pendapatan provider direkonsiliasi (biasanya H+1)." />
          ) : (
            <div className="divide-y divide-slate-100 dark:divide-white/10">
              {data.earnings.map((earning) => (
                <div key={earning.id} className="flex items-start justify-between gap-4 py-4">
                  <div>
                    <p className="font-black text-slate-950 dark:text-white">
                      {earning.status === 'awaiting_reconciliation' && Number(earning.amount) === 0
                        ? 'Nominal menunggu rekonsiliasi'
                        : formatIdr(earning.amount)}
                    </p>
                    <p className="text-sm text-slate-500 dark:text-slate-400">
                      {earning.shortlink?.code ?? 'Shortlink'}
                      {Number(earning.cpm_snapshot ?? 0) > 0 && earning.status !== 'awaiting_reconciliation'
                        ? ` · CPM ${formatIdr(earning.cpm_snapshot ?? 0)}`
                        : ''}
                      {' '}· {formatDate(earning.created_at)}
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
                    <span className={transaction.direction === 'credit' ? 'font-black text-emerald-600' : 'font-black text-red-600'}>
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

export function WithdrawalsPage({ user }: { user: User }) {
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
      {!user.email_verified && (
        <div className="mb-5 flex flex-col gap-3 rounded-3xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-900 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-100 sm:flex-row sm:items-center sm:justify-between">
          <p>
            <strong>Withdrawal terkunci.</strong> Verifikasi email dulu sebelum withdrawal:
            kirim kode OTP 6 digit ke {user.email} lalu masukkan kodenya di Keamanan akun.
          </p>
          <Link to="/settings" className={`${primaryButtonClass} shrink-0`}>
            Verifikasi email
          </Link>
        </div>
      )}

      <div className="grid gap-5 xl:grid-cols-[0.85fr_1.15fr]">
        <Card>
          <h2 className="mb-5 text-lg font-black text-slate-950 dark:text-white">Ajukan pencairan</h2>
          <form className="space-y-4" onSubmit={submit}>
            <fieldset disabled={!user.email_verified} className="space-y-4 disabled:opacity-60">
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
            <button className={`${primaryButtonClass} w-full`} disabled={saving || !user.email_verified}>
              {!user.email_verified ? 'Verifikasi email dulu' : saving ? 'Mengajukan...' : 'Ajukan withdrawal'}
            </button>
            </fieldset>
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
    email: user.email,
    city: user.city ?? '',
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
      email: form.email,
      city: form.city,
      timezone: form.timezone,
      locale: form.locale,
    }
    if (form.email.trim().toLowerCase() !== user.email.toLowerCase()) {
      payload.current_password = form.current_password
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
            <input
              id="profile-email"
              className={inputClass}
              type="email"
              autoComplete="email"
              required
              value={form.email}
              onChange={(e) => setForm({ ...form, email: e.target.value })}
            />
            <p className="mt-2 text-xs leading-5 text-slate-500 dark:text-slate-400">
              Mengganti email wajib kata sandi saat ini, status verifikasi direset, dan kode OTP
              baru dikirim ke alamat baru. Withdrawal terkunci sampai email baru terverifikasi.
            </p>
          </div>
          <div>
            <label className={labelClass} htmlFor="profile-city">Asal domisili / kota</label>
            <input id="profile-city" className={inputClass} autoComplete="address-level2" value={form.city} onChange={(e) => setForm({ ...form, city: e.target.value })} placeholder="Contoh: Surabaya" />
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
          <Link2 className="mt-1 h-5 w-5 shrink-0 text-cyan-600 dark:text-cyan-300" />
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

/**
 * Persyaratan & aturan member dalam satu bacaan lengkap: yang
 * dibolehkan, yang dilarang, aturan klik/earning, withdrawal, dan
 * sanksi. Diakses dari menu Lainnya (mobile) dan sidebar (desktop).
 */
export function RulesPage() {
  const sections: Array<{
    id: string
    title: string
    intro?: string
    allowed?: string[]
    forbidden?: string[]
    notes?: string[]
  }> = [
    {
      id: 'akun',
      title: '1. Akun member',
      intro: 'Satu orang hanya boleh memiliki satu akun member. Data yang Anda daftarkan adalah tanggung jawab Anda.',
      allowed: [
        'Mendaftar dengan email aktif milik sendiri atau akun Google milik sendiri.',
        'Mengisi nama dan asal domisili/kota yang benar, dan memperbaruinya di Pengaturan bila berubah.',
        'Memakai kata sandi kuat (minimal 8 karakter, huruf kapital, angka, simbol) dan menjaga kerahasiaannya.',
        'Menghubungi admin bila akun terindikasi diambil alih orang lain.',
      ],
      forbidden: [
        'Membuat banyak akun untuk diri sendiri, termasuk memakai email/Google berbeda untuk mengakali aturan.',
        'Memakai data orang lain, email palsu, atau domisili fiktif.',
        'Berbagi akun, menjual akun, atau meminjamkan akun ke orang lain.',
        'Mendaftar ulang untuk menghindari penangguhan akun sebelumnya.',
      ],
    },
    {
      id: 'konten',
      title: '2. Konten dan URL tujuan',
      intro: 'Shortlink hanya boleh mengarah ke halaman yang sah dan sesuai dengan yang dijanjikan ke pengunjung.',
      allowed: [
        'Artikel blog, video, file unduhan sah, halaman produk, portofolio, dan konten komunitas yang legal.',
        'Membagikan tautan di blog, media sosial, grup/komunitas, dan kanal milik sendiri atau yang mengizinkan.',
        'Memakai alias khusus yang sopan dan tidak menyesatkan, judul, catatan internal, QR code, dan masa berlaku.',
        'Mengedit, menonaktifkan, atau menghapus shortlink milik sendiri kapan saja.',
      ],
      forbidden: [
        'Phishing, malware, virus, halaman login palsu, dan segala bentuk penipuan.',
        'Perjudian ilegal, pornografi, konten dewasa, obat terlarang, senjata, dan konten lain yang melanggar hukum Indonesia.',
        'Pelanggaran hak cipta: film, musik, software, ebook, atau aset bajakan.',
        'Spam: menyebar tautan massal tanpa izin, komentar spam, pesan berantai, dan clickbait yang menipu isi tujuan.',
        'URL tujuan yang menipu pengunjung, misalnya menjanjikan hadiah/uang tetapi mengarah ke halaman lain.',
        'Shortlink berantai: mengarahkan ke shortlink DinozLink lain, URL shortener lain untuk menumpuk iklan, atau redirect berputar.',
        'Alias yang menyerupai merek, instansi, atau orang lain untuk menipu (mis. nama bank, pemerintah, marketplace).',
        'Halaman tujuan berisi pop-up/popunder paksa, auto-download, mining, atau script berbahaya.',
      ],
    },
    {
      id: 'trafik',
      title: '3. Trafik dan klik',
      intro: 'Earning hanya berasal dari pengunjung asli yang sukarela membuka tautan Anda. Satu pengunjung dihitung satu klik terhitung per link per 24 jam.',
      allowed: [
        'Pengunjung asli dari audiens Anda yang membuka tautan dan menyelesaikan halaman perantara.',
        'Promosi wajar di kanal sendiri: artikel, bio media sosial, deskripsi video, grup yang mengizinkan.',
        'Melihat statistik kunjungan mentah, kandidat, valid, dan tidak valid untuk mengevaluasi promosi.',
      ],
      forbidden: [
        'Klik sendiri (self-click), termasuk memakai perangkat, jaringan, atau akun lain yang Anda kendalikan.',
        'Meminta, menyuruh, atau membayar orang lain untuk mengklik tautan Anda (click farm, grup saling klik, jasa klik).',
        'Bot, script otomatis, emulator, headless browser, dan trafik otomatis dalam bentuk apa pun.',
        'Mengakali deduplikasi 24 jam: VPN/proxy untuk klik berulang, hapus cookie, ganti browser/perangkat, atau IP palsu.',
        'Insentif menyesatkan, misalnya "klik untuk dapat hadiah" padahal tidak ada hadiahnya.',
        'Memasang tautan tersembunyi, iframe tak terlihat, auto-redirect, atau memaksa pengunjung melewati perantara tanpa sadar.',
        'Memalsukan referrer, User-Agent, atau sinyal perangkat untuk terlihat seperti pengunjung berbeda.',
      ],
      notes: [
        'Sistem mengenali pengunjung berlapis (IP, cookie perangkat, fingerprint perangkat). Klik duplikat, bot, dan self-click otomatis dicatat tidak valid dan tidak menghasilkan earning, walau pengunjung tetap diarahkan ke tujuan.',
      ],
    },
    {
      id: 'earning',
      title: '4. Klik terhitung dan earning',
      intro: 'Tidak semua kunjungan menjadi uang. Pahami alurnya agar tidak salah berharap.',
      notes: [
        'Kunjungan mentah: semua pembukaan shortlink, termasuk bot dan klik berulang.',
        'Klik kandidat: pengunjung asli yang menyelesaikan seluruh halaman perantara dan lolos anti-fraud. Ini belum uang.',
        'Klik valid dan earning lahir setelah pendapatan iklan benar-benar masuk dan direkonsiliasi, biasanya H+1 mengikuti laporan penyedia iklan.',
        'Rata-rata pendapatan per klik di bawah ambang minimum membuat kandidat ditolak; kredit earning dibatasi sebagian dari pendapatan per klik agar pool tidak minus.',
        'Tarif member Rp35 per klik valid hasil rekonsiliasi (CPM Rp35.000). Klik kandidat yang pendapatan iklannya di bawah ambang tidak menghasilkan earning.',
        'Earning dari klik yang terbukti curang dapat dibatalkan, termasuk yang sudah masuk saldo pending.',
      ],
    },
    {
      id: 'withdrawal',
      title: '5. Saldo dan withdrawal',
      allowed: [
        'Menarik saldo tersedia yang sudah terkonfirmasi ke bank atau e-wallet milik sendiri.',
        'Memantau status pengajuan: pending, dibayar, ditolak, atau dikembalikan.',
        'Membatalkan pengajuan yang masih pending; dana reservasi kembali ke saldo tersedia.',
      ],
      forbidden: [
        'Menarik ke rekening/e-wallet orang lain atau memakai data pembayaran palsu.',
        'Mengajukan withdrawal dari saldo hasil kecurangan, akun ganda, atau trafik tidak valid.',
        'Memanipulasi saldo, ledger, atau celah sistem untuk menambah dana.',
      ],
      notes: [
        'Withdrawal diproses manual oleh admin setelah pemeriksaan. Minimum penarikan dan biaya mengikuti ketentuan yang tampil di halaman Withdrawal.',
        'Saat pengajuan dibuat, dana direservasi agar tidak dapat ditarik dua kali. Pengajuan ditolak/gagal membuat dana kembali ke saldo tersedia.',
      ],
    },
    {
      id: 'sanksi',
      title: '6. Moderasi dan sanksi',
      intro: 'Admin berhak meninjau tautan, trafik, dan earning member. Sanksi diberikan bertahap sesuai berat pelanggaran.',
      notes: [
        'Tautan yang melanggar dapat dinonaktifkan tanpa pemberitahuan terlebih dahulu bila membahayakan pengunjung.',
        'Klik dan earning tidak valid dapat dibatalkan, dan konfirmasi earning dapat ditahan untuk peninjauan.',
        'Akun dapat ditangguhkan sementara atau permanen, dan saldo dari kecurangan dapat hangus.',
        'Pelanggaran hukum dapat dilaporkan ke pihak berwenang beserta data yang relevan.',
        'Bila merasa terkena keputusan otomatis yang keliru, hubungi admin melalui kontak resmi dan sertakan bukti; keputusan peninjauan admin bersifat final.',
        'Pengunjung dapat melaporkan tautan berbahaya melalui menu Laporkan link di landing page.',
      ],
    },
    {
      id: 'privasi',
      title: '7. Data dan privasi',
      notes: [
        'DinozLink menyimpan data akun, domisili/kota, shortlink, statistik kunjungan, earning, wallet, dan withdrawal untuk menjalankan layanan.',
        'IP pengunjung tidak disimpan mentah di tabel event; yang disimpan hash untuk deduplikasi dan anti-fraud.',
        'Data rekening/e-wallet withdrawal disimpan terenkripsi dan hanya dipakai untuk payout manual.',
        'Jangan membagikan kata sandi, kode verifikasi, atau akses akun ke siapa pun, termasuk yang mengaku admin.',
      ],
    },
    {
      id: 'perubahan',
      title: '8. Perubahan aturan',
      notes: [
        'Aturan ini dapat diperbarui mengikuti kebijakan jaringan iklan dan hukum yang berlaku.',
        'Perubahan penting diumumkan melalui dashboard atau landing page. Melanjutkan memakai DinozLink berarti menyetujui aturan terbaru.',
        'Bila ada aturan yang belum jelas, tanyakan ke admin sebelum melakukannya — ketidaktahuan tidak membatalkan sanksi.',
      ],
    },
  ]

  return (
    <>
      <PageHeader
        eyebrow="Persyaratan member"
        title="Aturan main DinozLink"
        description="Satu bacaan lengkap tentang yang dibolehkan dan yang dilarang di DinozLink. Baca sampai selesai agar akun, tautan, dan earning Anda aman."
      />
      <Card className="mb-5 border-cyan-200 dark:border-cyan-400/20">
        <p className="text-sm font-semibold leading-7 text-slate-700 dark:text-slate-200">
          Ringkasnya: bagikan tautan sah ke pengunjung asli, jangan klik sendiri, jangan pakai bot/VPN untuk
          mengakali hitungan, dan jangan arahkan tautan ke konten terlarang. Satu pengunjung dihitung satu klik
          terhitung per link per 24 jam; earning lahir dari pendapatan iklan nyata setelah rekonsiliasi, bukan
          dari jumlah klik semata.
        </p>
        <div className="mt-4 flex flex-wrap gap-2">
          {sections.map((section) => (
            <a
              key={section.id}
              href={`#aturan-${section.id}`}
              className="rounded-full border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-extrabold text-slate-700 transition hover:border-cyan-400 hover:text-cyan-700 dark:border-white/10 dark:bg-white/5 dark:text-slate-200 dark:hover:text-cyan-300"
            >
              {section.title}
            </a>
          ))}
        </div>
      </Card>

      <div className="grid gap-5">
        {sections.map((section) => (
          <Card key={section.id} className="scroll-mt-28" >
            <div id={`aturan-${section.id}`} className="scroll-mt-28">
              <h2 className="text-xl font-black text-slate-950 dark:text-white">{section.title}</h2>
              {section.intro && (
                <p className="mt-2 text-sm leading-7 text-slate-500 dark:text-slate-400">{section.intro}</p>
              )}
              {(section.allowed || section.forbidden) && (
                <div className="mt-5 grid gap-5 md:grid-cols-2">
                  {section.allowed && (
                    <div className="rounded-3xl border border-emerald-200 bg-emerald-50/70 p-4 dark:border-emerald-400/20 dark:bg-emerald-400/5">
                      <h3 className="flex items-center gap-2 text-sm font-black uppercase tracking-wide text-emerald-700 dark:text-emerald-300">
                        <Check className="h-4 w-4" /> Dibolehkan
                      </h3>
                      <ul className="mt-3 grid gap-2.5 text-sm leading-6 text-slate-700 dark:text-slate-200">
                        {section.allowed.map((item) => (
                          <li key={item} className="flex gap-2">
                            <Check className="mt-1 h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-300" />
                            <span>{item}</span>
                          </li>
                        ))}
                      </ul>
                    </div>
                  )}
                  {section.forbidden && (
                    <div className="rounded-3xl border border-red-200 bg-red-50/70 p-4 dark:border-red-400/20 dark:bg-red-400/5">
                      <h3 className="flex items-center gap-2 text-sm font-black uppercase tracking-wide text-red-700 dark:text-red-300">
                        <X className="h-4 w-4" /> Dilarang
                      </h3>
                      <ul className="mt-3 grid gap-2.5 text-sm leading-6 text-slate-700 dark:text-slate-200">
                        {section.forbidden.map((item) => (
                          <li key={item} className="flex gap-2">
                            <X className="mt-1 h-4 w-4 shrink-0 text-red-600 dark:text-red-300" />
                            <span>{item}</span>
                          </li>
                        ))}
                      </ul>
                    </div>
                  )}
                </div>
              )}
              {section.notes && (
                <ul className="mt-4 grid gap-2.5 text-sm leading-7 text-slate-600 dark:text-slate-300">
                  {section.notes.map((item) => (
                    <li key={item} className="flex gap-2">
                      <span className="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-cyan-500" />
                      <span>{item}</span>
                    </li>
                  ))}
                </ul>
              )}
            </div>
          </Card>
        ))}
      </div>

      <Card className="mt-5 border-cyan-200 text-center dark:border-cyan-400/20">
        <p className="text-sm font-semibold leading-7 text-slate-700 dark:text-slate-200">
          Dengan membuat shortlink di DinozLink, Anda menyatakan sudah membaca dan menyetujui seluruh aturan di
          atas. Ragu apakah sesuatu dibolehkan? Tanyakan dulu ke admin sebelum melakukannya.
        </p>
      </Card>
    </>
  )
}
