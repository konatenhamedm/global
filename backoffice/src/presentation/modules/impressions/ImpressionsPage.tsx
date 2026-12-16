import { keepPreviousData, useQuery, useQueryClient } from '@tanstack/react-query'
import { Plus, Printer } from 'lucide-react'
import { useState } from 'react'
import { api, type Page } from '@/lib/api'
import { fmtDate, fmtFCFA, fmtPct, STATUT_PAIEMENT, STATUT_POSE } from '@/lib/format'
import type { Impression, StatutPaiement, StatutPose } from '@/lib/types'
import { useSearchTrigger } from '@/lib/useSearchTrigger'
import { useAuth } from '@/lib/auth'
import { StatusBadge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { DataTable, Pagination, type Column } from '../../components/ui/DataTable'
import { Input, Select } from '../../components/ui/Field'
import { ErrorState, FilterBar, PageHeader } from '../../components/ui/misc'
import { ImpressionDetail } from './ImpressionDetail'
import { ImpressionForm } from './ImpressionForm'

export function ImpressionsPage() {
  const qc = useQueryClient()
  const { hasRole } = useAuth()
  const [q, setQ] = useState(''), [pose, setPose] = useState(''), [pay, setPay] = useState(''), [page, setPage] = useState(1), [pageSize, setPageSize] = useState(20)
  const [creer, setCreer] = useState(false), [openId, setOpenId] = useState<number | null>(null)
  useSearchTrigger('new', () => setCreer(true))
  const list = useQuery({ queryKey: ['impressions', q, pose, pay, page, pageSize], queryFn: () => api.get<Page<Impression>>('/gestion/impressions', { q, statutPose: pose, statutPaiement: pay, page, pageSize }), placeholderData: keepPreviousData })
  const columns: Column<Impression>[] = [
    { key: 'n', header: 'Commande', cell: c => <span className="font-mono text-xs font-bold text-brand">{c.numero}</span> },
    { key: 'cl', header: 'Client', cell: c => <span className="font-semibold">{c.clientNom}</span> },
    { key: 'p', header: 'Panneau', cell: c => <div><span className="font-mono text-xs">{c.panneauReference}</span><div className="text-[11px] text-muted">{c.format}</div></div> },
    { key: 'dates', header: 'Pose → retrait', cell: c => <span className="whitespace-nowrap text-xs">{fmtDate(c.datePoseReelle ?? c.datePosePrevue)} → {fmtDate(c.dateRetraitReel ?? c.dateRetraitPrevue)}</span> },
    { key: 'imp', header: 'Impression HT', align: 'right', cell: c => <span className="tabular-nums">{fmtFCFA(c.montantImpressionHt)}</span> },
    ...(hasRole('ROLE_DIRECTION') ? [{ key: 'mg', header: 'Marge', align: 'right' as const, cell: (c: Impression) => <span className="tabular-nums">{fmtPct(c.rentabilite.taux)}</span> }] : []),
    { key: 'ph', header: 'Photos', cell: c => <span className={c.photosCompletes ? 'font-semibold text-ok' : 'text-muted'}>{c.nbPhotos}/3</span> },
    { key: 'sp', header: 'Pose', cell: c => <StatusBadge status={c.statutPose} map={STATUT_POSE} /> },
    { key: 'pay', header: 'Paiement', cell: c => <StatusBadge status={c.statutPaiement} map={STATUT_PAIEMENT} /> },
    { key: 'act', header: 'Actions', align: 'right', cell: c => <Button size="sm" variant="secondary" onClick={() => setOpenId(c.id)}>Ouvrir</Button> },
  ]
  return (
    <>
      <PageHeader icon={<Printer className="size-5" />} title="Impressions & poses" count={list.data?.count}
        subtitle="Commandes d'impression de bâches, pose et retrait par l'équipe opérations, photos de contrôle."
        actions={hasRole('ROLE_COMMERCIAL') && <Button icon={<Plus className="size-4" />} onClick={() => setCreer(true)}>Nouvelle commande</Button>} />
      <Card>
        <FilterBar>
          <Input label="Recherche" placeholder="N°, client, panneau…" value={q} onChange={e => { setQ(e.target.value); setPage(1) }} wrapperClassName="min-w-[220px]" />
          <Select label="Pose" value={pose} onChange={e => { setPose(e.target.value); setPage(1) }}><option value="">Toutes</option>
            {(Object.keys(STATUT_POSE) as StatutPose[]).map(k => <option key={k} value={k}>{STATUT_POSE[k].label}</option>)}</Select>
          <Select label="Paiement" value={pay} onChange={e => { setPay(e.target.value); setPage(1) }}><option value="">Tous</option>
            {(Object.keys(STATUT_PAIEMENT) as StatutPaiement[]).map(k => <option key={k} value={k}>{STATUT_PAIEMENT[k].label}</option>)}</Select>
        </FilterBar>
        {list.isError ? <div className="p-5"><ErrorState error={list.error} /></div> : <DataTable columns={columns} rows={list.data?.results} rowKey={c => c.id} loading={list.isLoading} onRowClick={c => setOpenId(c.id)} empty="Aucune commande d'impression." />}
        <Pagination page={page} count={list.data?.count ?? 0} pageSize={pageSize} onPage={setPage} onPageSize={n => { setPageSize(n); setPage(1) }} />
      </Card>
      {creer && <ImpressionForm onClose={() => setCreer(false)} onCreated={id => { setCreer(false); qc.invalidateQueries({ queryKey: ['impressions'] }); setOpenId(id) }} />}
      {openId != null && <ImpressionDetail id={openId} onClose={() => setOpenId(null)} />}
    </>
  )
}
