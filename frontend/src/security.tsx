import { useEffect, useRef, useState } from 'react'
import type { FormEvent } from 'react'
import { QRCodeSVG } from 'qrcode.react'
import { Copy, KeyRound, MailCheck, ShieldCheck } from 'lucide-react'
import { ApiError, api, jsonBody } from './api'
import type { SecurityConfig, User } from './types'
import {
  Badge,
  Card,
  ErrorBox,
  SuccessBox,
  dangerButtonClass,
  inputClass,
  labelClass,
  primaryButtonClass,
  secondaryButtonClass,
} from './components'

const envSiteKey = (import.meta.env.VITE_TURNSTILE_SITE_KEY as string | undefined)?.trim() || null
const envGoogleClientId = (import.meta.env.VITE_GOOGLE_CLIENT_ID as string | undefined)?.trim() || null

export function useSecurityConfig(): SecurityConfig {
  const [config, setConfig] = useState<SecurityConfig>({
    require_email_verification: false,
    require_admin_two_factor: false,
    turnstile_enabled: Boolean(envSiteKey),
    turnstile_site_key: envSiteKey,
    google_enabled: Boolean(envGoogleClientId),
    google_client_id: envGoogleClientId,
  })

  useEffect(() => {
    let active = true
    api<SecurityConfig>('/api/auth/security-config')
      .then((response) => {
        if (active) setConfig(response.data)
      })
      .catch(() => {
        // Keep the local Vite site-key fallback when the API is unavailable.
      })
    return () => {
      active = false
    }
  }, [])

  return config
}

interface TurnstileApi {
  render: (
    element: HTMLElement,
    options: {
      sitekey: string
      action: string
      callback: (token: string) => void
      'expired-callback': () => void
      'error-callback': () => void
    },
  ) => string
  remove: (widgetId: string) => void
}

declare global {
  interface Window {
    turnstile?: TurnstileApi
  }
}

let turnstileScriptPromise: Promise<void> | null = null

function loadTurnstileScript(): Promise<void> {
  if (window.turnstile) return Promise.resolve()
  if (turnstileScriptPromise) return turnstileScriptPromise

  turnstileScriptPromise = new Promise((resolve, reject) => {
    const script = document.createElement('script')
    script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit'
    script.async = true
    script.defer = true
    script.onload = () => resolve()
    script.onerror = () => reject(new Error('Turnstile gagal dimuat.'))
    document.head.appendChild(script)
  })

  return turnstileScriptPromise
}

