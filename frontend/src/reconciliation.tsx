import { useCallback, useEffect, useMemo, useState } from 'react'
import type { FormEvent } from 'react'
import {
  Ban,
  Calculator,
  CheckCircle2,
  ClipboardList,
  FileUp,
  Hourglass,
  Info,
  KeyRound,
  Play,
  RotateCcw,
  Scale,
  Upload,
} from 'lucide-react'
import { api, jsonBody } from './api'
import type {
  ProviderCredential,
  ProviderRevenueReport,
  ReconciliationData,
  ReconciliationPeriod,
  ReconciliationRecord,
} from './types'
import {
  Badge,
  Card,
  EmptyState,
  Loading,
  StatCard,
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

type Notify = (message: string, isError?: boolean) => void

const PLATFORM_SUGGESTIONS = ['Adsterra', 'Monetag', 'HilltopAds', 'Clickadu', 'Sponsor langsung', 'Lainnya']

const PLACEMENT_OPTIONS = [
  { id: '', label: 'Semua placement (agregat harian)' },
  { id: 'landing', label: 'Landing' },
  { id: 'article_1', label: 'Artikel 1' },
  { id: 'article_2', label: 'Artikel 2' },
  { id: 'article_3', label: 'Artikel 3' },
  { id: 'final', label: 'Final' },
]

const DEFAULT_CSV_COLUMNS = [
  'platform',
  'report_date',
  'placement',
  'impressions',
  'provider_clicks',
  'currency',
  'revenue_amount',
  'exchange_rate_idr',
  'notes',
]

const HELD_STATUSES = ['held', 'manual_review', 'needs_review', 'review', 'awaiting_decision', 'on_hold']
const PROCESSED_STATUSES = ['processed', 'approved', 'credited', 'completed', 'done']
const REJECTED_STATUSES = ['rejected', 'reconciliation_rejected']
const REVERSED_STATUSES = ['reversed', 'voided']

function errMsg(err: unknown, fallback: string): string {
  return err instanceof Error ? err.message : fallback
}

function num(value: string | number | boolean | null | undefined, fallback = 0): number {
  if (value === null || value === undefined || value === '') return fallback
  const parsed = Number(value)
  return Number.isFinite(parsed) ? parsed : fallback
}

function hasValue(value: string | number | null | undefined): boolean {
  return value !== null && value !== undefined && value !== ''
}

function isOn(value: string | number | boolean | null | undefined): boolean {
  return value === '1' || value === 'true' || value === true || value === 1
}

function normStatus(status: string | null | undefined): string {
  return (status ?? '').trim().toLowerCase()
}

/** Tanggal kemarin menurut zona Asia/Jakarta (laporan provider biasanya H+1). */
function yesterdayJakarta(): string {
  const todayJakarta = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(new Date())
  const date = new Date(`${todayJakarta}T00:00:00Z`)
  date.setUTCDate(date.getUTCDate() - 1)
  return date.toISOString().slice(0, 10)
}

function formatDay(value: string | null | undefined): string {
  if (!value) return '-'
  const date = new Date(`${value.slice(0, 10)}T00:00:00`)
  if (Number.isNaN(date.getTime())) return value
  return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(date)
}

function placementLabel(placement: string | null | undefined): string {
  if (!placement) return 'Agregat'
  return PLACEMENT_OPTIONS.find((item) => item.id === placement)?.label ?? placement
}

function recordDate(record: ReconciliationRecord): string {
  return (record.date ?? record.report_date ?? record.period_date ?? '').slice(0, 10)
}

export function ReconciliationSection({
  notify,
  refreshOverview,
}: {
  notify: Notify
  refreshOverview: () => Promise<void>
}) {
  const [data, setData] = useState<ReconciliationData | null>(null)
  const [loading, setLoading] = useState(true)
  const [busy, setBusy] = useState('')

  const [reportForm, setReportForm] = useState({
    platform: '',
    report_date: yesterdayJakarta(),
    placement: '',
    impressions: '',
    provider_clicks: '',
    currency: 'USD',
    revenue_amount: '',
    exchange_rate_idr: '',
    notes: '',
  })
  const [csv, setCsv] = useState('')
  const [credentialForm, setCredentialForm] = useState({ platform: '', api_key: '' })

  const load = useCallback(async () => {
    setLoading(true)
    try {
      const response = await api<ReconciliationData>('/api/admin/reconciliation')
      setData(response.data ?? {})
    } catch (err) {
      notify(errMsg(err, 'Data rekonsiliasi gagal dimuat.'), true)
      setData((current) => current ?? {})
    } finally {
      setLoading(false)
    }
  }, [notify])

  useEffect(() => {
    void load()
  }, [load])

  const settings = data?.settings ?? {}
  const validThreshold = num(settings.reconciliation_valid_threshold_idr, 60)
  const rejectThreshold = num(settings.reconciliation_reject_threshold_idr, 50)
  const revenueShare = num(settings.publisher_revenue_share_percent, 70)
  const includeLanding = isOn(settings.reconciliation_include_landing)

  const periods = useMemo(() => data?.periods ?? [], [data])
  const reports = useMemo(() => data?.reports ?? [], [data])
  const reconciliations = useMemo(() => data?.reconciliations ?? [], [data])
  const credentials = useMemo(() => data?.credentials ?? [], [data])
  const csvColumns = data?.csv_columns?.length ? data.csv_columns : DEFAULT_CSV_COLUMNS
  const csvTemplate = `${csvColumns.join(',')}\nAdsterra,${yesterdayJakarta()},,12000,340,USD,1.85,16000,Contoh baris — hapus sebelum impor`

  const platformSuggestions = useMemo(() => {
    const fromCredentials = credentials.map((item) => item.platform).filter(Boolean)
    return Array.from(new Set([...fromCredentials, ...PLATFORM_SUGGESTIONS]))
  }, [credentials])

  async function run(key: string, action: () => Promise<void>, success: string, fallback: string) {
    setBusy(key)
    try {
      await action()
      notify(success)
      await load()
      await refreshOverview()
    } catch (err) {
      notify(errMsg(err, fallback), true)
    } finally {
      setBusy('')
    }
  }

  function reconciliationIdFor(period: ReconciliationPeriod): string | number | null {
    if (hasValue(period.reconciliation_id)) return period.reconciliation_id ?? null
    const match = reconciliations.find(
      (record) => recordDate(record) === period.date.slice(0, 10) && !REVERSED_STATUSES.includes(normStatus(record.status)),
    )
    if (match) return match.id
    return hasValue(period.id) && PROCESSED_STATUSES.includes(normStatus(period.status)) ? (period.id ?? null) : null
  }

  function processPeriod(period: ReconciliationPeriod, decision?: 'approve' | 'reject') {
    const day = formatDay(period.date)
    const question =
      decision === 'approve'
        ? `Setujui manual rekonsiliasi ${day}? Rata-rata ${formatIdr(num(period.average_per_click_idr))}/klik berada di zona abu-abu (${formatIdr(rejectThreshold)}–${formatIdr(validThreshold)}). Klik kandidat hari itu akan dikreditkan ke saldo pending member.`
        : decision === 'reject'
          ? `Tolak manual rekonsiliasi ${day}? Klik kandidat hari itu ditandai ditolak rekonsiliasi dan tidak menghasilkan earning.`
          : `Proses rekonsiliasi ${day}? Pendapatan agregat provider dibagi rata ke ${formatNumber(num(period.candidate_count))} klik kandidat, lalu bagian publisher ${formatNumber(revenueShare)}% dikreditkan ke saldo pending member bila lolos ambang.`
    if (!window.confirm(question)) return
    void run(
      `process-${period.date}-${decision ?? 'auto'}`,
      async () => {
        await api('/api/admin/reconciliation/process', {
          method: 'POST',
          body: jsonBody(decision ? { date: period.date, decision } : { date: period.date }),
        })
      },
      decision === 'reject'
        ? `Rekonsiliasi ${day} ditolak manual.`
        : `Rekonsiliasi ${day} diproses.`,
      'Proses rekonsiliasi gagal.',
    )
  }

  function reverseReconciliation(id: string | number, label: string) {
    if (
      !window.confirm(
        `Balikkan (reverse) rekonsiliasi ${label}? Kredit pending dari proses ini ditarik kembali lewat ledger dan klik kandidatnya kembali menunggu rekonsiliasi.`,
      )
    ) {
      return
    }
    void run(
      `reverse-${id}`,
      async () => {
        await api(`/api/admin/reconciliation/${id}/reverse`, { method: 'POST', body: jsonBody({}) })
      },
      `Rekonsiliasi ${label} dibalikkan.`,
      'Reverse rekonsiliasi gagal.',
    )
  }

  async function submitReport(event: FormEvent) {
    event.preventDefault()
    await run(
      'report-manual',
      async () => {
        await api('/api/admin/reconciliation/reports', {
          method: 'POST',
          body: jsonBody({
            platform: reportForm.platform.trim(),
            report_date: reportForm.report_date,
            placement: reportForm.placement || null,
            impressions: Number(reportForm.impressions || 0),
            provider_clicks: Number(reportForm.provider_clicks || 0),
            currency: reportForm.currency.trim().toUpperCase() || 'IDR',
            revenue_amount: Number(reportForm.revenue_amount || 0),
            exchange_rate_idr: Number(reportForm.exchange_rate_idr || 1),
            notes: reportForm.notes.trim() || null,
          }),
        })
        setReportForm((current) => ({
          ...current,
          impressions: '',
          provider_clicks: '',
          revenue_amount: '',
          notes: '',
        }))
      },
      'Laporan pendapatan provider tersimpan. Periode tanggal tersebut siap direkonsiliasi.',
      'Laporan pendapatan gagal disimpan.',
    )
  }

  async function submitCsv(event: FormEvent) {
    event.preventDefault()
    if (!csv.trim()) {
      notify('Tempel isi CSV dulu, atau pilih berkas CSV.', true)
      return
    }
    await run(
      'report-csv',
      async () => {
        await api('/api/admin/reconciliation/reports/import', {
          method: 'POST',
          body: jsonBody({ csv }),
        })
        setCsv('')
      },
      'CSV laporan pendapatan berhasil diimpor.',
      'Impor CSV gagal. Periksa nama kolom dan format angkanya.',
    )
  }

  async function submitCredential(event: FormEvent) {
    event.preventDefault()
    await run(
      'credential',
      async () => {
        await api('/api/admin/reconciliation/credentials', {
          method: 'PATCH',
          body: jsonBody({ platform: credentialForm.platform.trim(), api_key: credentialForm.api_key }),
        })
        // Kunci tidak pernah ditampilkan kembali; kosongkan dari form segera.
        setCredentialForm((current) => ({ ...current, api_key: '' }))
      },
      'Kunci API tersimpan. Integrasi API provider masih belum terhubung, jadi laporan tetap diinput manual/CSV.',
      'Kunci API gagal disimpan.',
    )
  }

  function thresholdResult(period: ReconciliationPeriod): { label: string; tone: 'green' | 'sky' | 'red' | 'slate' } {
    const status = normStatus(period.status)
    if (PROCESSED_STATUSES.includes(status)) return { label: 'Lolos — sudah dikreditkan', tone: 'green' }
    if (REJECTED_STATUSES.includes(status)) return { label: 'Ditolak rekonsiliasi', tone: 'red' }
    if (REVERSED_STATUSES.includes(status)) return { label: 'Dibalikkan (reverse)', tone: 'slate' }
    if (!hasValue(period.average_per_click_idr) || num(period.report_count) === 0) {
      return { label: 'Belum ada laporan provider', tone: 'slate' }
    }
    const average = num(period.average_per_click_idr)
    if (average >= validThreshold) return { label: `Lolos (≥ ${formatIdr(validThreshold)}/klik)`, tone: 'green' }
    if (average < rejectThreshold) return { label: `Di bawah ambang tolak (< ${formatIdr(rejectThreshold)}/klik)`, tone: 'red' }
    return { label: `Zona abu-abu ${formatIdr(rejectThreshold)}–${formatIdr(validThreshold)} — keputusan manual`, tone: 'sky' }
  }

  const revenuePreviewIdr = num(reportForm.revenue_amount) * num(reportForm.exchange_rate_idr, 1)

  if (loading && !data) return <Loading label="Memuat rekonsiliasi..." />

  return (
    <div className="grid gap-5">
      <Card className="border-cyan-200 bg-cyan-50 dark:border-cyan-400/20 dark:bg-cyan-400/10">
        <div className="flex items-start gap-3">
          <Scale className="mt-1 h-6 w-6 shrink-0 text-cyan-700 dark:text-cyan-300" />
          <div>
            <h2 className="text-lg font-black text-slate-950 dark:text-white">Rekonsiliasi pendapatan provider (agregat, H+1)</h2>
            <div className="mt-2 grid gap-2 text-sm leading-6 text-slate-700 dark:text-slate-200">
              <p>
                Jaringan iklan hanya melaporkan <strong>pendapatan agregat per hari</strong>, bukan pendapatan per klik
                atau per member. Jadi klik valid yang lolos alur hanya berstatus <strong>klik kandidat</strong> —
                belum earning dan belum masuk saldo siapa pun.
              </p>
              <p>
                Laporan provider untuk hari ini biasanya baru tersedia <strong>besok (H+1)</strong>. Setelah laporan
                diinput di sini, pool pendapatan hari itu dibagi rata ke seluruh klik kandidat hari tersebut. Rata-rata
                per klik dibandingkan dengan ambang: <strong>≥ {formatIdr(validThreshold)}</strong> lolos,{' '}
                <strong>&lt; {formatIdr(rejectThreshold)}</strong> ditolak, di antaranya ditahan untuk keputusan
                manual Anda. Bila lolos, bagian publisher <strong>{formatNumber(revenueShare)}%</strong> dikreditkan
                per klik ke <strong>saldo pending</strong> member; saldo tersedia baru bertambah setelah earning
                pending dikonfirmasi.
              </p>
              <p>
                Placement landing {includeLanding ? 'ikut dihitung' : 'tidak ikut dihitung'} dalam pool rekonsiliasi.
                Ambang, persentase bagian publisher, dan saklar landing diatur di tab Pengaturan.
              </p>
            </div>
          </div>
        </div>
      </Card>

      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard
          label="Ambang lolos"
          value={`${formatIdr(validThreshold)}/klik`}
          hint="Rata-rata pool per klik kandidat minimal agar otomatis lolos."
          icon={<CheckCircle2 className="h-5 w-5" />}
        />
        <StatCard
          label="Ambang tolak"
          value={`${formatIdr(rejectThreshold)}/klik`}
          hint="Di bawah angka ini periode ditolak; di antara kedua ambang ditahan manual."
          icon={<Ban className="h-5 w-5" />}
        />
        <StatCard
          label="Bagian publisher"
          value={`${formatNumber(revenueShare)}%`}
          hint="Dari rata-rata pendapatan per klik yang dikreditkan ke member."
          icon={<Calculator className="h-5 w-5" />}
        />
        <StatCard
          label="Periode menunggu"
          value={formatNumber(periods.filter((period) => !PROCESSED_STATUSES.includes(normStatus(period.status)) && !REJECTED_STATUSES.includes(normStatus(period.status))).length)}
          hint={`${formatNumber(reports.length)} laporan provider tersimpan.`}
          icon={<Hourglass className="h-5 w-5" />}
        />
      </div>

      <Card>
        <div className="mb-4 flex flex-wrap items-start justify-between gap-3">
          <div>
            <h2 className="text-lg font-black text-slate-950 dark:text-white">Periode harian</h2>
            <p className="mt-1 max-w-3xl text-sm leading-6 text-slate-500 dark:text-slate-400">
              Satu baris per tanggal: pool pendapatan dari laporan provider, jumlah klik kandidat, rata-rata per klik,
              hasil ambang, dan kredit yang dibagikan. Periode tanpa laporan belum bisa diproses.
            </p>
          </div>
          <button className={secondaryButtonClass} onClick={() => void load()} disabled={loading}>
            <RotateCcw className="h-4 w-4" /> Muat ulang
          </button>
        </div>

        {periods.length === 0 ? (
          <EmptyState
            title="Belum ada periode rekonsiliasi"
            description="Periode muncul setelah ada klik kandidat atau laporan pendapatan provider. Input laporan H+1 lewat form manual atau impor CSV di bawah."
          />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[980px] text-left text-sm">
              <thead>
                <tr className="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-400 dark:border-white/10">
                  <th className="py-3 pr-4">Tanggal</th>
                  <th className="py-3 pr-4">Laporan</th>
                  <th className="py-3 pr-4">Pool pendapatan</th>
                  <th className="py-3 pr-4">Klik kandidat</th>
                  <th className="py-3 pr-4">Rata-rata/klik</th>
                  <th className="py-3 pr-4">Hasil ambang</th>
                  <th className="py-3 pr-4">Kredit/klik</th>
                  <th className="py-3 pr-4">Total dikreditkan</th>
                  <th className="py-3 pr-4">Status</th>
                  <th className="py-3">Aksi</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100 dark:divide-white/10">
                {periods.map((period) => {
                  const status = normStatus(period.status)
                  const held = HELD_STATUSES.includes(status)
                  const processed = PROCESSED_STATUSES.includes(status)
                  const final = processed || REJECTED_STATUSES.includes(status) || REVERSED_STATUSES.includes(status)
                  const hasReport = num(period.report_count) > 0 || hasValue(period.total_revenue_idr)
                  const result = thresholdResult(period)
                  const reverseId = processed ? reconciliationIdFor(period) : null
                  return (
                    <tr key={period.date} className="align-top">
                      <td className="py-4 pr-4 font-black text-slate-950 dark:text-white">{formatDay(period.date)}</td>
                      <td className="py-4 pr-4">{formatNumber(num(period.report_count))} laporan</td>
                      <td className="py-4 pr-4 font-bold">{hasValue(period.total_revenue_idr) ? formatIdr(num(period.total_revenue_idr)) : '-'}</td>
                      <td className="py-4 pr-4">{formatNumber(num(period.candidate_count))}</td>
                      <td className="py-4 pr-4 font-bold">{hasValue(period.average_per_click_idr) ? formatIdr(num(period.average_per_click_idr)) : '-'}</td>
                      <td className="py-4 pr-4"><Badge tone={result.tone}>{result.label}</Badge></td>
                      <td className="py-4 pr-4">{hasValue(period.credit_per_click_idr) ? formatIdr(num(period.credit_per_click_idr)) : '-'}</td>
                      <td className="py-4 pr-4 font-bold">{hasValue(period.total_credited_idr) ? formatIdr(num(period.total_credited_idr)) : '-'}</td>
                      <td className="py-4 pr-4">
                        <Badge tone={statusTone(status || 'pending')}>{status ? statusLabel(status) : 'Menunggu'}</Badge>
                      </td>
                      <td className="py-4">
                        <div className="flex flex-wrap gap-2">
                          {held ? (
                            <>
                              <button
                                className={primaryButtonClass}
                                disabled={busy !== ''}
                                onClick={() => processPeriod(period, 'approve')}
                              >
                                <CheckCircle2 className="h-4 w-4" /> Setujui manual
                              </button>
                              <button
                                className={dangerButtonClass}
                                disabled={busy !== ''}
                                onClick={() => processPeriod(period, 'reject')}
                              >
                                <Ban className="h-4 w-4" /> Tolak manual
                              </button>
                            </>
                          ) : !final ? (
                            <button
                              className={primaryButtonClass}
                              disabled={busy !== '' || !hasReport}
                              title={hasReport ? undefined : 'Input laporan pendapatan provider tanggal ini dulu'}
                              onClick={() => processPeriod(period)}
                            >
                              <Play className="h-4 w-4" /> Proses
                            </button>
                          ) : null}
                          {processed && reverseId !== null && (
                            <button
                              className={dangerButtonClass}
                              disabled={busy !== ''}
                              onClick={() => reverseReconciliation(reverseId, formatDay(period.date))}
                            >
                              <RotateCcw className="h-4 w-4" /> Balikkan (reverse)
                            </button>
                          )}
                          {!final && !held && !hasReport && (
                            <span className="text-xs font-bold text-slate-400">Menunggu laporan H+1</span>
                          )}
                        </div>
                      </td>
                    </tr>
                  )
                })}
              </tbody>
            </table>
          </div>
        )}
      </Card>

      <div className="grid gap-5 xl:grid-cols-2">
        <Card>
          <h2 className="text-lg font-black text-slate-950 dark:text-white">Input laporan pendapatan manual</h2>
          <p className="mt-1 text-sm leading-6 text-slate-500 dark:text-slate-400">
            Salin angka agregat dari dashboard jaringan iklan untuk satu tanggal. Pendapatan dikonversi ke rupiah
            dengan kurs yang Anda isi.
          </p>
          <form className="mt-5 grid gap-4 sm:grid-cols-2" onSubmit={submitReport}>
            <div>
              <label className={labelClass} htmlFor="recon-platform">Platform</label>
              <input
                id="recon-platform"
                className={inputClass}
                list="recon-platform-suggestions"
                required
                value={reportForm.platform}
                onChange={(e) => setReportForm({ ...reportForm, platform: e.target.value })}
                placeholder="mis. Adsterra"
              />
              <datalist id="recon-platform-suggestions">
                {platformSuggestions.map((platform) => <option key={platform} value={platform} />)}
              </datalist>
            </div>
            <div>
              <label className={labelClass} htmlFor="recon-report-date">Tanggal laporan</label>
              <input
                id="recon-report-date"
                className={inputClass}
                type="date"
                required
                value={reportForm.report_date}
                onChange={(e) => setReportForm({ ...reportForm, report_date: e.target.value })}
              />
            </div>
            <div>
              <label className={labelClass} htmlFor="recon-placement">Placement</label>
              <select
                id="recon-placement"
                className={inputClass}
                value={reportForm.placement}
                onChange={(e) => setReportForm({ ...reportForm, placement: e.target.value })}
              >
                {PLACEMENT_OPTIONS.map((option) => (
                  <option key={option.id || 'all'} value={option.id}>{option.label}</option>
                ))}
              </select>
            </div>
            <div>
              <label className={labelClass} htmlFor="recon-currency">Mata uang</label>
              <input
                id="recon-currency"
                className={inputClass}
                list="recon-currency-suggestions"
                required
                maxLength={3}
                value={reportForm.currency}
                onChange={(e) => setReportForm({ ...reportForm, currency: e.target.value.toUpperCase() })}
              />
              <datalist id="recon-currency-suggestions">
                <option value="IDR" />
                <option value="USD" />
                <option value="EUR" />
              </datalist>
            </div>
            <div>
              <label className={labelClass} htmlFor="recon-impressions">Impresi (provider)</label>
              <input
                id="recon-impressions"
                className={inputClass}
                type="number"
                min="0"
                step="1"
                value={reportForm.impressions}
                onChange={(e) => setReportForm({ ...reportForm, impressions: e.target.value })}
                placeholder="0"
              />
            </div>
            <div>
              <label className={labelClass} htmlFor="recon-provider-clicks">Klik (provider)</label>
              <input
                id="recon-provider-clicks"
                className={inputClass}
                type="number"
                min="0"
                step="1"
                value={reportForm.provider_clicks}
                onChange={(e) => setReportForm({ ...reportForm, provider_clicks: e.target.value })}
                placeholder="0"
              />
            </div>
            <div>
              <label className={labelClass} htmlFor="recon-revenue">Pendapatan ({reportForm.currency || 'mata uang'})</label>
              <input
                id="recon-revenue"
                className={inputClass}
                type="number"
                min="0"
                step="any"
                required
                value={reportForm.revenue_amount}
                onChange={(e) => setReportForm({ ...reportForm, revenue_amount: e.target.value })}
                placeholder="mis. 1.85"
              />
            </div>
            <div>
              <label className={labelClass} htmlFor="recon-rate">Kurs ke IDR</label>
              <input
                id="recon-rate"
                className={inputClass}
                type="number"
                min="0"
                step="any"
                required={reportForm.currency !== 'IDR'}
                value={reportForm.exchange_rate_idr}
                onChange={(e) => setReportForm({ ...reportForm, exchange_rate_idr: e.target.value })}
                placeholder={reportForm.currency === 'IDR' ? '1' : 'mis. 16000'}
              />
            </div>
            <div className="sm:col-span-2">
              <label className={labelClass} htmlFor="recon-notes">Catatan (opsional)</label>
              <textarea
                id="recon-notes"
                className={inputClass}
                rows={2}
                value={reportForm.notes}
                onChange={(e) => setReportForm({ ...reportForm, notes: e.target.value })}
                placeholder="mis. Angka final dari dashboard Adsterra, sudah termasuk penyesuaian invalid traffic"
              />
            </div>
            <div className="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm dark:border-white/10 dark:bg-white/5 sm:col-span-2">
              Pool yang masuk rekonsiliasi: <strong>{formatIdr(revenuePreviewIdr)}</strong>
              <span className="text-slate-500 dark:text-slate-400">
                {' '}({reportForm.revenue_amount || '0'} {reportForm.currency || ''} × kurs {reportForm.exchange_rate_idr || '1'})
              </span>
            </div>
            <div className="sm:col-span-2">
              <button className={primaryButtonClass} disabled={busy !== ''}>
                <ClipboardList className="h-4 w-4" /> {busy === 'report-manual' ? 'Menyimpan...' : 'Simpan laporan'}
              </button>
            </div>
          </form>
        </Card>

        <Card>
          <h2 className="text-lg font-black text-slate-950 dark:text-white">Impor laporan via CSV</h2>
          <p className="mt-1 text-sm leading-6 text-slate-500 dark:text-slate-400">
            Tempel isi CSV atau pilih berkasnya. Baris pertama wajib header dengan kolom persis seperti template ini:
          </p>
          <pre className="mt-4 overflow-x-auto rounded-2xl bg-slate-950 p-4 text-xs leading-6 text-cyan-100">{csvTemplate}</pre>
          <form className="mt-4 grid gap-4" onSubmit={submitCsv}>
            <div>
              <label className={labelClass} htmlFor="recon-csv-file">Pilih berkas CSV (opsional)</label>
              <input
                id="recon-csv-file"
                className={inputClass}
                type="file"
                accept=".csv,text/csv,text/plain"
                onChange={(e) => {
                  const file = e.target.files?.[0]
                  if (file) void file.text().then(setCsv)
                }}
              />
            </div>
            <div>
              <label className={labelClass} htmlFor="recon-csv">Isi CSV</label>
              <textarea
                id="recon-csv"
                className={`${inputClass} font-mono text-xs leading-6`}
                rows={8}
                value={csv}
                onChange={(e) => setCsv(e.target.value)}
                placeholder={csvTemplate}
              />
            </div>
            <div>
              <button className={primaryButtonClass} disabled={busy !== '' || !csv.trim()}>
                <FileUp className="h-4 w-4" /> {busy === 'report-csv' ? 'Mengimpor...' : 'Impor CSV'}
              </button>
            </div>
          </form>
        </Card>
      </div>

      <Card>
        <h2 className="mb-1 text-lg font-black text-slate-950 dark:text-white">Laporan pendapatan provider</h2>
        <p className="mb-4 text-sm text-slate-500 dark:text-slate-400">
          Laporan yang sudah tersimpan menjadi pool periode tanggalnya. Periksa tanggal dan kurs sebelum memproses.
        </p>
        {reports.length === 0 ? (
          <EmptyState title="Belum ada laporan" description="Input laporan pertama lewat form manual atau impor CSV di atas." />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[860px] text-left text-sm">
              <thead>
                <tr className="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-400 dark:border-white/10">
                  <th className="py-3 pr-4">Tanggal</th>
                  <th className="py-3 pr-4">Platform</th>
                  <th className="py-3 pr-4">Placement</th>
                  <th className="py-3 pr-4">Impresi</th>
                  <th className="py-3 pr-4">Klik provider</th>
                  <th className="py-3 pr-4">Pendapatan</th>
                  <th className="py-3 pr-4">Kurs IDR</th>
                  <th className="py-3 pr-4">Pool IDR</th>
                  <th className="py-3">Catatan</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100 dark:divide-white/10">
                {reports.map((report, index) => (
                  <ReportRow key={report.id ?? index} report={report} />
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Card>

      <div className="grid gap-5 xl:grid-cols-2">
        <Card>
          <h2 className="mb-1 text-lg font-black text-slate-950 dark:text-white">Riwayat proses rekonsiliasi</h2>
          <p className="mb-4 text-sm text-slate-500 dark:text-slate-400">
            Proses yang sudah mengkreditkan saldo pending bisa dibalikkan (reverse) bila laporan provider ternyata
            keliru; pembalikan tercatat di ledger, bukan menghapus riwayat.
          </p>
          {reconciliations.length === 0 ? (
            <EmptyState title="Belum ada proses" description="Hasil proses periode akan tercatat di sini." />
          ) : (
            <div className="divide-y divide-slate-100 dark:divide-white/10">
              {reconciliations.map((record) => {
                const status = normStatus(record.status)
                const canReverse = PROCESSED_STATUSES.includes(status)
                return (
                  <div key={record.id} className="flex flex-wrap items-start justify-between gap-3 py-4">
                    <div>
                      <p className="font-black text-slate-950 dark:text-white">
                        {formatDay(recordDate(record))}
                        {hasValue(record.total_credited_idr) && (
                          <span className="ml-2 text-sm text-cyan-700 dark:text-cyan-300">
                            {formatIdr(num(record.total_credited_idr))} dikreditkan
                          </span>
                        )}
                      </p>
                      <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        {formatNumber(num(record.candidate_count))} klik kandidat
                        {hasValue(record.average_per_click_idr) && <> · rata-rata {formatIdr(num(record.average_per_click_idr))}/klik</>}
                        {hasValue(record.credit_per_click_idr) && <> · kredit {formatIdr(num(record.credit_per_click_idr))}/klik</>}
                        {record.processed_at && <> · diproses {formatDate(record.processed_at)}</>}
                        {record.reversed_at && <> · dibalikkan {formatDate(record.reversed_at)}</>}
                      </p>
                    </div>
                    <div className="flex items-center gap-2">
                      <Badge tone={statusTone(status || 'pending')}>{status ? statusLabel(status) : 'Menunggu'}</Badge>
                      {canReverse && (
                        <button
                          className={dangerButtonClass}
                          disabled={busy !== ''}
                          onClick={() => reverseReconciliation(record.id, formatDay(recordDate(record)))}
                        >
                          <RotateCcw className="h-4 w-4" /> Balikkan
                        </button>
                      )}
                    </div>
                  </div>
                )
              })}
            </div>
          )}
        </Card>

        <Card>
          <div className="flex items-start gap-3">
            <KeyRound className="mt-1 h-6 w-6 shrink-0 text-cyan-700 dark:text-cyan-300" />
            <div>
              <h2 className="text-lg font-black text-slate-950 dark:text-white">Kredensial API provider</h2>
              <p className="mt-1 flex items-start gap-2 text-sm leading-6 text-slate-500 dark:text-slate-400">
                <Info className="mt-1 h-4 w-4 shrink-0" />
                <span>
                  Status: <strong>API belum terhubung</strong>. Kunci yang disimpan belum dipakai menarik laporan
                  otomatis — laporan tetap diinput manual atau CSV sampai integrasi API provider selesai. Kunci tidak
                  pernah ditampilkan kembali di halaman ini.
                </span>
              </p>
            </div>
          </div>

          {credentials.length > 0 && (
            <div className="mt-5 grid gap-3">
              {credentials.map((credential) => (
                <CredentialRow key={credential.platform} credential={credential} />
              ))}
            </div>
          )}

          <form className="mt-5 grid gap-4" onSubmit={submitCredential}>
            <div>
              <label className={labelClass} htmlFor="recon-cred-platform">Platform</label>
              <input
                id="recon-cred-platform"
                className={inputClass}
                list="recon-platform-suggestions"
                required
                value={credentialForm.platform}
                onChange={(e) => setCredentialForm({ ...credentialForm, platform: e.target.value })}
                placeholder="mis. Adsterra"
              />
            </div>
            <div>
              <label className={labelClass} htmlFor="recon-cred-key">Kunci API</label>
              <input
                id="recon-cred-key"
                className={inputClass}
                type="password"
                autoComplete="off"
                required
                value={credentialForm.api_key}
                onChange={(e) => setCredentialForm({ ...credentialForm, api_key: e.target.value })}
                placeholder="Tempel kunci API — tidak akan ditampilkan lagi"
              />
            </div>
            <div>
              <button className={primaryButtonClass} disabled={busy !== ''}>
                <Upload className="h-4 w-4" /> {busy === 'credential' ? 'Menyimpan...' : 'Simpan kunci API'}
              </button>
            </div>
          </form>
        </Card>
      </div>
    </div>
  )
}

function ReportRow({ report }: { report: ProviderRevenueReport }) {
  const poolIdr = hasValue(report.revenue_idr)
    ? num(report.revenue_idr)
    : hasValue(report.total_revenue_idr)
      ? num(report.total_revenue_idr)
      : num(report.revenue_amount) * num(report.exchange_rate_idr, 1)
  return (
    <tr className="align-top">
      <td className="py-4 pr-4 font-black text-slate-950 dark:text-white">{formatDay(report.report_date ?? report.date)}</td>
      <td className="py-4 pr-4">{report.platform ?? '-'}</td>
      <td className="py-4 pr-4">{placementLabel(report.placement)}</td>
      <td className="py-4 pr-4">{formatNumber(num(report.impressions))}</td>
      <td className="py-4 pr-4">{formatNumber(num(report.provider_clicks))}</td>
      <td className="py-4 pr-4 font-bold">
        {hasValue(report.revenue_amount) ? `${num(report.revenue_amount).toLocaleString('id-ID')} ${report.currency ?? ''}` : '-'}
      </td>
      <td className="py-4 pr-4">{hasValue(report.exchange_rate_idr) ? formatNumber(num(report.exchange_rate_idr)) : '-'}</td>
      <td className="py-4 pr-4 font-bold">{formatIdr(poolIdr)}</td>
      <td className="py-4 text-slate-500 dark:text-slate-400">{report.notes ?? '-'}</td>
    </tr>
  )
}

function CredentialRow({ credential }: { credential: ProviderCredential }) {
  const hasKey = credential.has_api_key === true
  return (
    <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-white/10 dark:bg-white/5">
      <div>
        <p className="font-black text-slate-950 dark:text-white">{credential.platform}</p>
        <p className="text-xs text-slate-500 dark:text-slate-400">
          {hasKey ? 'Kunci API tersimpan (tidak ditampilkan).' : 'Belum ada kunci API tersimpan.'}
        </p>
      </div>
      <Badge tone="sky">API belum terhubung</Badge>
    </div>
  )
}
