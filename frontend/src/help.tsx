import { useCallback, useEffect, useState } from 'react'
import type { FormEvent } from 'react'
import {
  ArrowDown,
  ArrowUp,
  Clock3,
  ExternalLink,
  LifeBuoy,
  Mail,
  Megaphone,
  MessageCircle,
  Pencil,
  Plus,
  Send,
  Trash2,
  Users,
} from 'lucide-react'
import { api, jsonBody } from './api'
import type { HelpChannel, HelpChannelType, HelpContent, HelpData } from './types'
import {
  Badge,
  Card,
  EmptyState,
  ErrorBox,
  Loading,
  PageHeader,
  dangerButtonClass,
  inputClass,
  labelClass,
  primaryButtonClass,
  secondaryButtonClass,
} from './components'

const HELP_TYPES: Array<{
  id: HelpChannelType
  label: string
  icon: typeof MessageCircle
  defaultButton: string
  valueLabel?: string
  valuePlaceholder?: string
  urlLabel?: string
  urlPlaceholder?: string
  hint: string
}> = [
  {
    id: 'whatsapp_admin',
    label: 'WhatsApp Admin',
    icon: MessageCircle,
    defaultButton: 'Chat WhatsApp',
    valueLabel: 'Nomor WhatsApp admin',
    valuePlaceholder: '081234567890',
    hint: 'Nomor dinormalisasi otomatis ke format internasional (08... menjadi 62...) dan dibuka lewat wa.me.',
  },
  {
    id: 'whatsapp_group',
    label: 'Grup WhatsApp',
    icon: Users,
    defaultButton: 'Gabung Grup',
    urlLabel: 'Link undangan grup WhatsApp',
    urlPlaceholder: 'https://chat.whatsapp.com/...',
    hint: 'Salin link undangan grup dari WhatsApp (Info grup → Undang via tautan).',
  },
  {
    id: 'whatsapp_channel',
    label: 'Channel WhatsApp',
    icon: Megaphone,
    defaultButton: 'Ikuti Channel',
    urlLabel: 'Link channel WhatsApp',
    urlPlaceholder: 'https://whatsapp.com/channel/...',
    hint: 'Link channel resmi DinozLink untuk pengumuman ke member.',
  },
  {
    id: 'email',
    label: 'Email',
    icon: Mail,
    defaultButton: 'Kirim Email',
    valueLabel: 'Alamat email bantuan',
    valuePlaceholder: 'bantuan@domainanda.com',
    hint: 'Tombol membuka aplikasi email member dengan alamat tujuan terisi.',
  },
  {
    id: 'telegram',
    label: 'Telegram',
    icon: Send,
    defaultButton: 'Chat Telegram',
    valueLabel: 'Username Telegram',
    valuePlaceholder: '@dinozlink',
    urlLabel: 'atau link Telegram',
    urlPlaceholder: 'https://t.me/dinozlink',
    hint: 'Isi username saja, atau tempel link t.me — salah satu cukup.',
  },
  {
    id: 'custom_link',
    label: 'Tautan Khusus',
    icon: LifeBuoy,
    defaultButton: 'Buka Tautan',
    urlLabel: 'URL tautan bantuan',
    urlPlaceholder: 'https://...',
    hint: 'Untuk halaman panduan, formulir, atau kanal lain. Hanya http/https publik.',
  },
]

function helpTypeMeta(type: HelpChannelType) {
  return HELP_TYPES.find((item) => item.id === type) ?? HELP_TYPES[0]
}

/* ---------------- Halaman Bantuan member ---------------- */

