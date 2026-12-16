import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { FileDown, FilePlus2, Phone, Presentation, Send } from 'lucide-react'
import { useRef, useState } from 'react'
import { api, type Page } from '@/lib/api'
import { fmtDate, ETAT_RAPPORT } from '@/lib/format'
import type { EtatRapport, Impression, Rapport } from '@/lib/types'
import { useAuth } from '@/lib/auth'
import { StatusBadge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { BoutonsPhoto } from '../../components/ui/ChoixPhoto'
import { Card } from '../../components/ui/Card'
import { DataTable, Pagination, type Column } from '../../components/ui/DataTable'
import { Input, Select, Textarea } from '../../components/ui/Field'
import { ErrorState, FilterBar, PageHeader } from '../../components/ui/misc'
import { Modal } from '../../components/ui/Modal'
import { useToast } from '../../components/ui/Toast'
import { Historique, RelanceModal } from '../../components/RelanceModal'

export function RapportsPage() {
  const qc = useQueryClient()
  const { hasRole } = useAuth()
  const [q, setQ] = useState(''), [etat, setEtat] = useState(''), [page, setPage] = useState(1), [pageSize, setPageSize] = useState(20)
  const [creer, setCreer] = useState(false), [openId, setOpenId] = useState<number | null>(null)
  const list = useQuery({ queryKey: ['rapports', q, etat, page, pageSize], queryFn: () => api.get<Page<Rapport>>('/gestion/rapports-pose', { q, etat, page, pageSize }), placeholderData: keepPreviousData })
  const columns: Column<Rapport>[] = [
    { key: 'n', header: 'Rapport', cell: r => <span className="font-mono text-xs font-bold text-brand">{r.numero}</span> },
    { key: 'c', header: 'Client', cell: r => <span className="font-semibold">{r.clientNom}</span> },
    { key: 'p', header: 'Panneaux', cell: r => r.nbPanneaux },
    { key: 'e', header: 'Envoyé', cell: r => <span className="text-xs">{r.envoyeLe ? `${fmtDate(r.envoyeLe)} → ${r.envoyeA}` : '—'}</span> },
    { key: 'v', header: 'Validé le', cell: r => <span className="text-xs">{fmtDate(r.valideLe)}</span> },
    { key: 's', header: 'État', cell: r => <StatusBadge status={r.etat} map={ETAT_RAPPORT} /> },
    { key: 'act', header: 'Actions', align: 'right', cell: r => <Button size="sm" variant="secondary" onClick={() => setOpenId(r.id)}>Ouvrir</Button> },
  ]
  return (
    <>
      <PageHeader icon={<Presentation className="size-5" />} title="Rapports de pose" count={list.data?.count}
        subtitle="PowerPoint client : 3 photos par panneau (près, mi-chemin, loin), envoi et validation."
        actions={hasRole('ROLE_OPERATION') && <Button icon={<FilePlus2 className="size-4" />} onClick={() => setCreer(true)}>Nouveau rapport</Button>} />
      <Card>
        <FilterBar>
          <Input label="Recherche" placeholder="N°, client…" value={q} onChange={e => { setQ(e.target.value); setPage(1) }} wrapperClassName="min-w-[220px]" />
          <Select label="État" value={etat} onChange={e => { setEtat(e.target.value); setPage(1) }}><option value="">Tous</option>
            {(Object.keys(ETAT_RAPPORT) as EtatRapport[]).map(k => <option key={k} value={k}>{ETAT_RAPPORT[k].label}</option>)}</Select>
        </FilterBar>
        {list.isError ? <div className="p-5"><ErrorState error={list.error} /></div> : <DataTable columns={columns} rows={list.data?.results} rowKey={r => r.id} loading={list.isLoading} onRowClick={r => setOpenId(r.id)} empty="Aucun rapport de pose." />}
        <Pagination page={page} count={list.data?.count ?? 0} pageSize={pageSize} onPage={setPage} onPageSize={n => { setPageSize(n); setPage(1) }} />
      </Card>
      {creer && <NouveauRapport onClose={() => setCreer(false)} onCreated={id => { setCreer(false); qc.invalidateQueries({ queryKey: ['rapports'] }); setOpenId(id) }} />}
      {openId != null && <RapportDetail id={openId} onClose={() => setOpenId(null)} />}
    </>
  )
}

/** Sélection des poses (même client, 3 photos complètes, pas déjà dans un rapport). */
function NouveauRapport({ onClose, onCreated }: { onClose: () => void; onCreated: (id: number) => void }) {
  const toast = useToast()
  const poses = useQuery({ queryKey: ['poses-eligibles'], queryFn: () => api.get<Page<Impression>>('/gestion/impressions', { pageSize: 100 }) })
  const eligibles = (poses.data?.results ?? []).filter(p => p.photosCompletes && !p.rapportId)
  const [sel, setSel] = useState<number[]>([])
  const clientSel = eligibles.find(p => p.id === sel[0])?.clientId
  const m = useMutation({ mutationFn: () => api.post<Rapport>('/gestion/rapports-pose', { commandeIds: sel }), onSuccess: r => { toast.success(`Rapport ${r.numero} créé.`); onCreated(r.id) }, onError: toast.error })
  return (
    <Modal open onClose={onClose} size="2xl" title="Nouveau rapport de pose" description="Choisissez les poses d'un même client dont les 3 photos sont complètes."
      footer={<><Button variant="secondary" onClick={onClose}>Annuler</Button><Button loading={m.isPending} disabled={!sel.length} onClick={() => m.mutate()}>Créer ({sel.length})</Button></>}>
      {poses.isLoading ? <div className="skeleton h-32" /> : !eligibles.length ? <p className="py-6 text-center text-sm text-muted">Aucune pose éligible : ajoutez d'abord les 3 photos sur les commandes posées.</p> : (
        <ul className="divide-y divide-line rounded-xl border border-line">
          {eligibles.map(p => { const off = clientSel != null && p.clientId !== clientSel; return (
            <li key={p.id}><label className={`flex cursor-pointer items-center gap-3 px-3 py-2.5 text-sm ${off ? 'opacity-40' : ''}`}>
              <input type="checkbox" disabled={off} checked={sel.includes(p.id)} onChange={e => setSel(s => e.target.checked ? [...s, p.id] : s.filter(x => x !== p.id))} className="size-4 accent-[var(--color-brand,#1b3b6f)]" />
              <span className="font-mono text-xs font-bold">{p.numero}</span><span className="font-semibold">{p.clientNom}</span><span className="ml-auto font-mono text-xs text-muted">{p.panneauReference}</span></label></li>) })}
        </ul>)}
    </Modal>
  )
}

