import { useMutation, useQuery } from '@tanstack/react-query'
import { Crown, Download, Receipt, TrendingUp, Users, CalendarDays } from 'lucide-react'
import { useState } from 'react'
import { api } from '@/lib/api'
import { fmtFCFA, fmtNum, MOIS } from '@/lib/format'
import type { Ventes } from '@/lib/types'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { Select } from '../../components/ui/Field'
import { ErrorState, PageHeader } from '../../components/ui/misc'
import { useToast } from '../../components/ui/Toast'
import { Kpi } from '../../components/Kpi'

const compact = (n: number) => (n >= 1_000_000 ? `${(n / 1_000_000).toFixed(n >= 10_000_000 ? 0 : 1).replace('.', ',')} M` : n >= 1000 ? `${Math.round(n / 1000)} k` : String(n))

export function VentesPage() {
  const toast = useToast()
  const an = new Date().getFullYear(), moisCourant = new Date().getMonth()
  const [annee, setAnnee] = useState(an)
  const q = useQuery({ queryKey: ['ventes', annee], queryFn: () => api.get<Ventes>('/gestion/ventes', { annee }) })
  const exp = useMutation({ mutationFn: () => api.download('/gestion/exports/ventes.xlsx', { annee }, `Ventes-${annee}.xlsx`), onError: toast.error })
  const v = q.data
  const maxMois = Math.max(1, ...(v?.totauxMensuels ?? [0]))
  const maxCell = Math.max(1, ...(v?.clients.flatMap(c => c.mois) ?? [0]))
  const clients = [...(v?.clients ?? [])].sort((a, b) => b.total - a.total)
  const top = clients[0]
  const meilleur = v ? v.totauxMensuels.indexOf(maxMois) : -1
  return (
    <>
      <PageHeader icon={<Receipt className="size-5" />} title="Ventes par client" subtitle="Chiffre d'affaires des contrats signés, réparti mois par mois sur la durée des contrats (HT)."
        actions={<><Select value={String(annee)} onChange={e => setAnnee(Number(e.target.value))} wrapperClassName="w-28">{[an + 1, an, an - 1, an - 2].map(y => <option key={y} value={y}>{y}</option>)}</Select>
          <Button variant="secondary" icon={<Download className="size-4" />} loading={exp.isPending} onClick={() => exp.mutate()}>Exporter Excel</Button></>} />
      <div className="mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <Kpi label={`Ventes ${annee}`} icon={<TrendingUp className="size-4" />} value={v ? fmtFCFA(v.total) : '—'} hint={v ? `Moyenne ${fmtFCFA(Math.round(v.total / 12))} / mois` : undefined} />
        <Kpi label="Clients actifs" icon={<Users className="size-4" />} value={v ? v.clients.length : '—'} hint="Avec au moins un contrat signé sur l'année" />
        <Kpi label="Meilleur mois" icon={<CalendarDays className="size-4" />} value={v && meilleur >= 0 && maxMois > 1 ? `${MOIS[meilleur]} — ${fmtFCFA(maxMois)}` : '—'} />
        <Kpi label="Premier client" icon={<Crown className="size-4" />} value={top?.clientNom ?? '—'} hint={top && v?.total ? `${fmtFCFA(top.total)} · ${Math.round((top.total / v.total) * 100)} % du CA` : undefined} />
      </div>

      {q.isError ? <ErrorState error={q.error} /> : (
        <div className="grid gap-4 xl:grid-cols-[1fr_380px]">
          <Card className="p-5">
            <h2 className="text-sm font-bold text-[#1b3b6f]">Chiffre d'affaires mensuel</h2>
            <p className="mb-4 text-xs text-muted">Le mois en cours est mis en avant.</p>
            <div className="flex h-56 items-end gap-2">
              {(v?.totauxMensuels ?? Array(12).fill(0)).map((m, i) => (
                <div key={i} className="group flex h-full flex-1 flex-col items-center justify-end gap-1.5" title={`${MOIS[i]} : ${fmtFCFA(m)}`}>
                  <span className="text-[10px] font-semibold tabular-nums text-muted opacity-0 transition-opacity group-hover:opacity-100">{m ? compact(m) : ''}</span>
                  <div className={`w-full rounded-t-lg transition-all ${i === moisCourant && annee === an ? 'bg-[#d0202f]' : 'bg-[#1b3b6f] group-hover:bg-[#2f5a9c]'}`} style={{ height: `${m ? Math.max(3, (m / maxMois) * 100) : 1.5}%`, opacity: m ? 1 : 0.15 }} />
                  <span className={`text-[10px] font-bold uppercase ${i === moisCourant && annee === an ? 'text-[#d0202f]' : 'text-muted'}`}>{MOIS[i]}</span>
                </div>))}
            </div>
          </Card>
          <Card className="p-5">
            <h2 className="mb-3 text-sm font-bold text-[#1b3b6f]">Répartition par client</h2>
            <ul className="space-y-3">
              {clients.slice(0, 6).map((c, i) => (
                <li key={c.clientId}>
                  <div className="mb-1 flex items-center justify-between gap-2 text-sm"><span className="flex min-w-0 items-center gap-2 font-semibold"><span className="flex size-5 shrink-0 items-center justify-center rounded-full bg-surface-2 text-[10px] font-bold text-muted">{i + 1}</span><span className="truncate">{c.clientNom}</span></span>
                    <span className="shrink-0 text-xs tabular-nums text-muted">{compact(c.total)} · <b className="text-fg">{v?.total ? Math.round((c.total / v.total) * 100) : 0} %</b></span></div>
                  <div className="h-2 overflow-hidden rounded-full bg-surface-2"><div className="h-full rounded-full bg-gradient-to-r from-[#1b3b6f] to-[#2f5a9c]" style={{ width: `${v?.total ? (c.total / clients[0].total) * 100 : 0}%` }} /></div>
                </li>))}
              {v && !clients.length && <li className="text-sm text-muted">Aucune vente sur {annee}.</li>}
            </ul>
          </Card>

          <Card className="xl:col-span-2">
            <div className="border-b border-line p-4"><h2 className="text-sm font-bold text-[#1b3b6f]">Détail client × mois (FCFA HT)</h2><p className="text-xs text-muted">Plus la case est foncée, plus le mois est important pour ce client.</p></div>
            <div className="overflow-x-auto">
              <table className="w-full min-w-[1000px] text-sm">
                <thead className="bg-surface-2 text-[11px] uppercase tracking-wider text-muted"><tr><th className="sticky left-0 bg-surface-2 px-4 py-2.5 text-left">Client</th>{MOIS.map(m => <th key={m} className="px-1 py-2.5 text-center">{m}</th>)}<th className="px-4 py-2.5 text-right">Total</th></tr></thead>
                <tbody>
                  {q.isLoading && <tr><td colSpan={14} className="p-6"><div className="skeleton h-24" /></td></tr>}
                  {clients.map(c => <tr key={c.clientId} className="border-t border-line">
                    <td className="sticky left-0 bg-surface px-4 py-2 font-semibold">{c.clientNom}<div className="text-[10px] font-normal text-muted">{c.contrats.map(x => x.numero).join(', ')}</div></td>
                    {c.mois.map((m, i) => <td key={i} className="p-0.5"><div className="rounded-md px-1 py-2 text-center text-[11px] font-semibold tabular-nums" style={m ? { background: `rgba(27,59,111,${0.08 + (m / maxCell) * 0.8})`, color: m / maxCell > 0.45 ? '#fff' : '#1b3b6f' } : { color: 'rgba(120,130,150,.4)' }}>{m ? compact(m) : '·'}</div></td>)}
                    <td className="px-4 py-2 text-right font-bold tabular-nums">{fmtNum(c.total)}</td></tr>)}
                </tbody>
                {v && !!clients.length && <tfoot className="border-t-2 border-line bg-surface-2 font-bold"><tr><td className="sticky left-0 bg-surface-2 px-4 py-2.5">Total</td>{v.totauxMensuels.map((m, i) => <td key={i} className="px-1 py-2.5 text-center text-[11px] tabular-nums">{m ? compact(m) : '·'}</td>)}<td className="px-4 py-2.5 text-right tabular-nums">{fmtNum(v.total)}</td></tr></tfoot>}
              </table>
            </div>
          </Card>
        </div>)}
    </>
  )
}
