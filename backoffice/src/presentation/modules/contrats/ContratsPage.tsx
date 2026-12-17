import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Download, FileSignature, Plus, Search, Wallet } from 'lucide-react'
import { useState } from 'react'
import { api, type Page } from '@/lib/api'
import { fmtDate, fmtFCFA, STATUT_CONTRAT, STATUT_PAIEMENT } from '@/lib/format'
import type { Contrat, StatutContrat, StatutPaiement } from '@/lib/types'
import { useSearchTrigger } from '@/lib/useSearchTrigger'
import { Badge, StatusBadge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { DataTable, Pagination, type Column } from '../../components/ui/DataTable'
import { Input, Select } from '../../components/ui/Field'
import { ErrorState, FilterBar, PageHeader } from '../../components/ui/misc'
import { useToast } from '../../components/ui/Toast'
import { ContratDetail } from './ContratDetail'
import { ContratForm } from './ContratForm'
import { EncaisserModal } from '../encaissements/EncaisserModal'

export function ContratsPage() {
  const toast = useToast()
  const qc = useQueryClient()
  const [q, setQ] = useState(''), [statut, setStatut] = useState(''), [paiement, setPaiement] = useState('')
  const [page, setPage] = useState(1), [pageSize, setPageSize] = useState(20)
  const [creating, setCreating] = useState(false)
  const [openId, setOpenId] = useState<number | null>(null), [encaisser, setEncaisser] = useState<Contrat | null>(null)
  useSearchTrigger('new', () => setCreating(true))

  const list = useQuery({
    queryKey: ['contrats', q, statut, paiement, page, pageSize],
    queryFn: () => api.get<Page<Contrat>>('/gestion/contrats', { q, statut, statutPaiement: paiement, page, pageSize }),
    placeholderData: keepPreviousData,
  })
  const exporter = useMutation({ mutationFn: () => api.download('/gestion/exports/contrats.xlsx', undefined, 'Contrats.xlsx'), onError: toast.error })

  const columns: Column<Contrat>[] = [
    { key: 'num', header: 'Contrat', cell: c => <div><div className="whitespace-nowrap font-mono text-xs font-bold text-brand">{c.numero}</div><div className="text-[11px] text-muted">{fmtDate(c.createdAt)}</div></div> },
    { key: 'cl', header: 'Client', cell: c => <div><div className="font-semibold">{c.clientNom}</div>{c.marque && <div className="text-[11px] text-muted">{c.marque}</div>}</div> },
    { key: 'per', header: 'Période', cell: c => <span className="whitespace-nowrap text-xs">{fmtDate(c.dateDebut)} → {fmtDate(c.dateFin)}</span> },
    { key: 'faces', header: 'Faces', cell: c => <Badge tone="brand">{c.nbPanneaux}</Badge> },
    { key: 'ht', header: 'Total HT', align: 'right', cell: c => <span className="font-semibold tabular-nums">{fmtFCFA(c.montantTotalHt)}</span> },
    { key: 'solde', header: 'Solde dû (TTC)', align: 'right', cell: c => <span className="tabular-nums">{fmtFCFA(c.soldeDu)}</span> },
    { key: 'pay', header: 'Paiement', cell: c => <StatusBadge status={c.statutPaiement} map={STATUT_PAIEMENT} /> },
    { key: 'st', header: 'Statut', cell: c => <StatusBadge status={c.statut} map={STATUT_CONTRAT} /> },
    { key: 'act', header: 'Actions', align: 'right', cell: c => (
      <div className="flex justify-end gap-1.5">
        {c.soldeDu > 0 && c.statut !== 'ANNULE' && c.statut !== 'BROUILLON' && <Button size="sm" title="Encaisser un paiement" aria-label={`Encaisser un paiement sur ${c.numero}`} icon={<Wallet className="size-4" />} onClick={e => { e.stopPropagation(); setEncaisser(c) }} />}
        <Button size="sm" variant="secondary" onClick={e => { e.stopPropagation(); setOpenId(c.id) }}>Ouvrir</Button>
      </div>) },
  ]

  return (
    <>
      <PageHeader icon={<FileSignature className="size-5" />} title="Contrats de location" count={list.data?.count}
        subtitle="Locations de panneaux : saisie, contrat Word, signature, encaissements et relances."
        actions={<><Button variant="secondary" icon={<Download className="size-4" />} loading={exporter.isPending} onClick={() => exporter.mutate()}>Exporter</Button>
          <Button icon={<Plus className="size-4" />} onClick={() => setCreating(true)}>Nouveau contrat</Button></>} />
      <Card>
        <FilterBar>
          <Input label="Recherche" placeholder="N°, client, marque…" value={q} onChange={e => { setQ(e.target.value); setPage(1) }} wrapperClassName="min-w-[220px]" />
          <Select label="Statut" value={statut} onChange={e => { setStatut(e.target.value); setPage(1) }}>
            <option value="">Tous</option>{(Object.keys(STATUT_CONTRAT) as StatutContrat[]).map(k => <option key={k} value={k}>{STATUT_CONTRAT[k].label}</option>)}
          </Select>
          <Select label="Paiement" value={paiement} onChange={e => { setPaiement(e.target.value); setPage(1) }}>
            <option value="">Tous</option>{(Object.keys(STATUT_PAIEMENT) as StatutPaiement[]).map(k => <option key={k} value={k}>{STATUT_PAIEMENT[k].label}</option>)}
          </Select>
        </FilterBar>
        {list.isError ? <div className="p-5"><ErrorState error={list.error} onRetry={() => list.refetch()} /></div> :
          <DataTable columns={columns} rows={list.data?.results} rowKey={c => c.id} loading={list.isLoading} onRowClick={c => setOpenId(c.id)}
            empty={<span className="inline-flex items-center gap-2"><Search className="size-4" />Aucun contrat. Créez le premier avec « Nouveau contrat ».</span> as unknown as string} />}
        <Pagination page={page} count={list.data?.count ?? 0} pageSize={pageSize} onPage={setPage} onPageSize={n => { setPageSize(n); setPage(1) }} />
      </Card>

      {creating && <ContratForm onClose={() => setCreating(false)} onCreated={id => { setCreating(false); qc.invalidateQueries({ queryKey: ['contrats'] }); setOpenId(id) }} />}
      {encaisser && <EncaisserModal contrat={encaisser} onClose={() => setEncaisser(null)} />}
      {openId != null && <ContratDetail id={openId} onClose={() => setOpenId(null)} />}
    </>
  )
}
