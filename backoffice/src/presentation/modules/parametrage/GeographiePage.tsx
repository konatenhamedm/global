import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Globe2, MapPin, Pencil, Plus, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { api } from '@/lib/api'
import type { Pays, Ville } from '@/lib/types'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { Input } from '../../components/ui/Field'
import { EmptyHint, ErrorState, PageHeader } from '../../components/ui/misc'
import { ConfirmDialog, Modal } from '../../components/ui/Modal'
import { useToast } from '../../components/ui/Toast'
import { usePays } from './ReseauxPage'

/** Pays (liste de gauche) et villes du pays sélectionné (droite). */
export function GeographiePage() {
  const toast = useToast(), qc = useQueryClient()
  const pays = usePays()
  const [sel, setSel] = useState<number | null>(null)
  const courant = pays.data?.find(p => p.id === sel) ?? pays.data?.[0] ?? null
  const villes = useQuery({ queryKey: ['villes', courant?.id], enabled: !!courant, queryFn: () => api.get<Ville[]>('/gestion/parametrage/villes', { paysId: courant!.id }) })
  type Cible = { type: 'pays'; item: Pays | null } | { type: 'ville'; item: Ville | null }
  const [form, setForm] = useState<Cible | null>(null), [suppr, setSuppr] = useState<Cible | null>(null)
  const refresh = () => { qc.invalidateQueries({ queryKey: ['pays'] }); qc.invalidateQueries({ queryKey: ['villes'] }) }
  const del = useMutation({
    mutationFn: (c: Cible) => api.del(`/gestion/parametrage/${c.type === 'pays' ? 'pays' : 'villes'}/${c.item!.id}`),
    onSuccess: () => { toast.success('Supprimé.'); refresh(); setSuppr(null) }, onError: e => { toast.error(e); setSuppr(null) },
  })
  return (
    <>
      <PageHeader icon={<Globe2 className="size-5" />} title="Pays & villes" subtitle="Géographie utilisée pour rattacher vos réseaux et vos panneaux." />
      {pays.isError && <ErrorState error={pays.error} />}
      <div className="grid gap-4 lg:grid-cols-[320px_1fr]">
        <Card>
          <div className="flex items-center justify-between border-b border-line p-4"><h2 className="text-sm font-bold">Pays</h2><Button size="sm" icon={<Plus className="size-3.5" />} onClick={() => setForm({ type: 'pays', item: null })}>Ajouter</Button></div>
          <ul>{pays.data?.map(p => (
            <li key={p.id} className={`flex items-center justify-between gap-2 border-b border-line px-4 py-3 ${courant?.id === p.id ? 'bg-brand/5' : ''}`}>
              <button type="button" className="min-w-0 flex-1 text-left" onClick={() => setSel(p.id)}>
                <div className="font-semibold">{p.nom} <span className="font-mono text-[11px] text-muted">{p.code}</span></div>
                <div className="text-[11px] text-muted">{p.nombreVilles ?? 0} ville(s) · {p.nombreReseaux ?? 0} réseau(x)</div></button>
              <Button size="sm" variant="secondary" aria-label="Modifier" icon={<Pencil className="size-3.5" />} onClick={() => setForm({ type: 'pays', item: p })} />
              <Button size="sm" variant="secondary" aria-label="Supprimer" icon={<Trash2 className="size-3.5" />} onClick={() => setSuppr({ type: 'pays', item: p })} />
            </li>))}</ul>
          {pays.data?.length === 0 && <EmptyHint>Aucun pays.</EmptyHint>}
        </Card>
        <Card>
          <div className="flex items-center justify-between border-b border-line p-4"><h2 className="flex items-center gap-2 text-sm font-bold"><MapPin className="size-4 text-brand" />Villes{courant && ` — ${courant.nom}`}</h2>
            {courant && <Button size="sm" icon={<Plus className="size-3.5" />} onClick={() => setForm({ type: 'ville', item: null })}>Ajouter une ville</Button>}</div>
          <ul className="grid gap-2 p-4 sm:grid-cols-2 xl:grid-cols-3">{villes.data?.map(v => (
            <li key={v.id} className="flex items-center justify-between gap-2 rounded-xl border border-line px-3 py-2">
              <span className="font-medium">{v.nom}</span>
              <span className="flex gap-1"><Button size="sm" variant="secondary" aria-label="Modifier" icon={<Pencil className="size-3.5" />} onClick={() => setForm({ type: 'ville', item: v })} />
                <Button size="sm" variant="secondary" aria-label="Supprimer" icon={<Trash2 className="size-3.5" />} onClick={() => setSuppr({ type: 'ville', item: v })} /></span>
            </li>))}</ul>
          {courant && villes.data?.length === 0 && <EmptyHint>Aucune ville pour ce pays.</EmptyHint>}
        </Card>
      </div>
      {form && <GeoForm cible={form} paysId={courant?.id} onClose={() => setForm(null)} onDone={refresh} />}
      <ConfirmDialog open={!!suppr} onClose={() => setSuppr(null)} danger title="Supprimer ?" confirmLabel="Supprimer" loading={del.isPending}
        message={suppr && `« ${suppr.type === 'pays' ? (suppr.item as Pays).nom : (suppr.item as Ville).nom} » sera supprimé (impossible s'il est encore utilisé).`} onConfirm={() => suppr && del.mutate(suppr)} />
    </>
  )
}

function GeoForm({ cible, paysId, onClose, onDone }: { cible: { type: 'pays' | 'ville'; item: Pays | Ville | null }; paysId?: number; onClose: () => void; onDone: () => void }) {
  const toast = useToast()
  const estPays = cible.type === 'pays', item = cible.item as (Pays & Ville) | null
  const [code, setCode] = useState(item?.code ?? ''), [nom, setNom] = useState(item?.nom ?? '')
  const m = useMutation({
    mutationFn: () => {
      const base = `/gestion/parametrage/${estPays ? 'pays' : 'villes'}`
      const body = estPays ? { code, nom } : { paysId: item?.paysId ?? paysId, nom }
      return item ? api.put(`${base}/${item.id}`, body) : api.post(base, body)
    },
    onSuccess: () => { toast.success('Enregistré.'); onDone(); onClose() }, onError: toast.error,
  })
  return (
    <Modal open onClose={onClose} size="sm" title={`${item ? 'Modifier' : 'Ajouter'} ${estPays ? 'un pays' : 'une ville'}`}
      footer={<><Button variant="secondary" onClick={onClose}>Annuler</Button><Button loading={m.isPending} onClick={() => m.mutate()}>Enregistrer</Button></>}>
      <div className="space-y-4">
        {estPays && <Input label="Code ISO (2 lettres) *" maxLength={2} value={code} onChange={e => setCode(e.target.value)} placeholder="CI" />}
        <Input label="Nom *" value={nom} onChange={e => setNom(e.target.value)} placeholder={estPays ? "Côte d'Ivoire" : 'Abidjan'} />
      </div>
    </Modal>
  )
}
