const API_BASE = (import.meta.env.VITE_API_BASE_URL as string | undefined)?.replace(/\/$/, '') ?? ''

export class ApiError extends Error {
  status: number
  errors: Record<string, string[]>

  constructor(message: string, status: number, errors: Record<string, string[]> = {}) {
    super(message)
    this.status = status
    this.errors = errors
  }
}

function cookieValue(name: string): string | null {
  const prefix = `${name}=`
  const row = document.cookie.split('; ').find((item) => item.startsWith(prefix))
  return row ? decodeURIComponent(row.slice(prefix.length)) : null
}

export async function ensureCsrfCookie(): Promise<void> {
  await fetch(`${API_BASE}/sanctum/csrf-cookie`, {
    credentials: 'include',
    headers: { Accept: 'application/json' },
  })
}

interface ApiResponse<T> {
  success: boolean
  data: T
  message?: string
  meta?: unknown
}

export async function api<T>(path: string, options: RequestInit = {}): Promise<ApiResponse<T>> {
  const method = (options.method ?? 'GET').toUpperCase()
  if (method !== 'GET' && method !== 'HEAD') {
    await ensureCsrfCookie()
  }

  const headers = new Headers(options.headers)
  headers.set('Accept', 'application/json')
  if (options.body && !headers.has('Content-Type')) {
    headers.set('Content-Type', 'application/json')
  }
  const xsrf = cookieValue('XSRF-TOKEN')
  if (xsrf) {
    headers.set('X-XSRF-TOKEN', xsrf)
  }

  const response = await fetch(`${API_BASE}${path}`, {
    ...options,
    method,
    credentials: 'include',
    headers,
  })

  const payload = (await response.json().catch(() => null)) as
    | (ApiResponse<T> & { errors?: Record<string, string[]> })
    | null

  if (!response.ok) {
    const firstError = payload?.errors ? Object.values(payload.errors).flat()[0] : undefined
    throw new ApiError(firstError || payload?.message || 'Permintaan gagal diproses.', response.status, payload?.errors ?? {})
  }

  if (!payload) {
    throw new ApiError('Respons server tidak valid.', response.status)
  }

  return payload
}

export function jsonBody(value: unknown): string {
  return JSON.stringify(value)
}

/**
 * URL absolut ke backend untuk halaman non-API (mis. pratinjau iklan).
 * Di development, VITE_BACKEND_URL menunjuk Laragon karena proxy Vite
 * hanya meneruskan /api dan /sanctum. Di production satu domain, kosong
 * berarti relatif terhadap origin frontend.
 */
export function backendUrl(path: string): string {
  const base = (
    (import.meta.env.VITE_BACKEND_URL as string | undefined)?.replace(/\/$/, '') ||
    API_BASE
  )
  return `${base}${path}`
}

/** Tambahkan query string, melewati nilai kosong. */
export function withQuery(path: string, params: Record<string, string | undefined>): string {
  const query = new URLSearchParams()
  for (const [key, value] of Object.entries(params)) {
    if (value) query.set(key, value)
  }
  const text = query.toString()
  return text ? `${path}?${text}` : path
}
