import { useMutation, useQuery } from '@tanstack/react-query'
import { Coins, Download } from 'lucide-react'
import { useState } from 'react'
import { api } from '@/lib/api'
import { fmtFCFA, fmtPct } from '@/lib/format'
import { useReseaux } from '@/lib/queries'
import type { RentabiliteLigne, RentabiliteMois } from '@/lib/types'
import { Badge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { DataTable, type Column } from '../../components/ui/DataTable'
import { Input, Select } from '../../components/ui/Field'
import { ErrorState, FilterBar, PageHeader } from '../../components/ui/misc'
import { useToast } from '../../components/ui/Toast'
import { Kpi } from '../../components/Kpi'

export function RentabilitePage() {
  const toast = useToast(), reseaux = useReseaux().data ?? []
  const [mois, setMois] = useState(new Date().toISOString().slice(0, 7)), [cat, setCat] = useState('')
  const q = useQuery({ queryKey: ['rentabilite', mois, cat], queryFn: () => api.get<RentabiliteMois>('/gestion/rentabilite', { mois, reseau: cat }) })
  const exp = useMutation({ mutationFn: () => api.download('/gestion/exports/rentabilite.xlsx', { mois, reseau: cat }, `Rentabilite-${mois}.xlsx`), onError: toast.error })
  const t = q.data?.totaux
  const columns: Column<RentabiliteLigne>[] = [
    { key: 'r', header: 'Panneau', cell: l => <div><span className="font-mono text-xs font-bold text-brand">{l.reference}</span><div className="text-[11px] text-muted">{l.commune}</div></div> },
    { key: 'c', header: 'Réseau', cell: l => <Badge tone="brand">{l.reseauLibelle ?? l.reseau ?? '—'}</Badge> },
    { key: 'rev', header: 'Loyer encaissé', align: 'right', cell: l => <span className="tabular-nums">{fmtFCFA(l.revenu)}</span> },
    { key: 'll', header: 'Loyer proprio', align: 'right', cell: l => <span className="tabular-nums text-muted">{fmtFCFA(l.detailCouts.loyerLandlord)}</span> },
    { key: 'odp', header: 'ODP', align: 'right', cell: l => <span className="tabular-nums text-muted">{fmtFCFA(l.detailCouts.taxeOdp)}</span> },
    { key: 'tm', header: 'Taxe mun.', align: 'right', cell: l => <span className="tabular-nums text-muted">{fmtFCFA(l.detailCouts.taxeMunicipale)}</span> },
    { key: 'el', header: 'Électricité', align: 'right', cell: l => <span className="tabular-nums text-muted">{fmtFCFA(l.detailCouts.electricite)}</span> },
    { key: 'tf', header: 'Foncier', align: 'right', cell: l => <span className="tabular-nums text-muted">{fmtFCFA(l.detailCouts.taxeFonciere)}</span> },
    { key: 'm', header: 'Marge', align: 'right', cell: l => <b className={`tabular-nums ${l.marge < 0 ? 'text-bad' : 'text-ok'}`}>{fmtFCFA(l.marge)}</b> },
    { key: 'tx', header: 'Taux', align: 'right', cell: l => <span className="tabular-nums">{fmtPct(l.taux)}</span> },
  ]
  return (
    <>
      <PageHeader icon={<Coins className="size-5" />} title="Rentabilité par panneau" subtitle="Loyer encaissé (contrats signés, au prorata des jours) moins loyer propriétaire, taxes, électricité et foncier. Réservé à la direction."
        actions={<Button variant="secondary" icon={<Download className="size-4" />} loading={exp.isPending} onClick={() => exp.mutate()}>Exporter Excel</Button>} />
      <div className="mb-4 grid gap-3 sm:grid-cols-4">
        <Kpi label="Revenu" value={t ? fmtFCFA(t.revenu) : '—'} /><Kpi label="Coûts" value={t ? fmtFCFA(t.couts) : '—'} /><Kpi label="Marge" value={t ? fmtFCFA(t.marge) : '—'} /><Kpi label="Taux de marge" value={t ? fmtPct(t.taux) : '—'} />
      </div>
      <Card>
        <FilterBar><Input label="Mois" type="month" value={mois} onChange={e => e.target.value && setMois(e.target.value)} />
          <Select label="Réseau" value={cat} onChange={e => setCat(e.target.value)}><option value="">Tous</option>{reseaux.map(r => <option key={r.code} value={r.code}>{r.libelle}</option>)}</Select></FilterBar>
        {q.isError ? <div className="p-5"><ErrorState error={q.error} /></div> : <DataTable columns={columns} rows={q.data?.lignes} rowKey={l => l.panneauId} loading={q.isLoading} empty="Aucun panneau avec une fiche de coûts. Renseignez les fiches dans « Panneaux »." />}
      </Card>
    </>
  )
}
