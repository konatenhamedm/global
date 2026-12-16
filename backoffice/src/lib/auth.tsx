import { useSyncExternalStore } from 'react'
import { api, ApiError, onSessionExpired, tokens } from './api'
import type { Me, Role } from './types'

let user: Me | null = null
let ready = false
const listeners = new Set<() => void>()
const emit = () => listeners.forEach(l => l())
const subscribe = (l: () => void) => { listeners.add(l); return () => { listeners.delete(l) } }

export const session = {
  get user() { return user },
  async restore() {
    if (ready) return user
    if (tokens.access) {
      try { user = await api.get<Me>('/gestion/me') }
      catch (e) { if (!(e instanceof ApiError) || e.status !== 0) tokens.clear(); user = null }
    }
    ready = true; emit()
    return user
  },
  async login(email: string, password: string) {
    const d = await api.post<{ token: string }>('/auth/login_check', { username: email, password })
    tokens.set(d.token)
    try { user = await api.get<Me>('/gestion/me') }
    catch (e) {
      tokens.clear()
      throw e instanceof ApiError && e.status === 403 ? new ApiError(403, { detail: 'Ce compte n’a pas accès au backoffice.' }) : e
    }
    ready = true; emit()
    return user
  },
  logout() { tokens.clear(); user = null; emit() },
}

onSessionExpired.handler = () => { user = null; emit(); if (!location.pathname.startsWith('/login')) location.assign('/login') }

export const useUser = () => useSyncExternalStore(subscribe, () => user)
/** La direction englobe tous les rôles (comme la hiérarchie côté API). */
export const hasRole = (u: Me | null, ...roles: Role[]) => !!u && (u.role === 'ROLE_DIRECTION' || roles.includes(u.role))

/** Utilisateur courant + test de rôle lié à lui (la direction englobe tous les rôles). */
export const useAuth = () => {
  const user = useUser()
  return { user, hasRole: (...roles: Role[]) => hasRole(user, ...roles) }
}
