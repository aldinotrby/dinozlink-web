import { useEffect, useState } from 'react'
import type { FormEvent, ReactNode } from 'react'
import { Link, Navigate, NavLink, Route, Routes, useLocation, useNavigate, useSearchParams } from 'react-router-dom'
import {
  BarChart3,
  LayoutDashboard,
  Link2,
  LogOut,
  Moon,
  Settings,
  ShieldCheck,
  Sun,
  WalletCards,
  Landmark,
} from 'lucide-react'
import { api, jsonBody } from './api'
import type { User } from './types'
import { AdminPage } from './adminPage'
import { TurnstileWidget, useSecurityConfig } from './security'
import { DashboardPage, LinksPage, SettingsPage, WalletPage, WithdrawalsPage } from './userPages'
import {
  Card,
  ErrorBox,
  Loading,
  SuccessBox,
  inputClass,
  labelClass,
  primaryButtonClass,
  secondaryButtonClass,
} from './components'

/** Beranda sesuai peran: admin murni kontrol platform, member ke dashboard publisher. */
function homePath(user: User | null): string {
  return user?.role === 'admin' ? '/admin' : '/dashboard'
}

const ADMIN_ONLY_NOTICE = 'Akun admin hanya untuk kontrol platform. Halaman publisher tidak tersedia untuk akun ini.'

function Logo() {
  return (
    <span className="inline-flex items-center">
      <img src="/logo-dinozlink.svg" alt="Logo DinozLink" className="h-14 w-auto object-contain" width={66} height={56} />
    </span>
  )
}

function useTheme() {
  const [dark, setDark] = useState(() => {
    const saved = window.localStorage.getItem('dinozlink-theme')
    if (saved) return saved === 'dark'
    return window.matchMedia('(prefers-color-scheme: dark)').matches
  })

  useEffect(() => {
    document.documentElement.classList.toggle('dark', dark)
    window.localStorage.setItem('dinozlink-theme', dark ? 'dark' : 'light')
  }, [dark])

  return { dark, toggle: () => setDark((value) => !value) }
}

function AuthShell({ children, dark, toggleTheme }: { children: ReactNode; dark: boolean; toggleTheme: () => void }) {
  return (
    <div className="min-h-screen app-bg px-4 py-6 text-slate-950 dark:text-white">
      <div className="mx-auto flex w-full max-w-6xl items-center justify-between">
        <Logo />
        <button className={secondaryButtonClass} onClick={toggleTheme} aria-label="Ganti tema">
          {dark ? <Sun className="h-4 w-4" /> : <Moon className="h-4 w-4" />}
          {dark ? 'Terang' : 'Gelap'}
        </button>
      </div>
      <main className="mx-auto grid w-full max-w-6xl items-center gap-8 py-10 lg:grid-cols-[1.05fr_0.95fr] lg:gap-10 lg:py-14">
        <section className="text-center lg:text-left">
          <img src="/logo-dinozlink.svg" alt="Logo DinozLink" className="mx-auto mb-4 h-16 w-auto object-contain sm:h-20 lg:mx-0 lg:mb-5 lg:h-24" width={114} height={96} />
          <p className="text-[11px] font-black uppercase tracking-[0.18em] text-cyan-700 dark:text-cyan-300 sm:text-xs">Shortlink publisher Indonesia</p>
          <h1 className="mx-auto mt-3 max-w-md text-4xl font-black leading-[1.02] tracking-tight sm:text-5xl lg:mx-0 lg:mt-4 lg:max-w-none lg:text-6xl lg:leading-[0.98]">
            Tautan pendek, <span className="text-cyan-600 dark:text-cyan-300">statistik jujur.</span>
          </h1>
          <p className="mx-auto mt-4 max-w-md text-base leading-7 text-slate-600 dark:text-slate-400 sm:text-lg sm:leading-8 lg:mx-0 lg:mt-5 lg:max-w-xl">
            Kelola shortlink, lihat klik valid dan tidak valid secara terpisah, pantau klik kandidat yang menunggu rekonsiliasi pendapatan provider (biasanya H+1), saldo pending, dan ajukan payout manual dari satu dashboard.
          </p>
          <div className="mx-auto mt-6 grid max-w-md gap-3 text-sm font-bold text-slate-700 dark:text-slate-200 sm:grid-cols-3 lg:mx-0 lg:mt-7 lg:max-w-xl">
            <div className="rounded-2xl border border-slate-200 bg-white/80 p-4 dark:border-white/10 dark:bg-white/5">Token countdown server</div>
            <div className="rounded-2xl border border-slate-200 bg-white/80 p-4 dark:border-white/10 dark:bg-white/5">Ledger saldo append-only</div>
            <div className="rounded-2xl border border-slate-200 bg-white/80 p-4 dark:border-white/10 dark:bg-white/5">Anti self-click dasar</div>
          </div>
        </section>
        <Card className="p-6 sm:p-8">{children}</Card>
      </main>
    </div>
  )
}