function RapportDetail({ id, onClose }: { id: number; onClose: () => void }) {
  const toast = useToast(), qc = useQueryClient()
  const { hasRole } = useAuth()
  const q = useQuery({ queryKey: ['rapport', id], queryFn: () => api.get<Rapport>(`/gestion/rapports-pose/${id}`) })
  const r = q.data
  const [dest, setDest] = useState(''), [note, setNote] = useState(''), [relance, setRelance] = useState(false)
  const [preuveFichier, setPreuveFichier] = useState<File | null>(null)
  const refresh = () => { qc.invalidateQueries({ queryKey: ['rapport', id] }); qc.invalidateQueries({ queryKey: ['rapports'] }); qc.invalidateQueries({ queryKey: ['alertes'] }); qc.invalidateQueries({ queryKey: ['dashboard'] }) }
  const envoyer = useMutation({ mutationFn: () => api.post(`/gestion/rapports-pose/${id}/envoyer`, { destinataire: dest }), onSuccess: () => { toast.success('Envoi enregistré.'); refresh() }, onError: toast.error })
  const valider = useMutation({
    mutationFn: () => { const fd = new FormData(); fd.append('note', note); if (preuveFichier) fd.append('preuve', preuveFichier); return api.post(`/gestion/rapports-pose/${id}/validation`, fd) },
    onSuccess: () => { toast.success('Validation client enregistrée.'); refresh() }, onError: toast.error,
  })
  const ppt = useMutation({ mutationFn: () => api.download(`/gestion/rapports-pose/${id}/ppt`, undefined, `Rapport-${r?.numero}.pptx`), onError: toast.error })
  const preuve = useMutation({ mutationFn: () => api.download(`/gestion/rapports-pose/${id}/preuve`, undefined, 'preuve-validation'), onError: toast.error })

  return (
    <Modal open onClose={onClose} size="3xl" title={r ? `Rapport ${r.numero}` : 'Rapport'} description={r?.clientNom}
      footer={r && <>{r.etat === 'ATTENTE_VALIDATION' && <Button variant="secondary" icon={<Phone className="size-4" />} onClick={() => setRelance(true)}>Relancer</Button>}
        <Button icon={<FileDown className="size-4" />} loading={ppt.isPending} onClick={() => ppt.mutate()}>Télécharger le PowerPoint</Button></>}>
      {!r ? <div className="skeleton h-40" /> : (
        <div className="space-y-5">
          <StatusBadge status={r.etat} map={ETAT_RAPPORT} />
          <ul className="divide-y divide-line rounded-xl border border-line text-sm">{r.poses?.map(p => <li key={p.id} className="flex justify-between px-3 py-2"><span className="font-mono text-xs font-bold">{p.panneauReference}</span><span className="text-muted">{fmtDate(p.datePoseReelle)}</span></li>)}</ul>
          {r.etat === 'A_ENVOYER' && hasRole('ROLE_OPERATION') && <div className="flex items-end gap-2"><Input label="Envoyé à (e-mail / contact)" value={dest} onChange={e => setDest(e.target.value)} wrapperClassName="flex-1" />
            <Button icon={<Send className="size-4" />} disabled={!dest} loading={envoyer.isPending} onClick={() => envoyer.mutate()}>Marquer envoyé</Button></div>}
          {r.etat === 'ATTENTE_VALIDATION' && hasRole('ROLE_OPERATION') && <div className="space-y-3 rounded-xl border border-line p-4">
            <h3 className="text-sm font-bold">Enregistrer la validation du client</h3>
            <Textarea label="Note / réponse du client" value={note} onChange={e => setNote(e.target.value)} />
            <div className="space-y-1.5"><p className="text-[13px] font-medium">Preuve de validation <span className="font-normal text-muted">(photo du bon signé, capture, PDF)</span></p>
              <BoutonsPhoto onFile={setPreuveFichier} accepter="image/*,application/pdf" labelPrendre="Photographier la preuve" labelImporter="Importer un fichier" />
              {preuveFichier && <p className="flex items-center gap-2 text-xs text-ok">✓ {preuveFichier.name} ({Math.round(preuveFichier.size / 1024)} Ko) <button type="button" className="text-muted underline" onClick={() => setPreuveFichier(null)}>retirer</button></p>}</div>
            <Button variant="success" loading={valider.isPending} onClick={() => valider.mutate()}>Valider</Button></div>}
          {r.etat === 'VALIDE' && <div className="rounded-xl bg-ok-soft p-3 text-sm text-ok">Validé le {fmtDate(r.valideLe)}{r.validationNote ? ` — « ${r.validationNote} »` : ''}
            {r.validationPreuve && <Button size="sm" variant="secondary" className="ml-3" onClick={() => preuve.mutate()}>Voir la preuve</Button>}</div>}
          <div><h3 className="mb-2 text-sm font-bold">Relances</h3><Historique cible="RAPPORT_POSE" id={id} /></div>
        </div>)}
      {relance && r && <RelanceModal cible="RAPPORT_POSE" id={id} titre={`${r.clientNom} — ${r.numero}`} onClose={() => setRelance(false)} />}
    </Modal>
  )
}
