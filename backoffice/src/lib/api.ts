export const API_URL: string = import.meta.env.VITE_API_URL ?? 'http://127.0.0.1:8000/api'

const TOKEN = 'go_token'

export const tokens = {
  get access() { try { return localStorage.getItem(TOKEN) } catch { return null } },
  set(access: string) { try { localStorage.setItem(TOKEN, access) } catch { /* stockage indisponible */ } },
  clear() { try { localStorage.removeItem(TOKEN) } catch { /* noop */ } },
}

/** Erreur d'API : le backend répond toujours { detail, code } (422 métier, 403 rôle, 404…). */
export class ApiError extends Error {
  status: number
  code?: string
  constructor(status: number, data: any) {
    const message = typeof data?.detail === 'string' ? data.detail
      : typeof data?.message === 'string' ? (status === 401 ? 'Identifiants invalides ou session expirée.' : data.message)
      : status === 0 ? 'Impossible de joindre le serveur.' : 'Une erreur est survenue.'
    super(message)
    this.status = status
    this.code = data?.code
  }
}

export const onSessionExpired = { handler: () => {} }

async function request(path: string, init: RequestInit = {}): Promise<Response> {
  const isForm = init.body instanceof FormData
  const headers: Record<string, string> = { ...(isForm || !init.body ? {} : { 'Content-Type': 'application/json' }), ...(init.headers as any) }
  if (tokens.access) headers.Authorization = `Bearer ${tokens.access}`
  let res: Response
  try { res = await fetch(`${API_URL}${path}`, { ...init, headers }) } catch { throw new ApiError(0, null) }
  if (res.status === 401 && !path.includes('login_check')) { tokens.clear(); onSessionExpired.handler() }
  if (!res.ok) throw new ApiError(res.status, await res.json().catch(() => null))
  return res
}

async function json<T>(path: string, init?: RequestInit): Promise<T> {
  const res = await request(path, init)
  return res.status === 204 ? (undefined as T) : res.json()
}

export type Params = Record<string, string | number | boolean | null | undefined>
export const qs = (p?: Params) => {
  if (!p) return ''
  const e = Object.entries(p).filter(([, v]) => v !== undefined && v !== null && v !== '')
  return e.length ? '?' + new URLSearchParams(e.map(([k, v]) => [k, String(v)])).toString() : ''
}

const send = (method: string) => <T>(path: string, body?: unknown) =>
  json<T>(path, { method, body: body instanceof FormData ? body : body === undefined ? undefined : JSON.stringify(body) })

function nomFichier(res: Response, defaut: string) {
  const m = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(res.headers.get('Content-Disposition') ?? '')
  return m ? decodeURIComponent(m[1]) : defaut
}

async function saveBlob(res: Response, defaut: string) {
  const blob = await res.blob()
  const url = URL.createObjectURL(blob)
  const a = Object.assign(document.createElement('a'), { href: url, download: nomFichier(res, defaut) })
  document.body.appendChild(a); a.click(); a.remove()
  setTimeout(() => URL.revokeObjectURL(url), 1000)
}

export const api = {
  get: <T>(path: string, params?: Params) => json<T>(path + qs(params)),
  post: send('POST'),
  put: send('PUT'),
  patch: send('PATCH'),
  del: <T = void>(path: string) => json<T>(path, { method: 'DELETE' }),
  /** Télécharge un document généré (Word, PowerPoint, Excel, PDF). */
  async download(path: string, params?: Params, defaut = 'document') { await saveBlob(await request(path + qs(params)), defaut) },
  async downloadPost(path: string, body: unknown, defaut = 'document') {
    await saveBlob(await request(path, { method: 'POST', body: JSON.stringify(body) }), defaut)
  },
  /** Récupère un document (GET, ou POST si `body`) et renvoie une URL objet + son nom, pour l'aperçu avant téléchargement. */
  async fichier(path: string, defaut: string, body?: unknown, params?: Params) {
    const res = await request(path + qs(params), body === undefined ? {} : { method: 'POST', body: JSON.stringify(body) })
    return { url: URL.createObjectURL(await res.blob()), nom: nomFichier(res, defaut) }
  },
  /** Image protégée (JWT) → URL objet utilisable dans <img>. */
  async blobUrl(path: string) { return URL.createObjectURL(await (await request(path)).blob()) },
}

export interface Page<T> { count: number; results: T[] }
