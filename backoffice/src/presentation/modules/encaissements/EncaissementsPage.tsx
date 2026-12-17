import { useQuery } from '@tanstack/react-query'
import { AlertTriangle, CheckCircle2, Clock, Download, Wallet } from 'lucide-react'
import { useMemo, useState } from 'react'
import { api } from '@/lib/api'
import { fmtDate, fmtFCFA, MODE_PAIEMENT, STATUT_PAIEMENT } from '@/lib/format'
import type { Encaissements, Facture } from '@/lib/types'
import { Kpi } from '../../components/Kpi'
import { Badge, StatusBadge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { DataTable, type Column } from '../../components/ui/DataTable'
import { Input, Select } from '../../components/ui/Field'
import { ErrorState, FilterBar, PageHeader } from '../../components/ui/misc'
import { ContratDetail } from '../contrats/ContratDetail'
import { EncaisserModal } from './EncaisserModal'

type Filtre = '' | 'IMPAYE' | 'RETARD' | 'PARTIEL' | 'PAYE'

const Progression = ({ f }: { f: Facture }) => {
  const pct = f.montantTotalTtc > 0 ? Math.min(100, Math.round(f.montantPaye / f.montantTotalTtc * 100)) : 0
  return (
    <div className="min-w-[110px]"><div className="h-1.5 overflow-hidden rounded-full bg-surface-2"><div className={`h-full rounded-full ${pct >= 100 ? 'bg-emerald-500' : pct > 0 ? 'bg-amber-500' : 'bg-rose-400'}`} style={{ width: `${pct}%` }} /></div>
      <div className="mt-0.5 text-[10px] text-muted">{pct} % encaissé</div></div>
  )
}

export function EncaissementsPage() {
  const [filtre, setFiltre] = useState<Filtre>('IMPAYE'), [q, setQ] = useState('')
  const [encaisser, setEncaisser] = useState<Facture | null>(null), [openId, setOpenId] = useState<number | null>(null)
  const { data, isLoading, isError, error, refetch } = useQuery({ queryKey: ['encaissements'], queryFn: () => api.get<Encaissements>('/gestion/encaissements') })

  const rows = useMemo(() => (data?.factures ?? []).filter(f => {
    if (q && !`${f.numero} ${f.clientNom} ${f.marque ?? ''}`.toLowerCase().includes(q.toLowerCase())) return false
    if (filtre === 'IMPAYE') return f.soldeDu > 0
    if (filtre === 'RETARD') return f.enRetard
    if (filtre === 'PARTIEL') return f.statutPaiement === 'PARTIEL'
    if (filtre === 'PAYE') return f.statutPaiement === 'PAYE'
    return true
  }), [data, filtre, q])

  const t = data?.totaux
  const columns: Column<Facture>[] = [
    { key: 'num', header: 'Facture / contrat', cell: f => <div><div className="font-mono text-xs font-bold text-brand">{f.numero}</div><div className="text-[11px] text-muted">{fmtDate(f.signeLe ?? f.createdAt)}</div></div> },
    { key: 'cl', header: 'Client', cell: f => <div><div className="font-semibold">{f.clientNom}</div>{f.marque && <div className="text-[11px] text-muted">{f.marque}</div>}</div> },
    { key: 'ttc', header: 'Montant TTC', align: 'right', cell: f => <span className="font-semibold tabular-nums">{fmtFCFA(f.montantTotalTtc)}</span> },
    { key: 'paye', header: 'Payé', align: 'right', cell: f => <span className="tabular-nums">{fmtFCFA(f.montantPaye)}</span> },
    { key: 'solde', header: 'Solde', align: 'right', cell: f => <span className={`font-bold tabular-nums ${f.soldeDu > 0 ? 'text-rose-600' : 'text-emerald-600'}`}>{fmtFCFA(f.soldeDu)}</span> },
    { key: 'prog', header: 'Avancement', cell: f => <Progression f={f} /> },
    { key: 'pay', header: 'Paiement', cell: f => <div className="flex flex-col items-start gap-1"><StatusBadge status={f.statutPaiement} map={STATUT_PAIEMENT} />{f.enRetard && <Badge tone="bad" dot>En retard</Badge>}</div> },
    { key: 'act', header: 'Actions', align: 'right', cell: f => (
      <div className="flex justify-end gap-1.5">
        {f.soldeDu > 0 && <Button size="sm" icon={<Wallet className="size-3.5" />} onClick={e => { e.stopPropagation(); setEncaisser(f) }}>Encaisser</Button>}
        <Button size="sm" variant="secondary" onClick={e => { e.stopPropagation(); setOpenId(f.id) }}>Détail</Button>
      </div>) },
  ]

  return (
    <>
      <PageHeader icon={<Wallet className="size-5" />} title="Encaissements" count={rows.length}
        subtitle="Suivi de chaque facture : montant TTC, payé, solde et historique des paiements."
        actions={<Button variant="secondary" icon={<Download className="size-4" />} onClick={() => api.download('/gestion/exports/contrats.xlsx', undefined, 'Contrats.xlsx')}>Exporter</Button>} />

      <div className="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <Kpi label="Facturé (TTC)" value={t ? fmtFCFA(t.facture) : '…'} hint={t ? `${t.nbImpayes + t.nbSoldees} factures` : undefined} icon={<Clock className="size-4" />} />
        <Kpi label="Encaissé" value={t ? fmtFCFA(t.encaisse) : '…'} hint={t?.tauxRecouvrement != null ? `${t.tauxRecouvrement} % recouvré` : undefined} icon={<CheckCircle2 className="size-4" />} />
        <Kpi label="Reste à encaisser" value={t ? fmtFCFA(t.reste) : '…'} hint={t ? `${t.nbImpayes} facture${t.nbImpayes > 1 ? 's' : ''} non soldée${t.nbImpayes > 1 ? 's' : ''}` : undefined} icon={<Wallet className="size-4" />} />
        <Kpi label={`En retard (> ${data?.delaiRetardJours ?? 30} j)`} value={t ? fmtFCFA(t.montantEnRetard) : '…'} hint={t ? `${t.nbEnRetard} contrat${t.nbEnRetard > 1 ? 's' : ''} signé${t.nbEnRetard > 1 ? 's' : ''}` : undefined} icon={<AlertTriangle className="size-4 text-rose-500" />} />
      </div>

      <div className="space-y-5">
        <Card>
          <FilterBar>
            <Input label="Recherche" placeholder="N°, client, marque…" value={q} onChange={e => setQ(e.target.value)} wrapperClassName="min-w-[220px]" />
            <Select label="Afficher" value={filtre} onChange={e => setFiltre(e.target.value as Filtre)}>
              <option value="IMPAYE">Soldes à encaisser</option><option value="RETARD">En retard</option><option value="PARTIEL">Paiements partiels</option><option value="PAYE">Soldées</option><option value="">Toutes</option>
            </Select>
          </FilterBar>
          {isError ? <div className="p-5"><ErrorState error={error} onRetry={() => refetch()} /></div> :
            <DataTable columns={columns} rows={rows} rowKey={f => f.id} loading={isLoading} onRowClick={f => setOpenId(f.id)} empty="Aucune facture pour ce filtre." />}
        </Card>

        <Card className="p-4">
          <h3 className="mb-3 text-sm font-bold">Derniers paiements</h3>
          {!data?.derniersPaiements.length ? <p className="text-xs text-muted">Aucun paiement enregistré.</p> : (
            <ul className="grid gap-x-8 md:grid-cols-2">
              {data.derniersPaiements.map(p => (
                <li key={p.id} className="border-b border-line py-2.5">
                  <div className="flex items-baseline justify-between gap-2"><button type="button" className="truncate text-left text-sm font-semibold hover:text-brand" onClick={() => setOpenId(p.contratId)}>{p.clientNom}</button><span className="shrink-0 text-sm font-bold tabular-nums text-emerald-600">+ {fmtFCFA(p.montant)}</span></div>
                  <div className="text-[11px] text-muted">{p.contratNumero} · {fmtDate(p.datePaiement)} · {MODE_PAIEMENT[p.mode]}{p.reference ? ` · ${p.reference}` : ''}</div>
                </li>))}
            </ul>)}
        </Card>
      </div>

      {encaisser && <EncaisserModal contrat={encaisser} onClose={() => setEncaisser(null)} />}
      {openId != null && <ContratDetail id={openId} onClose={() => setOpenId(null)} />}
    </>
  )
}