function LoginPage({ onLogin, dark, toggleTheme }: { onLogin: (user: User) => void; dark: boolean; toggleTheme: () => void }) {
  const navigate = useNavigate()
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState('')
  const [saving, setSaving] = useState(false)
  const [turnstileToken, setTurnstileToken] = useState('')
  const [turnstileReset, setTurnstileReset] = useState(0)
  const [twoFactorRequired, setTwoFactorRequired] = useState(false)
  const [twoFactorCode, setTwoFactorCode] = useState('')
  const securityConfig = useSecurityConfig()

  async function submit(event: FormEvent) {
    event.preventDefault()
    setSaving(true)
    setError('')
    try {
      if (twoFactorRequired) {
        const response = await api<{ user: User }>('/api/auth/two-factor-challenge', {
          method: 'POST',
          body: jsonBody(
            twoFactorCode.trim().length > 6
              ? { recovery_code: twoFactorCode.trim() }
              : { code: twoFactorCode.trim() },
          ),
        })
        onLogin(response.data.user)
        navigate(homePath(response.data.user), { replace: true })
        return
      }

      const response = await api<{ user: User | null; two_factor_required?: boolean }>('/api/auth/login', {
        method: 'POST',
        body: jsonBody({ email, password, turnstile_token: turnstileToken }),
      })
      if (response.data.two_factor_required) {
        setTwoFactorRequired(true)
        setPassword('')
        return
      }
      if (!response.data.user) throw new Error('Login gagal.')
      onLogin(response.data.user)
      navigate(homePath(response.data.user), { replace: true })
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Login gagal.')
      setTurnstileReset((value) => value + 1)
    } finally {
      setSaving(false)
    }
  }

  return (
    <AuthShell dark={dark} toggleTheme={toggleTheme}>
      <h2 className="text-2xl font-black tracking-tight text-slate-950 dark:text-white">Masuk ke DinozLink</h2>
      <p className="mt-2 text-sm leading-6 text-slate-500 dark:text-slate-400">Gunakan akun publisher atau admin Anda.</p>
      {error && <div className="mt-5"><ErrorBox message={error} /></div>}
      {twoFactorRequired && (
        <div className="mt-5"><SuccessBox message="Kata sandi benar. Masukkan kode 6 digit dari aplikasi autentikator, atau satu recovery code." /></div>
      )}
      <form className="mt-6 space-y-4" onSubmit={submit}>
        {twoFactorRequired ? (
          <div>
            <label className={labelClass} htmlFor="login-two-factor-code">Kode autentikator / recovery code</label>
            <input id="login-two-factor-code" className={inputClass} autoComplete="one-time-code" required autoFocus value={twoFactorCode} onChange={(e) => setTwoFactorCode(e.target.value)} placeholder="123456" />
          </div>
        ) : (
          <>
        <div>
          <label className={labelClass} htmlFor="login-email">Email</label>
          <input id="login-email" className={inputClass} type="email" autoComplete="email" required value={email} onChange={(e) => setEmail(e.target.value)} placeholder="nama@email.com" />
        </div>
        <div>
          <label className={labelClass} htmlFor="login-password">Kata sandi</label>
          <input id="login-password" className={inputClass} type="password" autoComplete="current-password" required value={password} onChange={(e) => setPassword(e.target.value)} placeholder="Kata sandi Anda" />
        </div>
        <div className="text-right">
          <Link className="text-sm font-extrabold text-cyan-700 dark:text-cyan-300" to="/forgot-password">Lupa kata sandi?</Link>
        </div>
        <TurnstileWidget config={securityConfig} action="login" onToken={setTurnstileToken} resetKey={turnstileReset} />
          </>
        )}
        <button className={`${primaryButtonClass} w-full`} disabled={saving}>{saving ? 'Mempreds...' : twoFactorRequired ? 'Verifikasi dan masuk' : 'Masuk'}</button>
      </form>
      <p className="mt-6 text-center text-sm text-slate-500 dark:text-slate-400">
        Belum punya akun? <Link className="font-extrabold text-cyan-700 dark:text-cyan-300" to="/register">Daftar</Link>
      </p>
    </AuthShell>
  )
}

