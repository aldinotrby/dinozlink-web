const API_BASE = (import.meta.env.VITE_API_BASE_URL as string | undefined)?.replace(/\/$/, '') ?? ''

export const DATABASE_UNAVAILABLE_MESSAGE =
  'Server sedang tidak dapat terhubung ke database. Coba lagi beberapa saat.'

const RAW_ERROR_PATTERN =
  /SQLSTATE|PDOException|QueryException|Connection:\s*mysql|\bselect\b.+\bfrom\b|\binsert\b.+\binto\b|\bupdate\b.+\bset\b|\bdelete\b.+\bfrom\b/i

// Kunci terjemahan mentah Laravel, mis. "validation.min.string", yang
// muncul bila file bahasa tidak lengkap. Tidak boleh tampil ke user.
const RAW_TRANSLATION_KEY_PATTERN = /^(validation|auth|passwords|pagination)\.[\w.]+$/

/**
 * Defense in depth: pesan error mentah dari server (SQLSTATE/SQL/koneksi
 * database/kunci validasi mentah) tidak pernah ditampilkan ke user,
 * diganti pesan ramah.
 */
export function friendlyErrorMessage(message: string | undefined | null, status?: number): string {
  if (!message || RAW_ERROR_PATTERN.test(message)) {
    return status === 503 ? DATABASE_UNAVAILABLE_MESSAGE : 'Permintaan gagal diproses. Coba lagi beberapa saat.'
  }
  if (RAW_TRANSLATION_KEY_PATTERN.test(message.trim())) {
    return status === 422
      ? 'Ada isian yang belum sesuai. Periksa kembali formulir Anda.'
      : 'Permintaan gagal diproses. Coba lagi beberapa saat.'
  }
  return message
}

/** Saring pesan error per field agar tidak ada kunci mentah yang tampil. */
export function friendlyFieldErrors(
  errors: Record<string, string[]> | undefined,
  status?: number,
): Record<string, string[]> {
  if (!errors) return {}
  return Object.fromEntries(
    Object.entries(errors).map(([field, messages]) => [
      field,
      messages.map((message) => friendlyErrorMessage(message, status)),
    ]),
  )
}

export class ApiError extends Error {
  status: number
  errors: Record<string, string[]>
  code?: string
  data?: unknown

  constructor(
    message: string,
    status: number,
    errors: Record<string, string[]> = {},
    code?: string,
    data?: unknown,
  ) {
    super(message)
    this.status = status
    this.errors = errors
    this.code = code
    this.data = data
  }
}

function cookieValue(name: string): string | null {
  const prefix = `${name}=`
  const row = document.cookie.split('; ').find((item) => item.startsWith(prefix))
  return row ? decodeURIComponent(row.slice(prefix.length)) : null
}

export async function ensureCsrfCookie(): Promise<void> {
  let response: Response
  try {
    response = await fetch(`${API_BASE}/sanctum/csrf-cookie`, {
      credentials: 'include',
      headers: { Accept: 'application/json' },
    })
  } catch {
    throw new ApiError('Tidak dapat terhubung ke server. Periksa koneksi Anda lalu coba lagi.', 0)
  }
  if (!response.ok) {
    const payload = (await response.json().catch(() => null)) as { message?: string; code?: string } | null
    throw new ApiError(
      payload?.code === 'database_unavailable'
        ? DATABASE_UNAVAILABLE_MESSAGE
        : friendlyErrorMessage(payload?.message, response.status),
      response.status,
    )
  }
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
  if (options.body && !(options.body instanceof FormData) && !headers.has('Content-Type')) {
    headers.set('Content-Type', 'application/json')
  }
  const xsrf = cookieValue('XSRF-TOKEN')
  if (xsrf) {
    headers.set('X-XSRF-TOKEN', xsrf)
  }

  let response: Response
  try {
    response = await fetch(`${API_BASE}${path}`, {
      ...options,
      method,
      credentials: 'include',
      headers,
    })
  } catch {
    throw new ApiError('Tidak dapat terhubung ke server. Periksa koneksi Anda lalu coba lagi.', 0)
  }

  const payload = (await response.json().catch(() => null)) as
    | (ApiResponse<T> & { errors?: Record<string, string[]>; code?: string })
    | null

  if (!response.ok) {
    const errors = friendlyFieldErrors(payload?.errors, response.status)
    const firstError = Object.values(errors).flat()[0]
    const message =
      payload?.code === 'database_unavailable'
        ? DATABASE_UNAVAILABLE_MESSAGE
        : friendlyErrorMessage(firstError || payload?.message, response.status)
    throw new ApiError(message, response.status, errors, payload?.code, payload?.data)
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
