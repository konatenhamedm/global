import { Link, Outlet } from '@tanstack/react-router'
import { useQuery } from '@tanstack/react-query'
import { Bell, ChevronLeft, ChevronRight, Download, LogOut, Menu, Moon, Share, Sun, WifiOff, X } from 'lucide-react'
import { useState } from 'react'
import { useTheme } from '@/lib/theme'
import { useHorsLigne, useInstallation } from '@/lib/pwa'
import { api } from '@/lib/api'
import { hasRole, session, useUser } from '@/lib/auth'
import { fmtDate, ROLE_LABEL } from '@/lib/format'
import type { Alerte } from '@/lib/types'
import { cn } from '@/lib/utils'
import { Avatar } from '../components/ui/misc'
import { Breadcrumb } from '../components/Breadcrumb'
import { Logo } from './Logo'
import { NAV } from './nav'

function useNbAlertes() {
  return useQuery({ queryKey: ['alertes'], queryFn: () => api.get<Alerte[]>('/gestion/alertes'), refetchInterval: 60_000, select: a => a.length })
}

/** Barre de navigation du bas (téléphone) : les écrans les plus utilisés sur le terrain, selon le rôle. */
function BarreBas({ onMenu }: { onMenu: () => void }) {
  const user = useUser()
  const { data: nbAlertes } = useNbAlertes()
  const choix = ['/', '/panneaux', '/impressions', '/alertes']
  const items = NAV.flatMap(g => g.items).filter(i => choix.includes(i.to) && hasRole(user, ...i.roles)).sort((a, b) => choix.indexOf(a.to) - choix.indexOf(b.to)).slice(0, 4)
  const cls = 'relative flex flex-1 flex-col items-center gap-0.5 px-1 py-2 text-[10px] font-semibold text-muted'
  return (
    <nav aria-label="Navigation rapide" className="pb-safe fixed inset-x-0 bottom-0 z-40 flex border-t border-line bg-surface shadow-[0_-2px_12px_rgba(15,30,60,.08)] lg:hidden">
      {items.map(i => (
        <Link key={i.to} to={i.to} activeOptions={{ exact: i.to === '/' }} className={cls} activeProps={{ className: cls + ' !text-brand' }}>
          <i.icon className="size-5" />{i.label.split(' ')[0]}
          {i.badgeKey === 'alertes' && !!nbAlertes && <span className="absolute right-[28%] top-1 rounded-full bg-pink-500 px-1 text-[9px] font-bold text-white">{nbAlertes}</span>}
        </Link>))}
      <button type="button" onClick={onMenu} className={cls}><Menu className="size-5" />Menu</button>
    </nav>
  )
}

function Sidebar({ onNavigate, collapsed = false }: { onNavigate?: () => void; collapsed?: boolean }) {
  const user = useUser()
  const { data: nbAlertes } = useNbAlertes()
  return (
    <div className="flex h-full flex-col border-r border-slate-800/60 bg-[#0d1f3e] text-sidebar-fg">
      <div className={cn('flex h-[70px] shrink-0 items-center border-b border-slate-800/80 bg-[#0d1f3e]', collapsed ? 'justify-center' : 'px-5')}><Logo light compact={collapsed} /></div>
      <nav className="flex-1 space-y-4 overflow-y-auto overflow-x-hidden px-3 py-4" aria-label="Navigation principale">
        {NAV.map(g => {
          const items = g.items.filter(i => hasRole(user, ...i.roles))
          if (!items.length) return null
          return (
            <div key={g.title || 'main'}>
              {!g.title ? null : collapsed ? <div className="mx-auto mb-2 h-px w-6 bg-slate-700" /> : <div className="px-3 pb-2 text-[9px] font-bold uppercase tracking-[.16em] text-sky-400/70">{g.title}</div>}
              <ul className="space-y-0.5">
                {items.map(i => {
                  const n = i.badgeKey === 'alertes' ? nbAlertes : 0
                  return (
                    <li key={i.to}>
                      <Link to={i.to} onClick={onNavigate} activeOptions={{ exact: i.to === '/' }} title={collapsed ? i.label : undefined}
                        className={cn('group flex items-center gap-3 rounded-xl px-3 py-2.5 text-[13px] font-bold text-slate-300 transition-all duration-150 hover:bg-slate-800/60 hover:text-sky-300', i.accent && 'border border-cyan-400/30 bg-cyan-400/10 text-white shadow-[inset_3px_0_0_0_#22d3ee]', collapsed && 'justify-center')}
                        activeProps={{ className: 'bg-white/10 !text-white' }}>
                        <i.icon className="size-[18px] shrink-0 text-cyan-400 transition-transform group-hover:scale-110" />
                        {!collapsed && <span className="flex-1 truncate">{i.label}</span>}
                        {!!n && !collapsed && <span className="rounded-full bg-pink-500 px-1.5 py-0.5 text-[10px] font-bold text-white">{n}</span>}
                      </Link>
                    </li>
                  )
                })}
              </ul>
            </div>
          )
        })}
      </nav>
      {!collapsed && <div className="m-3 rounded-xl border border-white/10 bg-white/5 p-3.5 text-[11px] text-sidebar-fg/70">Global Outdoor Systems Côte d’Ivoire<br />Gestion des ventes</div>}
    </div>
  )
}

