import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Building2, Eraser, PenLine, Save, Trash2, Upload } from 'lucide-react'
import { useEffect, useRef, useState } from 'react'
import { api } from '@/lib/api'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { Input, Textarea } from '../../components/ui/Field'
import { ErrorState, PageHeader } from '../../components/ui/misc'
import { useToast } from '../../components/ui/Toast'

interface Societe {
  raisonSociale: string; enseigne: string; adresse1: string; adresse2: string; telephone: string; rccm: string
  signataireNom: string; signataireFonction: string; signataireSociete: string
  reglement: string; interetsRetard: string; conditionsReglement: string; signaturePersonnalisee: boolean
}
const CHAMPS: { k: keyof Societe; l: string; area?: boolean; wide?: boolean }[] = [
  { k: 'raisonSociale', l: 'Raison sociale', wide: true }, { k: 'enseigne', l: 'Enseigne' }, { k: 'telephone', l: 'Téléphone' },
  { k: 'adresse1', l: 'Adresse (ligne 1)' }, { k: 'adresse2', l: 'Adresse (ligne 2)' }, { k: 'rccm', l: 'RCCM / CC', wide: true },
  { k: 'signataireNom', l: 'Signataire — nom' }, { k: 'signataireFonction', l: 'Signataire — fonction' }, { k: 'signataireSociete', l: 'Société du signataire', wide: true },
  { k: 'reglement', l: 'Mode de règlement', area: true, wide: true }, { k: 'interetsRetard', l: 'Intérêts de retard' }, { k: 'conditionsReglement', l: 'Conditions de règlement par défaut' },
]

