import { BarChart3, Bell, Wallet, Boxes, CalendarClock, Calculator, FileSignature, LayoutDashboard, LineChart, Presentation, Printer, TrendingUp, UserCog, Users, Network, Building2, Globe2, Database, Map as MapIcon, CalendarRange, type LucideIcon } from 'lucide-react'
import type { Role } from '@/lib/types'

export interface NavItem { label: string; to: string; icon: LucideIcon; roles: Role[]; badgeKey?: 'alertes'; accent?: boolean }
export interface NavGroup { title: string; items: NavItem[] }

const STAFF: Role[] = ['ROLE_COMMERCIAL', 'ROLE_OPERATION']
const COM: Role[] = ['ROLE_COMMERCIAL']
const OPS: Role[] = ['ROLE_OPERATION']
const DIR: Role[] = []

export const NAV: NavGroup[] = [
  { title: '', items: [{ label: 'Tableau de bord', to: '/', icon: LayoutDashboard, roles: STAFF }, { label: 'Relances & alertes', to: '/alertes', icon: Bell, roles: STAFF, badgeKey: 'alertes', accent: true }] },
  {
    title: 'Réseau',
    items: [
      { label: 'Panneaux', to: '/panneaux', icon: Boxes, roles: STAFF },
      { label: 'Carte du réseau', to: '/carte', icon: MapIcon, roles: STAFF },
      { label: 'Calendrier', to: '/calendrier', icon: CalendarRange, roles: STAFF },
      { label: 'Rentabilité', to: '/rentabilite', icon: LineChart, roles: DIR },
    ],
  },
  {
    title: 'Ventes',
    items: [
      { label: 'Clients', to: '/clients', icon: Users, roles: COM },
      { label: 'Propositions', to: '/propositions', icon: TrendingUp, roles: COM },
      { label: 'Proformas', to: '/proformas', icon: Calculator, roles: COM },
      { label: 'Contrats de location', to: '/contrats', icon: FileSignature, roles: COM },
      { label: 'Encaissements', to: '/encaissements', icon: Wallet, roles: COM, accent: true },
      { label: 'Ventes clients', to: '/ventes', icon: BarChart3, roles: COM },
    ],
  },
  {
    title: 'Opérations',
    items: [
      { label: 'Impressions & poses', to: '/impressions', icon: Printer, roles: STAFF },
      { label: 'Planning des poses', to: '/planning', icon: CalendarClock, roles: STAFF },
      { label: 'Rapports de pose', to: '/rapports', icon: Presentation, roles: STAFF },
    ],
  },
  {
    title: 'Paramétrage',
    items: [
      { label: 'Réseaux', to: '/parametrage/reseaux', icon: Network, roles: DIR },
      { label: 'Pays & villes', to: '/parametrage/geographie', icon: Globe2, roles: DIR },
      { label: 'Référentiels', to: '/parametrage/referentiels', icon: Database, roles: DIR },
      { label: 'Société & signature', to: '/parametrage/societe', icon: Building2, roles: DIR },
      { label: 'Équipe', to: '/equipe', icon: UserCog, roles: DIR },
    ],
  },
]

