import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { ArrowLeft, Calculator, FileDown, FileSpreadsheet, Plus, Save, Trash2, Wand2, X } from 'lucide-react'
import { useEffect, useMemo, useState } from 'react'
import { api } from '@/lib/api'
import { fmtFCFA, todayIso } from '@/lib/format'
import { useClients, usePanneauxSelect, useVilles } from '@/lib/queries'
import type { BlocProforma, Contrat, Panneau, ProformaCalcule, ProformaDetail, TypeProforma } from '@/lib/types'
import { Button, IconButton } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { Input, Textarea } from '../../components/ui/Field'
import { PageHeader } from '../../components/ui/misc'
import { PdfViewer, type SourcePdf } from '../../components/ui/PdfViewer'
import { SearchSelect } from '../../components/ui/SearchSelect'
import { useToast } from '../../components/ui/Toast'

type Bloc = 'location' | 'impression' | 'pose'
interface L { libelle: string; prixUnitaire: string; quantite: string }
interface Taxe { ville: string; odp: string; tm: string; faces: string }
interface Ajust { libelle: string; montant: string }

export const TYPES: { v: TypeProforma; t: string; d: string; blocs: Bloc[] }[] = [
  { v: 'LOCATION_IMPRESSION', t: 'Location + impression', d: 'Location de faces 4x3, impression des visuels et pose/dépose', blocs: ['location', 'impression', 'pose'] },
  { v: 'TAXES', t: 'Taxes ODP & TM', d: 'Taxes communales par ville (ODP + taxe municipale)', blocs: [] },
  { v: 'IMPRESSION', t: 'Impression seule', d: 'Impression d’un visuel, avec déductions éventuelles', blocs: ['impression'] },
  { v: 'LOCATION', t: 'Location 12 mois', d: 'Location annuelle d’un site (aéroport, etc.)', blocs: ['location'] },
]
const TITRES: Record<Bloc, string> = { location: 'Location (TVA 18 % + TSP 3 %)', impression: 'Impression (TVA 18 %)', pose: 'Pose (TVA 18 %)' }
const vide = (): L => ({ libelle: '', prixUnitaire: '', quantite: '1' })
const lignesVal = (ls: L[]) => ls.filter(l => l.libelle && Number(l.prixUnitaire) > 0 && Number(l.quantite) > 0).map(l => ({ libelle: l.libelle, prixUnitaire: Number(l.prixUnitaire), quantite: Number(l.quantite) }))
const versL = (ls: any[] | undefined): L[] => (ls ?? []).map(l => ({ libelle: l.libelle, prixUnitaire: String(l.prixUnitaire), quantite: String(l.quantite) }))
const moy = (n: number[]) => (n.length ? Math.round(n.reduce((a, b) => a + b, 0) / n.length) : 0)

const EN0 = { clientId: null as number | null, client: '', attention: '', reference: '', titre: '', periode: '', date: todayIso(), remisePct: '0', mois: '1', locationTitre: '', impressionTitre: '', impressionDescription: '', poseTitre: '', poseDescription: '', conditionsReglement: '50% à la commande, solde à la pose' }

/** Prérempli depuis un contrat : client, panneaux, durée, remise, période. */
export async function preremplirDepuisContrat(contratId: number) {
  const c = await api.get<Contrat>(`/gestion/contrats/${contratId}`)
  const fmt = (d: string) => d.split('-').reverse().join('/')
  return {
    type: 'LOCATION' as TypeProforma, clientId: c.clientId, client: c.clientNom, panneauIds: c.lignes?.map(l => l.panneauId) ?? [], remisePct: c.remisePct ?? 0,
    mois: c.lignes?.[0]?.nombreDeMois ?? 1, periode: c.dateDebut && c.dateFin ? `du ${fmt(c.dateDebut)} au ${fmt(c.dateFin)}` : '', titre: `PROFORMA — contrat ${c.numero}`,
    conditionsReglement: c.termesPaiement ?? '50% à la commande, solde à la pose',
  }
}