/** Identité de la société (en-têtes, pieds de page, signataire) et signature apposée sur proformas et contrats. */
export function SocietePage() {
  const toast = useToast(), qc = useQueryClient()
  const q = useQuery({ queryKey: ['societe'], queryFn: () => api.get<Societe>('/gestion/parametrage/societe') })
  const [f, setF] = useState<Societe | null>(null)
  const [apercu, setApercu] = useState<string | null>(null)
  useEffect(() => { if (q.data) setF(q.data) }, [q.data])
  const charger = async () => { try { setApercu(await api.blobUrl('/gestion/parametrage/societe/signature')) } catch { setApercu(null) } }
  useEffect(() => { void charger() }, [q.data?.signaturePersonnalisee]) // eslint-disable-line react-hooks/exhaustive-deps
  const maj = () => { qc.invalidateQueries({ queryKey: ['societe'] }); void charger() }

  const save = useMutation({ mutationFn: () => api.put('/gestion/parametrage/societe', f), onSuccess: () => { toast.success('Informations enregistrées.'); maj() }, onError: toast.error })
  const envoyer = useMutation({ mutationFn: (fd: FormData) => api.post('/gestion/parametrage/societe/signature', fd), onSuccess: () => { toast.success('Signature enregistrée.'); maj() }, onError: toast.error })
  const retirer = useMutation({ mutationFn: () => api.del('/gestion/parametrage/societe/signature'), onSuccess: () => { toast.success('Signature par défaut rétablie.'); maj() }, onError: toast.error })

  const fichier = useRef<HTMLInputElement>(null)
  const canvas = useRef<HTMLCanvasElement>(null)
  const dessin = useRef({ actif: false, trace: false })
  const pos = (e: React.PointerEvent) => { const r = canvas.current!.getBoundingClientRect(); return [(e.clientX - r.left) * (canvas.current!.width / r.width), (e.clientY - r.top) * (canvas.current!.height / r.height)] as const }
  const ctx = () => { const c = canvas.current!.getContext('2d')!; c.lineWidth = 3; c.lineCap = 'round'; c.lineJoin = 'round'; c.strokeStyle = '#1E405F'; return c }
  const effacer = () => { canvas.current!.getContext('2d')!.clearRect(0, 0, canvas.current!.width, canvas.current!.height); dessin.current.trace = false }
  const validerDessin = () => {
    if (!dessin.current.trace) { toast.error('Dessinez d’abord votre signature.'); return }
    const fd = new FormData(); fd.append('image', canvas.current!.toDataURL('image/png')); envoyer.mutate(fd); effacer()
  }

  if (q.isError) return <ErrorState error={q.error} onRetry={() => q.refetch()} />
  return (
    <>
      <PageHeader icon={<Building2 className="size-5" />} title="Société & signature" subtitle="Ces informations alimentent les en-têtes, pieds de page et signatures des proformas (PDF/Excel) et des contrats (Word/PDF/Excel)."
        actions={<Button icon={<Save className="size-4" />} loading={save.isPending} disabled={!f} onClick={() => save.mutate()}>Enregistrer</Button>} />
      <div className="grid gap-4 xl:grid-cols-[1fr_420px]">
        <Card className="grid gap-3 p-4 sm:grid-cols-2">
          {f && CHAMPS.map(c => (
            <div key={c.k} className={c.wide ? 'sm:col-span-2' : ''}>
              {c.area ? <Textarea label={c.l} rows={2} value={String(f[c.k] ?? '')} onChange={e => setF({ ...f, [c.k]: e.target.value })} />
                : <Input label={c.l} value={String(f[c.k] ?? '')} onChange={e => setF({ ...f, [c.k]: e.target.value })} />}
            </div>))}
        </Card>
        <Card className="h-fit space-y-4 p-4">
          <div>
            <h3 className="text-sm font-bold">Signature actuelle</h3>
            <p className="text-xs text-muted">{q.data?.signaturePersonnalisee ? 'Signature personnalisée.' : 'Signature par défaut (issue des documents d’origine).'}</p>
            <div className="mt-2 flex h-28 items-center justify-center rounded-xl border border-dashed border-line bg-white">{apercu ? <img src={apercu} alt="Signature" className="max-h-24 max-w-full" /> : <span className="text-xs text-muted">Aucune</span>}</div>
          </div>
          <div className="flex flex-wrap gap-2">
            <input ref={fichier} type="file" accept="image/png,image/jpeg" hidden onChange={e => { const x = e.target.files?.[0]; if (x) { const fd = new FormData(); fd.append('fichier', x); envoyer.mutate(fd) } e.target.value = '' }} />
            <Button variant="secondary" size="sm" icon={<Upload className="size-4" />} loading={envoyer.isPending} onClick={() => fichier.current?.click()}>Importer une image</Button>
            {q.data?.signaturePersonnalisee && <Button variant="secondary" size="sm" icon={<Trash2 className="size-4" />} loading={retirer.isPending} onClick={() => retirer.mutate()}>Rétablir la signature par défaut</Button>}
          </div>
          <div>
            <h3 className="mb-1 flex items-center gap-1.5 text-sm font-bold"><PenLine className="size-4" />Dessiner la signature</h3>
            <canvas ref={canvas} width={560} height={200} className="w-full touch-none rounded-xl border border-line bg-white"
              onPointerDown={e => { canvas.current!.setPointerCapture(e.pointerId); const [x, y] = pos(e); const c = ctx(); c.beginPath(); c.moveTo(x, y); dessin.current = { actif: true, trace: dessin.current.trace } }}
              onPointerMove={e => { if (!dessin.current.actif) return; const [x, y] = pos(e); const c = ctx(); c.lineTo(x, y); c.stroke(); dessin.current.trace = true }}
              onPointerUp={() => { dessin.current.actif = false }} />
            <div className="mt-2 flex gap-2"><Button variant="secondary" size="sm" icon={<Eraser className="size-4" />} onClick={effacer}>Effacer</Button><Button size="sm" icon={<Save className="size-4" />} loading={envoyer.isPending} onClick={validerDessin}>Utiliser ce dessin</Button></div>
          </div>
        </Card>
      </div>
    </>
  )
}