export function HelpPage() {
  const [data, setData] = useState<HelpData | null>(null)
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    let active = true
    api<HelpData>('/api/help')
      .then((response) => {
        if (active) setData(response.data)
      })
      .catch((err: unknown) => {
        if (active) setError(err instanceof Error ? err.message : 'Halaman bantuan gagal dimuat.')
      })
      .finally(() => {
        if (active) setLoading(false)
      })
    return () => {
      active = false
    }
  }, [])

  if (loading) return <Loading label="Memuat halaman bantuan..." />
  if (!data) return <ErrorBox message={error || 'Halaman bantuan tidak tersedia.'} />

  const { content, channels } = data
  return (
    <>
      <PageHeader
        eyebrow="Bantuan DinozLink"
        title={content.help_title || 'Butuh bantuan?'}
        description={content.help_intro || ''}
      />
      {content.help_service_hours && (
        <p className="mb-5 inline-flex items-center gap-2 rounded-full border border-cyan-200 bg-cyan-50 px-4 py-2 text-sm font-bold text-cyan-800 dark:border-cyan-400/20 dark:bg-cyan-400/10 dark:text-cyan-200">
          <Clock3 className="h-4 w-4" /> Jam layanan: {content.help_service_hours}
        </p>
      )}
      {channels.length === 0 ? (
        <EmptyState
          title="Kanal bantuan belum tersedia"
          description="Admin belum mengaktifkan kanal bantuan. Coba lagi nanti, atau periksa halaman Persyaratan & Aturan untuk jawaban yang paling sering dicari."
        />
      ) : (
        <div className="grid gap-4 sm:grid-cols-2">
          {channels.map((channel) => {
            const meta = helpTypeMeta(channel.type)
            const Icon = meta.icon
            return (
              <Card key={channel.id} className="flex flex-col">
                <div className="flex items-start gap-4">
                  <span className="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-cyan-600 text-white shadow-lg shadow-cyan-600/25">
                    <Icon className="h-6 w-6" />
                  </span>
                  <div className="min-w-0">
                    <h2 className="text-base font-black text-slate-950 dark:text-white">{channel.label}</h2>
                    <p className="text-xs font-bold uppercase tracking-wide text-cyan-700 dark:text-cyan-300">{meta.label}</p>
                    {channel.display_value && (
                      <p className="mt-1 break-all text-sm font-semibold text-slate-600 dark:text-slate-300">
                        {channel.display_value}
                      </p>
                    )}
                  </div>
                </div>
                {channel.description && (
                  <p className="mt-3 flex-1 text-sm leading-6 text-slate-600 dark:text-slate-300">{channel.description}</p>
                )}
                {channel.action_url && (
                  <a
                    href={channel.action_url}
                    target="_blank"
                    rel="noopener noreferrer"
                    className={`${primaryButtonClass} mt-4 w-full sm:w-auto sm:self-start`}
                  >
                    {channel.button_text || meta.defaultButton}
                    <ExternalLink className="h-4 w-4" />
                  </a>
                )}
              </Card>
            )
          })}
        </div>
      )}
    </>
  )
}

/* ---------------- Tab Bantuan panel admin ---------------- */

type Notify = (message: string, isError?: boolean) => void

interface HelpForm {
  type: HelpChannelType
  label: string
  value: string
  url: string
  description: string
  button_text: string
  prefilled_message: string
  sort_order: string
  is_active: boolean
}

const EMPTY_HELP_FORM: HelpForm = {
  type: 'whatsapp_admin',
  label: '',
  value: '',
  url: '',
  description: '',
  button_text: '',
  prefilled_message: '',
  sort_order: '0',
  is_active: true,
}

function errMsg(err: unknown, fallback: string): string {
  return err instanceof Error ? err.message : fallback
}

