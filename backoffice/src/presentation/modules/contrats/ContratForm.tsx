import { useMutation } from '@tanstack/react-query'
import { Plus, Trash2 } from 'lucide-react'
import { useMemo, useState } from 'react'
import { api, ApiError } from '@/lib/api'
import { addDaysIso, fmtFCFA, todayIso } from '@/lib/format'
import { nombreDeMois } from '@/lib/months'
import type { Contrat } from '@/lib/types'
import { Button, IconButton } from '../../components/ui/Button'
import { Input, Textarea, Toggle } from '../../components/ui/Field'
import { Modal } from '../../components/ui/Modal'
import { useToast } from '../../components/ui/Toast'
import { ClientSelect, PanneauSelect } from '../../components/Selects'

interface Ligne { panneauId: number | null; dateDebut: string; dateFin: string; loyer: string; tarifCatalogue: number; taxesEnSus: boolean }
const nouvelleLigne = (debut = todayIso()): Ligne => ({ panneauId: null, dateDebut: debut, dateFin: addDaysIso(debut, 29), loyer: '', tarifCatalogue: 0, taxesEnSus: false })

export function ContratForm({ onClose, onCreated }: { onClose: () => void; onCreated: (id: number) => void }) {
  const toast = useToast()
  const [clientId, setClientId] = useState<number | null>(null)
  const [marque, setMarque] = useState(''), [termes, setTermes] = useState('50 % à la commande, solde à la pose'), [conditions, setConditions] = useState('')
  const [remise, setRemise] = useState('0')
  const [lignes, setLignes] = useState<Ligne[]>([nouvelleLigne()])
  const [err, setErr] = useState('')

  const patch = (i: number, p: Partial<Ligne>) => setLignes(ls => ls.map((l, j) => (j === i ? { ...l, ...p } : l)))
  /** Estimation affichée avant enregistrement ; le montant officiel est calculé par le serveur. */
  const estimation = useMemo(() => {
    const brut = lignes.reduce((s, l) => s + Math.round((Number(l.loyer) || l.tarifCatalogue) * nombreDeMois(l.dateDebut, l.dateFin)), 0)
    return Math.round(brut * (1 - (Number(remise) || 0) / 100))
  }, [lignes, remise])

  const m = useMutation({
    mutationFn: () => api.post<Contrat>('/gestion/contrats', {
      clientId, marque, termesPaiement: termes, conditionsVente: conditions, remisePct: Number(remise) || 0,
      lignes: lignes.map(l => ({ panneauId: l.panneauId, dateDebut: l.dateDebut, dateFin: l.dateFin, loyerMensuelHt: l.loyer === '' ? null : Number(l.loyer), taxesEnSus: l.taxesEnSus })),
    }),
    onSuccess: c => { toast.success(`Contrat ${c.numero} créé.`); onCreated(c.id) },
    onError: e => setErr(e instanceof ApiError ? e.message : 'Enregistrement impossible.'),
  })
  const pret = !!clientId && lignes.length > 0 && lignes.every(l => l.panneauId && l.dateDebut && l.dateFin && l.dateFin >= l.dateDebut)

  return (
    <Modal open onClose={onClose} size="3xl" title="Nouveau contrat de location" description="Un contrat peut couvrir un ou plusieurs panneaux, chacun avec ses dates."
      footer={<>
        <div className="mr-auto text-sm"><span className="text-muted">Estimation HT : </span><b className="tabular-nums">{fmtFCFA(estimation)}</b></div>
        <Button variant="secondary" onClick={onClose}>Annuler</Button><Button loading={m.isPending} disabled={!pret} onClick={() => { setErr(''); m.mutate() }}>Créer le contrat</Button></>}>
      <div className="space-y-5">
        <div className="grid gap-4 sm:grid-cols-2">
          <ClientSelect value={clientId} onChange={setClientId} />
          <Input label="Marque / annonceur" value={marque} onChange={e => setMarque(e.target.value)} placeholder="Marque affichée" />
          <Input label="Termes de paiement" value={termes} onChange={e => setTermes(e.target.value)} />
          <Input label="Remise commerciale (%)" type="number" min={0} max={100} step="0.5" value={remise} onChange={e => setRemise(e.target.value)} />
        </div>

        <div>
          <div className="mb-2 flex items-center justify-between"><h3 className="text-sm font-bold">Panneaux loués</h3>
            <Button size="sm" variant="secondary" icon={<Plus className="size-3.5" />} onClick={() => setLignes(ls => [...ls, nouvelleLigne(ls.at(-1)?.dateDebut)])}>Ajouter un panneau</Button></div>
          <div className="space-y-3">
            {lignes.map((l, i) => (
              <div key={i} className="rounded-xl border border-line bg-surface-2 p-3">
                <div className="grid gap-3 sm:grid-cols-12">
                  <div className="sm:col-span-5"><PanneauSelect value={l.panneauId} onChange={(id, tarif) => patch(i, { panneauId: id, tarifCatalogue: tarif })} /></div>
                  <div className="sm:col-span-2"><Input label="Début" type="date" value={l.dateDebut} onChange={e => patch(i, { dateDebut: e.target.value })} /></div>
                  <div className="sm:col-span-2"><Input label="Fin" type="date" min={l.dateDebut} value={l.dateFin} onChange={e => patch(i, { dateFin: e.target.value })} /></div>
                  <div className="sm:col-span-3"><Input label="Loyer mensuel HT" type="number" min={0} value={l.loyer} onChange={e => patch(i, { loyer: e.target.value })}
                    placeholder={l.tarifCatalogue ? String(l.tarifCatalogue) : 'Tarif du panneau'} hint={`${nombreDeMois(l.dateDebut, l.dateFin).toLocaleString('fr-FR', { maximumFractionDigits: 2 })} mois`} /></div>
                </div>
                <div className="mt-2 flex items-center justify-between">
                  <Toggle checked={l.taxesEnSus} onChange={v => patch(i, { taxesEnSus: v })} label="Taxes ODP et TM facturées en sus" />
                  {lignes.length > 1 && <IconButton label="Retirer ce panneau" onClick={() => setLignes(ls => ls.filter((_, j) => j !== i))}><Trash2 className="size-4 text-bad" /></IconButton>}
                </div>
              </div>
            ))}
          </div>
        </div>
        <Textarea label="Conditions spécifiques" value={conditions} onChange={e => setConditions(e.target.value)} placeholder="Précisions négociées avec le client…" />
        {err && <div role="alert" className="rounded-xl bg-bad-soft px-4 py-3 text-sm text-bad">{err}</div>}
      </div>
    </Modal>
  )
}
