import { useMutation } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '@/lib/api'
import type { Impression } from '@/lib/types'
import { Button } from '../../components/ui/Button'
import { Input, Textarea } from '../../components/ui/Field'
import { Modal } from '../../components/ui/Modal'
import { useToast } from '../../components/ui/Toast'
import { ClientSelect, PanneauSelect } from '../../components/Selects'

export function ImpressionForm({ onClose, onCreated }: { onClose: () => void; onCreated: (id: number) => void }) {
  const toast = useToast()
  const [clientId, setClientId] = useState<number | null>(null), [panneauId, setPanneauId] = useState<number | null>(null)
  const [f, setF] = useState({ montantImpressionHt: '', montantPoseHt: '0', coutProductionHt: '0', format: '', largeurM: '', hauteurM: '', caracteristiquesBache: '', conditionsVente: '' })
  const set = (k: keyof typeof f) => (e: { target: { value: string } }) => setF(s => ({ ...s, [k]: e.target.value }))
  const m = useMutation({
    mutationFn: () => api.post<Impression>('/gestion/impressions', {
      clientId, panneauId, montantImpressionHt: Number(f.montantImpressionHt), montantPoseHt: Number(f.montantPoseHt) || 0, coutProductionHt: Number(f.coutProductionHt) || 0,
      format: f.format, largeurM: f.largeurM ? Number(f.largeurM) : null, hauteurM: f.hauteurM ? Number(f.hauteurM) : null,
      caracteristiquesBache: f.caracteristiquesBache, conditionsVente: f.conditionsVente,
    }),
    onSuccess: c => { toast.success(`Commande ${c.numero} créée.`); onCreated(c.id) }, onError: toast.error,
  })
  return (
    <Modal open onClose={onClose} size="2xl" title="Nouvelle commande d'impression" description="Le montant de pose n'entre que dans le calcul de rentabilité."
      footer={<><Button variant="secondary" onClick={onClose}>Annuler</Button><Button loading={m.isPending} disabled={!clientId || !panneauId || !Number(f.montantImpressionHt)} onClick={() => m.mutate()}>Créer la commande</Button></>}>
      <div className="space-y-4">
        <div className="grid gap-4 sm:grid-cols-2"><ClientSelect value={clientId} onChange={setClientId} /><PanneauSelect value={panneauId} onChange={id => setPanneauId(id)} /></div>
        <div className="grid gap-4 sm:grid-cols-3">
          <Input label="Impression HT" type="number" min={0} value={f.montantImpressionHt} onChange={set('montantImpressionHt')} />
          <Input label="Pose HT" type="number" min={0} value={f.montantPoseHt} onChange={set('montantPoseHt')} />
          <Input label="Coût de production HT" type="number" min={0} value={f.coutProductionHt} onChange={set('coutProductionHt')} />
        </div>
        <div className="grid gap-4 sm:grid-cols-3">
          <Input label="Format" value={f.format} onChange={set('format')} placeholder="12 m²" />
          <Input label="Largeur (m)" type="number" step="0.01" value={f.largeurM} onChange={set('largeurM')} />
          <Input label="Hauteur (m)" type="number" step="0.01" value={f.hauteurM} onChange={set('hauteurM')} />
        </div>
        <Textarea label="Caractéristiques de la bâche" value={f.caracteristiquesBache} onChange={set('caracteristiquesBache')} placeholder="Bâche 510 g, œillets, finition…" />
        <Textarea label="Conditions de vente" value={f.conditionsVente} onChange={set('conditionsVente')} />
      </div>
    </Modal>
  )
}