export function AppShell() {
  const user = useUser()
  const [dark, toggleTheme] = useTheme()
  const { data: nbAlertes } = useNbAlertes()
  const [drawer, setDrawer] = useState(false)
  const horsLigne = useHorsLigne(), { peutInstaller, installer, consigneIos } = useInstallation()
  const [consigne, setConsigne] = useState(false)
  const [collapsed, setCollapsed] = useState(() => { try { return localStorage.getItem('go_sidebar') === '1' } catch { return false } })
  const toggleSidebar = () => setCollapsed(c => { try { localStorage.setItem('go_sidebar', c ? '0' : '1') } catch { /* noop */ } return !c })

  return (
    <div className="flex min-h-screen bg-[var(--app)]">
      <a href="#main" className="sr-only focus:not-sr-only focus:absolute focus:z-[100] focus:m-3 focus:rounded-lg focus:bg-brand focus:px-4 focus:py-2 focus:text-brand-fg">Aller au contenu</a>
      <aside className={cn('sticky top-0 hidden h-screen shrink-0 transition-[width] duration-300 lg:block', collapsed ? 'w-[76px]' : 'w-64')}><Sidebar collapsed={collapsed} /></aside>

      {drawer && (
        <div className="fixed inset-0 z-50 lg:hidden">
          <div className="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" onClick={() => setDrawer(false)} />
          <aside className="absolute inset-y-0 left-0 w-72 animate-rise"><Sidebar onNavigate={() => setDrawer(false)} />
            <button onClick={() => setDrawer(false)} aria-label="Fermer le menu" className="absolute right-3 top-4 rounded-lg p-1.5 text-white/70 hover:bg-white/10"><X className="size-5" /></button>
          </aside>
        </div>
      )}

      <div className="flex min-w-0 flex-1 flex-col">
        <header className="sticky top-0 z-30 flex h-[56px] shrink-0 items-center gap-3 border-b border-slate-200/80 bg-white pl-3 pr-4 shadow-xs md:h-[70px] lg:pr-6 dark:border-slate-800 dark:bg-surface">
          <button className="rounded-xl border border-slate-200/80 p-2 text-slate-600 transition-all hover:bg-sky-50/70 hover:text-sky-700 lg:hidden dark:border-slate-700" onClick={() => setDrawer(true)} aria-label="Ouvrir le menu"><Menu className="size-5" /></button>
          <button className="hidden rounded-xl border border-slate-200/80 p-2 text-slate-600 transition-all hover:bg-sky-50/70 hover:text-sky-700 lg:block dark:border-slate-700" onClick={toggleSidebar} aria-label={collapsed ? 'Agrandir le menu' : 'Réduire le menu'}>{collapsed ? <ChevronRight className="size-5" /> : <ChevronLeft className="size-5" />}</button>
          <div className="hidden text-sm font-semibold capitalize text-muted sm:block">{fmtDate(new Date(), { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })}</div>
          <div className="ml-auto flex items-center gap-2">
            <Link to="/alertes" aria-label="Relances et alertes" className="relative rounded-xl bg-slate-50 p-2 text-slate-600 transition-all hover:bg-sky-50/60 hover:text-sky-700 dark:bg-slate-800/80">
              <Bell className="size-[18px]" />
              {!!nbAlertes && <span className="absolute -right-1 -top-1 flex min-w-4 items-center justify-center rounded-full bg-pink-500 px-1 text-[9px] font-bold text-white">{nbAlertes}</span>}
            </Link>
            {(peutInstaller || consigneIos) && <button onClick={() => (peutInstaller ? void installer() : setConsigne(c => !c))} className="inline-flex items-center gap-1.5 rounded-xl bg-brand px-3 py-2 text-xs font-bold text-brand-fg shadow-xs hover:opacity-90" aria-label="Installer l’application">
              <Download className="size-4" /><span className="hidden sm:inline">Installer l’app</span></button>}
            <button onClick={toggleTheme} aria-label={dark ? 'Passer en mode clair' : 'Passer en mode sombre'} className="rounded-xl bg-slate-50 p-2 text-slate-600 transition-all hover:bg-sky-50/60 hover:text-sky-700 dark:bg-slate-800/80">
              {dark ? <Sun className="size-[18px]" /> : <Moon className="size-[18px]" />}
            </button>
            <div className="mx-1 h-6 w-px bg-line" />
            <div className="flex items-center gap-2.5">
              <Avatar name={user?.nom ?? '?'} />
              <div className="hidden leading-tight md:block">
                <div className="text-xs font-bold">{user?.nom}</div>
                <div className="text-[11px] font-semibold text-brand">{user ? ROLE_LABEL[user.role] : ''}</div>
              </div>
              <button onClick={() => { session.logout(); location.assign(`${import.meta.env.BASE_URL}login`) }} aria-label="Se déconnecter" title="Se déconnecter" className="rounded-lg p-2 text-muted hover:bg-bad-soft hover:text-bad"><LogOut className="size-[18px]" /></button>
            </div>
          </div>
        </header>
        {horsLigne && <div role="status" className="flex items-center justify-center gap-2 bg-amber-500 px-3 py-1.5 text-xs font-bold text-white"><WifiOff className="size-4" />Hors connexion — dernières données consultées ; les envois reprendront avec le réseau.</div>}
        {consigne && <div className="flex items-start gap-2 bg-sky-50 px-4 py-2.5 text-xs text-sky-900 dark:bg-slate-800 dark:text-sky-100"><Share className="mt-0.5 size-4 shrink-0" /><span>Pour installer l’application sur iPhone / iPad : touchez <b>Partager</b> puis <b>Sur l’écran d’accueil</b>.</span><button className="ml-auto" onClick={() => setConsigne(false)} aria-label="Fermer"><X className="size-4" /></button></div>}
        <main id="main" className="min-w-0 flex-1 p-3 pb-24 md:p-4 lg:pb-4"><Breadcrumb /><div className="animate-fade-in-up w-full"><Outlet /></div></main>
      </div>
      <BarreBas onMenu={() => setDrawer(true)} />
    </div>
  )
}
