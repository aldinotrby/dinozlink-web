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
  Pencil,
  Play,
  RotateCcw,
  Scale,
  Trash2,
  Upload,
  Wallet,
} from 'lucide-react'
import { api, jsonBody } from './api'
import type {
  FinanceOverview,
  ProviderCredential,
  ProviderPayout,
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

const PROVIDER_OPTIONS = [
  { id: 'monetag', label: 'Monetag', reportingLabel: 'Manual/CSV' },
  { id: 'hilltopads', label: 'HilltopAds', reportingLabel: 'API belum terhubung' },
  { id: 'adsterra', label: 'Adsterra', reportingLabel: 'API belum terhubung' },
]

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

const PROCESSED_STATUSES = ['processed', 'approved', 'partially_approved', 'credited', 'completed', 'done']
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

function todayJakarta(): string {
  return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(new Date())
}

function addDays(dateValue: string, days: number): string {
  const date = new Date(`${dateValue}T00:00:00Z`)
  date.setUTCDate(date.getUTCDate() + days)
  return date.toISOString().slice(0, 10)
}

/** Tanggal kemarin menurut zona Asia/Jakarta (laporan provider biasanya H+1). */
function yesterdayJakarta(): string {
  return addDays(todayJakarta(), -1)
}

function providerLabel(platform: string | null | undefined): string {
  return PROVIDER_OPTIONS.find((item) => item.id === platform)?.label ?? platform ?? '-'
}

function percentRatio(value: string | null | undefined): string {
  if (value === null || value === undefined) return '-'
  return `${(num(value) * 100).toLocaleString('id-ID', { maximumFractionDigits: 1 })}%`
}

function planStatusLabel(status: string): { label: string; tone: 'green' | 'sky' | 'red' | 'slate' } {
  switch (status) {
    case 'at_or_above_plan':
      return { label: 'Sesuai/di atas skenario rencana', tone: 'green' }
    case 'above_threshold_below_plan':
      return { label: 'Semua disetujui, di bawah skenario Rp97', tone: 'sky' }
    case 'partial_proportional':
      return { label: 'Kuota sebagian proporsional', tone: 'sky' }
    case 'zero_pool':
      return { label: 'Pool nol', tone: 'red' }
    case 'awaiting_report':
      return { label: 'Menunggu laporan penyedia', tone: 'slate' }
    case 'revenue_without_candidate':
      return { label: 'Ada pendapatan, belum ada kandidat', tone: 'slate' }
    default:
      return { label: 'Belum ada data', tone: 'slate' }
  }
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
    platform: 'monetag',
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
  const [credentialForm, setCredentialForm] = useState({ platform: 'adsterra', api_key: '' })
  const [financeRange, setFinanceRange] = useState(() => {
    const end = todayJakarta()
    return { start: addDays(end, -29), end }
  })
  const [payoutForm, setPayoutForm] = useState({
    platform: 'monetag',
    received_date: todayJakarta(),
    currency: 'USD',
    amount: '',
    exchange_rate_idr: '',
    method: '',
    period_start: '',
    period_end: '',
    notes: '',
  })
  const [editingPayoutId, setEditingPayoutId] = useState<string | number | null>(null)

  const load = useCallback(async (range = financeRange) => {
    setLoading(true)
    try {
      const query = new URLSearchParams({
        finance_start: range.start,
        finance_end: range.end,
      })
      const response = await api<ReconciliationData>(`/api/admin/reconciliation?${query.toString()}`)
      setData(response.data ?? {})
    } catch (err) {
      notify(errMsg(err, 'Data rekonsiliasi gagal dimuat.'), true)
      setData((current) => current ?? {})
    } finally {
      setLoading(false)
    }
  }, [financeRange, notify])

  useEffect(() => {
    void load()
  }, [load])

  const settings = data?.settings ?? {}
  const validThreshold = num(settings.reconciliation_valid_threshold_idr, 35)
  const partialDivisor = num(settings.reconciliation_partial_divisor_idr, 70)
  const revenueShare = num(settings.publisher_revenue_share_percent, 70)
  const includeLanding = isOn(settings.reconciliation_include_landing)

  const periods = useMemo(() => data?.periods ?? [], [data])
  const reports = useMemo(() => data?.reports ?? [], [data])
  const reconciliations = useMemo(() => data?.reconciliations ?? [], [data])
  const credentials = useMemo(() => data?.credentials ?? [], [data])
  const csvColumns = data?.csv_template?.columns?.length
    ? data.csv_template.columns
    : data?.csv_columns?.length
      ? data.csv_columns
      : DEFAULT_CSV_COLUMNS
  const csvTemplate = `${csvColumns.join(',')}\n${data?.csv_template?.example ?? `monetag,${yesterdayJakarta()},flow_total,12000,340,USD,1.85,16000,Contoh Monetag — hapus sebelum impor`}`

  const payouts = useMemo(() => data?.payouts ?? [], [data])
  const finance = data?.finance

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

  function processPeriod(period: ReconciliationPeriod) {
    const day = formatDay(period.date)
    const quota = num(period.approved_quota_count ?? period.approved_count)
    const candidates = num(period.candidate_count)
    const question = `Proses rekonsiliasi ${day}? Pool ${formatIdr(num(period.pool_revenue_idr ?? period.total_revenue_idr))} untuk ${formatNumber(candidates)} klik kandidat (rata-rata ${formatIdr(num(period.average_revenue_per_click_idr ?? period.average_per_click_idr))}/klik). Kuota ${formatNumber(quota)} klik disetujui proporsional per member dan dikreditkan ${formatIdr(num(period.credit_per_click_idr))}/klik ke saldo pending; ${formatNumber(Math.max(0, candidates - quota))} klik sisanya tidak lolos periode ini.`
    if (!window.confirm(question)) return
    void run(
      `process-${period.date}`,
      async () => {
        await api('/api/admin/reconciliation/process', {
          method: 'POST',
          body: jsonBody({ date: period.date }),
        })
      },
      `Rekonsiliasi ${day} diproses dengan kuota ${formatNumber(quota)} klik.`,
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

  function applyFinancePreset(days: number) {
    const end = todayJakarta()
    const range = { start: addDays(end, -(days - 1)), end }
    setFinanceRange(range)
    void load(range)
  }

  function resetPayoutForm() {
    setEditingPayoutId(null)
    setPayoutForm({
      platform: 'monetag',
      received_date: todayJakarta(),
      currency: 'USD',
      amount: '',
      exchange_rate_idr: '',
      method: '',
      period_start: '',
      period_end: '',
      notes: '',
    })
  }

  async function submitPayout(event: FormEvent) {
    event.preventDefault()
    const editing = editingPayoutId !== null
    await run(
      editing ? `payout-update-${editingPayoutId}` : 'payout-create',
      async () => {
        await api(
          editing
            ? `/api/admin/reconciliation/payouts/${editingPayoutId}`
            : '/api/admin/reconciliation/payouts',
          {
            method: editing ? 'PATCH' : 'POST',
            body: jsonBody({
              platform: payoutForm.platform,
              received_date: payoutForm.received_date,
              currency: payoutForm.currency.trim().toUpperCase() || 'IDR',
              amount: Number(payoutForm.amount || 0),
              exchange_rate_idr: payoutForm.exchange_rate_idr
                ? Number(payoutForm.exchange_rate_idr)
                : null,
              method: payoutForm.method.trim() || null,
              period_start: payoutForm.period_start || null,
              period_end: payoutForm.period_end || null,
              notes: payoutForm.notes.trim() || null,
            }),
          },
        )
        resetPayoutForm()
      },
      editing
        ? 'Catatan payout penyedia diperbarui.'
        : 'Payout penyedia yang sudah diterima tercatat.',
      'Catatan payout gagal disimpan.',
    )
  }

  function editPayout(payout: ProviderPayout) {
    setEditingPayoutId(payout.id)
    setPayoutForm({
      platform: payout.platform,
      received_date: payout.received_date ?? todayJakarta(),
      currency: payout.currency ?? 'IDR',
      amount: payout.amount === null || payout.amount === undefined ? '' : String(payout.amount),
      exchange_rate_idr:
        payout.exchange_rate_idr === null || payout.exchange_rate_idr === undefined
          ? ''
          : String(payout.exchange_rate_idr),
      method: payout.method ?? '',
      period_start: payout.period_start ?? '',
      period_end: payout.period_end ?? '',
      notes: payout.notes ?? '',
    })
  }

  function deletePayout(payout: ProviderPayout) {
    if (!window.confirm(`Hapus catatan payout ${providerLabel(payout.platform)} ${formatIdr(num(payout.amount_idr))}? Total kas diterima akan berkurang.`)) {
      return
    }
    void run(
      `payout-delete-${payout.id}`,
      async () => {
        await api(`/api/admin/reconciliation/payouts/${payout.id}`, { method: 'DELETE' })
        if (editingPayoutId === payout.id) resetPayoutForm()
      },
      'Catatan payout penyedia dihapus.',
      'Catatan payout gagal dihapus.',
    )
  }

  function thresholdResult(period: ReconciliationPeriod): { label: string; tone: 'green' | 'sky' | 'red' | 'slate' } {
    const status = normStatus(period.status)
    const quota = num(period.approved_quota_count ?? period.approved_count)
    const candidates = num(period.candidate_count)
    if (period.is_processed && status === 'partially_approved') return { label: `Sebagian disetujui (${formatNumber(quota)}/${formatNumber(candidates)})`, tone: 'sky' }
    if (period.is_processed && PROCESSED_STATUSES.includes(status)) return { label: 'Semua disetujui — sudah dikreditkan', tone: 'green' }
    if (period.is_processed && REJECTED_STATUSES.includes(status)) return { label: 'Pool nol — tidak ada kuota', tone: 'red' }
    if (REVERSED_STATUSES.includes(status)) return { label: 'Dibalikkan (reverse)', tone: 'slate' }
    if (num(period.reports_count ?? period.report_count) === 0) {
      return { label: 'Belum ada laporan provider', tone: 'slate' }
    }
    if (num(period.pool_revenue_idr ?? period.total_revenue_idr) <= 0) {
      return { label: 'Pool nol — tidak ada kuota', tone: 'red' }
    }
    if (quota >= candidates && candidates > 0) return { label: `Semua disetujui (${formatNumber(quota)}/${formatNumber(candidates)})`, tone: 'green' }
    return { label: `Kuota sebagian (${formatNumber(quota)}/${formatNumber(candidates)})`, tone: 'sky' }
  }

  const revenuePreviewIdr = num(reportForm.revenue_amount) * num(reportForm.exchange_rate_idr, 1)

  if (loading && !data) return <Loading label="Memuat rekonsiliasi..." />

  return (
    <div className="grid min-w-0 gap-5">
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
                Laporan provider untuk hari ini biasanya baru tersedia <strong>besok (H+1)</strong>. Bila rata-rata pool
                <strong> di atas {formatIdr(validThreshold)}/klik kandidat</strong>, semua kandidat disetujui dan member
                menerima Rp35/klik. Bila rata-rata pool {formatIdr(validThreshold)} atau lebih rendah tetapi pool positif,
                sistem menyetujui <strong>kuota sebagian secara proporsional per member</strong> (total pool ÷{' '}
                {formatIdr(partialDivisor)}, dibulatkan ke bawah, minimal 1 klik). Pool Rp0 berarti kuota 0. Klik dalam kuota
                dikreditkan ke <strong>saldo pending</strong> member; saldo tersedia baru bertambah setelah earning
                pending dikonfirmasi.
              </p>
              <p>
                Placement landing {includeLanding ? 'ikut dihitung' : 'tidak ikut dihitung'} dalam pool rekonsiliasi.
                Ambang persetujuan penuh, pembagi kuota sebagian, persentase bagian publisher, dan saklar landing diatur di tab Pengaturan.
              </p>
            </div>
          </div>
        </div>
      </Card>

      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard
          label="Ambang semua disetujui"
          value={`> ${formatIdr(validThreshold)}/klik`}
          hint="Rata-rata pool di atas ambang ini berarti semua klik kandidat disetujui."
          icon={<CheckCircle2 className="h-5 w-5" />}
        />
        <StatCard
          label="Rata-rata ≤ ambang"
          value={`Pool ÷ ${formatIdr(partialDivisor)}`}
          hint="Kuota sebagian proporsional per member, minimal 1 klik selama pool positif; pool Rp0 kuota 0."
          icon={<Scale className="h-5 w-5" />}
        />
        <StatCard
          label="Bagian publisher"
          value={`${formatNumber(revenueShare)}%`}
          hint="Tarif bawaan member tetap Rp35 untuk setiap klik yang disetujui."
          icon={<Calculator className="h-5 w-5" />}
        />
        <StatCard
          label="Periode menunggu"
          value={formatNumber(periods.filter((period) => !PROCESSED_STATUSES.includes(normStatus(period.status)) && !REJECTED_STATUSES.includes(normStatus(period.status))).length)}
          hint={`${formatNumber(reports.length)} laporan provider tersimpan.`}
          icon={<Hourglass className="h-5 w-5" />}
        />
      </div>

      {finance && (
        <FinanceDashboard
          finance={finance}
          range={financeRange}
          loading={loading}
          onRangeChange={setFinanceRange}
          onApply={() => void load(financeRange)}
          onPreset={applyFinancePreset}
        />
      )}

      <Card>
        <div className="mb-4 flex flex-wrap items-start justify-between gap-3">
          <div>
            <h2 className="text-lg font-black text-slate-950 dark:text-white">Periode harian</h2>
            <p className="mt-1 max-w-3xl text-sm leading-6 text-slate-500 dark:text-slate-400">
              Satu baris per tanggal: total pool, klik kandidat, rata-rata per klik, preview kuota disetujui/ditolak,
              rincian per member, dan kredit yang dibagikan. Periksa preview sebelum menekan Proses.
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
          <div className="max-w-full overflow-x-auto">
            <table className="w-full min-w-[980px] text-left text-sm">
              <thead>
                <tr className="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-400 dark:border-white/10">
                  <th className="py-3 pr-4">Tanggal</th>
                  <th className="py-3 pr-4">Laporan</th>
                  <th className="py-3 pr-4">Pool pendapatan</th>
                  <th className="py-3 pr-4">Klik kandidat</th>
                  <th className="py-3 pr-4">Rata-rata/klik</th>
                  <th className="py-3 pr-4">Preview kuota</th>
                  <th className="py-3 pr-4">Kredit/klik</th>
                  <th className="py-3 pr-4">Total dikreditkan</th>
                  <th className="py-3 pr-4">Status</th>
                  <th className="py-3">Aksi</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100 dark:divide-white/10">
                {periods.map((period) => {
                  const status = normStatus(period.status)
                  const processed = period.is_processed === true ||
                    (num(period.awaiting_count) === 0 && PROCESSED_STATUSES.includes(status))
                  const final = processed ||
                    (num(period.awaiting_count) === 0 &&
                      (REJECTED_STATUSES.includes(status) || REVERSED_STATUSES.includes(status)))
                  const hasReport = num(period.reports_count ?? period.report_count) > 0
                  const result = thresholdResult(period)
                  const reverseId = processed ? reconciliationIdFor(period) : null
                  return (
                    <tr key={period.date} className="align-top">
                      <td className="py-4 pr-4 font-black text-slate-950 dark:text-white">{formatDay(period.date)}</td>
                      <td className="py-4 pr-4">{formatNumber(num(period.reports_count ?? period.report_count))} laporan</td>
                      <td className="py-4 pr-4 font-bold">{hasValue(period.pool_revenue_idr ?? period.total_revenue_idr) ? formatIdr(num(period.pool_revenue_idr ?? period.total_revenue_idr)) : '-'}</td>
                      <td className="py-4 pr-4">
                        <span className="font-bold">{formatNumber(num(period.candidate_count))}</span>
                        <span className="mt-1 block text-xs text-slate-500 dark:text-slate-400">
                          Kuota {formatNumber(num(period.approved_quota_count ?? period.approved_count))} disetujui ·{' '}
                          {formatNumber(num(period.rejected_count))} ditolak
                        </span>
                        {(period.member_breakdown?.length ?? 0) > 0 && (
                          <details className="mt-2 min-w-56">
                            <summary className="cursor-pointer text-xs font-black text-cyan-700 dark:text-cyan-300">
                              Rincian per member
                            </summary>
                            <ul className="mt-2 grid gap-1 text-xs leading-5 text-slate-600 dark:text-slate-300">
                              {period.member_breakdown?.map((member, memberIndex) => (
                                <li key={member.user_id ?? member.email ?? memberIndex}>
                                  <strong>{member.name ?? member.email ?? 'Member'}</strong>: {formatNumber(member.approved_quota_count)}/
                                  {formatNumber(member.candidate_count)} disetujui, {formatNumber(member.rejected_count)} ditolak
                                  {hasValue(member.total_credit_idr ?? member.credit_idr) && (
                                    <> · {formatIdr(num(member.total_credit_idr ?? member.credit_idr))}</>
                                  )}
                                </li>
                              ))}
                            </ul>
                          </details>
                        )}
                      </td>
                      <td className="py-4 pr-4 font-bold">{hasValue(period.average_revenue_per_click_idr ?? period.average_per_click_idr) ? formatIdr(num(period.average_revenue_per_click_idr ?? period.average_per_click_idr)) : '-'}</td>
                      <td className="py-4 pr-4"><Badge tone={result.tone}>{result.label}</Badge></td>
                      <td className="py-4 pr-4">{hasValue(period.credit_per_click_idr) ? formatIdr(num(period.credit_per_click_idr)) : '-'}</td>
                      <td className="py-4 pr-4 font-bold">{hasValue(period.total_credit_idr ?? period.total_credited_idr) ? formatIdr(num(period.total_credit_idr ?? period.total_credited_idr)) : '-'}</td>
                      <td className="py-4 pr-4">
                        <Badge tone={statusTone(status || 'pending')}>{status ? statusLabel(status) : 'Menunggu'}</Badge>
                      </td>
                      <td className="py-4">
                        <div className="flex flex-wrap gap-2">
                          {!final ? (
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
                          {!final && !hasReport && (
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
          <form className="mt-5 grid gap-4 sm:grid-cols-2" onSubmit={submitReport} autoComplete="off">
            <div>
              <label className={labelClass} htmlFor="recon-platform">Penyedia iklan</label>
              <select
                id="recon-platform"
                name="dinozlink-report-provider"
                autoComplete="off"
                className={inputClass}
                required
                value={reportForm.platform}
                onChange={(e) => setReportForm({ ...reportForm, platform: e.target.value })}
              >
                {PROVIDER_OPTIONS.map((provider) => (
                  <option key={provider.id} value={provider.id}>
                    {provider.label} — {provider.reportingLabel}
                  </option>
                ))}
              </select>
            </div>
            <div>
              <label className={labelClass} htmlFor="recon-report-date">Tanggal laporan</label>
              <input
                id="recon-report-date"
                name="dinozlink-recon-report-date"
                autoComplete="off"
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
                name="dinozlink-recon-placement"
                autoComplete="off"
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
                name="dinozlink-recon-currency"
                autoComplete="off"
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
                name="dinozlink-recon-impressions"
                autoComplete="off"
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
                name="dinozlink-recon-provider-clicks"
                autoComplete="off"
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
                name="dinozlink-recon-revenue"
                autoComplete="off"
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
                name="dinozlink-recon-rate"
                autoComplete="off"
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
                name="dinozlink-recon-notes"
                autoComplete="off"
                className={inputClass}
                rows={2}
                value={reportForm.notes}
                onChange={(e) => setReportForm({ ...reportForm, notes: e.target.value })}
                placeholder="mis. Angka final dari dashboard penyedia, sudah termasuk penyesuaian invalid traffic"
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
          <div className="max-w-full overflow-x-auto">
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

      <Card>
        <div className="flex flex-wrap items-start justify-between gap-3">
          <div>
            <h2 className="text-lg font-black text-slate-950 dark:text-white">
              Payout penyedia yang sudah diterima
            </h2>
            <p className="mt-1 max-w-4xl text-sm leading-6 text-slate-500 dark:text-slate-400">
              Catat hanya uang yang benar-benar sudah cair ke PayPal, bank, atau metode lain. Ini yang dibandingkan
              dengan kewajiban member untuk melihat kebutuhan modal talangan. Pendapatan yang baru dilaporkan tetapi
              masih ditahan penyedia jangan dicatat di sini.
            </p>
          </div>
          {editingPayoutId !== null && (
            <button className={secondaryButtonClass} onClick={resetPayoutForm} disabled={busy !== ''}>
              Batal edit
            </button>
          )}
        </div>

        <form className="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" onSubmit={submitPayout} autoComplete="off">
          <div>
            <label className={labelClass} htmlFor="payout-platform">Penyedia iklan</label>
            <select
              id="payout-platform"
              name="dinozlink-payout-provider"
              autoComplete="off"
              className={inputClass}
              required
              value={payoutForm.platform}
              onChange={(e) => setPayoutForm({ ...payoutForm, platform: e.target.value })}
            >
              {PROVIDER_OPTIONS.map((provider) => (
                <option key={provider.id} value={provider.id}>{provider.label}</option>
              ))}
            </select>
          </div>
          <div>
            <label className={labelClass} htmlFor="payout-received-date">Tanggal diterima</label>
            <input
              id="payout-received-date"
              name="dinozlink-payout-received-date"
              autoComplete="off"
              className={inputClass}
              type="date"
              required
              value={payoutForm.received_date}
              onChange={(e) => setPayoutForm({ ...payoutForm, received_date: e.target.value })}
            />
          </div>
          <div>
            <label className={labelClass} htmlFor="payout-currency">Mata uang</label>
            <input
              id="payout-currency"
              name="dinozlink-payout-currency"
              autoComplete="off"
              className={inputClass}
              list="payout-currency-suggestions"
              required
              maxLength={3}
              value={payoutForm.currency}
              onChange={(e) => setPayoutForm({ ...payoutForm, currency: e.target.value.toUpperCase() })}
            />
            <datalist id="payout-currency-suggestions">
              <option value="IDR" />
              <option value="USD" />
              <option value="EUR" />
            </datalist>
          </div>
          <div>
            <label className={labelClass} htmlFor="payout-amount">Jumlah diterima ({payoutForm.currency || 'mata uang'})</label>
            <input
              id="payout-amount"
              name="dinozlink-payout-amount"
              autoComplete="off"
              className={inputClass}
              type="number"
              min="0"
              step="any"
              required
              value={payoutForm.amount}
              onChange={(e) => setPayoutForm({ ...payoutForm, amount: e.target.value })}
              placeholder="mis. 25.50"
            />
          </div>
          <div>
            <label className={labelClass} htmlFor="payout-rate">Kurs ke IDR</label>
            <input
              id="payout-rate"
              name="dinozlink-payout-rate"
              autoComplete="off"
              className={inputClass}
              type="number"
              min="0"
              step="any"
              required={payoutForm.currency !== 'IDR'}
              value={payoutForm.exchange_rate_idr}
              onChange={(e) => setPayoutForm({ ...payoutForm, exchange_rate_idr: e.target.value })}
              placeholder={payoutForm.currency === 'IDR' ? '1' : 'mis. 16000'}
            />
          </div>
          <div>
            <label className={labelClass} htmlFor="payout-method">Metode terima</label>
            <input
              id="payout-method"
              name="dinozlink-payout-method"
              autoComplete="off"
              className={inputClass}
              value={payoutForm.method}
              onChange={(e) => setPayoutForm({ ...payoutForm, method: e.target.value })}
              placeholder="mis. PayPal / bank lokal"
            />
          </div>
          <div>
            <label className={labelClass} htmlFor="payout-period-start">Periode pendapatan dari</label>
            <input
              id="payout-period-start"
              name="dinozlink-payout-period-start"
              autoComplete="off"
              className={inputClass}
              type="date"
              value={payoutForm.period_start}
              onChange={(e) => setPayoutForm({ ...payoutForm, period_start: e.target.value })}
            />
          </div>
          <div>
            <label className={labelClass} htmlFor="payout-period-end">Periode pendapatan sampai</label>
            <input
              id="payout-period-end"
              name="dinozlink-payout-period-end"
              autoComplete="off"
              className={inputClass}
              type="date"
              value={payoutForm.period_end}
              onChange={(e) => setPayoutForm({ ...payoutForm, period_end: e.target.value })}
            />
          </div>
          <div className="sm:col-span-2 xl:col-span-3">
            <label className={labelClass} htmlFor="payout-notes">Catatan (opsional)</label>
            <textarea
              id="payout-notes"
              name="dinozlink-payout-notes"
              autoComplete="off"
              className={inputClass}
              rows={2}
              value={payoutForm.notes}
              onChange={(e) => setPayoutForm({ ...payoutForm, notes: e.target.value })}
              placeholder="mis. Payout Monetag Desember, sudah masuk PayPal"
            />
          </div>
          <div className="flex items-end">
            <button className={primaryButtonClass} disabled={busy !== ''}>
              <Wallet className="h-4 w-4" />
              {busy.startsWith('payout-')
                ? 'Menyimpan...'
                : editingPayoutId !== null
                  ? 'Simpan koreksi payout'
                  : 'Catat payout diterima'}
            </button>
          </div>
          <div className="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm dark:border-white/10 dark:bg-white/5 sm:col-span-2 xl:col-span-4">
            Kas yang akan tercatat: <strong>{formatIdr(num(payoutForm.amount) * num(payoutForm.exchange_rate_idr, 1))}</strong>
            <span className="text-slate-500 dark:text-slate-400">
              {' '}({payoutForm.amount || '0'} {payoutForm.currency || ''} × kurs {payoutForm.exchange_rate_idr || '1'})
            </span>
          </div>
        </form>

        <div className="mt-6">
          <h3 className="mb-3 font-black text-slate-950 dark:text-white">Riwayat payout diterima</h3>
          {payouts.length === 0 ? (
            <EmptyState
              title="Belum ada payout diterima"
              description="Setelah uang Monetag, HilltopAds, atau Adsterra benar-benar cair, catat di form di atas agar rasio cakupan kas bisa dihitung."
            />
          ) : (
            <div className="max-w-full overflow-x-auto">
              <table className="w-full min-w-[980px] text-left text-sm">
                <thead>
                  <tr className="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-400 dark:border-white/10">
                    <th className="py-3 pr-4">Tanggal terima</th>
                    <th className="py-3 pr-4">Penyedia</th>
                    <th className="py-3 pr-4">Jumlah asal</th>
                    <th className="py-3 pr-4">Kurs IDR</th>
                    <th className="py-3 pr-4">Kas IDR</th>
                    <th className="py-3 pr-4">Metode</th>
                    <th className="py-3 pr-4">Periode dicakup</th>
                    <th className="py-3 pr-4">Catatan</th>
                    <th className="py-3">Aksi</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100 dark:divide-white/10">
                  {payouts.map((payout) => (
                    <tr key={payout.id} className="align-top">
                      <td className="py-4 pr-4 font-black text-slate-950 dark:text-white">{formatDay(payout.received_date)}</td>
                      <td className="py-4 pr-4">{payout.label ?? providerLabel(payout.platform)}</td>
                      <td className="py-4 pr-4">{num(payout.amount).toLocaleString('id-ID')} {payout.currency ?? ''}</td>
                      <td className="py-4 pr-4">{formatNumber(num(payout.exchange_rate_idr))}</td>
                      <td className="py-4 pr-4 font-bold">{formatIdr(num(payout.amount_idr))}</td>
                      <td className="py-4 pr-4">{payout.method ?? '-'}</td>
                      <td className="py-4 pr-4">
                        {payout.period_start || payout.period_end
                          ? `${formatDay(payout.period_start)} – ${formatDay(payout.period_end)}`
                          : '-'}
                      </td>
                      <td className="py-4 pr-4 text-slate-500 dark:text-slate-400">{payout.notes ?? '-'}</td>
                      <td className="py-4">
                        <div className="flex flex-wrap gap-2">
                          <button className={secondaryButtonClass} disabled={busy !== ''} onClick={() => editPayout(payout)}>
                            <Pencil className="h-4 w-4" /> Edit
                          </button>
                          <button className={dangerButtonClass} disabled={busy !== ''} onClick={() => deletePayout(payout)}>
                            <Trash2 className="h-4 w-4" /> Hapus
                          </button>
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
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
                        {hasValue(record.total_credit_idr ?? record.total_credited_idr) && (
                          <span className="ml-2 text-sm text-cyan-700 dark:text-cyan-300">
                            {formatIdr(num(record.total_credit_idr ?? record.total_credited_idr))} dikreditkan
                          </span>
                        )}
                      </p>
                      <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        {formatNumber(num(record.candidate_count))} klik kandidat · kuota {formatNumber(num(record.approved_quota_count ?? record.approved_count))} disetujui · {formatNumber(num(record.rejected_count))} ditolak
                        {hasValue(record.average_revenue_per_click_idr ?? record.average_per_click_idr) && <> · rata-rata {formatIdr(num(record.average_revenue_per_click_idr ?? record.average_per_click_idr))}/klik</>}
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
                  <strong>Monetag: Manual/CSV.</strong> HilltopAds dan Adsterra: <strong>API belum terhubung</strong>.
                  Kunci yang disimpan belum dipakai menarik laporan otomatis — laporan tetap diinput manual atau CSV
                  sampai integrasi API selesai. Kunci tidak pernah ditampilkan kembali di halaman ini.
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

          <form className="mt-5 grid gap-4" onSubmit={submitCredential} autoComplete="off">
            <div>
              <label className={labelClass} htmlFor="recon-cred-platform">Penyedia untuk kunci API</label>
              <select
                id="recon-cred-platform"
                name="dinozlink-credential-provider"
                autoComplete="off"
                className={inputClass}
                required
                value={credentialForm.platform}
                onChange={(e) => setCredentialForm({ ...credentialForm, platform: e.target.value })}
              >
                <option value="hilltopads">HilltopAds — API belum terhubung</option>
                <option value="adsterra">Adsterra — API belum terhubung</option>
              </select>
              <p className="mt-2 text-xs leading-5 text-slate-500 dark:text-slate-400">
                Monetag tidak memakai form kunci ini; laporannya diinput lewat form manual atau CSV.
              </p>
            </div>
            <div>
              <label className={labelClass} htmlFor="recon-cred-key">Kunci API</label>
              <input
                id="recon-cred-key"
                name="dinozlink-provider-api-key"
                className={inputClass}
                type="password"
                autoComplete="new-password"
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

function FinanceDashboard({
  finance,
  range,
  loading,
  onRangeChange,
  onApply,
  onPreset,
}: {
  finance: FinanceOverview
  range: { start: string; end: string }
  loading: boolean
  onRangeChange: (range: { start: string; end: string }) => void
  onApply: () => void
  onPreset: (days: number) => void
}) {
  const plan = planStatusLabel(finance.revenue.plan_status)
  const hasAnyData =
    finance.traffic.raw_visits > 0 ||
    finance.traffic.candidate_clicks > 0 ||
    num(finance.revenue.reported_total_idr) > 0 ||
    num(finance.provider_cash.payout_received_range_idr) > 0

  return (
    <Card>
      <div className="flex flex-wrap items-start justify-between gap-4">
        <div>
          <div className="flex items-center gap-2">
            <Wallet className="h-6 w-6 text-cyan-700 dark:text-cyan-300" />
            <h2 className="text-lg font-black text-slate-950 dark:text-white">
              Total keuangan & kesesuaian trafik
            </h2>
          </div>
          <p className="mt-1 max-w-4xl text-sm leading-6 text-slate-500 dark:text-slate-400">
            Tempat menotal trafik, pendapatan yang <strong>dilaporkan</strong> penyedia, payout yang{' '}
            <strong>benar-benar sudah diterima</strong>, kewajiban ke member, dan margin pemilik.
            Pendapatan laporan belum tentu cair; kas hanya bertambah setelah payout penyedia kamu catat di bawah.
          </p>
        </div>
        <Badge tone={plan.tone}>{plan.label}</Badge>
      </div>

      <div className="mt-5 flex flex-wrap items-end gap-3">
        <button className={secondaryButtonClass} onClick={() => onPreset(7)} disabled={loading}>
          7 hari
        </button>
        <button className={secondaryButtonClass} onClick={() => onPreset(30)} disabled={loading}>
          30 hari
        </button>
        <div>
          <label className={labelClass} htmlFor="finance-start">Dari tanggal</label>
          <input
            id="finance-start"
            name="dinozlink-finance-start"
            autoComplete="off"
            className={inputClass}
            type="date"
            value={range.start}
            onChange={(e) => onRangeChange({ ...range, start: e.target.value })}
          />
        </div>
        <div>
          <label className={labelClass} htmlFor="finance-end">Sampai tanggal</label>
          <input
            id="finance-end"
            name="dinozlink-finance-end"
            autoComplete="off"
            className={inputClass}
            type="date"
            value={range.end}
            onChange={(e) => onRangeChange({ ...range, end: e.target.value })}
          />
        </div>
        <button className={primaryButtonClass} onClick={onApply} disabled={loading || !range.start || !range.end}>
          {loading ? 'Memuat...' : 'Terapkan rentang'}
        </button>
      </div>

      {!hasAnyData && (
        <div className="mt-5 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm leading-6 text-slate-600 dark:border-white/10 dark:bg-white/5 dark:text-slate-300">
          Belum ada trafik, laporan pendapatan, atau payout pada rentang ini. Semua angka tampil 0 dari data nyata;
          dashboard akan terisi setelah shortlink diklik, laporan Monetag/HilltopAds/Adsterra diinput, dan payout
          yang cair dicatat.
        </div>
      )}

      {finance.warnings.length > 0 && (
        <div className="mt-5 grid gap-3">
          {finance.warnings.map((warning) => (
            <div
              key={warning.code}
              className={
                warning.level === 'danger'
                  ? 'rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm leading-6 text-rose-900 dark:border-rose-400/20 dark:bg-rose-400/10 dark:text-rose-100'
                  : warning.level === 'warning'
                    ? 'rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-900 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-100'
                    : 'rounded-2xl border border-cyan-200 bg-cyan-50 p-4 text-sm leading-6 text-cyan-900 dark:border-cyan-400/20 dark:bg-cyan-400/10 dark:text-cyan-100'
              }
            >
              <strong>{warning.level === 'danger' ? 'Perlu perhatian: ' : 'Catatan kas: '}</strong>
              {warning.message}
              {num(warning.amount_idr) > 0 && (
                <> Selisih saat ini <strong>{formatIdr(num(warning.amount_idr))}</strong>.</>
              )}
            </div>
          ))}
        </div>
      )}

      <div className="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Raw visit" value={formatNumber(finance.traffic.raw_visits)} hint="Pembukaan shortlink pada rentang ini." icon={<ClipboardList className="h-5 w-5" />} />
        <StatCard label="Klik kandidat" value={formatNumber(finance.traffic.candidate_clicks)} hint={`${percentRatio(finance.traffic.candidate_ratio)} dari raw visit menyelesaikan alur.`} icon={<Hourglass className="h-5 w-5" />} />
        <StatCard label="Klik terverifikasi" value={formatNumber(finance.traffic.verified_clicks)} hint={`${percentRatio(finance.traffic.verified_ratio)} dari kandidat lolos validasi.`} icon={<CheckCircle2 className="h-5 w-5" />} />
        <StatCard label="Ditolak / invalid" value={`${formatNumber(finance.traffic.rejected_clicks)} / ${formatNumber(finance.traffic.invalid_clicks)}`} hint={`${formatNumber(finance.traffic.awaiting_clicks)} kandidat masih menunggu laporan.`} icon={<Ban className="h-5 w-5" />} />
        <StatCard label="Impresi penyedia" value={formatNumber(finance.traffic.provider_impressions)} hint={`${formatNumber(finance.traffic.provider_clicks)} klik menurut laporan penyedia.`} icon={<ClipboardList className="h-5 w-5" />} />
        <StatCard label="Pendapatan dilaporkan" value={formatIdr(num(finance.revenue.reported_total_idr))} hint={`Pool klik ${formatIdr(num(finance.revenue.reported_pool_idr))}; landing ${formatIdr(num(finance.revenue.reported_landing_idr))}.`} icon={<Calculator className="h-5 w-5" />} />
        <StatCard label="Rata-rata / kandidat" value={formatIdr(num(finance.revenue.per_candidate_click_idr))} hint={`Semua disetujui bila rata-rata > ${formatIdr(num(finance.revenue.full_approval_threshold_idr ?? finance.revenue.valid_threshold_idr))}/klik; kuota sebagian pool ÷ ${formatIdr(num(finance.revenue.partial_divisor_idr, 70))}; skenario rencana ${formatIdr(num(finance.revenue.plan_scenario_per_click_idr))}.`} icon={<Scale className="h-5 w-5" />} />
        <StatCard label="Rata-rata / terverifikasi" value={formatIdr(num(finance.revenue.per_verified_click_idr))} hint="Pendapatan pool dibagi klik yang sudah terverifikasi." icon={<Scale className="h-5 w-5" />} />
      </div>

      <div className="mt-6 grid gap-5 xl:grid-cols-3">
        <div className="rounded-3xl border border-slate-200 p-5 dark:border-white/10">
          <h3 className="font-black text-slate-950 dark:text-white">Kewajiban ke member</h3>
          <dl className="mt-4 grid gap-3 text-sm">
            <FinanceRow label="Earning pending" value={finance.member_obligation.earning_pending_idr} />
            <FinanceRow label="Saldo tersedia/terkonfirmasi" value={finance.member_obligation.available_confirmed_idr} />
            <FinanceRow label="Saldo tereservasi" value={finance.member_obligation.reserved_idr} />
            <FinanceRow label="Withdrawal menunggu" value={finance.member_obligation.withdrawal_waiting_idr} />
            <FinanceRow label="Sudah dibayar pada rentang" value={finance.member_obligation.paid_in_range_idr} />
            <FinanceRow label="Total kewajiban saat ini" value={finance.member_obligation.total_obligation_idr} strong />
          </dl>
          <p className="mt-4 text-xs leading-5 text-slate-500 dark:text-slate-400">{finance.member_obligation.note}</p>
        </div>

        <div className="rounded-3xl border border-slate-200 p-5 dark:border-white/10">
          <h3 className="font-black text-slate-950 dark:text-white">Kas penyedia</h3>
          <dl className="mt-4 grid gap-3 text-sm">
            <FinanceRow label="Dilaporkan sepanjang waktu" value={finance.revenue.reported_all_time_idr} />
            <FinanceRow label="Payout diterima pada rentang" value={finance.provider_cash.payout_received_range_idr} />
            <FinanceRow label="Payout diterima sepanjang waktu" value={finance.provider_cash.payout_received_all_time_idr} />
            <FinanceRow label="Dilaporkan belum cair" value={finance.provider_cash.unpaid_reported_all_time_idr} />
            <FinanceRow label="Margin kas pada rentang" value={finance.provider_cash.cash_margin_range_idr} />
            <FinanceRow label="Kekurangan kas/talangan" value={finance.provider_cash.cash_shortfall_idr} strong />
          </dl>
          <p className="mt-4 text-xs leading-5 text-slate-500 dark:text-slate-400">
            Rasio cakupan kas: <strong>{percentRatio(finance.provider_cash.cash_coverage_ratio)}</strong> dari
            kewajiban saat ini + withdrawal yang sudah dibayar sepanjang waktu.
          </p>
        </div>

        <div className="rounded-3xl border border-slate-200 p-5 dark:border-white/10">
          <h3 className="font-black text-slate-950 dark:text-white">Margin pemilik</h3>
          <dl className="mt-4 grid gap-3 text-sm">
            <FinanceRow label="Pendapatan pool dilaporkan" value={finance.revenue.reported_pool_idr} />
            <FinanceRow label="Earning member dikreditkan" value={finance.revenue.member_earning_credited_idr} />
            <FinanceRow label="Margin dari laporan" value={finance.revenue.owner_margin_reported_idr} strong />
            <FinanceRow label="Margin / klik terverifikasi" value={finance.revenue.owner_margin_per_verified_click_idr} />
            <FinanceRow label="Payout diterima - WD dibayar" value={finance.provider_cash.cash_margin_range_idr} />
          </dl>
          <p className="mt-4 text-xs leading-5 text-slate-500 dark:text-slate-400">
            Margin laporan adalah rencana di atas kertas. Margin kas baru nyata setelah payout penyedia cair dan
            withdrawal member dibayar.
          </p>
        </div>
      </div>

      <div className="mt-6 overflow-x-auto">
        <h3 className="mb-3 font-black text-slate-950 dark:text-white">Total per penyedia</h3>
        <table className="w-full min-w-[900px] text-left text-sm">
          <thead>
            <tr className="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-400 dark:border-white/10">
              <th className="py-3 pr-4">Penyedia</th>
              <th className="py-3 pr-4">Cara laporan</th>
              <th className="py-3 pr-4">Dilaporkan (rentang)</th>
              <th className="py-3 pr-4">Payout diterima (rentang)</th>
              <th className="py-3 pr-4">Dilaporkan sepanjang waktu</th>
              <th className="py-3 pr-4">Sudah cair sepanjang waktu</th>
              <th className="py-3">Belum cair</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100 dark:divide-white/10">
            {finance.providers.map((provider) => (
              <tr key={provider.platform} className="align-top">
                <td className="py-4 pr-4 font-black text-slate-950 dark:text-white">{provider.label}</td>
                <td className="py-4 pr-4"><Badge tone="sky">{provider.reporting_label}</Badge></td>
                <td className="py-4 pr-4 font-bold">{formatIdr(num(provider.reported_range_idr))}</td>
                <td className="py-4 pr-4">{formatIdr(num(provider.payout_received_range_idr))}</td>
                <td className="py-4 pr-4">{formatIdr(num(provider.reported_all_time_idr))}</td>
                <td className="py-4 pr-4">{formatIdr(num(provider.payout_received_all_time_idr))}</td>
                <td className="py-4 font-bold">{formatIdr(num(provider.unpaid_reported_all_time_idr))}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <div className="mt-6 overflow-x-auto">
        <h3 className="mb-3 font-black text-slate-950 dark:text-white">Ringkasan harian</h3>
        <table className="w-full min-w-[980px] text-left text-sm">
          <thead>
            <tr className="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-400 dark:border-white/10">
              <th className="py-3 pr-4">Tanggal</th>
              <th className="py-3 pr-4">Raw</th>
              <th className="py-3 pr-4">Kandidat</th>
              <th className="py-3 pr-4">Terverifikasi</th>
              <th className="py-3 pr-4">Pendapatan pool</th>
              <th className="py-3 pr-4">Rata-rata/klik</th>
              <th className="py-3 pr-4">Earning member</th>
              <th className="py-3 pr-4">Margin</th>
              <th className="py-3">Status kuota</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100 dark:divide-white/10">
            {finance.daily.map((row) => {
              const status = planStatusLabel(row.threshold_status)
              return (
                <tr key={row.date} className="align-top">
                  <td className="py-3 pr-4 font-black text-slate-950 dark:text-white">{formatDay(row.date)}</td>
                  <td className="py-3 pr-4">{formatNumber(row.raw_visits)}</td>
                  <td className="py-3 pr-4">{formatNumber(row.candidate_clicks)}</td>
                  <td className="py-3 pr-4">{formatNumber(row.verified_clicks)}</td>
                  <td className="py-3 pr-4 font-bold">{formatIdr(num(row.revenue_pool_idr))}</td>
                  <td className="py-3 pr-4">{formatIdr(num(row.average_per_candidate_idr))}</td>
                  <td className="py-3 pr-4">{formatIdr(num(row.member_earning_idr))}</td>
                  <td className="py-3 pr-4 font-bold">{formatIdr(num(row.owner_margin_idr))}</td>
                  <td className="py-3"><Badge tone={status.tone}>{status.label}</Badge></td>
                </tr>
              )
            })}
          </tbody>
        </table>
      </div>
    </Card>
  )
}

function FinanceRow({ label, value, strong = false }: { label: string; value: string; strong?: boolean }) {
  return (
    <div className="flex items-start justify-between gap-4">
      <dt className="text-slate-500 dark:text-slate-400">{label}</dt>
      <dd className={strong ? 'font-black text-slate-950 dark:text-white' : 'font-bold text-slate-800 dark:text-slate-100'}>
        {formatIdr(num(value))}
      </dd>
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
      <td className="py-4 pr-4">{providerLabel(report.platform)}</td>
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
        <p className="font-black text-slate-950 dark:text-white">{credential.label ?? providerLabel(credential.platform)}</p>
        <p className="text-xs text-slate-500 dark:text-slate-400">
          {credential.platform === 'monetag'
            ? 'Laporan diinput manual atau impor CSV.'
            : hasKey
              ? 'Kunci API tersimpan (tidak ditampilkan).'
              : 'Belum ada kunci API tersimpan.'}
        </p>
      </div>
      <Badge tone="sky">{credential.reporting_label ?? (credential.platform === 'monetag' ? 'Manual/CSV' : 'API belum terhubung')}</Badge>
    </div>
  )
}