function RegisterPage({ onLogin, dark, toggleTheme }: { onLogin: (user: User) => void; dark: boolean; toggleTheme: () => void }) {
  const navigate = useNavigate()
  const [form, setForm] = useState({ name: '', email: '', password: '', password_confirmation: '' })
  const [error, setError] = useState('')
  const [saving, setSaving] = useState(false)
  const [turnstileToken, setTurnstileToken] = useState('')
  const [turnstileReset, setTurnstileReset] = useState(0)
  const securityConfig = useSecurityConfig()

  async function submit(event: FormEvent) {
    event.preventDefault()
    setSaving(true)
    setError('')
    try {
      const response = await api<{ user: User }>('/api/auth/register', {
        method: 'POST',
        body: jsonBody({ ...form, turnstile_token: turnstileToken }),
      })
      onLogin(response.data.user)
      navigate('/dashboard', { replace: true })
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Pendaftaran gagal.')
      setTurnstileReset((value) => value + 1)
    } finally {
      setSaving(false)
    }
  }

  return (
    <AuthShell dark={dark} toggleTheme={toggleTheme}>
      <h2 className="text-2xl font-black tracking-tight text-slate-950 dark:text-white">Buat akun publisher</h2>
      <p className="mt-2 text-sm leading-6 text-slate-500 dark:text-slate-400">Mulai buat shortlink dan pantau statistik kunjungan Anda.</p>
      {error && <div className="mt-5"><ErrorBox message={error} /></div>}
      <form className="mt-6 space-y-4" onSubmit={submit}>
        <div>
          <label className={labelClass} htmlFor="register-name">Nama</label>
          <input id="register-name" className={inputClass} autoComplete="name" required value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} placeholder="Nama Anda" />
        </div>
        <div>
          <label className={labelClass} htmlFor="register-email">Email</label>
          <input id="register-email" className={inputClass} type="email" autoComplete="email" required value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} placeholder="nama@email.com" />
        </div>
        <div>
          <label className={labelClass} htmlFor="register-password">Kata sandi</label>
          <input id="register-password" className={inputClass} type="password" autoComplete="new-password" required value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} placeholder="Minimal 8 karakter, huruf dan angka" />
        </div>
        <div>
          <label className={labelClass} htmlFor="register-confirmation">Ulangi kata sandi</label>
          <input id="register-confirmation" className={inputClass} type="password" autoComplete="new-password" required value={form.password_confirmation} onChange={(e) => setForm({ ...form, password_confirmation: e.target.value })} placeholder="Ulangi kata sandi" />
        </div>
        <TurnstileWidget config={securityConfig} action="register" onToken={setTurnstileToken} resetKey={turnstileReset} />
        <button className={`${primaryButtonClass} w-full`} disabled={saving}>{saving ? 'Membuat akun...' : 'Daftar sekarang'}</button>
      </form>
      <p className="mt-6 text-center text-sm text-slate-500 dark:text-slate-400">
        Sudah punya akun? <Link className="font-extrabold text-cyan-700 dark:text-cyan-300" to="/login">Masuk</Link>
      </p>
    </AuthShell>
  )
}


