import { Link, useRouterState } from '@tanstack/react-router'
import { ChevronRight, Home } from 'lucide-react'

const ROUTE_LABELS: Record<string, { section: string; title: string }> = {
  '/alertes': { section: 'Pilotage', title: 'Relances & alertes' },
  '/contrats': { section: 'Ventes', title: 'Contrats de location' },
  '/propositions': { section: 'Ventes', title: 'Propositions commerciales' },
  '/proformas': { section: 'Ventes', title: 'Proformas' },
  '/ventes': { section: 'Ventes', title: 'Ventes clients' },
  '/encaissements': { section: 'Ventes', title: 'Encaissements' },
  '/impressions': { section: 'Opérations', title: 'Impressions & poses' },
  '/planning': { section: 'Opérations', title: 'Planning des poses' },
  '/rapports': { section: 'Opérations', title: 'Rapports de pose' },
  '/panneaux': { section: 'Réseau', title: 'Panneaux' },
  '/carte': { section: 'Réseau', title: 'Carte du réseau' },
  '/calendrier': { section: 'Réseau', title: 'Calendrier d\'occupation' },
  '/rentabilite': { section: 'Réseau', title: 'Rentabilité' },
  '/clients': { section: 'Ventes', title: 'Clients' },
  '/equipe': { section: 'Paramétrage', title: 'Équipe' },
  '/parametrage/reseaux': { section: 'Paramétrage', title: 'Réseaux' },
  '/parametrage/geographie': { section: 'Paramétrage', title: 'Pays & villes' },
  '/parametrage/societe': { section: 'Paramétrage', title: 'Société & signature' },
  '/parametrage/referentiels': { section: 'Paramétrage', title: 'Référentiels' },
}

/** Fil d'Ariane — même composition que celui d'InstaPoint (Accueil › Section › Page). */
export function Breadcrumb() {
  const pathname = useRouterState().location.pathname.replace(/\/$/, '') || '/'
  if (pathname === '/') return null
  const meta = ROUTE_LABELS[pathname] ?? { section: 'Page', title: pathname.split('/').filter(Boolean).pop() ?? 'Page' }
  const chip = 'rounded border border-slate-200/60 bg-slate-100/80 px-1.5 py-0.5 font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300'
  return (
    <nav aria-label="Fil d'Ariane" className="mb-3 flex items-center gap-1.5 px-1 text-xs text-slate-500 dark:text-slate-400">
      <Link to="/" className="inline-flex items-center gap-1 rounded-md px-1.5 py-1 font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-sky-600 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-sky-400">
        <Home className="size-3.5 text-sky-600 dark:text-sky-400" /><span>Accueil</span>
      </Link>
      <ChevronRight className="size-3.5 shrink-0 text-slate-400" />
      <span className={chip}>{meta.section}</span>
      <ChevronRight className="size-3.5 shrink-0 text-slate-400" />
      <span className="max-w-[280px] truncate font-bold text-sky-700 dark:text-sky-300">{meta.title}</span>
    </nav>
  )
}
