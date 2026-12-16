import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Camera, CheckCircle2, Truck, Wallet } from 'lucide-react'
import { useRef, useState } from 'react'
import { api } from '@/lib/api'
import { fmtDate, fmtFCFA, fmtPct, PHOTOS, STATUT_PAIEMENT, STATUT_POSE, todayIso } from '@/lib/format'
import type { Impression, TypePhoto } from '@/lib/types'
import { useAuth } from '@/lib/auth'
import { StatusBadge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { Input } from '../../components/ui/Field'
import { Modal } from '../../components/ui/Modal'
import { Tabs } from '../../components/ui/Tabs'
import { useToast } from '../../components/ui/Toast'
import { ProtectedImg } from '../../components/ProtectedImg'

const L = ({ k, v, strong }: { k: string; v: string; strong?: boolean }) => <div className={`flex justify-between gap-4 py-1.5 text-sm ${strong ? 'font-bold' : ''}`}><span className="text-muted">{k}</span><span className="tabular-nums">{v}</span></div>

export function ImpressionDetail({ id, onClose }: { id: number; onClose: () => void }) {
  const toast = useToast(), qc = useQueryClient()
  const { hasRole } = useAuth()
  const q = useQuery({ queryKey: ['impression', id], queryFn: () => api.get<Impression>(`/gestion/impressions/${id}`) })
  const c = q.data
  const [onglet, setOnglet] = useState<'suivi' | 'photos'>('suivi')
  const [pose, setPose] = useState(''), [retrait, setRetrait] = useState(''), [montant, setMontant] = useState('')
  const refresh = () => { qc.invalidateQueries({ queryKey: ['impression', id] }); qc.invalidateQueries({ queryKey: ['impressions'] }); qc.invalidateQueries({ queryKey: ['planning'] }); qc.invalidateQueries({ queryKey: ['dashboard'] }) }
  const run = useMutation({
    mutationFn: ({ path, body }: { path: string; body?: unknown; ok: string }) => api.post(`/gestion/impressions/${id}/${path}`, body),
    onSuccess: (_d, v) => { toast.success(v.ok); refresh(); setMontant('') }, onError: toast.error,
  })
  const upload = useMutation({
    mutationFn: ({ type, file }: { type: TypePhoto; file: File }) => { const fd = new FormData(); fd.append('type', type); fd.append('fichier', file); return api.post(`/gestion/impressions/${id}/photos`, fd) },
    onSuccess: () => { toast.success('Photo enregistrée.'); refresh() }, onError: toast.error,
  })
  const input = useRef<HTMLInputElement>(null), cible = useRef<TypePhoto>('PRES')
  const ops = hasRole('ROLE_OPERATION'), com = hasRole('ROLE_COMMERCIAL')

  return (
    <Modal open onClose={onClose} size="3xl" title={c ? `Commande ${c.numero}` : 'Commande'} description={c ? `${c.clientNom} · ${c.panneauReference}` : undefined}>
      {!c ? <div className="skeleton h-48" /> : (
        <div className="space-y-6">
          <div className="flex flex-wrap items-center gap-2"><StatusBadge status={c.statutPose} map={STATUT_POSE} /><StatusBadge status={c.statutPaiement} map={STATUT_PAIEMENT} />
            <span className="text-xs text-muted">{[c.format, c.largeurM && c.hauteurM ? `${c.largeurM} × ${c.hauteurM} m` : null].filter(Boolean).join(' · ')}</span></div>
          {c.caracteristiquesBache && <p className="rounded-xl bg-surface-2 p-3 text-xs"><b>Bâche :</b> {c.caracteristiquesBache}</p>}

          <Tabs value={onglet} onChange={setOnglet} tabs={[{ key: 'suivi', label: 'Planning & facturation' }, { key: 'photos', label: 'Photos de contrôle', badge: `${c.nbPhotos}/3` }]} />

          {onglet === 'suivi' && <div className="grid gap-6 md:grid-cols-2">
            <div className="rounded-xl border border-line p-4">
              <h3 className="mb-1 text-sm font-bold">Planning pose / retrait</h3>
              <L k="Pose prévue" v={fmtDate(c.datePosePrevue)} /><L k="Retrait prévu" v={fmtDate(c.dateRetraitPrevue)} />
              <L k="Pose réelle" v={fmtDate(c.datePoseReelle)} /><L k="Retrait réel" v={fmtDate(c.dateRetraitReel)} />
              {ops && c.statutPose !== 'RETIREE' && (
                <div className="mt-3 space-y-2 border-t border-line pt-3">
                  {(c.statutPose === 'A_PLANIFIER' || c.statutPose === 'PLANIFIEE') && <div className="flex items-end gap-2">
                    <Input label="Pose" type="date" value={pose} onChange={e => setPose(e.target.value)} wrapperClassName="flex-1" /><Input label="Retrait" type="date" min={pose} value={retrait} onChange={e => setRetrait(e.target.value)} wrapperClassName="flex-1" />
                    <Button disabled={!pose || !retrait} loading={run.isPending} onClick={() => run.mutate({ path: 'planifier', body: { datePosePrevue: pose, dateRetraitPrevue: retrait }, ok: 'Pose planifiée.' })}>Planifier</Button></div>}
                  {c.statutPose === 'PLANIFIEE' && <Button className="w-full" icon={<Truck className="size-4" />} onClick={() => run.mutate({ path: 'posee', body: { date: todayIso() }, ok: 'Pose enregistrée.' })}>Marquer posée (aujourd'hui)</Button>}
                  {c.statutPose === 'POSEE' && <Button className="w-full" variant="secondary" icon={<CheckCircle2 className="size-4" />} onClick={() => run.mutate({ path: 'retiree', body: { date: todayIso() }, ok: 'Retrait enregistré.' })}>Marquer retirée (aujourd'hui)</Button>}
                </div>)}
            </div>
            <div className="rounded-xl border border-line p-4">
              <h3 className="mb-1 text-sm font-bold">Facturation</h3>
              <L k="Impression HT" v={fmtFCFA(c.montantImpressionHt)} /><L k="Total TTC" v={fmtFCFA(c.montantTtc)} /><L k="Encaissé" v={fmtFCFA(c.montantPaye)} /><L k="Reste" v={fmtFCFA(c.montantTtc - c.montantPaye)} strong />
              {hasRole('ROLE_DIRECTION') && <div className="mt-2 border-t border-line pt-2"><L k="Pose HT (interne)" v={fmtFCFA(c.montantPoseHt)} /><L k="Coût de production" v={fmtFCFA(c.coutProductionHt)} /><L k="Marge" v={`${fmtFCFA(c.rentabilite.marge)} (${fmtPct(c.rentabilite.taux)})`} strong /></div>}
              {com && c.montantTtc - c.montantPaye > 0 && <div className="mt-3 flex items-end gap-2"><Input label="Encaisser (TTC)" type="number" min={1} value={montant} onChange={e => setMontant(e.target.value)} wrapperClassName="flex-1" />
                <Button icon={<Wallet className="size-4" />} disabled={!Number(montant)} loading={run.isPending} onClick={() => run.mutate({ path: 'paiements', body: { montant: Number(montant) }, ok: 'Paiement enregistré.' })}>Encaisser</Button></div>}
            </div>
          </div>}

          {onglet === 'photos' && <div>
            <h3 className="mb-2 text-sm font-bold">Photos de contrôle <span className="font-normal text-muted">({c.nbPhotos}/3 — de près, à mi-chemin, de loin)</span></h3>
            <input ref={input} type="file" accept="image/*" hidden onChange={e => { const f = e.target.files?.[0]; if (f) upload.mutate({ type: cible.current, file: f }); e.target.value = '' }} />
            <div className="grid gap-3 sm:grid-cols-3">
              {(Object.keys(PHOTOS) as TypePhoto[]).map(t => {
                const p = c.photos?.find(x => x.type === t)
                return (
                  <div key={t} className="overflow-hidden rounded-xl border border-line">
                    <div className="flex aspect-[4/3] items-center justify-center bg-surface-2">{p ? <ProtectedImg path={`/gestion/impressions/${id}/photos/${p.id}`} className="size-full object-cover" /> : <Camera className="size-8 text-muted" />}</div>
                    <div className="flex items-center justify-between p-2"><span className="text-xs font-semibold">{PHOTOS[t]}</span>
                      {ops && <Button size="sm" variant="secondary" loading={upload.isPending && cible.current === t} onClick={() => { cible.current = t; input.current?.click() }}>{p ? 'Remplacer' : 'Ajouter'}</Button>}</div>
                  </div>)
              })}
            </div>
          </div>}
        </div>
      )}
    </Modal>
  )
}