function ForgotPasswordPage({ dark, toggleTheme }: { dark: boolean; toggleTheme: () => void }) {
  const [email, setEmail] = useState('')
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')
  const [saving, setSaving] = useState(false)
  const [turnstileToken, setTurnstileToken] = useState('')
  const [turnstileReset, setTurnstileReset] = useState(0)
  const securityConfig = useSecurityConfig()

  async function submit(event: FormEvent) {
    event.preventDefault()
    setSaving(true)
    setError('')
    setMessage('')
    try {
      const response = await api<null>('/api/auth/forgot-password', {
        method: 'POST',
        body: jsonBody({ email, turnstile_token: turnstileToken }),
      })
      setMessage(response.message ?? 'Bila email terdaftar, tautan reset telah dikirim.')
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Permintaan reset gagal.')
      setTurnstileReset((value) => value + 1)
    } finally {
      setSaving(false)
    }
  }

  return (
    <AuthShell dark={dark} toggleTheme={toggleTheme}>
      <h2 className="text-2xl font-black tracking-tight text-slate-950 dark:text-white">Lupa kata sandi?</h2>
      <p className="mt-2 text-sm leading-6 text-slate-500 dark:text-slate-400">Masukkan email akun Anda. Kami akan mengirim tautan reset bila email tersebut terdaftar.</p>
      {message && <div className="mt-5"><SuccessBox message={message} /></div>}
      {error && <div className="mt-5"><ErrorBox message={error} /></div>}
      <form className="mt-6 space-y-4" onSubmit={submit}>
        <div>
          <label className={labelClass} htmlFor="forgot-email">Email</label>
          <input id="forgot-email" className={inputClass} type="email" autoComplete="email" required value={email} onChange={(e) => setEmail(e.target.value)} placeholder="nama@email.com" />
        </div>
        <TurnstileWidget config={securityConfig} action="forgot_password" onToken={setTurnstileToken} resetKey={turnstileReset} />
        <button className={`${primaryButtonClass} w-full`} disabled={saving}>{saving ? 'Mengirim...' : 'Kirim tautan reset'}</button>
      </form>
      <p className="mt-6 text-center text-sm text-slate-500 dark:text-slate-400">
        Ingat kata sandi? <Link className="font-extrabold text-cyan-700 dark:text-cyan-300" to="/login">Masuk</Link>
      </p>
    </AuthShell>
  )
}

function ResetPasswordPage({ dark, toggleTheme }: { dark: boolean; toggleTheme: () => void }) {
  const [searchParams] = useSearchParams()
  const navigate = useNavigate()
  const [form, setForm] = useState({
    token: searchParams.get('token') ?? '',
    email: searchParams.get('email') ?? '',
    password: '',
    password_confirmation: '',
  })
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')
  const [saving, setSaving] = useState(false)

  async function submit(event: FormEvent) {
    event.preventDefault()
    setSaving(true)
    setError('')
    try {
      const response = await api<null>('/api/auth/reset-password', {
        method: 'POST',
        body: jsonBody(form),
      })
      setMessage(response.message ?? 'Kata sandi berhasil direset.')
      window.setTimeout(() => navigate('/login', { replace: true }), 1200)
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Reset kata sandi gagal.')
    } finally {
      setSaving(false)
    }
  }

  return (
    <AuthShell dark={dark} toggleTheme={toggleTheme}>
      <h2 className="text-2xl font-black tracking-tight text-slate-950 dark:text-white">Buat kata sandi baru</h2>
      <p className="mt-2 text-sm leading-6 text-slate-500 dark:text-slate-400">Gunakan minimal 8 karakter dengan huruf dan angka.</p>
      {message && <div className="mt-5"><SuccessBox message={message} /></div>}
      {error && <div className="mt-5"><ErrorBox message={error} /></div>}
      <form className="mt-6 space-y-4" onSubmit={submit}>
        <div>
          <label className={labelClass} htmlFor="reset-email">Email</label>
          <input id="reset-email" className={inputClass} type="email" autoComplete="email" required value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} />
        </div>
        <div>
          <label className={labelClass} htmlFor="reset-password">Kata sandi baru</label>
          <input id="reset-password" className={inputClass} type="password" autoComplete="new-password" required value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} />
        </div>
        <div>
          <label className={labelClass} htmlFor="reset-confirmation">Ulangi kata sandi baru</label>
          <input id="reset-confirmation" className={inputClass} type="password" autoComplete="new-password" required value={form.password_confirmation} onChange={(e) => setForm({ ...form, password_confirmation: e.target.value })} />
        </div>
        <button className={`${primaryButtonClass} w-full`} disabled={saving || !form.token}>{saving ? 'Mereset...' : 'Reset kata sandi'}</button>
        {!form.token && <p className="text-sm font-semibold text-red-700 dark:text-red-300">Token reset tidak ditemukan. Buka tautan dari email Anda.</p>}
      </form>
    </AuthShell>
  )
}

