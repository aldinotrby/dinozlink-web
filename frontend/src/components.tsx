import type { ReactNode } from 'react'
import { AlertTriangle, LoaderCircle } from 'lucide-react'
import { friendlyErrorMessage } from './api'

export const inputClass =
  'w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-950 outline-none transition placeholder:text-slate-400 focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/10 dark:border-white/10 dark:bg-white/5 dark:text-white dark:placeholder:text-slate-500'

export const labelClass = 'mb-2 block text-sm font-bold text-slate-700 dark:text-slate-200'

export const primaryButtonClass =
  'inline-flex items-center justify-center gap-2 rounded-full bg-cyan-600 px-5 py-3 text-sm font-extrabold text-white shadow-lg shadow-cyan-600/25 transition hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-50'

export const secondaryButtonClass =
  'inline-flex items-center justify-center gap-2 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-800 transition hover:border-cyan-300 hover:text-cyan-700 disabled:cursor-not-allowed disabled:opacity-50 dark:border-white/10 dark:bg-white/5 dark:text-slate-100 dark:hover:border-cyan-400/40 dark:hover:text-cyan-200'

export const dangerButtonClass =
  'inline-flex items-center justify-center gap-2 rounded-full border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-bold text-red-700 transition hover:bg-red-100 disabled:cursor-not-allowed disabled:opacity-50 dark:border-red-400/20 dark:bg-red-400/10 dark:text-red-200'

export function Card({ children, className = '' }: { children: ReactNode; className?: string }) {
  return (
    <section
      className={`min-w-0 max-w-full rounded-[1.75rem] border border-slate-200/90 bg-white/90 p-5 shadow-[0_18px_55px_rgba(15,23,42,0.06)] backdrop-blur dark:border-white/10 dark:bg-white/[0.045] dark:shadow-none sm:p-6 ${className}`}
    >
      {children}
    </section>
  )
}

export function PageHeader({
  eyebrow,
  title,
  description,
  action,
}: {
  eyebrow: string
  title: string
  description: string
  action?: ReactNode
}) {
  return (
    <div className="mb-7 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p className="text-xs font-black uppercase tracking-[0.18em] text-cyan-600 dark:text-cyan-300">{eyebrow}</p>
        <h1 className="mt-2 text-3xl font-black tracking-tight text-slate-950 dark:text-white sm:text-4xl">{title}</h1>
        <p className="mt-2 max-w-2xl leading-7 text-slate-600 dark:text-slate-400">{description}</p>
      </div>
      {action}
    </div>
  )
}

export function StatCard({
  label,
  value,
  hint,
  icon,
}: {
  label: string
  value: string
  hint?: string
  icon: ReactNode
}) {
  return (
    <Card className="p-5">
      <div className="flex items-start justify-between gap-4">
        <div>
          <p className="text-sm font-bold text-slate-500 dark:text-slate-400">{label}</p>
          <p className="mt-2 break-words text-2xl font-black tracking-tight text-slate-950 dark:text-white">{value}</p>
          {hint && <p className="mt-1 text-xs leading-5 text-slate-500 dark:text-slate-400">{hint}</p>}
        </div>
        <div className="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-cyan-100 text-cyan-700 dark:bg-cyan-400/10 dark:text-cyan-200">
          {icon}
        </div>
      </div>
    </Card>
  )
}

export function Badge({ children, tone = 'slate' }: { children: ReactNode; tone?: 'slate' | 'green' | 'sky' | 'red' | 'cyan' }) {
  const tones = {
    slate: 'bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-200',
    green: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-200',
    sky: 'bg-sky-100 text-sky-800 dark:bg-sky-400/10 dark:text-sky-200',
    red: 'bg-red-100 text-red-800 dark:bg-red-400/10 dark:text-red-200',
    cyan: 'bg-cyan-100 text-cyan-800 dark:bg-cyan-400/10 dark:text-cyan-200',
  }
  return <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-extrabold ${tones[tone]}`}>{children}</span>
}

export function Loading({ label = 'Memuat data...' }: { label?: string }) {
  return (
    <div className="flex min-h-48 items-center justify-center gap-3 text-slate-500 dark:text-slate-400">
      <LoaderCircle className="h-5 w-5 animate-spin" />
      <span className="font-bold">{label}</span>
    </div>
  )
}

export function ErrorBox({ message }: { message: string }) {
  return (
    <div className="mb-5 flex gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm font-semibold leading-6 text-red-800 dark:border-red-400/20 dark:bg-red-400/10 dark:text-red-100">
      <AlertTriangle className="mt-0.5 h-5 w-5 shrink-0" />
      <span>{friendlyErrorMessage(message)}</span>
    </div>
  )
}

export function SuccessBox({ message }: { message: string }) {
  return (
    <div className="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold leading-6 text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-100">
      {message}
    </div>
  )
}

export function EmptyState({ title, description }: { title: string; description: string }) {
  return (
    <div className="rounded-3xl border border-dashed border-slate-300 p-8 text-center dark:border-white/15">
      <p className="font-black text-slate-900 dark:text-white">{title}</p>
      <p className="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500 dark:text-slate-400">{description}</p>
    </div>
  )
}

export function formatIdr(value: string | number): string {
  const number = typeof value === 'string' ? Number(value) : value
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: number % 1 === 0 ? 0 : 2,
  }).format(Number.isFinite(number) ? number : 0)
}

export function formatNumber(value: number): string {
  return new Intl.NumberFormat('id-ID').format(value)
}

export function formatDate(value: string | null): string {
  if (!value) return '-'
  return new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'Asia/Jakarta',
  }).format(new Date(value))
}

export function statusLabel(status: string): string {
  const labels: Record<string, string> = {
    active: 'Aktif',
    disabled: 'Nonaktif',
    flagged: 'Ditandai',
    suspended: 'Ditangguhkan',
    awaiting_reconciliation: 'Menunggu validasi',
    awaiting_process: 'Siap diproses',
    estimated: 'Pending (sudah terverifikasi)',
    confirmed: 'Terkonfirmasi',
    reconciliation_rejected: 'Tidak lolos validasi',
    rejected: 'Ditolak',
    reversed: 'Dibalikkan',
    candidate: 'Kandidat',
    ready: 'Siap diproses',
    awaiting_report: 'Menunggu validasi',
    no_report: 'Belum ada laporan',
    partially_approved: 'Disetujui sebagian',
    held: 'Menunggu laporan',
    manual_review: 'Menunggu laporan',
    processed: 'Terproses',
    credited: 'Sudah dikreditkan',
    pending: 'Menunggu',
    approved: 'Disetujui',
    processing: 'Diproses',
    paid: 'Dibayar',
    failed: 'Gagal',
    cancelled: 'Dibatalkan',
    open: 'Terbuka',
    reviewing: 'Ditinjau',
    resolved: 'Selesai',
  }
  return labels[status] ?? status
}

export function statusTone(status: string): 'slate' | 'green' | 'sky' | 'red' | 'cyan' {
  if (['active', 'confirmed', 'paid', 'resolved', 'approved', 'partially_approved', 'processed', 'credited'].includes(status)) return 'green'
  if (['pending', 'estimated', 'processing', 'reviewing', 'open', 'awaiting_reconciliation', 'candidate', 'ready', 'awaiting_report', 'no_report', 'held', 'manual_review'].includes(status)) return 'sky'
  if (['disabled', 'suspended', 'rejected', 'reconciliation_rejected', 'failed', 'flagged'].includes(status)) return 'red'
  return 'slate'
}