export function ProformaEditeur({ id, depart, onClose }: { id: number | null; depart?: Record<string, any> | null; onClose: () => void }) {
  const toast = useToast(), qc = useQueryClient()
  const clients = useClients('').data ?? [], villesRef = useVilles().data ?? [], tous = usePanneauxSelect('').data?.results ?? []
  const existant = useQuery({ queryKey: ['proforma', id], enabled: id != null, queryFn: () => api.get<ProformaDetail>(`/gestion/proformas/${id}`) })

  const [type, setType] = useState<TypeProforma>('LOCATION_IMPRESSION')
  const [en, setEn] = useState(EN0)
  const [libre, setLibre] = useState(false)
  const [signer, setSigner] = useState(true)
  const [panneauIds, setPanneauIds] = useState<number[]>([])
  const [blocs, setBlocs] = useState<Record<Bloc, L[]>>({ location: [vide()], impression: [], pose: [] })
  const [taxes, setTaxes] = useState<Taxe[]>([])
  const [campagnes, setCampagnes] = useState('1')
  const [ajust, setAjust] = useState<Ajust[]>([])
  const [res, setRes] = useState<ProformaCalcule | null>(null)
  const [apercu, setApercu] = useState<SourcePdf | null>(null)
  const [num, setNum] = useState<string | null>(null)
  const def = TYPES.find(t => t.v === type)!

  const charger = (d: Record<string, any>) => {
    setType(d.type ?? 'LOCATION_IMPRESSION'); setSigner(d.signer ?? true); setPanneauIds(d.panneauIds ?? [])
    setEn(e => ({ ...e, ...Object.fromEntries(Object.keys(EN0).filter(k => d[k] != null).map(k => [k, typeof EN0[k as keyof typeof EN0] === 'string' ? String(d[k]) : d[k]])) }))
    setLibre(!!d.client && !d.clientId)
    setBlocs({ location: versL(d.location).length ? versL(d.location) : [vide()], impression: versL(d.impression), pose: versL(d.pose) })
    setAjust((d.ajustements ?? []).map((a: any) => ({ libelle: a.libelle, montant: String(a.montant) })))
    setTaxes((d.taxes?.villes ?? []).map((t: any) => ({ ville: t.ville, odp: String(t.odp), tm: String(t.tm), faces: String(t.faces) }))); setCampagnes(String(d.taxes?.campagnes ?? 1))
  }
  useEffect(() => { if (existant.data) { charger(existant.data.donnees); setNum(existant.data.numero) } }, [existant.data])
  useEffect(() => { if (id == null && depart) charger(depart) }, []) // eslint-disable-line react-hooks/exhaustive-deps

  const choisis = useMemo(() => panneauIds.map(i => tous.find(p => p.id === i)).filter(Boolean) as Panneau[], [panneauIds, tous])
  const sites = useMemo(() => {
    const parReseau = new Map<string, Map<string, Panneau[]>>()
    for (const p of choisis) {
      const r = p.reseauLibelle ?? '', v = p.commune ?? '—'
      if (!parReseau.has(r)) parReseau.set(r, new Map())
      const m = parReseau.get(r)!
      m.set(v, [...(m.get(v) ?? []), p])
    }
    return [...parReseau].map(([reseau, vs]) => ({ reseau, villes: [...vs].map(([ville, ps]) => ({ ville, refs: ps.map(p => ({ reference: p.reference, emplacement: p.localisation ?? '' })) })) }))
  }, [choisis])

  const payload = useMemo(() => {
    const actifs = (b: Bloc) => (def.blocs.includes(b) ? lignesVal(blocs[b]) : [])
    return {
      ...en, clientId: en.clientId, type, signer, remisePct: Number(en.remisePct) || 0, mois: Number(en.mois) || 1, panneauIds,
      location: actifs('location'), impression: actifs('impression'), pose: actifs('pose'),
      sites: type === 'LOCATION' || type === 'LOCATION_IMPRESSION' ? sites : [],
      ajustements: type === 'IMPRESSION' ? ajust.filter(a => a.libelle && Number(a.montant) > 0).map(a => ({ libelle: a.libelle, montant: Number(a.montant) })) : [],
      taxes: type === 'TAXES' ? { campagnes: Number(campagnes) || 1, villes: taxes.filter(t => t.ville).map(t => ({ ville: t.ville, odp: Number(t.odp) || 0, tm: Number(t.tm) || 0, faces: Number(t.faces) || 1 })) } : undefined,
    }
  }, [en, blocs, type, signer, sites, taxes, campagnes, ajust, def, panneauIds])
  const vide_ = type === 'TAXES' ? !payload.taxes?.villes.length : !payload.location.length && !payload.impression.length && !payload.pose.length
  const incomplet = !en.client.trim()

  const calc = useMutation({ mutationFn: () => api.post<ProformaCalcule>('/gestion/proformas/calculer', payload), onSuccess: setRes, onError: () => setRes(null) })
  useEffect(() => { if (vide_) { setRes(null); return } const t = setTimeout(() => calc.mutate(), 350); return () => clearTimeout(t) }, [payload]) // eslint-disable-line react-hooks/exhaustive-deps

  const enreg = useMutation({
    mutationFn: () => (id != null ? api.put<ProformaDetail>(`/gestion/proformas/${id}`, payload) : api.post<ProformaDetail>('/gestion/proformas', payload)),
    onSuccess: p => { toast.success(`Proforma ${p.numero} enregistrée.`); qc.invalidateQueries({ queryKey: ['proformas'] }); qc.invalidateQueries({ queryKey: ['proforma', id] }); onClose() }, onError: toast.error,
  })
  const xl = useMutation({ mutationFn: () => api.downloadPost('/gestion/proformas/excel', payload, `Proforma-${type}.xlsx`), onError: toast.error })

  const choisirClient = (cid: number) => { const c = clients.find(x => x.id === cid); if (c) setEn(e => ({ ...e, clientId: c.id, client: c.nom, attention: c.contactNom ?? e.attention })) }
  const patch = (b: Bloc, i: number, p: Partial<L>) => setBlocs(s => ({ ...s, [b]: s[b].map((l, j) => (j === i ? { ...l, ...p } : l)) }))
  const mois = Number(en.mois) || 1

  /** Lignes de location déduites des panneaux choisis : une ligne par couple (format, tarif). */
  const genererLocation = () => {
    const g = new Map<string, { format: string; tarif: number; n: number }>()
    for (const p of choisis) { const k = `${p.format}|${p.tarifMensuelHt}`; const x = g.get(k) ?? { format: p.format ?? '', tarif: p.tarifMensuelHt, n: 0 }; x.n++; g.set(k, x) }
    setBlocs(s => ({ ...s, location: [...g.values()].map(x => ({ libelle: `Face ${x.format}`.trim(), prixUnitaire: String(x.tarif), quantite: String(x.n * mois) })) }))
  }
  /** Taxes par ville déduites des panneaux (fiche : ODP mensuelle, taxe municipale = tarif/m² × surface). */
  const genererTaxes = () => {
    const par = new Map<string, Panneau[]>()
    for (const p of choisis) par.set(p.commune ?? '—', [...(par.get(p.commune ?? '—') ?? []), p])
    setTaxes([...par].map(([ville, ps]) => ({ ville, faces: String(ps.length), odp: String(moy(ps.map(p => p.fiche?.taxeOdpMensuelle ?? 0))), tm: String(moy(ps.map(p => Math.round((p.fiche?.taxeMunicipaleParM2 ?? 0) * (p.fiche?.surfaceM2 ?? 0))))) })))
  }
  const dispo = tous.filter(p => !panneauIds.includes(p.id))
  const optsVilles = villesRef.map(v => ({ value: v.nom, label: v.nom }))
  const nomType = def.t

  return (
    <>
      <PageHeader icon={<Calculator className="size-5" />} title={num ? `Proforma ${num}` : 'Nouvelle proforma'} subtitle={nomType}
        actions={<>
          <Button variant="secondary" icon={<ArrowLeft className="size-4" />} onClick={onClose}>Retour</Button>
          <Button variant="secondary" icon={<FileSpreadsheet className="size-4" />} disabled={vide_} loading={xl.isPending} onClick={() => xl.mutate()}>Excel</Button>
          <Button variant="secondary" icon={<FileDown className="size-4" />} disabled={vide_} onClick={() => setApercu({ path: '/gestion/proformas/pdf', nom: `Proforma-${num ?? type}.pdf`, body: payload })}>Aperçu PDF</Button>
          <Button icon={<Save className="size-4" />} disabled={vide_ || incomplet} loading={enreg.isPending} onClick={() => enreg.mutate()}>Enregistrer</Button></>} />
      <PdfViewer source={apercu} titre="Aperçu de la proforma" onClose={() => setApercu(null)} />
      <div className="grid gap-4 lg:grid-cols-[1fr_340px]">
        <div className="space-y-4">
          <div className="grid gap-2 sm:grid-cols-2 xl:grid-cols-4">
            {TYPES.map(t => (
              <button key={t.v} type="button" onClick={() => setType(t.v)} className={`rounded-xl border p-3 text-left transition ${type === t.v ? 'border-brand bg-brand/10 ring-1 ring-brand' : 'border-line bg-surface hover:border-brand/50'}`}>
                <p className="text-sm font-bold">{t.t}</p><p className="mt-0.5 text-[11px] leading-snug text-muted">{t.d}</p>
              </button>))}
          </div>

          <Card className="grid gap-3 p-4 sm:grid-cols-2">
            <div>
              {libre ? <Input label="Client (prospect)" value={en.client} onChange={e => setEn({ ...en, client: e.target.value, clientId: null })} placeholder="Nom du prospect" />
                : <SearchSelect label="Client" value={en.clientId} options={clients.map(c => ({ value: c.id, label: c.nom, hint: c.contactNom ?? c.email ?? undefined }))} placeholder="Choisir un client…" onChange={v => choisirClient(Number(v))} />}
              <button type="button" className="mt-1 text-[11px] font-semibold text-brand hover:underline" onClick={() => { setLibre(!libre); setEn(e => ({ ...e, clientId: null, client: libre ? '' : e.client })) }}>{libre ? '← Choisir un client existant' : 'Prospect absent de la liste ? Saisir son nom'}</button>
            </div>
            <Input label="À l'attention de" value={en.attention} onChange={e => setEn({ ...en, attention: e.target.value })} />
            <Input label={`Référence${num ? '' : ' (auto si vide)'}`} value={en.reference} onChange={e => setEn({ ...en, reference: e.target.value })} placeholder={num ?? 'PF-AAAA-NNNN'} />
            <Input label="Date" type="date" value={en.date} onChange={e => setEn({ ...en, date: e.target.value })} />
            <Input label="Objet" value={en.titre} onChange={e => setEn({ ...en, titre: e.target.value })} />
            <Input label="Période" value={en.periode} onChange={e => setEn({ ...en, periode: e.target.value })} placeholder="du 15/04/25 au 14/05/25" />
            {def.blocs.includes('location') && <>
              <Input label="Durée (mois)" type="number" min={1} value={en.mois} onChange={e => setEn({ ...en, mois: e.target.value })} />
              <Input label="Remise sur la location (%)" type="number" min={0} max={100} value={en.remisePct} onChange={e => setEn({ ...en, remisePct: e.target.value })} />
              <div className="sm:col-span-2"><Input label="Titre de la location" value={en.locationTitre} onChange={e => setEn({ ...en, locationTitre: e.target.value })} placeholder="LOCATION DE SITES 4X3 — 01 MOIS" /></div></>}
            <div className="sm:col-span-2"><Input label="Conditions de règlement" value={en.conditionsReglement} onChange={e => setEn({ ...en, conditionsReglement: e.target.value })} /></div>
            <label className="flex cursor-pointer items-center gap-2 text-sm font-medium sm:col-span-2"><input type="checkbox" checked={signer} onChange={e => setSigner(e.target.checked)} className="size-4 accent-[var(--color-brand)]" />Apposer la signature de la société sur le document</label>
          </Card>

          {type !== 'IMPRESSION' && (
            <Card className="p-4">
              <h3 className="mb-2 text-sm font-bold">Panneaux concernés</h3>
              <SearchSelect value={null} placeholder="Ajouter un panneau (référence, ville…)" options={dispo.map(p => ({ value: p.id, label: p.reference, hint: [p.commune, p.localisation, p.format, p.tarifMensuelHt ? fmtFCFA(p.tarifMensuelHt) : null].filter(Boolean).join(' · ') }))} onChange={v => setPanneauIds(x => [...x, Number(v)])} />
              {!choisis.length ? <p className="mt-2 text-xs text-muted">Sélectionnez les panneaux dans le catalogue : références, emplacements, villes et tarifs viennent du système.</p> : (
                <div className="mt-3 flex flex-wrap gap-2">{choisis.map(p => (
                  <span key={p.id} className="inline-flex items-center gap-1.5 rounded-lg bg-surface-2 py-1 pl-2.5 pr-1 text-xs"><b>{p.reference}</b><span className="text-muted">{p.commune}</span>
                    <button type="button" aria-label="Retirer" className="rounded p-0.5 hover:bg-line" onClick={() => setPanneauIds(x => x.filter(i => i !== p.id))}><X className="size-3.5" /></button></span>))}</div>)}
              {!!choisis.length && <div className="mt-3 flex flex-wrap gap-2">
                {def.blocs.includes('location') && <Button size="sm" variant="secondary" icon={<Wand2 className="size-3.5" />} onClick={genererLocation}>Calculer la location depuis ces panneaux</Button>}
                {type === 'TAXES' && <Button size="sm" variant="secondary" icon={<Wand2 className="size-3.5" />} onClick={genererTaxes}>Déduire les taxes par ville</Button>}</div>}
            </Card>)}

          {type === 'TAXES' && <Card className="p-4">
            <div className="mb-2 flex items-center justify-between gap-2"><h3 className="text-sm font-bold">Taxes par ville</h3>
              <div className="flex items-center gap-2"><Input label="Campagnes" type="number" min={1} value={campagnes} onChange={e => setCampagnes(e.target.value)} className="w-20" /><Button size="sm" variant="secondary" icon={<Plus className="size-3.5" />} onClick={() => setTaxes(t => [...t, { ville: '', odp: '', tm: '', faces: '1' }])}>Ville</Button></div></div>
            {!taxes.length && <p className="py-2 text-xs text-muted">Ajoutez des villes, ou sélectionnez des panneaux puis « Déduire les taxes par ville ».</p>}
            <div className="space-y-2">{taxes.map((t, i) => {
              const set = (p: Partial<Taxe>) => setTaxes(x => x.map((y, j) => j === i ? { ...y, ...p } : y))
              return (
                <div key={i} className="grid grid-cols-12 items-end gap-2">
                  <div className="col-span-4"><SearchSelect label={i === 0 ? 'Ville' : undefined} value={t.ville} options={optsVilles} placeholder="Ville…" onChange={v => set({ ville: String(v) })} /></div>
                  <div className="col-span-3"><Input label={i === 0 ? 'ODP / face' : undefined} type="number" min={0} value={t.odp} onChange={e => set({ odp: e.target.value })} /></div>
                  <div className="col-span-3"><Input label={i === 0 ? 'TM / face' : undefined} type="number" min={0} value={t.tm} onChange={e => set({ tm: e.target.value })} /></div>
                  <div className="col-span-1"><Input label={i === 0 ? 'Faces' : undefined} type="number" min={1} value={t.faces} onChange={e => set({ faces: e.target.value })} /></div>
                  <div className="col-span-1 pb-1"><IconButton label="Supprimer" onClick={() => setTaxes(x => x.filter((_, j) => j !== i))}><Trash2 className="size-4 text-bad" /></IconButton></div>
                </div>)
            })}</div>
          </Card>}

          {type === 'LOCATION_IMPRESSION' && <Card className="grid gap-3 p-4 sm:grid-cols-2"><Input label="Titre impression" value={en.impressionTitre} onChange={e => setEn({ ...en, impressionTitre: e.target.value })} placeholder="2 campagnes : teaser & révélation" /><Input label="Titre pose / dépose" value={en.poseTitre} onChange={e => setEn({ ...en, poseTitre: e.target.value })} /><div className="sm:col-span-2"><Textarea label="Détail de la pose (villes, nombre de faces…)" rows={2} value={en.poseDescription} onChange={e => setEn({ ...en, poseDescription: e.target.value })} /></div></Card>}
          {type === 'IMPRESSION' && <Card className="p-4"><Textarea label="Description du visuel (emplacement, format…)" rows={3} value={en.impressionDescription} onChange={e => setEn({ ...en, impressionDescription: e.target.value })} />
            <div className="mb-2 mt-3 flex items-center justify-between"><h3 className="text-sm font-bold">Déductions (pose déjà facturée, remise…)</h3><Button size="sm" variant="secondary" icon={<Plus className="size-3.5" />} onClick={() => setAjust(a => [...a, { libelle: '', montant: '' }])}>Déduction</Button></div>
            <div className="space-y-2">{ajust.map((a, i) => (<div key={i} className="grid grid-cols-12 items-end gap-2"><div className="col-span-7"><Input value={a.libelle} placeholder="Libellé" onChange={e => setAjust(x => x.map((y, j) => j === i ? { ...y, libelle: e.target.value } : y))} /></div><div className="col-span-4"><Input type="number" min={0} value={a.montant} placeholder="Montant" onChange={e => setAjust(x => x.map((y, j) => j === i ? { ...y, montant: e.target.value } : y))} /></div><div className="col-span-1 pb-1"><IconButton label="Supprimer" onClick={() => setAjust(x => x.filter((_, j) => j !== i))}><Trash2 className="size-4 text-bad" /></IconButton></div></div>))}</div></Card>}

          {(Object.keys(TITRES) as Bloc[]).filter(b => def.blocs.includes(b)).map(b => (
            <Card key={b} className="p-4">
              <div className="mb-2 flex items-center justify-between"><h3 className="text-sm font-bold">{TITRES[b]}</h3><Button size="sm" variant="secondary" icon={<Plus className="size-3.5" />} onClick={() => setBlocs(s => ({ ...s, [b]: [...s[b], vide()] }))}>Ligne</Button></div>
              {!blocs[b].length && <p className="py-2 text-xs text-muted">Aucune ligne.</p>}
              <div className="space-y-2">{blocs[b].map((l, i) => (
                <div key={i} className="grid grid-cols-12 items-end gap-2">
                  <div className="col-span-6"><Input label={i === 0 ? 'Libellé' : undefined} value={l.libelle} onChange={e => patch(b, i, { libelle: e.target.value })} placeholder="Ex. Face 4x3" /></div>
                  <div className="col-span-3"><Input label={i === 0 ? 'Prix unitaire' : undefined} type="number" min={0} value={l.prixUnitaire} onChange={e => patch(b, i, { prixUnitaire: e.target.value })} /></div>
                  <div className="col-span-2"><Input label={i === 0 ? 'Quantité' : undefined} type="number" min={0} step="0.5" value={l.quantite} onChange={e => patch(b, i, { quantite: e.target.value })} /></div>
                  <div className="col-span-1 pb-1"><IconButton label="Supprimer" onClick={() => setBlocs(s => ({ ...s, [b]: s[b].filter((_, j) => j !== i) }))}><Trash2 className="size-4 text-bad" /></IconButton></div>
                </div>))}</div>
            </Card>))}
        </div>

        <Card className="h-fit p-4 lg:sticky lg:top-4">
          <h3 className="mb-2 text-sm font-bold">Récapitulatif</h3>
          {!res ? <p className="py-6 text-center text-xs text-muted">{vide_ ? 'Complétez le document pour voir les montants.' : 'Calcul…'}</p> : <div className="space-y-3 text-sm">
            {(Object.entries(res.blocs) as [Bloc, BlocProforma][]).map(([k, b]) => (
              <div key={k} className="rounded-xl bg-surface-2 p-3">
                <p className="mb-1 text-[11px] font-bold uppercase tracking-wider text-muted">{k}</p>
                <R k="Total HT" v={b.totalHt} />{b.remise > 0 && <R k="Remise" v={-b.remise} />}<R k="TVA 18 %" v={b.tva} />{b.tsp > 0 && <R k="TSP 3 %" v={b.tsp} />}<R k="TTC" v={b.ttc} strong />
              </div>))}
            {res.taxes && <div className="rounded-xl bg-surface-2 p-3"><p className="mb-1 text-[11px] font-bold uppercase tracking-wider text-muted">Taxes ODP & TM</p>{res.taxes.villes.map(v => <R key={v.ville} k={v.ville} v={v.total} />)}<R k="Total taxes" v={res.taxes.total} strong /></div>}
            <div className="flex items-center justify-between border-t border-line pt-3 text-base font-extrabold"><span>Total général TTC</span><span className="tabular-nums text-brand">{fmtFCFA(res.totalGeneralTtc)}</span></div>
          </div>}
          {incomplet && <p className="mt-3 text-[11px] text-warn">Choisissez un client pour pouvoir enregistrer.</p>}
        </Card>
      </div>
    </>
  )
}
const R = ({ k, v, strong }: { k: string; v: number; strong?: boolean }) => <div className={`flex justify-between py-0.5 ${strong ? 'font-bold' : 'text-muted'}`}><span>{k}</span><span className="tabular-nums">{fmtFCFA(v)}</span></div>