function VerifyEmailPage({ dark, toggleTheme }: { dark: boolean; toggleTheme: () => void }) {
  const [searchParams] = useSearchParams()
  const success = searchParams.get('status') === 'success'
  return (
    <AuthShell dark={dark} toggleTheme={toggleTheme}>
      <h2 className="text-2xl font-black tracking-tight text-slate-950 dark:text-white">
        {success ? 'Email berhasil diverifikasi' : 'Tautan verifikasi tidak valid'}
      </h2>
      <p className="mt-3 text-sm leading-6 text-slate-500 dark:text-slate-400">
        {success
          ? 'Akun DinozLink Anda sekarang sudah terverifikasi. Silakan masuk ke dashboard.'
          : 'Tautan mungkin sudah kedaluwarsa atau pernah digunakan. Login lalu kirim ulang email verifikasi dari menu Pengaturan.'}
      </p>
      <Link className={`${primaryButtonClass} mt-6 w-full`} to="/login">Masuk ke DinozLink</Link>
    </AuthShell>
  )
}

function AppLayout({
  user,
  dark,
  toggleTheme,
  onLogout,
  children,
}: {
  user: User
  dark: boolean
  toggleTheme: () => void
  onLogout: () => Promise<void>
  children: ReactNode
}) {
  const location = useLocation()
  const navigate = useNavigate()
  const isAdmin = user.role === 'admin'
  const notice = (location.state as { notice?: string } | null)?.notice
  // Pemisahan peran tegas: admin hanya Panel Admin + Pengaturan/Keamanan + Keluar.
  const nav = isAdmin
    ? [
        { to: '/admin', label: 'Panel Admin', icon: ShieldCheck },
        { to: '/settings', label: 'Pengaturan / Keamanan', icon: Settings },
      ]
    : [
        { to: '/dashboard', label: 'Dashboard', icon: LayoutDashboard },
        { to: '/links', label: 'Shortlink', icon: Link2 },
        { to: '/wallet', label: 'Wallet', icon: WalletCards },
        { to: '/withdrawals', label: 'Withdrawal', icon: Landmark },
        { to: '/settings', label: 'Pengaturan', icon: Settings },
      ]

  return (
    <div className="min-h-screen app-bg text-slate-950 dark:text-white">
      <aside className="fixed inset-y-0 left-0 z-30 hidden w-72 border-r border-slate-200/80 bg-white/85 p-5 backdrop-blur-xl dark:border-white/10 dark:bg-[#07202f]/92 lg:flex lg:flex-col">
        <Logo />
        <nav className="mt-9 space-y-1.5">
          {nav.map((item) => {
            const Icon = item.icon
            return (
              <NavLink
                key={item.to}
                to={item.to}
                className={({ isActive }) =>
                  `flex items-center gap-3 rounded-2xl px-4 py-3 text-sm font-extrabold transition ${
                    isActive
                      ? 'bg-cyan-600 text-white shadow-lg shadow-cyan-600/25'
                      : 'text-slate-600 hover:bg-slate-100 hover:text-slate-950 dark:text-slate-300 dark:hover:bg-white/5 dark:hover:text-white'
                  }`
                }
              >
                <Icon className="h-5 w-5" /> {item.label}
              </NavLink>
            )
          })}
          <button
            onClick={() => void onLogout()}
            className="flex w-full items-center gap-3 rounded-2xl px-4 py-3 text-left text-sm font-extrabold text-slate-600 transition hover:bg-slate-100 hover:text-slate-950 dark:text-slate-300 dark:hover:bg-white/5 dark:hover:text-white"
          >
            <LogOut className="h-5 w-5" /> Keluar
          </button>
        </nav>
        <div className="mt-auto rounded-3xl border border-cyan-200 bg-cyan-50 p-4 dark:border-cyan-400/20 dark:bg-cyan-400/10">
          {isAdmin ? (
            <>
              <ShieldCheck className="h-6 w-6 text-cyan-700 dark:text-cyan-300" />
              <p className="mt-3 text-sm font-black text-slate-950 dark:text-white">Mode kontrol platform</p>
              <p className="mt-1 text-xs leading-5 text-slate-600 dark:text-slate-300">
                Akun admin hanya untuk kontrol platform: member, iklan, artikel, rekonsiliasi, earning, dan payout. Akun ini tidak membuat shortlink dan tidak menerima earning.
              </p>
            </>
          ) : (
            <>
              <BarChart3 className="h-6 w-6 text-cyan-700 dark:text-cyan-300" />
              <p className="mt-3 text-sm font-black text-slate-950 dark:text-white">Earning lewat rekonsiliasi H+1</p>
              <p className="mt-1 text-xs leading-5 text-slate-600 dark:text-slate-300">
                Klik valid adalah klik kandidat, bukan earning langsung. Nominalnya ditentukan setelah pendapatan
                agregat jaringan iklan direkonsiliasi, biasanya besok (H+1), lalu masuk saldo pending.
              </p>
            </>
          )}
        </div>
      </aside>

      <div className="lg:pl-72">
        <header className="sticky top-0 z-20 border-b border-slate-200/80 bg-white/80 backdrop-blur-xl dark:border-white/10 dark:bg-[#07202f]/88">
          <div className="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
            <div className="lg:hidden"><Logo /></div>
            <div className="hidden min-w-0 lg:block">
              <p className="truncate text-sm font-black text-slate-950 dark:text-white">{user.name}</p>
              <p className="truncate text-xs text-slate-500 dark:text-slate-400">{user.email} · {user.role === 'admin' ? 'Admin' : 'Publisher'}</p>
            </div>
            <div className="flex items-center gap-2">
              <button className={secondaryButtonClass} onClick={toggleTheme} aria-label="Ganti tema">
                {dark ? <Sun className="h-4 w-4" /> : <Moon className="h-4 w-4" />}
                <span className="hidden sm:inline">{dark ? 'Terang' : 'Gelap'}</span>
              </button>
              <button className={secondaryButtonClass} onClick={() => void onLogout()}>
                <LogOut className="h-4 w-4" /> <span className="hidden sm:inline">Keluar</span>
              </button>
            </div>
          </div>
          <nav className="scrollbar-thin flex gap-2 overflow-x-auto px-4 pb-3 lg:hidden">
            {nav.map((item) => {
              const Icon = item.icon
              const active = location.pathname === item.to
              return (
                <NavLink
                  key={item.to}
                  to={item.to}
                  className={`flex shrink-0 items-center gap-2 rounded-full px-4 py-2.5 text-sm font-extrabold ${
                    active
                      ? 'bg-cyan-600 text-white'
                      : 'border border-slate-300 bg-white text-slate-700 dark:border-white/10 dark:bg-white/5 dark:text-slate-200'
                  }`}
                >
                  <Icon className="h-4 w-4" /> {item.label}
                </NavLink>
              )
            })}
            <button
              onClick={() => void onLogout()}
              className="flex shrink-0 items-center gap-2 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-extrabold text-slate-700 dark:border-white/10 dark:bg-white/5 dark:text-slate-200"
            >
              <LogOut className="h-4 w-4" /> Keluar
            </button>
          </nav>
        </header>
        <main className="mx-auto w-full max-w-7xl px-4 py-7 sm:px-6 lg:px-8 lg:py-9">
          {notice && (
            <div className="mb-6 flex items-start justify-between gap-3 rounded-3xl border border-amber-200 bg-amber-50 p-4 text-sm font-semibold leading-6 text-amber-900 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-100">
              <span>{notice}</span>
              <button
                className="shrink-0 font-black underline"
                onClick={() => navigate(location.pathname, { replace: true, state: null })}
              >
                Tutup
              </button>
            </div>
          )}
          {!user.email_verified && (
            <div className="mb-6 rounded-3xl border border-sky-200 bg-sky-50 p-4 text-sm leading-6 text-sky-900 dark:border-sky-400/20 dark:bg-sky-400/10 dark:text-sky-100">
              <strong>Email belum terverifikasi.</strong> Periksa inbox Anda, atau kirim ulang tautan verifikasi dari{' '}
              <Link className="font-black underline" to="/settings">{isAdmin ? 'Pengaturan / Keamanan' : 'Pengaturan → Keamanan akun'}</Link>.
            </div>
          )}
          {children}
        </main>
      </div>
    </div>
  )
}