export function HelpAdminSection({ notify }: { notify: Notify }) {
  const [channels, setChannels] = useState<HelpChannel[]>([])
  const [content, setContent] = useState<HelpContent>({ help_title: '', help_intro: '', help_service_hours: '' })
  const [loading, setLoading] = useState(true)
  const [form, setForm] = useState<HelpForm>(EMPTY_HELP_FORM)
  const [editingId, setEditingId] = useState<string | null>(null)
  const [showForm, setShowForm] = useState(false)
  const [saving, setSaving] = useState(false)
  const [savingContent, setSavingContent] = useState(false)

  const load = useCallback(async () => {
    setLoading(true)
    try {
      const response = await api<HelpData>('/api/admin/help-channels')
      setChannels(response.data.channels)
      setContent(response.data.content)
    } catch (err) {
      notify(errMsg(err, 'Kanal bantuan gagal dimuat.'), true)
    } finally {
      setLoading(false)
    }
  }, [notify])

  useEffect(() => {
    void load()
  }, [load])

  const meta = helpTypeMeta(form.type)

  function startNew() {
    setEditingId(null)
    setForm({ ...EMPTY_HELP_FORM, sort_order: String(channels.length) })
    setShowForm(true)
  }

  function startEdit(channel: HelpChannel) {
    setEditingId(channel.id)
    setForm({
      type: channel.type,
      label: channel.label,
      value: channel.value ?? '',
      url: channel.url ?? '',
      description: channel.description ?? '',
      button_text: channel.button_text ?? '',
      prefilled_message: channel.prefilled_message ?? '',
      sort_order: String(channel.sort_order),
      is_active: channel.is_active,
    })
    setShowForm(true)
  }

  async function save(event: FormEvent) {
    event.preventDefault()
    if (!form.label.trim()) return notify('Label kanal wajib diisi.', true)
    const payload = {
      type: form.type,
      label: form.label.trim(),
      value: form.value.trim() || null,
      url: form.url.trim() || null,
      description: form.description.trim() || null,
      button_text: form.button_text.trim() || null,
      prefilled_message: form.prefilled_message.trim() || null,
      sort_order: Number(form.sort_order || 0),
      is_active: form.is_active,
    }
    setSaving(true)
    try {
      if (editingId) {
        await api(`/api/admin/help-channels/${editingId}`, { method: 'PATCH', body: jsonBody(payload) })
        notify(`Kanal bantuan "${payload.label}" diperbarui.`)
      } else {
        await api('/api/admin/help-channels', { method: 'POST', body: jsonBody(payload) })
        notify(`Kanal bantuan "${payload.label}" ditambahkan.`)
      }
      setShowForm(false)
      setEditingId(null)
      setForm(EMPTY_HELP_FORM)
      await load()
    } catch (err) {
      notify(errMsg(err, 'Kanal bantuan gagal disimpan.'), true)
    } finally {
      setSaving(false)
    }
  }

  async function toggleActive(channel: HelpChannel) {
    try {
      await api(`/api/admin/help-channels/${channel.id}`, {
        method: 'PATCH',
        body: jsonBody({ is_active: !channel.is_active }),
      })
      notify(channel.is_active ? `Kanal "${channel.label}" dinonaktifkan.` : `Kanal "${channel.label}" diaktifkan.`)
      await load()
    } catch (err) {
      notify(errMsg(err, 'Status kanal gagal diubah.'), true)
    }
  }

  async function remove(channel: HelpChannel) {
    if (!window.confirm(`Hapus kanal bantuan "${channel.label}"? Member tidak akan melihatnya lagi.`)) return
    try {
      await api(`/api/admin/help-channels/${channel.id}`, { method: 'DELETE' })
      notify(`Kanal bantuan "${channel.label}" dihapus.`)
      if (editingId === channel.id) {
        setShowForm(false)
        setEditingId(null)
      }
      await load()
    } catch (err) {
      notify(errMsg(err, 'Kanal bantuan gagal dihapus.'), true)
    }
  }

  async function move(index: number, direction: -1 | 1) {
    const target = index + direction
    if (target < 0 || target >= channels.length) return
    const reordered = [...channels]
    const [moved] = reordered.splice(index, 1)
    reordered.splice(target, 0, moved)
    setChannels(reordered)
    try {
      await api('/api/admin/help-channels/reorder', {
        method: 'POST',
        body: jsonBody({ ids: reordered.map((channel) => channel.id) }),
      })
      await load()
    } catch (err) {
      notify(errMsg(err, 'Urutan kanal gagal disimpan.'), true)
      await load()
    }
  }

  async function saveContent(event: FormEvent) {
    event.preventDefault()
    setSavingContent(true)
    try {
      await api('/api/admin/help/content', { method: 'PATCH', body: jsonBody(content) })
      notify('Teks halaman Bantuan disimpan.')
    } catch (err) {
      notify(errMsg(err, 'Teks halaman Bantuan gagal disimpan.'), true)
    } finally {
      setSavingContent(false)
    }
  }

  if (loading) return <Loading label="Memuat kanal bantuan..." />

  return (
    <div className="space-y-5">
      <Card>
        <div className="flex flex-wrap items-start justify-between gap-3">
          <div>
            <h2 className="text-lg font-black text-slate-950 dark:text-white">Kanal bantuan member</h2>
            <p className="mt-1 max-w-2xl text-sm leading-6 text-slate-500 dark:text-slate-400">
              Tambahkan kolom kanal sebanyak yang dibutuhkan: WhatsApp admin, grup WhatsApp, channel WhatsApp,
              email, Telegram, atau tautan khusus. Kanal aktif tampil di dashboard member pada menu
              Lainnya → Bantuan. Belum ada kanal bawaan — isi nomor dan link resmi Anda sendiri.
            </p>
          </div>
          <button className={primaryButtonClass} onClick={startNew}>
            <Plus className="h-4 w-4" /> Tambah kanal
          </button>
        </div>

        {channels.length === 0 && !showForm && (
          <div className="mt-5">
            <EmptyState
              title="Belum ada kanal bantuan"
              description="Klik Tambah kanal, pilih jenisnya (mis. WhatsApp Admin), isi nomor/link resmi, lalu aktifkan. Selama kosong, member melihat pemberitahuan bahwa kanal bantuan belum tersedia."
            />
          </div>
        )}

        {showForm && (
          <form onSubmit={save} className="mt-5 space-y-4 rounded-3xl border border-cyan-200 bg-cyan-50/60 p-4 dark:border-cyan-400/20 dark:bg-cyan-400/5 sm:p-5">
            <h3 className="text-base font-black text-slate-950 dark:text-white">
              {editingId ? 'Edit kanal bantuan' : 'Tambah kanal bantuan'}
            </h3>
            <div className="grid gap-4 sm:grid-cols-2">
              <div>
                <label className={labelClass} htmlFor="help-type">Jenis kanal</label>
                <select
                  id="help-type"
                  className={inputClass}
                  value={form.type}
                  onChange={(event) => setForm({ ...form, type: event.target.value as HelpChannelType })}
                >
                  {HELP_TYPES.map((item) => (
                    <option key={item.id} value={item.id}>{item.label}</option>
                  ))}
                </select>
                <p className="mt-1.5 text-xs leading-5 text-slate-500 dark:text-slate-400">{meta.hint}</p>
              </div>
              <div>
                <label className={labelClass} htmlFor="help-label">Label tampil ke member</label>
                <input
                  id="help-label"
                  className={inputClass}
                  value={form.label}
                  onChange={(event) => setForm({ ...form, label: event.target.value })}
                  placeholder={meta.id === 'whatsapp_admin' ? 'WhatsApp Admin' : meta.label}
                  required
                />
              </div>
              {meta.valueLabel && (
                <div>
                  <label className={labelClass} htmlFor="help-value">{meta.valueLabel}</label>
                  <input
                    id="help-value"
                    className={inputClass}
                    value={form.value}
                    onChange={(event) => setForm({ ...form, value: event.target.value })}
                    placeholder={meta.valuePlaceholder}
                  />
                </div>
              )}
              {meta.urlLabel && (
                <div>
                  <label className={labelClass} htmlFor="help-url">{meta.urlLabel}</label>
                  <input
                    id="help-url"
                    className={inputClass}
                    value={form.url}
                    onChange={(event) => setForm({ ...form, url: event.target.value })}
                    placeholder={meta.urlPlaceholder}
                    inputMode="url"
                  />
                </div>
              )}
              <div>
                <label className={labelClass} htmlFor="help-button">Teks tombol (opsional)</label>
                <input
                  id="help-button"
                  className={inputClass}
                  value={form.button_text}
                  onChange={(event) => setForm({ ...form, button_text: event.target.value })}
                  placeholder={meta.defaultButton}
                />
              </div>
              <div>
                <label className={labelClass} htmlFor="help-sort">Urutan tampil</label>
                <input
                  id="help-sort"
                  className={inputClass}
                  type="number"
                  min={0}
                  max={9999}
                  value={form.sort_order}
                  onChange={(event) => setForm({ ...form, sort_order: event.target.value })}
                />
              </div>
            </div>
            <div>
              <label className={labelClass} htmlFor="help-description">Deskripsi singkat (opsional)</label>
              <textarea
                id="help-description"
                className={`${inputClass} min-h-20`}
                value={form.description}
                onChange={(event) => setForm({ ...form, description: event.target.value })}
                placeholder="Mis. Untuk kendala login, earning, dan withdrawal."
              />
            </div>
            {(form.type === 'whatsapp_admin' || form.type === 'email') && (
              <div>
                <label className={labelClass} htmlFor="help-message">
                  {form.type === 'email' ? 'Isi awal email (opsional)' : 'Pesan awal WhatsApp (opsional)'}
                </label>
                <textarea
                  id="help-message"
                  className={`${inputClass} min-h-20`}
                  value={form.prefilled_message}
                  onChange={(event) => setForm({ ...form, prefilled_message: event.target.value })}
                  placeholder="Halo admin, saya butuh bantuan terkait akun DinozLink saya."
                />
              </div>
            )}
            <label className="flex cursor-pointer items-center gap-3 text-sm font-bold text-slate-700 dark:text-slate-200">
              <input
                type="checkbox"
                className="h-5 w-5 accent-cyan-600"
                checked={form.is_active}
                onChange={(event) => setForm({ ...form, is_active: event.target.checked })}
              />
              Aktif — tampil di halaman Bantuan member
            </label>
            <div className="flex flex-wrap gap-2">
              <button type="submit" className={primaryButtonClass} disabled={saving}>
                {saving ? 'Menyimpan...' : editingId ? 'Simpan perubahan' : 'Tambah kanal'}
              </button>
              <button
                type="button"
                className={secondaryButtonClass}
                onClick={() => {
                  setShowForm(false)
                  setEditingId(null)
                }}
              >
                Batal
              </button>
            </div>
          </form>
        )}

        {channels.length > 0 && (
          <ul className="mt-5 space-y-3">
            {channels.map((channel, index) => {
              const itemMeta = helpTypeMeta(channel.type)
              const Icon = itemMeta.icon
              return (
                <li
                  key={channel.id}
                  className="flex flex-wrap items-center gap-3 rounded-3xl border border-slate-200 bg-white p-4 dark:border-white/10 dark:bg-white/5"
                >
                  <span className="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-cyan-50 text-cyan-700 dark:bg-cyan-400/10 dark:text-cyan-300">
                    <Icon className="h-5 w-5" />
                  </span>
                  <div className="min-w-0 flex-1">
                    <p className="flex flex-wrap items-center gap-2 text-sm font-extrabold text-slate-950 dark:text-white">
                      {channel.label}
                      <Badge tone={channel.is_active ? 'green' : 'slate'}>{channel.is_active ? 'Aktif' : 'Nonaktif'}</Badge>
                    </p>
                    <p className="mt-0.5 break-all text-xs text-slate-500 dark:text-slate-400">
                      {itemMeta.label}
                      {channel.display_value ? ` · ${channel.display_value}` : ''}
                      {channel.url ? ` · ${channel.url}` : ''}
                    </p>
                  </div>
                  <div className="flex flex-wrap items-center gap-1.5">
                    <button type="button" className={secondaryButtonClass} onClick={() => void move(index, -1)} disabled={index === 0} aria-label={`Naikkan ${channel.label}`}>
                      <ArrowUp className="h-4 w-4" />
                    </button>
                    <button type="button" className={secondaryButtonClass} onClick={() => void move(index, 1)} disabled={index === channels.length - 1} aria-label={`Turunkan ${channel.label}`}>
                      <ArrowDown className="h-4 w-4" />
                    </button>
                    {channel.action_url && (
                      <a className={secondaryButtonClass} href={channel.action_url} target="_blank" rel="noopener noreferrer">
                        <ExternalLink className="h-4 w-4" /> Tes
                      </a>
                    )}
                    <button type="button" className={secondaryButtonClass} onClick={() => void toggleActive(channel)}>
                      {channel.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                    </button>
                    <button type="button" className={secondaryButtonClass} onClick={() => startEdit(channel)}>
                      <Pencil className="h-4 w-4" /> Edit
                    </button>
                    <button type="button" className={dangerButtonClass} onClick={() => void remove(channel)}>
                      <Trash2 className="h-4 w-4" /> Hapus
                    </button>
                  </div>
                </li>
              )
            })}
          </ul>
        )}
      </Card>

      <Card>
        <h2 className="text-lg font-black text-slate-950 dark:text-white">Teks halaman Bantuan</h2>
        <p className="mt-1 text-sm leading-6 text-slate-500 dark:text-slate-400">
          Judul, teks pembuka, dan catatan jam layanan yang dilihat member di atas daftar kanal.
        </p>
        <form onSubmit={saveContent} className="mt-4 space-y-4">
          <div>
            <label className={labelClass} htmlFor="help-title">Judul</label>
            <input
              id="help-title"
              className={inputClass}
              value={content.help_title}
              onChange={(event) => setContent({ ...content, help_title: event.target.value })}
              placeholder="Butuh bantuan?"
              required
            />
          </div>
          <div>
            <label className={labelClass} htmlFor="help-intro">Teks pembuka</label>
            <textarea
              id="help-intro"
              className={`${inputClass} min-h-24`}
              value={content.help_intro}
              onChange={(event) => setContent({ ...content, help_intro: event.target.value })}
              placeholder="Hubungi admin DinozLink melalui kanal di bawah ini."
            />
          </div>
          <div>
            <label className={labelClass} htmlFor="help-hours">Jam layanan (opsional)</label>
            <input
              id="help-hours"
              className={inputClass}
              value={content.help_service_hours}
              onChange={(event) => setContent({ ...content, help_service_hours: event.target.value })}
              placeholder="Senin–Sabtu 09.00–17.00 WIB"
            />
          </div>
          <button type="submit" className={primaryButtonClass} disabled={savingContent}>
            {savingContent ? 'Menyimpan...' : 'Simpan teks bantuan'}
          </button>
        </form>
      </Card>
    </div>
  )
}
