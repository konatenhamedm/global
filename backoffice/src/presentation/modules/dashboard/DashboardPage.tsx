import { useQuery } from '@tanstack/react-query'
import { Link } from '@tanstack/react-router'
import { AlertTriangle, ArrowDownRight, ArrowUpRight, Banknote, CalendarClock, FileSignature, LayoutDashboard, PercentCircle, Presentation, RotateCcw, SlidersHorizontal, TrendingUp, Users, Wallet } from 'lucide-react'
import { useMemo, useState } from 'react'
import { Area, AreaChart, Bar, BarChart, CartesianGrid, Cell, ComposedChart, Legend, Pie, PieChart, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts'
import { api } from '@/lib/api'
import { hasRole, useUser } from '@/lib/auth'
import { addDaysIso, fmtDate, fmtFCFA, fmtNum, fmtPct, isoDate, todayIso } from '@/lib/format'
import { useClients, useReseaux } from '@/lib/queries'
import type { Alerte, Analyse, Dashboard } from '@/lib/types'
import { Badge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { Card, CardHeader, KpiCard } from '../../components/ui/Card'
import { Input, Select } from '../../components/ui/Field'
import { ErrorState, PageHeader } from '../../components/ui/misc'
import { SearchSelect } from '../../components/ui/SearchSelect'

const TYPE_TONE = { CONTRAT: 'warn', PROPOSITION: 'info', RAPPORT_POSE: 'pending', RETRAIT: 'bad' } as const
const C = { navy: '#1b3b6f', blue: '#3b6fc4', amber: '#e0a526', teal: '#1d8a8a', rose: '#d9534f', green: '#2f9e6b', violet: '#7a5cc4', grey: '#9aa7b8' }
const SERIE = [C.navy, C.blue, C.teal, C.amber, C.violet, C.green, C.rose, C.grey]
const STATUT_CONTRAT: Record<string, [string, string]> = { BROUILLON: ['Brouillon', C.grey], EN_ATTENTE: ['À signer', C.amber], SIGNE: ['Signé', C.green], ANNULE: ['Annulé', C.rose] }
const STATUT_PROP: Record<string, [string, string]> = { EN_ATTENTE: ['En attente', C.amber], ACCEPTEE: ['Acceptées', C.green], REFUSEE: ['Refusées', C.rose] }
const tip = { contentStyle: { borderRadius: 12, border: '1px solid var(--line)', background: 'var(--surface)', fontSize: 12 } }
const axe = { tick: { fontSize: 11, fill: 'var(--muted)' }, axisLine: false, tickLine: false } as const
const kF = (v: number) => (Math.abs(v) >= 1e6 ? `${(v / 1e6).toLocaleString('fr-FR', { maximumFractionDigits: 1 })} M` : `${Math.round(v / 1000)} k`)

type Preset = '7j' | 'mois' | 'mois-1' | 'trimestre' | 'annee' | '12m' | 'custom'
const PRESETS: { k: Preset; l: string }[] = [{ k: '7j', l: '7 jours' }, { k: 'mois', l: 'Ce mois' }, { k: 'mois-1', l: 'Mois dernier' }, { k: 'trimestre', l: 'Trimestre' }, { k: 'annee', l: 'Cette année' }, { k: '12m', l: '12 mois' }]
function bornes(p: Preset): [string, string] {
  const t = new Date(), y = t.getFullYear(), m = t.getMonth()
  switch (p) {
    case '7j': return [addDaysIso(todayIso(), -6), todayIso()]
    case 'mois': return [isoDate(new Date(y, m, 1)), isoDate(new Date(y, m + 1, 0))]
    case 'mois-1': return [isoDate(new Date(y, m - 1, 1)), isoDate(new Date(y, m, 0))]
    case 'trimestre': { const q = Math.floor(m / 3) * 3; return [isoDate(new Date(y, q, 1)), isoDate(new Date(y, q + 3, 0))] }
    case '12m': return [isoDate(new Date(y, m - 11, 1)), isoDate(new Date(y, m + 1, 0))]
    default: return [`${y}-01-01`, `${y}-12-31`]
  }
}

export function DashboardPage() {
  const user = useUser()
  const dir = user?.role === 'ROLE_DIRECTION'
  const com = hasRole(user, 'ROLE_COMMERCIAL')
  const [preset, setPreset] = useState<Preset>('annee')
  const [[debut, fin], setPeriode] = useState<[string, string]>(bornes('annee'))
  const [reseau, setReseau] = useState(''), [clientId, setClientId] = useState(0)
  const reseaux = useReseaux().data ?? [], clients = useClients('').data ?? []

  const q = useQuery({ queryKey: ['dashboard'], queryFn: () => api.get<Dashboard>('/gestion/dashboard'), refetchInterval: 60_000 })
  const an = useQuery({ queryKey: ['analyse', debut, fin, reseau, clientId], enabled: com, placeholderData: p => p, queryFn: () => api.get<Analyse>('/gestion/dashboard/analyse', { debut, fin, reseau, clientId: clientId || undefined }) })
  const al = useQuery({ queryKey: ['alertes'], queryFn: () => api.get<Alerte[]>('/gestion/alertes') })
  const d = q.data, a = an.data, occ = d?.occupation
  const filtre = preset !== 'annee' || !!reseau || !!clientId
  const choisir = (p: Preset) => { setPreset(p); setPeriode(bornes(p)) }
  const props = useMemo(() => (a?.propositions ?? []).map(p => ({ ...p, nom: STATUT_PROP[p.statut]?.[0] ?? p.statut, couleur: STATUT_PROP[p.statut]?.[1] ?? C.grey })), [a])
  const contrats = useMemo(() => (a?.contratsParStatut ?? []).map(c => ({ nom: STATUT_CONTRAT[c.statut]?.[0] ?? c.statut, value: c.nombre, couleur: STATUT_CONTRAT[c.statut]?.[1] ?? C.grey })), [a])
  const gran = a?.periode.granularite === 'jour' ? 'par jour' : a?.periode.granularite === 'semaine' ? 'par semaine' : 'par mois'

  if (q.isError) return <ErrorState error={q.error} onRetry={() => q.refetch()} />
  const v = a?.ca.variation

  return (
    <>
      <PageHeader icon={<LayoutDashboard className="size-5" />} title={`Bonjour ${user?.nom.split(' ')[0] ?? ''}`} subtitle={`Situation du réseau au ${fmtDate(d?.jour ?? new Date())}`} />

      {com && (
        <Card className="mb-4 p-4">
          <div className="flex flex-wrap items-center gap-2">
            <span className="mr-1 flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-muted"><SlidersHorizontal className="size-3.5" />Période</span>
            {PRESETS.map(p => <button key={p.k} type="button" onClick={() => choisir(p.k)} className={`rounded-full px-3 py-1.5 text-xs font-semibold transition ${preset === p.k ? 'bg-brand text-white' : 'bg-surface-2 text-muted hover:text-fg'}`}>{p.l}</button>)}
            {filtre && <button type="button" onClick={() => { choisir('annee'); setReseau(''); setClientId(0) }} className="ml-auto flex items-center gap-1 text-xs font-semibold text-brand hover:underline"><RotateCcw className="size-3.5" />Réinitialiser</button>}
          </div>
          <div className="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <Input label="Du" type="date" value={debut} max={fin} onChange={e => { setPreset('custom'); setPeriode([e.target.value, fin]) }} />
            <Input label="Au" type="date" value={fin} min={debut} onChange={e => { setPreset('custom'); setPeriode([debut, e.target.value]) }} />
            <Select label="Réseau" value={reseau} onChange={e => setReseau(e.target.value)}><option value="">Tous les réseaux</option>{reseaux.map(r => <option key={r.code} value={r.code}>{r.libelle}</option>)}</Select>
            <SearchSelect label="Client" value={clientId} placeholder="Tous les clients" options={[{ value: 0, label: 'Tous les clients' }, ...clients.map(c => ({ value: c.id, label: c.nom }))]} onChange={x => setClientId(Number(x))} />
          </div>
          {a && <p className="mt-2 text-[11px] text-muted">Du {fmtDate(a.periode.debut)} au {fmtDate(a.periode.fin)} · {a.periode.jours} jours · graphiques {gran}</p>}
        </Card>
      )}

      {com && (
        <div className="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-3">
          <KpiCard label="CA de la période" value={fmtFCFA(a?.ca.total)} hint={v == null ? 'Pas de période comparable' : `${v >= 0 ? '+' : ''}${fmtPct(v)} vs période précédente`} icon={v != null && v < 0 ? <ArrowDownRight className="size-5" /> : <ArrowUpRight className="size-5" />} tone={v != null && v < 0 ? 'bad' : 'ok'} loading={an.isLoading} />
          <KpiCard label="CA impression & pose" value={fmtFCFA(a?.indicateurs.caImpression)} hint="Commandes de la période" icon={<Banknote className="size-5" />} tone="info" loading={an.isLoading} />
          <KpiCard label="Occupation moyenne" value={fmtPct(a?.indicateurs.tauxOccupationMoyen)} hint={`${a?.indicateurs.faces ?? 0} faces suivies`} icon={<PercentCircle className="size-5" />} loading={an.isLoading} />
          <KpiCard label="Contrats signés" value={fmtNum(a?.indicateurs.contratsSignes)} hint={a?.indicateurs.panierMoyen ? `CA moyen ${fmtFCFA(a.indicateurs.panierMoyen)}` : `${a?.indicateurs.clientsActifs ?? 0} client(s) actif(s)`} icon={<FileSignature className="size-5" />} tone="warn" loading={an.isLoading} />
          <KpiCard label="Clients actifs" value={fmtNum(a?.indicateurs.clientsActifs)} hint="Avec une location sur la période" icon={<Users className="size-5" />} tone="pending" loading={an.isLoading} />
          <KpiCard label="Transformation" value={fmtPct(a?.indicateurs.tauxTransformation)} hint="Propositions acceptées / décidées" icon={<TrendingUp className="size-5" />} tone="pending" loading={an.isLoading} />
        </div>
      )}

      {com && (
        <div className="mb-4 grid gap-4 lg:grid-cols-3">
          <Card className="lg:col-span-2">
            <CardHeader title="Chiffre d’affaires" subtitle={`Location (prorata au jour) et impression & pose, ${gran}`} />
            <div className="h-72 p-4"><ResponsiveContainer width="100%" height="100%">
              <ComposedChart data={a?.serieCa} margin={{ left: 4, right: 8 }}>
                <CartesianGrid strokeDasharray="3 3" stroke="var(--line)" vertical={false} />
                <XAxis dataKey="label" {...axe} /><YAxis {...axe} tickFormatter={kF} width={52} />
                <Tooltip {...tip} formatter={(x: number) => fmtFCFA(x)} cursor={{ fill: 'var(--surface-2)' }} /><Legend iconType="circle" wrapperStyle={{ fontSize: 12 }} />
                <Bar dataKey="ca" name="Location" stackId="a" fill={C.navy} radius={[0, 0, 0, 0]} />
                <Bar dataKey="impression" name="Impression & pose" stackId="a" fill={C.amber} radius={[6, 6, 0, 0]} />
              </ComposedChart></ResponsiveContainer></div>
          </Card>
          <Card>
            <CardHeader title="CA par réseau" subtitle="Part de la location sur la période" />
            <div className="h-72 p-2">{a?.caParReseau.length ? <ResponsiveContainer width="100%" height="100%">
              <PieChart><Pie data={a.caParReseau} dataKey="ca" nameKey="libelle" innerRadius="55%" outerRadius="80%" paddingAngle={2}>{a.caParReseau.map((_, i) => <Cell key={i} fill={SERIE[i % SERIE.length]} />)}</Pie>
                <Tooltip {...tip} formatter={(x: number) => fmtFCFA(x)} /><Legend iconType="circle" wrapperStyle={{ fontSize: 11 }} /></PieChart></ResponsiveContainer> : <Vide />}</div>
          </Card>
        </div>
      )}

      {com && (
        <div className="mb-4 grid gap-4 lg:grid-cols-3">
          <Card className="lg:col-span-2">
            <CardHeader title="Taux d’occupation" subtitle="Part des faces louées à la fin de chaque période" />
            <div className="h-64 p-4"><ResponsiveContainer width="100%" height="100%">
              <AreaChart data={a?.serieOccupation} margin={{ left: 4, right: 8 }}>
                <defs><linearGradient id="gocc" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stopColor={C.teal} stopOpacity={0.35} /><stop offset="100%" stopColor={C.teal} stopOpacity={0} /></linearGradient></defs>
                <CartesianGrid strokeDasharray="3 3" stroke="var(--line)" vertical={false} />
                <XAxis dataKey="label" {...axe} /><YAxis {...axe} domain={[0, 100]} tickFormatter={x => `${x} %`} width={48} />
                <Tooltip {...tip} formatter={(x: number, n) => (n === 'taux' ? fmtPct(x) : x)} />
                <Area type="monotone" dataKey="taux" name="Occupation" stroke={C.teal} strokeWidth={2.5} fill="url(#gocc)" />
              </AreaChart></ResponsiveContainer></div>
          </Card>
          <Card>
            <CardHeader title="Top clients" subtitle="CA location sur la période" />
            <div className="h-64 p-2">{a?.topClients.length ? <ResponsiveContainer width="100%" height="100%">
              <BarChart data={a.topClients} layout="vertical" margin={{ left: 4, right: 16 }}>
                <XAxis type="number" hide /><YAxis type="category" dataKey="client" width={96} {...axe} tick={{ fontSize: 11, fill: 'var(--fg)' }} />
                <Tooltip {...tip} formatter={(x: number) => fmtFCFA(x)} cursor={{ fill: 'var(--surface-2)' }} />
                <Bar dataKey="ca" name="CA HT" radius={[0, 6, 6, 0]} fill={C.blue} />
              </BarChart></ResponsiveContainer> : <Vide />}</div>
          </Card>
        </div>
      )}

      {com && (
        <div className="mb-4 grid gap-4 lg:grid-cols-2">
          <Card>
            <CardHeader title="Propositions commerciales" subtitle="Créées sur la période : nombre et montant estimé" />
            <div className="h-60 p-4">{props.length ? <ResponsiveContainer width="100%" height="100%">
              <BarChart data={props} margin={{ left: 4, right: 8 }}>
                <CartesianGrid strokeDasharray="3 3" stroke="var(--line)" vertical={false} />
                <XAxis dataKey="nom" {...axe} /><YAxis yAxisId="m" {...axe} tickFormatter={kF} width={52} /><YAxis yAxisId="n" orientation="right" {...axe} allowDecimals={false} width={28} />
                <Tooltip {...tip} formatter={(x: number, n) => (n === 'Montant' ? fmtFCFA(x) : x)} cursor={{ fill: 'var(--surface-2)' }} /><Legend iconType="circle" wrapperStyle={{ fontSize: 12 }} />
                <Bar yAxisId="m" dataKey="montant" name="Montant" radius={[6, 6, 0, 0]}>{props.map((p, i) => <Cell key={i} fill={p.couleur} />)}</Bar>
                <Bar yAxisId="n" dataKey="nombre" name="Nombre" fill={C.grey} radius={[6, 6, 0, 0]} />
              </BarChart></ResponsiveContainer> : <Vide />}</div>
          </Card>
          <Card>
            <CardHeader title="Contrats par statut" subtitle="Créés sur la période" />
            <div className="h-60 p-2">{contrats.length ? <ResponsiveContainer width="100%" height="100%">
              <PieChart><Pie data={contrats} dataKey="value" nameKey="nom" innerRadius="55%" outerRadius="80%" paddingAngle={2} label={({ value }) => value}>{contrats.map((c, i) => <Cell key={i} fill={c.couleur} />)}</Pie>
                <Tooltip {...tip} /><Legend iconType="circle" wrapperStyle={{ fontSize: 12 }} /></PieChart></ResponsiveContainer> : <Vide />}</div>
          </Card>
        </div>
      )}

      <div className="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <KpiCard label="Taux d’occupation (aujourd’hui)" value={fmtPct(occ?.total.taux)} hint={occ ? `${occ.total.occupes} occupés · ${occ.total.reserves} réservés · ${occ.total.libres} libres` : undefined} icon={<PercentCircle className="size-5" />} loading={q.isLoading} />
        {dir && <KpiCard label="Marge du mois" value={fmtFCFA(d?.margeMois)} hint={d?.tauxMargeMois != null ? `Taux de marge ${fmtPct(d.tauxMargeMois)}` : 'Aucune location facturée'} icon={<Wallet className="size-5" />} tone="info" loading={q.isLoading} />}
        {com && <KpiCard label="Contrats à signer" value={fmtNum(d?.contratsEnAttente)} hint={`${d?.contratsImpayes ?? 0} signé(s) non soldé(s)`} icon={<FileSignature className="size-5" />} tone="warn" loading={q.isLoading} />}
        {com && <KpiCard label="Propositions en attente" value={fmtNum(d?.propositionsEnAttente)} hint={`Vente potentielle ${fmtFCFA(d?.ventePotentielle)}`} icon={<TrendingUp className="size-5" />} tone="pending" loading={q.isLoading} />}
        <KpiCard label="Poses à planifier" value={fmtNum(d?.posesAPlanifier)} hint={`${d?.retraitsProches ?? 0} retrait(s) sous 7 jours`} icon={<CalendarClock className="size-5" />} tone="warn" loading={q.isLoading} />
        <KpiCard label="Rapports à valider" value={fmtNum(d?.rapportsEnAttente)} icon={<Presentation className="size-5" />} tone="pending" loading={q.isLoading} />
        <KpiCard label="Relances à faire" value={fmtNum(d?.nbAlertes)} icon={<AlertTriangle className="size-5" />} tone={d?.nbAlertes ? 'bad' : 'ok'} loading={q.isLoading} />
      </div>

      <div className="grid gap-4 lg:grid-cols-3">
        <Card className="lg:col-span-2">
          <CardHeader title="Occupation du réseau aujourd’hui" subtitle="Faces occupées (contrat signé) ou réservées (contrat à signer)" />
          <div className="space-y-4 p-5">
            {occ?.parReseau.map(c => (
              <div key={c.reseau}>
                <div className="mb-1.5 flex items-center justify-between text-sm"><span className="font-semibold">{c.libelle}</span><span className="text-xs text-muted">{c.occupes + c.reserves} / {c.total} faces · <b className="text-fg">{fmtPct(c.taux)}</b></span></div>
                <div className="flex h-2.5 overflow-hidden rounded-full bg-surface-2" role="img" aria-label={`${c.libelle} : ${fmtPct(c.taux)}`}>
                  <div className="bg-[#1b3b6f]" style={{ width: `${c.total ? (c.occupes / c.total) * 100 : 0}%` }} />
                  <div className="bg-[#e0a526]" style={{ width: `${c.total ? (c.reserves / c.total) * 100 : 0}%` }} />
                </div>
              </div>))}
            {occ && !occ.parReseau.length && <p className="text-sm text-muted">Aucun panneau actif. Créez vos réseaux (Paramétrage) puis vos panneaux.</p>}
            <div className="flex gap-4 pt-1 text-[11px] text-muted"><span className="flex items-center gap-1.5"><i className="size-2 rounded-full bg-[#1b3b6f]" />Occupé</span><span className="flex items-center gap-1.5"><i className="size-2 rounded-full bg-[#e0a526]" />Réservé</span><span className="flex items-center gap-1.5"><i className="size-2 rounded-full bg-surface-2 ring-1 ring-line" />Libre</span></div>
          </div>
        </Card>
        <Card>
          <CardHeader title="À traiter" action={<Link to="/alertes" className="text-xs font-bold text-brand hover:underline">Tout voir</Link>} />
          <ul className="divide-y divide-line">
            {(al.data ?? []).slice(0, 6).map(x => (
              <li key={`${x.type}${x.id}`} className="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                <div className="min-w-0"><div className="truncate font-semibold">{x.clientNom}</div><div className="truncate text-xs text-muted">{x.libelle} · {x.reference}</div></div>
                <Badge tone={TYPE_TONE[x.type]}>{x.joursRetard > 0 ? `${x.joursRetard} j` : 'Aujourd’hui'}</Badge>
              </li>))}
            {al.data && !al.data.length && <li className="px-5 py-8 text-center text-sm text-muted">Rien à relancer. 🎉</li>}
          </ul>
        </Card>
      </div>
    </>
  )
}
const Vide = () => <div className="flex h-full items-center justify-center text-xs text-muted">Aucune donnée sur cette période</div>