export default function App() {
  const { dark, toggle } = useTheme()
  const [user, setUser] = useState<User | null>(null)
  const [checking, setChecking] = useState(true)

  useEffect(() => {
    let active = true
    api<{ user: User }>('/api/auth/me')
      .then((response) => {
        if (active) setUser(response.data.user)
      })
      .catch(() => {
        if (active) setUser(null)
      })
      .finally(() => {
        if (active) setChecking(false)
      })
    return () => {
      active = false
    }
  }, [])

  async function logout() {
    try {
      await api('/api/auth/logout', { method: 'POST', body: jsonBody({}) })
    } finally {
      setUser(null)
    }
  }

  if (checking) {
    return (
      <div className="grid min-h-screen place-items-center app-bg dark:text-white">
        <Loading label="Menyiapkan DinozLink..." />
      </div>
    )
  }

  return (
    <Routes>
      <Route path="/" element={<Navigate to={user ? homePath(user) : '/login'} replace />} />
      <Route
        path="/login"
        element={user ? <Navigate to={homePath(user)} replace /> : <LoginPage onLogin={setUser} dark={dark} toggleTheme={toggle} />}
      />
      <Route
        path="/register"
        element={user ? <Navigate to={homePath(user)} replace /> : <RegisterPage onLogin={setUser} dark={dark} toggleTheme={toggle} />}
      />
      <Route path="/forgot-password" element={<ForgotPasswordPage dark={dark} toggleTheme={toggle} />} />
      <Route path="/reset-password" element={<ResetPasswordPage dark={dark} toggleTheme={toggle} />} />
      <Route path="/verify-email" element={<VerifyEmailPage dark={dark} toggleTheme={toggle} />} />
      <Route
        path="/*"
        element={
          user ? (
            <AppLayout user={user} dark={dark} toggleTheme={toggle} onLogout={logout}>
              <Routes>
                {user.role === 'admin' ? (
                  <>
                    {/* Admin: halaman publisher ditolak dan diarahkan ke panel kontrol. */}
                    <Route path="dashboard" element={<Navigate to="/admin" replace state={{ notice: ADMIN_ONLY_NOTICE }} />} />
                    <Route path="links" element={<Navigate to="/admin" replace state={{ notice: ADMIN_ONLY_NOTICE }} />} />
                    <Route path="wallet" element={<Navigate to="/admin" replace state={{ notice: ADMIN_ONLY_NOTICE }} />} />
                    <Route path="withdrawals" element={<Navigate to="/admin" replace state={{ notice: ADMIN_ONLY_NOTICE }} />} />
                    <Route path="admin" element={<AdminPage />} />
                  </>
                ) : (
                  <>
                    <Route path="dashboard" element={<DashboardPage user={user} />} />
                    <Route path="links" element={<LinksPage />} />
                    <Route path="wallet" element={<WalletPage />} />
                    <Route path="withdrawals" element={<WithdrawalsPage />} />
                    <Route
                      path="admin"
                      element={<Navigate to="/dashboard" replace state={{ notice: 'Panel admin hanya untuk akun admin platform.' }} />}
                    />
                  </>
                )}
                {/* Profil + keamanan (termasuk 2FA) dipakai bersama kedua peran. */}
                <Route path="settings" element={<SettingsPage user={user} onUserChange={setUser} />} />
                <Route path="*" element={<Navigate to={homePath(user)} replace />} />
              </Routes>
            </AppLayout>
          ) : (
            <Navigate to="/login" replace />
          )
        }
      />
    </Routes>
  )
}
