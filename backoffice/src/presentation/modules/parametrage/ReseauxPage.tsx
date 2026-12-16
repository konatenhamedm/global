import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Network, Pencil, Plus, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { api } from '@/lib/api'
import { useReseaux } from '@/lib/queries'
import type { Pays, Reseau } from '@/lib/types'
import { Badge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { DataTable, type Column } from '../../components/ui/DataTable'
import { Input, Select, Textarea, Toggle } from '../../components/ui/Field'
import { ErrorState, PageHeader } from '../../components/ui/misc'
import { ConfirmDialog, Modal } from '../../components/ui/Modal'
import { useToast } from '../../components/ui/Toast'

export const usePays = () => useQuery({ queryKey: ['pays'], queryFn: () => api.get<Pays[]>('/gestion/parametrage/pays'), staleTime: 60_000 })

/** Les réseaux (ensembles de panneaux : grands formats, 4x3, aéroports…) sont définis ici par l'administrateur. */
export function ReseauxPage() {
  const toast = useToast(), qc = useQueryClient()
  const list = useReseaux(), pays = usePays().data ?? []
  const [edit, setEdit] = useState<Reseau | 'nouveau' | null>(null), [suppr, setSuppr] = useState<Reseau | null>(null)
  const del = useMutation({
    mutationFn: (r: Reseau) => api.del(`/gestion/parametrage/reseaux/${r.id}`),
    onSuccess: () => { toast.success('Réseau supprimé.'); qc.invalidateQueries({ queryKey: ['reseaux'] }); setSuppr(null) }, onError: e => { toast.error(e); setSuppr(null) },
  })
  const columns: Column<Reseau>[] = [
    { key: 'o', header: '#', cell: r => <span className="tabular-nums text-muted">{r.ordre}</span> },
    { key: 'c', header: 'Code', cell: r => <span className="font-mono text-xs font-bold text-brand">{r.code}</span> },
    { key: 'l', header: 'Réseau', cell: r => <div><div className="font-semibold">{r.libelle}</div><div className="text-[11px] text-muted">{r.description}</div></div> },
    { key: 'p', header: 'Pays', cell: r => pays.find(p => p.id === r.paysId)?.nom ?? '—' },
    { key: 'n', header: 'Panneaux', align: 'right', cell: r => <span className="tabular-nums font-semibold">{r.nombrePanneaux}</span> },
    { key: 'a', header: 'Statut', cell: r => <Badge tone={r.actif ? 'ok' : 'neutral'}>{r.actif ? 'Actif' : 'Inactif'}</Badge> },
    { key: 'act', header: 'Actions', align: 'right', cell: r => <div className="flex justify-end gap-2"><Button size="sm" variant="secondary" icon={<Pencil className="size-3.5" />} onClick={() => setEdit(r)}>Modifier</Button>
      <Button size="sm" variant="secondary" icon={<Trash2 className="size-3.5" />} onClick={() => setSuppr(r)}>Supprimer</Button></div> },
  ]
  return (
    <>
      <PageHeader icon={<Network className="size-5" />} title="Réseaux" count={list.data?.length} subtitle="Définissez les réseaux de panneaux à travers le pays. Chaque panneau est rattaché à un réseau ; ils servent de filtres, d'exports PowerPoint et de rentabilité."
        actions={<Button icon={<Plus className="size-4" />} onClick={() => setEdit('nouveau')}>Nouveau réseau</Button>} />
      <Card>
        {list.isError ? <div className="p-5"><ErrorState error={list.error} /></div> : <DataTable columns={columns} rows={list.data} rowKey={r => r.id} loading={list.isLoading} empty="Aucun réseau. Créez le premier." />}
      </Card>
      {edit && <ReseauForm r={edit === 'nouveau' ? null : edit} pays={pays} onClose={() => setEdit(null)} />}
      <ConfirmDialog open={!!suppr} onClose={() => setSuppr(null)} danger title="Supprimer ce réseau ?" loading={del.isPending} confirmLabel="Supprimer"
        message={suppr && (suppr.nombrePanneaux ? `Impossible : ${suppr.nombrePanneaux} panneau(x) y sont rattachés. Désactivez-le plutôt.` : `« ${suppr.libelle} » sera supprimé.`)} onConfirm={() => suppr && del.mutate(suppr)} />
    </>
  )
}

function ReseauForm({ r, pays, onClose }: { r: Reseau | null; pays: Pays[]; onClose: () => void }) {
  const toast = useToast(), qc = useQueryClient()
  const [v, setV] = useState({ code: r?.code ?? '', libelle: r?.libelle ?? '', description: r?.description ?? '', paysId: r?.paysId ? String(r.paysId) : '', ordre: String(r?.ordre ?? 0), actif: r?.actif ?? true })
  const m = useMutation({
    mutationFn: () => { const b = { ...v, paysId: v.paysId ? Number(v.paysId) : null, ordre: Number(v.ordre) }; return r ? api.put(`/gestion/parametrage/reseaux/${r.id}`, b) : api.post('/gestion/parametrage/reseaux', b) },
    onSuccess: () => { toast.success('Réseau enregistré.'); qc.invalidateQueries({ queryKey: ['reseaux'] }); onClose() }, onError: toast.error,
  })
  return (
    <Modal open onClose={onClose} size="lg" title={r ? `Modifier — ${r.libelle}` : 'Nouveau réseau'}
      footer={<><Button variant="secondary" onClick={onClose}>Annuler</Button><Button loading={m.isPending} onClick={() => m.mutate()}>Enregistrer</Button></>}>
      <div className="grid gap-4 sm:grid-cols-2">
        <Input label="Libellé *" value={v.libelle} onChange={e => setV(s => ({ ...s, libelle: e.target.value }))} placeholder="Grands formats (Abidjan)" />
        <Input label="Code *" value={v.code} onChange={e => setV(s => ({ ...s, code: e.target.value }))} placeholder="GRAND_FORMAT" hint="Identifiant court, utilisé dans les imports Excel." />
        <Select label="Pays" value={v.paysId} onChange={e => setV(s => ({ ...s, paysId: e.target.value }))}><option value="">— Aucun —</option>{pays.map(p => <option key={p.id} value={p.id}>{p.nom}</option>)}</Select>
        <Input label="Ordre d'affichage" type="number" min={0} value={v.ordre} onChange={e => setV(s => ({ ...s, ordre: e.target.value }))} />
        <div className="sm:col-span-2"><Textarea label="Description" value={v.description} onChange={e => setV(s => ({ ...s, description: e.target.value }))} /></div>
        <div className="sm:col-span-2"><Toggle checked={v.actif} onChange={a => setV(s => ({ ...s, actif: a }))} label="Réseau actif" hint="Un réseau inactif n'apparaît plus dans les exports PowerPoint." /></div>
      </div>
    </Modal>
  )
}