export function TurnstileWidget({
  config,
  action,
  onToken,
  resetKey = 0,
}: {
  config: SecurityConfig
  action: 'register' | 'login' | 'forgot_password'
  onToken: (token: string) => void
  resetKey?: number
}) {
  const containerRef = useRef<HTMLDivElement | null>(null)
  const [error, setError] = useState('')

  useEffect(() => {
    if (!config.turnstile_enabled || !config.turnstile_site_key || !containerRef.current) {
      onToken('')
      return
    }

    let widgetId: string | null = null
    let cancelled = false
    onToken('')
    setError('')

    loadTurnstileScript()
      .then(() => {
        if (cancelled || !containerRef.current || !window.turnstile || !config.turnstile_site_key) return
        containerRef.current.innerHTML = ''
        widgetId = window.turnstile.render(containerRef.current, {
          sitekey: config.turnstile_site_key,
          action,
          callback: onToken,
          'expired-callback': () => onToken(''),
          'error-callback': () => {
            onToken('')
            setError('Verifikasi keamanan gagal dimuat. Periksa koneksi lalu coba lagi.')
          },
        })
      })
      .catch(() => {
        if (!cancelled) setError('Verifikasi keamanan gagal dimuat. Periksa koneksi lalu coba lagi.')
      })

    return () => {
      cancelled = true
      if (widgetId && window.turnstile) {
        try {
          window.turnstile.remove(widgetId)
        } catch {
          // The widget may already have been removed by Cloudflare.
        }
      }
    }
    // onToken is a state setter wrapper supplied by the auth forms.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [action, config.turnstile_enabled, config.turnstile_site_key, resetKey])

  if (!config.turnstile_enabled || !config.turnstile_site_key) return null

  return (
    <div>
      <div ref={containerRef} className="min-h-[65px]" />
      {error && <p className="mt-2 text-sm font-semibold text-red-700 dark:text-red-300">{error}</p>}
    </div>
  )
}


interface GoogleAccountsId {
  initialize: (options: {
    client_id: string
    callback: (response: { credential?: string }) => void
  }) => void
  renderButton: (
    element: HTMLElement,
    options: { theme: string; size: string; text: string; shape: string; width: number; locale: string },
  ) => void
}

declare global {
  interface Window {
    google?: { accounts: { id: GoogleAccountsId } }
  }
}

let googleScriptPromise: Promise<void> | null = null

function loadGoogleScript(): Promise<void> {
  if (window.google?.accounts?.id) return Promise.resolve()
  if (googleScriptPromise) return googleScriptPromise

  googleScriptPromise = new Promise((resolve, reject) => {
    const script = document.createElement('script')
    script.src = 'https://accounts.google.com/gsi/client'
    script.async = true
    script.defer = true
    script.onload = () => resolve()
    script.onerror = () => reject(new Error('Google gagal dimuat.'))
    document.head.appendChild(script)
  })

  return googleScriptPromise
}

/**
 * Tombol resmi "Masuk dengan Google" (Google Identity Services).
 * Credential (ID token) diteruskan ke backend untuk diverifikasi;
 * frontend tidak pernah menyimpan token itu.
 */
export function GoogleLoginButton({
  config,
  city,
  onSuccess,
  onTwoFactorRequired,
  onError,
}: {
  config: SecurityConfig
  city?: string
  onSuccess: (user: User) => void
  onTwoFactorRequired?: () => void
  onError: (message: string) => void
}) {
  const containerRef = useRef<HTMLDivElement | null>(null)
  const cityRef = useRef(city)
  cityRef.current = city
  const callbacksRef = useRef({ onSuccess, onTwoFactorRequired, onError })
  callbacksRef.current = { onSuccess, onTwoFactorRequired, onError }
  const clientId = config.google_client_id || envGoogleClientId

  useEffect(() => {
    if (!clientId || !containerRef.current) return
    let cancelled = false

    loadGoogleScript()
      .then(() => {
        if (cancelled || !containerRef.current || !window.google) return
        window.google.accounts.id.initialize({
          client_id: clientId,
          callback: (response) => {
            if (!response.credential) {
              callbacksRef.current.onError('Login Google dibatalkan atau gagal.')
              return
            }
            void (async () => {
              try {
                const result = await api<{ user: User | null; two_factor_required?: boolean }>('/api/auth/google', {
                  method: 'POST',
                  body: jsonBody({
                    id_token: response.credential,
                    city: cityRef.current?.trim() || null,
                  }),
                })
                if (result.data.two_factor_required) {
                  callbacksRef.current.onTwoFactorRequired?.()
                  return
                }
                if (!result.data.user) throw new Error('Login Google gagal.')
                callbacksRef.current.onSuccess(result.data.user)
              } catch (err) {
                callbacksRef.current.onError(err instanceof Error ? err.message : 'Login Google gagal.')
              }
            })()
          },
        })
        containerRef.current.innerHTML = ''
        window.google.accounts.id.renderButton(containerRef.current, {
          theme: 'outline',
          size: 'large',
          text: 'continue_with',
          shape: 'pill',
          width: Math.min(containerRef.current.clientWidth || 320, 400),
          locale: 'id',
        })
      })
      .catch(() => {
        if (!cancelled) callbacksRef.current.onError('Tombol Google gagal dimuat. Periksa koneksi lalu muat ulang halaman.')
      })

    return () => {
      cancelled = true
    }
  }, [clientId])

  if (!clientId) return null

  return (
    <div>
      <div className="my-5 flex items-center gap-3 text-xs font-black uppercase tracking-wide text-slate-400">
        <span className="h-px flex-1 bg-slate-200 dark:bg-white/10" />
        atau
        <span className="h-px flex-1 bg-slate-200 dark:bg-white/10" />
      </div>
      <div ref={containerRef} className="flex min-h-[44px] w-full justify-center [&>div]:mx-auto" />
    </div>
  )
}

export function AccountSecurityCard({
  user,
  onUserChange,
}: {
  user: User
  onUserChange: (user: User) => void
}) {
  const [message, setMessage] = useState('')
  const [error, setError] = useState('')
  const [saving, setSaving] = useState(false)
  const [currentPassword, setCurrentPassword] = useState('')
  const [code, setCode] = useState('')
  const [otpCode, setOtpCode] = useState('')
  const [otpSent, setOtpSent] = useState(false)
  const [otpCooldown, setOtpCooldown] = useState(0)
  const [enrollment, setEnrollment] = useState<{ secret: string; otpauth_url: string } | null>(null)
  const [recoveryCodes, setRecoveryCodes] = useState<string[]>([])

  useEffect(() => {
    if (otpCooldown <= 0) return
    const timer = window.setInterval(() => {
      setOtpCooldown((seconds) => Math.max(0, seconds - 1))
    }, 1000)
    return () => window.clearInterval(timer)
  }, [otpCooldown])

  async function run(action: () => Promise<string>) {
    setSaving(true)
    setError('')
    setMessage('')
    try {
      setMessage(await action())
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Permintaan keamanan gagal dipreds.')
    } finally {
      setSaving(false)
    }
  }

  async function sendOtp() {
    setSaving(true)
    setError('')
    setMessage('')
    try {
      const response = await api<{ user: User; otp_retry_after_seconds?: number }>(
        '/api/auth/email/verification-notification',
        { method: 'POST', body: jsonBody({}) },
      )
      onUserChange(response.data.user)
      setOtpSent(true)
      setOtpCooldown(response.data.otp_retry_after_seconds ?? 60)
      setMessage(response.message ?? 'Kode OTP dikirim ke email Anda.')
    } catch (err) {
      if (err instanceof ApiError && err.code === 'otp_cooldown') {
        const data = err.data as { otp_retry_after_seconds?: number } | undefined
        setOtpSent(true)
        setOtpCooldown(data?.otp_retry_after_seconds ?? 60)
      }
      setError(err instanceof Error ? err.message : 'Kode OTP gagal dikirim.')
    } finally {
      setSaving(false)
    }
  }

  async function verifyOtp(event: FormEvent) {
    event.preventDefault()
    await run(async () => {
      const response = await api<{ user: User }>('/api/auth/email/verify-otp', {
        method: 'POST',
        body: jsonBody({ code: otpCode }),
      })
      onUserChange(response.data.user)
      setOtpCode('')
      setOtpSent(false)
      setOtpCooldown(0)
      return response.message ?? 'Email berhasil diverifikasi.'
    })
  }

  async function startEnrollment(event: FormEvent) {
    event.preventDefault()
    await run(async () => {
      const response = await api<{ secret: string; otpauth_url: string }>('/api/auth/two-factor/enroll', {
        method: 'POST',
        body: jsonBody({ current_password: currentPassword }),
      })
      setEnrollment(response.data)
      setRecoveryCodes([])
      return response.message ?? 'Pendaftaran 2FA dimulai.'
    })
  }

  async function confirmEnrollment(event: FormEvent) {
    event.preventDefault()
    await run(async () => {
      const response = await api<{ user: User; recovery_codes: string[] }>('/api/auth/two-factor/confirm', {
        method: 'POST',
        body: jsonBody({ code }),
      })
      onUserChange(response.data.user)
      setRecoveryCodes(response.data.recovery_codes)
      setEnrollment(null)
      setCode('')
      setCurrentPassword('')
      return response.message ?? '2FA aktif.'
    })
  }

  async function regenerateRecoveryCodes(event: FormEvent) {
    event.preventDefault()
    await run(async () => {
      const response = await api<{ recovery_codes: string[] }>('/api/auth/two-factor/recovery-codes', {
        method: 'POST',
        body: jsonBody({ current_password: currentPassword, code }),
      })
      setRecoveryCodes(response.data.recovery_codes)
      setCode('')
      setCurrentPassword('')
      return response.message ?? 'Recovery code baru dibuat.'
    })
  }

  async function disableTwoFactor(event: FormEvent) {
    event.preventDefault()
    if (!window.confirm('Nonaktifkan 2FA admin? Akun akan kembali hanya memakai kata sandi.')) return
    await run(async () => {
      const response = await api<{ user: User }>('/api/auth/two-factor', {
        method: 'DELETE',
        body: jsonBody({ current_password: currentPassword, code }),
      })
      onUserChange(response.data.user)
      setRecoveryCodes([])
      setEnrollment(null)
      setCode('')
      setCurrentPassword('')
      return response.message ?? '2FA dinonaktifkan.'
    })
  }

  async function copyRecoveryCodes() {
    await navigator.clipboard.writeText(recoveryCodes.join('\n'))
    setMessage('Recovery code disalin. Simpan di password manager atau tempat aman lain.')
  }

  return (
    <Card className="mt-5 max-w-3xl">
      <div className="flex items-start gap-3">
        <ShieldCheck className="mt-1 h-6 w-6 shrink-0 text-cyan-600 dark:text-cyan-300" />
        <div>
          <h2 className="text-lg font-black text-slate-950 dark:text-white">Keamanan akun</h2>
          <p className="mt-1 text-sm leading-6 text-slate-500 dark:text-slate-400">
            Verifikasi email memakai kode OTP 6 digit dan menjadi syarat withdrawal. Admin juga dapat mengaktifkan autentikasi dua faktor (2FA).
          </p>
        </div>
      </div>

      {message && <div className="mt-5"><SuccessBox message={message} /></div>}
      {error && <div className="mt-5"><ErrorBox message={error} /></div>}

      <div className="mt-5 rounded-2xl border border-slate-200 p-4 dark:border-white/10">
        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <div className="flex items-start gap-3">
            <MailCheck className="mt-0.5 h-5 w-5 text-cyan-600 dark:text-cyan-300" />
            <div>
              <p className="font-black text-slate-950 dark:text-white">{user.email}</p>
              <p className="mt-1 text-sm leading-6 text-slate-500 dark:text-slate-400">
                {user.email_verified
                  ? 'Email sudah terverifikasi. Withdrawal dapat diajukan.'
                  : 'Email belum terverifikasi. Verifikasi email adalah syarat untuk bisa withdrawal.'}
              </p>
            </div>
          </div>
          <Badge tone={user.email_verified ? 'green' : 'sky'}>
            {user.email_verified ? 'Terverifikasi' : 'Belum terverifikasi'}
          </Badge>
        </div>

        {!user.email_verified && (
          <div className="mt-4 border-t border-slate-100 pt-4 dark:border-white/10">
            <p className="text-sm leading-6 text-slate-500 dark:text-slate-400">
              Klik <strong>Kirim kode</strong>, lalu masukkan kode OTP 6 digit yang dikirim ke email di atas.
              Kode berlaku 10 menit dan hanya dapat dipakai sekali.
            </p>
            <form className="mt-3 flex flex-col gap-3 sm:flex-row sm:items-end" onSubmit={verifyOtp}>
              <div className="sm:w-56">
                <label className={labelClass} htmlFor="email-otp-code">Kode OTP</label>
                <input
                  id="email-otp-code"
                  className={`${inputClass} text-center text-lg font-black tracking-[0.35em]`}
                  inputMode="numeric"
                  autoComplete="one-time-code"
                  pattern="[0-9]{6}"
                  maxLength={6}
                  required
                  value={otpCode}
                  onChange={(event) => setOtpCode(event.target.value.replace(/\D/g, '').slice(0, 6))}
                  placeholder="------"
                />
              </div>
              <div className="flex flex-wrap gap-2">
                <button className={primaryButtonClass} disabled={saving || otpCode.length !== 6}>
                  Verifikasi
                </button>
                <button
                  type="button"
                  className={secondaryButtonClass}
                  disabled={saving || otpCooldown > 0}
                  onClick={() => void sendOtp()}
                >
                  {otpCooldown > 0
                    ? `Kirim ulang (${otpCooldown} dtk)`
                    : otpSent
                      ? 'Kirim ulang kode'
                      : 'Kirim kode'}
                </button>
              </div>
            </form>
          </div>
        )}
      </div>

      {user.role === 'admin' && (
        <div className="mt-5 rounded-2xl border border-slate-200 p-4 dark:border-white/10">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div className="flex items-start gap-3">
              <KeyRound className="mt-0.5 h-5 w-5 text-cyan-600 dark:text-cyan-300" />
              <div>
                <p className="font-black text-slate-950 dark:text-white">2FA admin</p>
                <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                  {user.two_factor_enabled
                    ? 'Login admin memerlukan kode autentikator atau recovery code.'
                    : 'Belum aktif. Gunakan Google Authenticator, Microsoft Authenticator, Authy, atau aplikasi TOTP lain.'}
                </p>
              </div>
            </div>
            <Badge tone={user.two_factor_enabled ? 'green' : 'sky'}>
              {user.two_factor_enabled ? 'Aktif' : 'Belum aktif'}
            </Badge>
          </div>

          {enrollment && (
            <div className="mt-5 grid gap-5 md:grid-cols-[auto_1fr] md:items-center">
              <div className="rounded-2xl bg-white p-3">
                <QRCodeSVG value={enrollment.otpauth_url} size={180} />
              </div>
              <div>
                <p className="text-sm font-bold text-slate-700 dark:text-slate-200">Pindai QR, atau masukkan secret manual:</p>
                <code className="mt-2 block break-all rounded-xl bg-slate-100 p-3 text-sm font-black tracking-wider text-slate-950 dark:bg-white/10 dark:text-white">
                  {enrollment.secret}
                </code>
                <p className="mt-2 text-sm leading-6 text-slate-500 dark:text-slate-400">
                  Setelah akun muncul di aplikasi autentikator, masukkan kode 6 digit di bawah untuk mengaktifkan 2FA.
                </p>
              </div>
            </div>
          )}

          {recoveryCodes.length > 0 && (
            <div className="mt-5 rounded-2xl border border-sky-200 bg-sky-50 p-4 dark:border-sky-400/20 dark:bg-sky-400/10">
              <p className="font-black text-sky-950 dark:text-sky-100">Recovery code — hanya ditampilkan sekali</p>
              <div className="mt-3 grid gap-2 font-mono text-sm font-bold text-sky-950 dark:text-sky-100 sm:grid-cols-2">
                {recoveryCodes.map((recoveryCode) => <code key={recoveryCode}>{recoveryCode}</code>)}
              </div>
              <button type="button" className={`${secondaryButtonClass} mt-4`} onClick={() => void copyRecoveryCodes()}>
                <Copy className="h-4 w-4" /> Salin semua
              </button>
            </div>
          )}

          <form
            className="mt-5 grid gap-4 md:grid-cols-2"
            onSubmit={enrollment ? confirmEnrollment : user.two_factor_enabled ? regenerateRecoveryCodes : startEnrollment}
          >
            {!enrollment && (
              <div>
                <label className={labelClass} htmlFor="security-current-password">Kata sandi saat ini</label>
                <input
                  id="security-current-password"
                  className={inputClass}
                  type="password"
                  autoComplete="current-password"
                  required
                  value={currentPassword}
                  onChange={(event) => setCurrentPassword(event.target.value)}
                />
              </div>
            )}
            {(enrollment || user.two_factor_enabled) && (
              <div>
                <label className={labelClass} htmlFor="security-code">Kode autentikator</label>
                <input
                  id="security-code"
                  className={inputClass}
                  inputMode="numeric"
                  autoComplete="one-time-code"
                  required
                  value={code}
                  onChange={(event) => setCode(event.target.value)}
                  placeholder="123456"
                />
              </div>
            )}
            <div className="flex flex-wrap items-end gap-2 md:col-span-2">
              <button className={primaryButtonClass} disabled={saving}>
                {saving
                  ? 'Mempreds...'
                  : enrollment
                    ? 'Konfirmasi dan aktifkan 2FA'
                    : user.two_factor_enabled
                      ? 'Buat recovery code baru'
                      : 'Mulai aktifkan 2FA'}
              </button>
              {user.two_factor_enabled && !enrollment && (
                <button type="button" className={dangerButtonClass} disabled={saving} onClick={(event) => void disableTwoFactor(event)}>
                  Nonaktifkan 2FA
                </button>
              )}
            </div>
          </form>
        </div>
      )}
    </Card>
  )
}
