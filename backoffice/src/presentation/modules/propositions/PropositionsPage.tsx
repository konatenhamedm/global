import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Check, Phone, Plus, TrendingUp, X } from 'lucide-react'
import { useState } from 'react'
import { api, type Page } from '@/lib/api'
import { fmtDate, fmtFCFA, fmtPct, STATUT_PROPOSITION, todayIso } from '@/lib/format'
import type { Previsions, Proposition, StatutProposition } from '@/lib/types'
import { StatusBadge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { DataTable, Pagination, type Column } from '../../components/ui/DataTable'
import { Input, Select, Textarea } from '../../components/ui/Field'
import { ErrorState, FilterBar, PageHeader } from '../../components/ui/misc'
import { Modal } from '../../components/ui/Modal'
import { useToast } from '../../components/ui/Toast'
import { ClientSelect } from '../../components/Selects'
import { Kpi } from '../../components/Kpi'
import { Historique, RelanceModal } from '../../components/RelanceModal'

export function PropositionsPage() {
  const toast = useToast(), qc = useQueryClient()
  const [q, setQ] = useState(''), [statut, setStatut] = useState(''), [page, setPage] = useState(1), [pageSize, setPageSize] = useState(20)
  const [creer, setCreer] = useState(false), [rel, setRel] = useState<Proposition | null>(null), [histo, setHisto] = useState<Proposition | null>(null)
  const list = useQuery({ queryKey: ['propositions', q, statut, page, pageSize], queryFn: () => api.get<Page<Proposition>>('/gestion/propositions', { q, statut, page, pageSize }), placeholderData: keepPreviousData })
  const prev = useQuery({ queryKey: ['previsions'], queryFn: () => api.get<Previsions>('/gestion/propositions/previsions') })
  const decider = useMutation({
    mutationFn: ({ id, action }: { id: number; action: 'accepter' | 'refuser' }) => api.post(`/gestion/propositions/${id}/${action}`),
    onSuccess: () => { toast.success('Proposition mise à jour.'); qc.invalidateQueries() }, onError: toast.error,
  })
  const p = prev.data

  const columns: Column<Proposition>[] = [
    { key: 'ref', header: 'Réf.', cell: x => <span className="font-mono text-xs font-bold text-brand">{x.reference}</span> },
    { key: 'cl', header: 'Client', cell: x => <div><div className="font-semibold">{x.clientNom}</div><div className="text-[11px] text-muted">{x.objet}</div></div> },
    { key: 'env', header: 'Envoyée le', cell: x => <span className="text-xs">{fmtDate(x.envoyeLe)}</span> },
    { key: 'mt', header: 'Montant estimé HT', align: 'right', cell: x => <span className="tabular-nums">{fmtFCFA(x.montantEstimeHt)}</span> },
    { key: 'pr', header: 'Proba.', align: 'right', cell: x => <span className="tabular-nums">{x.probabilite} %</span> },
    { key: 'vp', header: 'Vente estimée', align: 'right', cell: x => <b className="tabular-nums">{fmtFCFA(x.ventePotentielle)}</b> },
    { key: 'st', header: 'Statut', cell: x => <StatusBadge status={x.statut} map={STATUT_PROPOSITION} /> },
    { key: 'act', header: 'Actions', align: 'right', cell: x => (
      <div className="flex justify-end gap-1.5">
        {x.statut === 'EN_ATTENTE' && <>
          <Button size="sm" variant="secondary" icon={<Phone className="size-3.5" />} onClick={() => setRel(x)}>Relancer</Button>
          <Button size="sm" variant="success" icon={<Check className="size-3.5" />} onClick={() => decider.mutate({ id: x.id, action: 'accepter' })}>Acceptée</Button>
          <Button size="sm" variant="danger" icon={<X className="size-3.5" />} onClick={() => decider.mutate({ id: x.id, action: 'refuser' })}>Refusée</Button></>}
        <Button size="sm" variant="ghost" onClick={() => setHisto(x)}>Historique</Button>
      </div>) },
  ]

  return (
    <>
      <PageHeader icon={<TrendingUp className="size-5" />} title="Propositions & prévisions de ventes" count={list.data?.count}
        subtitle="Suivi des offres envoyées, relances et ventes estimées." actions={<Button icon={<Plus className="size-4" />} onClick={() => setCreer(true)}>Nouvelle proposition</Button>} />
      <div className="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <Kpi label="En attente" value={p ? p.enAttente.nombre : '—'} hint={p ? fmtFCFA(p.enAttente.montant) : undefined} />
        <Kpi label="Vente potentielle (pondérée)" value={p ? fmtFCFA(p.ventePotentielle) : '—'} />
        <Kpi label="Acceptées" value={p ? p.acceptees.nombre : '—'} hint={p ? fmtFCFA(p.acceptees.montant) : undefined} />
        <Kpi label="Taux de transformation" value={p ? fmtPct(p.tauxTransformation) : '—'} hint={p ? `${p.refusees.nombre} refusée(s)` : undefined} />
      </div>
      <Card>
        <FilterBar>
          <Input label="Recherche" placeholder="Réf., client, objet…" value={q} onChange={e => { setQ(e.target.value); setPage(1) }} wrapperClassName="min-w-[220px]" />
          <Select label="Statut" value={statut} onChange={e => { setStatut(e.target.value); setPage(1) }}><option value="">Tous</option>
            {(Object.keys(STATUT_PROPOSITION) as StatutProposition[]).map(k => <option key={k} value={k}>{STATUT_PROPOSITION[k].label}</option>)}</Select>
        </FilterBar>
        {list.isError ? <div className="p-5"><ErrorState error={list.error} /></div> : <DataTable columns={columns} rows={list.data?.results} rowKey={x => x.id} loading={list.isLoading} empty="Aucune proposition." />}
        <Pagination page={page} count={list.data?.count ?? 0} pageSize={pageSize} onPage={setPage} onPageSize={n => { setPageSize(n); setPage(1) }} />
      </Card>
      {creer && <PropositionForm onClose={() => setCreer(false)} />}
      {rel && <RelanceModal cible="PROPOSITION" id={rel.id} titre={`${rel.clientNom} — ${rel.reference}`} onClose={() => setRel(null)} />}
      {histo && <Modal open onClose={() => setHisto(null)} size="md" title={`Relances — ${histo.reference}`} description={histo.clientNom}><Historique cible="PROPOSITION" id={histo.id} /></Modal>}
    </>
  )
}

function PropositionForm({ onClose }: { onClose: () => void }) {
  const toast = useToast(), qc = useQueryClient()
  const [clientId, setClientId] = useState<number | null>(null)
  const [objet, setObjet] = useState(''), [montant, setMontant] = useState(''), [proba, setProba] = useState('50'), [date, setDate] = useState(todayIso()), [com, setCom] = useState('')
  const m = useMutation({
    mutationFn: () => api.post('/gestion/propositions', { clientId, objet, montantEstimeHt: Number(montant), probabilite: Number(proba), envoyeLe: date, commentaire: com }),
    onSuccess: () => { toast.success('Proposition enregistrée.'); qc.invalidateQueries(); onClose() }, onError: toast.error,
  })
  return (
    <Modal open onClose={onClose} size="xl" title="Nouvelle proposition commerciale" footer={<><Button variant="secondary" onClick={onClose}>Annuler</Button><Button loading={m.isPending} disabled={!clientId || !objet || !Number(montant)} onClick={() => m.mutate()}>Enregistrer</Button></>}>
      <div className="space-y-4">
        <ClientSelect value={clientId} onChange={setClientId} />
        <Input label="Objet" value={objet} onChange={e => setObjet(e.target.value)} placeholder="Ex. Campagne 12 faces Abidjan — janvier" />
        <div className="grid grid-cols-3 gap-3">
          <Input label="Montant estimé HT" type="number" min={0} value={montant} onChange={e => setMontant(e.target.value)} />
          <Input label="Probabilité (%)" type="number" min={0} max={100} value={proba} onChange={e => setProba(e.target.value)} />
          <Input label="Envoyée le" type="date" value={date} onChange={e => setDate(e.target.value)} />
        </div>
        <Textarea label="Commentaire" value={com} onChange={e => setCom(e.target.value)} />
      </div>
    </Modal>
  )
}
