import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Wallet } from 'lucide-react'
import { useState } from 'react'
import { api } from '@/lib/api'
import { fmtFCFA, MODE_PAIEMENT } from '@/lib/format'
import type { Contrat, ModePaiement } from '@/lib/types'
import { Button } from '../../components/ui/Button'
import { Input, Select, Textarea } from '../../components/ui/Field'
import { Modal } from '../../components/ui/Modal'
import { useToast } from '../../components/ui/Toast'

/** Invalide tout ce qui dépend d'un encaissement (listes, détail, synthèse, alertes, tableau de bord). */
export function useRafraichirFinances() {
  const qc = useQueryClient()
  return (contratId?: number) => {
    for (const k of ['contrats', 'encaissements', 'alertes', 'dashboard', 'relances', 'ventes']) qc.invalidateQueries({ queryKey: [k] })
    if (contratId) qc.invalidateQueries({ queryKey: ['contrat', contratId] })
  }
}

const aujourdhui = () => new Date().toISOString().slice(0, 10)

/** Saisie d'un encaissement TTC : montant (par défaut le solde), date, mode, référence de la pièce et note. */
export function EncaisserModal({ contrat, onClose }: { contrat: Pick<Contrat, 'id' | 'numero' | 'clientNom' | 'soldeDu' | 'montantTotalTtc' | 'montantPaye'>; onClose: () => void }) {
  const toast = useToast(), rafraichir = useRafraichirFinances()
  const [montant, setMontant] = useState(String(contrat.soldeDu))
  const [date, setDate] = useState(aujourdhui())
  const [mode, setMode] = useState<ModePaiement>('VIREMENT')
  const [reference, setReference] = useState(''), [note, setNote] = useState('')
  const m = Number(montant)
  const invalide = !m || m <= 0 || m > contrat.soldeDu
  const envoyer = useMutation({
    mutationFn: () => api.post(`/gestion/contrats/${contrat.id}/paiements`, { montant: m, datePaiement: date, mode, reference: reference || null, note: note || null }),
    onSuccess: () => { toast.success(m >= contrat.soldeDu ? 'Paiement enregistré : le contrat est soldé.' : 'Paiement enregistré.'); rafraichir(contrat.id); onClose() },
    onError: toast.error,
  })
  return (
    <Modal open onClose={onClose} size="md" title="Encaisser un paiement" description={`${contrat.numero} · ${contrat.clientNom}`}
      footer={<><Button variant="secondary" onClick={onClose}>Annuler</Button><Button icon={<Wallet className="size-4" />} disabled={invalide} loading={envoyer.isPending} onClick={() => envoyer.mutate()}>Enregistrer</Button></>}>
      <div className="space-y-4">
        <div className="grid grid-cols-3 gap-2 rounded-xl bg-surface-2 p-3 text-center text-xs">
          <div><div className="text-muted">Total TTC</div><div className="font-bold tabular-nums">{fmtFCFA(contrat.montantTotalTtc)}</div></div>
          <div><div className="text-muted">Déjà payé</div><div className="font-bold tabular-nums">{fmtFCFA(contrat.montantPaye)}</div></div>
          <div><div className="text-muted">Solde dû</div><div className="font-bold tabular-nums text-brand">{fmtFCFA(contrat.soldeDu)}</div></div>
        </div>
        <Input label="Montant encaissé (TTC, F CFA)" type="number" inputMode="numeric" min={1} max={contrat.soldeDu} value={montant} onChange={e => setMontant(e.target.value)}
          error={m > contrat.soldeDu ? `Maximum ${fmtFCFA(contrat.soldeDu)}` : undefined}
          hint={<button type="button" className="font-semibold text-brand hover:underline" onClick={() => setMontant(String(contrat.soldeDu))}>Solder la totalité</button>} />
        <div className="grid gap-4 sm:grid-cols-2">
          <Input label="Date du paiement" type="date" max={aujourdhui()} value={date} onChange={e => setDate(e.target.value)} />
          <Select label="Mode de paiement" value={mode} onChange={e => setMode(e.target.value as ModePaiement)}>
            {(Object.keys(MODE_PAIEMENT) as ModePaiement[]).map(k => <option key={k} value={k}>{MODE_PAIEMENT[k]}</option>)}
          </Select>
        </div>
        <Input label="Référence de la pièce" placeholder="N° de virement, de chèque, de transaction…" value={reference} onChange={e => setReference(e.target.value)} />
        <Textarea label="Note (facultatif)" rows={2} value={note} onChange={e => setNote(e.target.value)} />
      </div>
    </Modal>
  )
}
