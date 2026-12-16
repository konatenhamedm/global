import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '@/lib/api'
import { CANAUX } from '@/lib/format'
import type { Canal } from '@/lib/types'
import { Button } from './ui/Button'
import { Select, Textarea } from './ui/Field'
import { Modal } from './ui/Modal'
import { useToast } from './ui/Toast'

export type CibleRelance = 'CONTRAT' | 'PROPOSITION' | 'RAPPORT_POSE'
const PATH: Record<CibleRelance, string> = { CONTRAT: 'contrats', PROPOSITION: 'propositions', RAPPORT_POSE: 'rapports-pose' }

/** Enregistre une relance client (canal + note) ; elle repousse la prochaine échéance d'alerte. */
export function RelanceModal({ cible, id, titre, onClose }: { cible: CibleRelance; id: number; titre: string; onClose: () => void }) {
  const toast = useToast(), qc = useQueryClient()
  const [canal, setCanal] = useState<Canal>('TELEPHONE')
  const [note, setNote] = useState('')
  const m = useMutation({
    mutationFn: () => api.post(`/gestion/${PATH[cible]}/${id}/relances`, { canal, note }),
    onSuccess: () => { toast.success('Relance enregistrée.'); qc.invalidateQueries(); onClose() },
    onError: toast.error,
  })
  return (
    <Modal open onClose={onClose} size="sm" title="Relancer le client" description={titre}
      footer={<><Button variant="secondary" onClick={onClose}>Annuler</Button><Button loading={m.isPending} onClick={() => m.mutate()}>Enregistrer la relance</Button></>}>
      <div className="space-y-4">
        <Select label="Canal utilisé" value={canal} onChange={e => setCanal(e.target.value as Canal)}>{Object.entries(CANAUX).map(([k, v]) => <option key={k} value={k}>{v}</option>)}</Select>
        <Textarea label="Note (facultatif)" value={note} onChange={e => setNote(e.target.value)} placeholder="Réponse du client, prochaine étape…" />
      </div>
    </Modal>
  )
}

export function Historique({ cible, id }: { cible: CibleRelance; id: number }) {
  return <HistoriqueList path={`/gestion/${PATH[cible]}/${id}/relances`} />
}
import { useQuery } from '@tanstack/react-query'
import type { Relance } from '@/lib/types'
import { fmtDate } from '@/lib/format'

function HistoriqueList({ path }: { path: string }) {
  const q = useQuery({ queryKey: ['relances', path], queryFn: () => api.get<Relance[]>(path) })
  if (!q.data?.length) return <p className="text-xs text-muted">Aucune relance enregistrée.</p>
  return (
    <ul className="space-y-2">
      {q.data.map(r => (
        <li key={r.id} className="rounded-xl border border-line bg-surface-2 px-3 py-2 text-xs">
          <div className="flex justify-between font-bold"><span>{CANAUX[r.canal]} · {r.auteurNom ?? '—'}</span><span className="text-muted">{fmtDate(r.date)}</span></div>
          {r.note && <p className="mt-0.5 text-muted">{r.note}</p>}
        </li>
      ))}
    </ul>
  )
}
