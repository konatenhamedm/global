import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Archive, Camera, Trash2, FileSpreadsheet, MonitorSmartphone, Plus, Presentation, Settings2, Upload } from 'lucide-react'
import { useEffect, useRef, useState } from 'react'
import { api, type Page } from '@/lib/api'
import { ETAT_PANNEAU, fmtFCFA, todayIso } from '@/lib/format'
import type { EtatPanneau, FacePanneau, Panneau, PhotoPanneau } from '@/lib/types'
import { useReseaux, useVilles } from '@/lib/queries'
import { Tabs } from '../../components/ui/Tabs'
import { PositionPicker } from '../../components/PositionPicker'
import { uploadUrl } from '@/lib/media'
import { useAuth } from '@/lib/auth'
import { Badge, StatusBadge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { DataTable, Pagination, type Column } from '../../components/ui/DataTable'
import { Input, Select } from '../../components/ui/Field'
import { ErrorState, FilterBar, PageHeader } from '../../components/ui/misc'
import { ConfirmDialog, Modal } from '../../components/ui/Modal'
import { useToast } from '../../components/ui/Toast'
import { PanneauImage } from '../../components/PanneauImage'

export function PanneauxPage() {
  const toast = useToast(), qc = useQueryClient()
  const { hasRole } = useAuth(), dir = hasRole('ROLE_DIRECTION')
  const [q, setQ] = useState(''), [cat, setCat] = useState(''), [etat, setEtat] = useState(''), [date, setDate] = useState(todayIso()), [page, setPage] = useState(1), [pageSize, setPageSize] = useState(20)
  const reseaux = useReseaux().data ?? []
  const [fiche, setFiche] = useState<Panneau | 'nouveau' | null>(null), [detail, setDetail] = useState<Panneau | null>(null)
  const fichier = useRef<HTMLInputElement>(null)
  const list = useQuery({ queryKey: ['panneaux', q, cat, etat, date, page, pageSize], queryFn: () => api.get<Page<Panneau>>('/gestion/panneaux', { q, reseau: cat, etat, date, page, pageSize }), placeholderData: keepPreviousData })
  const ppt = useMutation({ mutationFn: (c: string) => api.download('/gestion/exports/panneaux-disponibles.pptx', { reseau: c, date }, 'Panneaux-disponibles.pptx'), onError: toast.error })
  const importer = useMutation({
    mutationFn: (f: File) => { const fd = new FormData(); fd.append('fichier', f); return api.post<{ importes?: number; erreurs?: unknown[] }>('/gestion/imports/panneaux', fd) },
    onSuccess: r => { toast.success(`Import terminé${r.importes != null ? ` : ${r.importes} fiche(s)` : ''}.`); qc.invalidateQueries({ queryKey: ['panneaux'] }) }, onError: toast.error,
  })
  const columns: Column<Panneau>[] = [
    { key: 'img', header: 'Photo', cell: p => <PanneauImage photo={p.photo} alt={p.reference} className="h-12 w-[72px]" /> },
    { key: 'r', header: 'Référence', cell: p => <span className="font-mono text-xs font-bold text-brand">{p.reference}</span> },
    { key: 'l', header: 'Emplacement', cell: p => <div><div className="font-semibold">{p.commune ?? '—'}</div><div className="text-[11px] text-muted">{p.localisation}</div></div> },
    { key: 'f', header: 'Format', cell: p => <span className="text-xs">{[p.format, p.eclairage].filter(Boolean).join(' · ') || '—'}</span> },
    { key: 'c', header: 'Réseau', cell: p => p.reseau ? <Badge tone="brand">{p.reseauLibelle ?? p.reseau}</Badge> : <Badge tone="neutral">Non classé</Badge> },
    { key: 't', header: 'Tarif / mois HT', align: 'right', cell: p => <span className="tabular-nums">{fmtFCFA(p.tarifMensuelHt)}</span> },
    ...(dir ? [{ key: 'co', header: 'Coût / mois', align: 'right' as const, cell: (p: Panneau) => <span className="tabular-nums text-muted">{p.fiche ? fmtFCFA(p.fiche.coutMensuel) : '—'}</span> }] : []),
    { key: 'e', header: 'État', cell: p => <StatusBadge status={p.etat} map={ETAT_PANNEAU} /> },
    ...(dir ? [{ key: 'act', header: 'Actions', align: 'right' as const, cell: (p: Panneau) => <Button size="sm" variant="secondary" icon={<Settings2 className="size-3.5" />} onClick={e => { e?.stopPropagation?.(); setFiche(p) }}>Modifier</Button> }] : []),
  ]
  return (
    <>
      <PageHeader icon={<MonitorSmartphone className="size-5" />} title="Panneaux" count={list.data?.count} subtitle="Parc de faces, état à une date donnée, catalogue des disponibilités à envoyer aux clients."
        actions={dir && <><Button icon={<Plus className="size-4" />} onClick={() => setFiche('nouveau')}>Nouveau panneau</Button><input ref={fichier} type="file" accept=".xlsx,.xls,.csv" hidden onChange={e => { const f = e.target.files?.[0]; if (f) importer.mutate(f); e.target.value = '' }} />
          <Button variant="secondary" icon={<Upload className="size-4" />} loading={importer.isPending} onClick={() => fichier.current?.click()}>Importer Excel</Button></>} />
      <Card className="mb-4 p-4">
        <p className="mb-2 flex items-center gap-2 text-sm font-bold"><Presentation className="size-4 text-brand" />PowerPoint des panneaux disponibles au {date.split('-').reverse().join('/')}</p>
        <div className="flex flex-wrap gap-2">{reseaux.filter(r => r.actif).map(r => <Button key={r.code} size="sm" variant="secondary" icon={<FileSpreadsheet className="size-3.5" />} loading={ppt.isPending && ppt.variables === r.code} onClick={() => ppt.mutate(r.code)}>{r.libelle}</Button>)}{!reseaux.length && <p className="text-sm text-muted">Aucun réseau : créez-en dans Paramétrage → Réseaux.</p>}</div>
      </Card>
      <Card>
        <FilterBar>
          <Input label="Recherche" placeholder="Référence, commune…" value={q} onChange={e => { setQ(e.target.value); setPage(1) }} wrapperClassName="min-w-[220px]" />
          <Select label="Réseau" value={cat} onChange={e => { setCat(e.target.value); setPage(1) }}><option value="">Tous</option>{reseaux.map(r => <option key={r.code} value={r.code}>{r.libelle}</option>)}</Select>
          <Select label="État" value={etat} onChange={e => { setEtat(e.target.value); setPage(1) }}><option value="">Tous</option>{(Object.keys(ETAT_PANNEAU) as EtatPanneau[]).map(k => <option key={k} value={k}>{ETAT_PANNEAU[k].label}</option>)}</Select>
          <Input label="État au" type="date" value={date} onChange={e => { setDate(e.target.value || todayIso()); setPage(1) }} />
        </FilterBar>
        {list.isError ? <div className="p-5"><ErrorState error={list.error} /></div> : <DataTable columns={columns} rows={list.data?.results} rowKey={p => p.id} loading={list.isLoading} onRowClick={setDetail} empty="Aucun panneau." />}
        <Pagination page={page} count={list.data?.count ?? 0} pageSize={pageSize} onPage={setPage} onPageSize={n => { setPageSize(n); setPage(1) }} />
      </Card>
      {detail && <PanneauDetail p={detail} onClose={() => setDetail(null)} onFiche={dir ? () => { setFiche(detail); setDetail(null) } : undefined} />}
      {fiche && <PanneauForm p={fiche === 'nouveau' ? null : fiche} onClose={() => setFiche(null)} />}
    </>
  )
}

interface Ref { id: number; dimension?: string; libelle?: string }
const useRef_ = (slug: string) => useQuery({ queryKey: ['ref', slug], queryFn: async () => (await api.get<{ data: Ref[] }>(`/${slug}/`)).data, staleTime: 5 * 60_000 })

/** Création / modification d'un panneau : identification (catalogue) et tarif & coûts, en deux onglets. */
function PanneauForm({ p, onClose }: { p: Panneau | null; onClose: () => void }) {
  const toast = useToast(), qc = useQueryClient()
  const reseaux = useReseaux().data ?? [], tailles = useRef_('taille').data ?? [], eclairages = useRef_('illumination').data ?? []
  const f = p?.fiche
  const [onglet, setOnglet] = useState<'id' | 'geo' | 'faces' | 'cout'>('id'), [archiver, setArchiver] = useState(false)
  const villes = useVilles().data ?? []
  const [refAuto, setRefAuto] = useState(!p), [refCalc, setRefCalc] = useState(false)
  const [v, setV] = useState({ reference: p?.reference ?? '', reseau: p?.reseau ?? '', commune: p?.commune ?? '', localisation: p?.localisation ?? '', tailleId: p?.tailleId ? String(p.tailleId) : '', illuminationId: p?.illuminationId ? String(p.illuminationId) : '',
    surfaceM2: String(f?.surfaceM2 ?? ''), gpsLat: p?.gpsLat ?? '', gpsLong: p?.gpsLong ?? '', tarifMensuelHt: String(p?.tarifMensuelHt ?? 0), loyerLandlordMensuel: String(f?.loyerLandlordMensuel ?? 0), taxeOdpMensuelle: String(f?.taxeOdpMensuelle ?? 0),
    taxeMunicipaleParM2: String(f?.taxeMunicipaleParM2 ?? 0), electriciteMensuelle: String(f?.electriciteMensuelle ?? 0), taxeFonciereMensuelle: String(f?.taxeFonciereMensuelle ?? 0) })
  const [faces, setFaces] = useState<FacePanneau[]>(p?.faces ?? [])
  const majFace = (i: number, patch: Partial<FacePanneau>) => setFaces(fs => fs.map((x, j) => (j === i ? { ...x, ...patch } : x)))
  const ajouterFace = () => setFaces(fs => [...fs, { numFace: String.fromCharCode(65 + (fs.length % 26)), prix: Number(v.tarifMensuelHt) || 0, etat: 'Libre', legende: null }])
  const set = (k: keyof typeof v) => (e: { target: { value: string } }) => setV(s => ({ ...s, [k]: e.target.value }))
  /** Référence automatique : préfixe habituel du réseau (déduit des références existantes) + numéro suivant sur 3 chiffres. */
  useEffect(() => {
    if (!refAuto || p || !v.reseau) return
    let annule = false
    setRefCalc(true)
    api.get<Page<Panneau>>('/gestion/panneaux', { reseau: v.reseau, pageSize: 200 }).then(r => {
      if (annule) return
      const freq = new Map<string, number>(); let max = 0
      for (const x of r.results) { const m = /^(.*?)(\d+)$/.exec(x.reference); if (m) { freq.set(m[1], (freq.get(m[1]) ?? 0) + 1); max = Math.max(max, Number(m[2])) } }
      const prefixe = [...freq].sort((a, b) => b[1] - a[1])[0]?.[0] ?? `${v.reseau.replace(/[^A-Z0-9]/gi, '').slice(0, 3).toUpperCase()}-`
      setV(x => ({ ...x, reference: `${prefixe}${String(max + 1).padStart(3, '0')}` }))
    }).finally(() => !annule && setRefCalc(false))
    return () => { annule = true }
  }, [refAuto, v.reseau]) // eslint-disable-line react-hooks/exhaustive-deps
  const num = (x: string) => (x === '' ? null : Number(x))
  const m = useMutation({
    mutationFn: () => {
      const body = { ...v, tailleId: num(v.tailleId), illuminationId: num(v.illuminationId), surfaceM2: num(v.surfaceM2), tarifMensuelHt: Number(v.tarifMensuelHt), loyerLandlordMensuel: Number(v.loyerLandlordMensuel), taxeOdpMensuelle: Number(v.taxeOdpMensuelle),
        taxeMunicipaleParM2: Number(v.taxeMunicipaleParM2), electriciteMensuelle: Number(v.electriciteMensuelle), taxeFonciereMensuelle: Number(v.taxeFonciereMensuelle), gpsLat: v.gpsLat || null, gpsLong: v.gpsLong || null, faces: faces.map(x => ({ ...x, prix: Number(x.prix) || 0 })) }
      return p ? api.put(`/gestion/panneaux/${p.id}`, body) : api.post('/gestion/panneaux', body)
    },
    onSuccess: () => { toast.success(p ? 'Panneau enregistré.' : 'Panneau créé.'); for (const k of ['panneaux', 'panneaux-select', 'rentabilite', 'reseaux']) qc.invalidateQueries({ queryKey: [k] }); onClose() }, onError: e => { toast.error(e); if (!v.reference || !v.reseau) setOnglet('id') },
  })
  const arch = useMutation({
    mutationFn: () => api.del(`/gestion/panneaux/${p!.id}`),
    onSuccess: () => { toast.success('Panneau archivé.'); for (const k of ['panneaux', 'panneaux-select', 'reseaux']) qc.invalidateQueries({ queryKey: [k] }); onClose() }, onError: toast.error,
  })
  return (
    <>
      <Modal open onClose={onClose} size="2xl" title={p ? `Modifier — ${p.reference}` : 'Nouveau panneau'} description="Le panneau est ajouté au catalogue (partagé avec le site public) et rattaché à un réseau."
        footer={<>{p && <Button variant="secondary" icon={<Archive className="size-4" />} onClick={() => setArchiver(true)}>Archiver</Button>}<Button variant="secondary" onClick={onClose}>Annuler</Button><Button loading={m.isPending} onClick={() => m.mutate()}>Enregistrer</Button></>}>
        <Tabs value={onglet} onChange={setOnglet} className="mb-5" tabs={[{ key: 'id', label: 'Identification' }, { key: 'geo', label: 'Localisation & GPS' }, { key: 'faces', label: `Faces & prix${faces.length ? ` (${faces.length})` : ''}` }, { key: 'cout', label: 'Tarif & coûts mensuels' }]} />
        {onglet === 'id' ? (
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Select label="Réseau *" value={v.reseau} onChange={set('reseau')}><option value="">Choisir un réseau…</option>{reseaux.map(r => <option key={r.code} value={r.code}>{r.libelle}</option>)}</Select>
            <div className="sm:col-span-1 lg:col-span-2">
              <div className="mb-1.5 flex items-center justify-between gap-2">
                <span className="text-[13px] font-medium">Référence *</span>
                {!p && <div className="inline-flex overflow-hidden rounded-lg border border-line text-xs font-semibold">
                  {([true, false] as const).map(a => <button key={String(a)} type="button" onClick={() => setRefAuto(a)} className={`px-2.5 py-1 ${refAuto === a ? 'bg-brand text-white' : 'bg-surface text-muted hover:bg-surface-2'}`}>{a ? 'Automatique' : 'Saisie manuelle'}</button>)}</div>}
              </div>
              <Input value={v.reference} onChange={set('reference')} readOnly={refAuto && !p} placeholder={refAuto && !p ? (v.reseau ? 'Génération…' : 'Choisissez d’abord un réseau') : 'ex. GF-013'}
                hint={refAuto && !p ? (refCalc ? 'Calcul du prochain numéro…' : v.reseau ? 'Prochain numéro libre du réseau — vous pouvez passer en saisie manuelle.' : undefined) : undefined} />
            </div>
            <Select label="Format (taille)" value={v.tailleId} onChange={set('tailleId')}><option value="">—</option>{tailles.map(t => <option key={t.id} value={t.id}>{t.dimension}</option>)}</Select>
            <Select label="Éclairage" value={v.illuminationId} onChange={set('illuminationId')}><option value="">—</option>{eclairages.map(t => <option key={t.id} value={t.id}>{t.libelle}</option>)}</Select>
            <Input label="Surface (m²)" type="number" min={0} step="0.01" value={v.surfaceM2} onChange={set('surfaceM2')} />
            <p className="text-xs text-muted sm:col-span-2 lg:col-span-3">Le lieu d’implantation et la position GPS se renseignent dans l’onglet « Localisation & GPS ».</p>
          </div>
        ) : onglet === 'geo' ? (
          <div className="grid gap-4 sm:grid-cols-2">
            <div>
              <Input label="Commune / ville" list="villes-ref" value={v.commune} onChange={set('commune')} placeholder="Choisir ou saisir une commune" />
              <datalist id="villes-ref">{villes.map(x => <option key={x.id} value={x.nom} />)}</datalist>
            </div>
            <Input label="Localisation précise" value={v.localisation} onChange={set('localisation')} placeholder="Boulevard, carrefour, repère…" />
            <div className="sm:col-span-2"><p className="mb-1.5 text-[13px] font-medium">Position GPS</p>
              <PositionPicker lat={v.gpsLat} lng={v.gpsLong} onChange={(la, lo) => setV(x => ({ ...x, gpsLat: la, gpsLong: lo }))} /></div>
          </div>
        ) : onglet === 'faces' ? (
          <div className="space-y-3">
            <div className="flex items-center justify-between gap-3">
              <p className="text-xs text-muted">Chaque face se loue séparément, avec son propre prix mensuel HT. Sans face, le panneau est loué au tarif global (onglet « Tarif & coûts »).</p>
              <Button variant="secondary" icon={<Plus className="size-4" />} onClick={ajouterFace}>Ajouter une face</Button>
            </div>
            {faces.length === 0 ? <div className="rounded-xl border border-dashed border-line p-8 text-center text-sm text-muted">Aucune face pour l’instant.</div> : (
              <div className="space-y-2.5">
                {faces.map((x, i) => (
                  <div key={x.id ?? `n${i}`} className="grid items-end gap-3 rounded-xl border border-line p-3 sm:grid-cols-[90px_1fr_150px_1.4fr_auto]">
                    <Input label="Face" value={x.numFace} onChange={e => majFace(i, { numFace: e.target.value })} placeholder="A" />
                    <Input label="Prix / mois HT" type="number" min={0} value={String(x.prix)} onChange={e => majFace(i, { prix: Number(e.target.value) })} />
                    <Select label="État" value={x.etat} onChange={e => majFace(i, { etat: e.target.value as FacePanneau['etat'] })}><option value="Libre">Libre</option><option value="Reserve">Réservée</option><option value="Encours">En cours</option></Select>
                    <Input label="Légende" value={x.legende ?? ''} onChange={e => majFace(i, { legende: e.target.value || null })} placeholder="ex. Sens centre-ville" />
                    <Button variant="secondary" aria-label="Retirer la face" icon={<Trash2 className="size-4" />} onClick={() => setFaces(fs => fs.filter((_, j) => j !== i))} />
                  </div>))}
                <p className="text-right text-xs text-muted">{faces.length} face{faces.length > 1 ? 's' : ''} · total {fmtFCFA(faces.reduce((t, x) => t + (Number(x.prix) || 0), 0))} / mois HT</p>
              </div>)}
          </div>
        ) : (
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Input label="Tarif location / mois HT" type="number" min={0} value={v.tarifMensuelHt} onChange={set('tarifMensuelHt')} />
            <Input label="Loyer propriétaire / mois" type="number" min={0} value={v.loyerLandlordMensuel} onChange={set('loyerLandlordMensuel')} />
            <Input label="Taxe ODP / mois" type="number" min={0} value={v.taxeOdpMensuelle} onChange={set('taxeOdpMensuelle')} />
            <Input label="Taxe municipale / m²" type="number" min={0} step="0.01" value={v.taxeMunicipaleParM2} onChange={set('taxeMunicipaleParM2')} />
            <Input label="Électricité / mois" type="number" min={0} value={v.electriciteMensuelle} onChange={set('electriciteMensuelle')} />
            <Input label="Taxe foncière / mois" type="number" min={0} value={v.taxeFonciereMensuelle} onChange={set('taxeFonciereMensuelle')} />
            <p className="text-xs text-muted sm:col-span-2 lg:col-span-3">Ces montants servent au calcul de rentabilité et ne sont visibles que par la direction.</p>
          </div>
        )}
      </Modal>
      <ConfirmDialog open={archiver} onClose={() => setArchiver(false)} danger title="Archiver ce panneau ?" message="Il disparaîtra du parc et du site public. Les contrats existants sont conservés." confirmLabel="Archiver" loading={arch.isPending} onConfirm={() => arch.mutate()} />
    </>
  )
}

/** Fiche d'identification : photo principale, images des faces, remplacement de la photo (opération). */
function PanneauDetail({ p, onClose, onFiche }: { p: Panneau; onClose: () => void; onFiche?: () => void }) {
  const toast = useToast(), qc = useQueryClient()
  const { hasRole } = useAuth()
  const fichier = useRef<HTMLInputElement>(null)
  const photos = useQuery({ queryKey: ['panneau-photos', p.id], queryFn: () => api.get<PhotoPanneau[]>(`/gestion/panneaux/${p.id}/photos`) })
  const [choix, setChoix] = useState(0)
  const envoyer = useMutation({
    mutationFn: (f: File) => { const fd = new FormData(); fd.append('fichier', f); return api.post(`/gestion/panneaux/${p.id}/photo`, fd) },
    onSuccess: () => { toast.success('Photo du panneau enregistrée.'); setChoix(0); qc.invalidateQueries({ queryKey: ['panneau-photos', p.id] }); qc.invalidateQueries({ queryKey: ['panneaux'] }); qc.invalidateQueries({ queryKey: ['panneaux-select'] }) },
    onError: toast.error,
  })
  const liste = photos.data ?? []
  const courante = liste[choix]
  return (
    <Modal open onClose={onClose} size="3xl" title={p.reference} description={[p.commune, p.localisation].filter(Boolean).join(' — ')}
      footer={<>{hasRole('ROLE_OPERATION') && <>
        <input ref={fichier} type="file" accept="image/jpeg,image/png,image/webp" hidden onChange={e => { const f = e.target.files?.[0]; if (f) envoyer.mutate(f); e.target.value = '' }} />
        <Button variant="secondary" icon={<Camera className="size-4" />} loading={envoyer.isPending} onClick={() => fichier.current?.click()}>{liste.length ? 'Remplacer la photo' : 'Ajouter une photo'}</Button></>}
        {onFiche && <Button icon={<Settings2 className="size-4" />} onClick={onFiche}>Modifier / coûts</Button>}</>}>
      <div className="grid gap-5 md:grid-cols-[1.4fr_1fr]">
        <div>
          <div className="aspect-[3/2] overflow-hidden rounded-xl bg-surface-2 ring-1 ring-line">
            {photos.isLoading ? <div className="skeleton size-full" /> : <PanneauImage photo={courante?.photo ?? p.photo} alt={p.reference} className="size-full !rounded-none ring-0" />}
          </div>
          {courante && <p className="mt-1.5 text-xs text-muted">{courante.legende}</p>}
          {liste.length > 1 && <div className="mt-3 flex flex-wrap gap-2">{liste.map((x, i) => (
            <button key={x.photo} type="button" onClick={() => setChoix(i)} aria-label={x.legende} className={`overflow-hidden rounded-lg ring-2 ${i === choix ? 'ring-brand' : 'ring-transparent hover:ring-line'}`}>
              <img src={uploadUrl(x.photo) ?? ''} alt="" loading="lazy" className="h-14 w-20 object-cover" /></button>))}</div>}
        </div>
        <dl className="space-y-2.5 text-sm">
          {[['Réseau', p.reseauLibelle ?? 'Non classé'], ['Format', p.format ?? '—'], ['Éclairage', p.eclairage ?? '—'], ['Tarif / mois HT', fmtFCFA(p.tarifMensuelHt)]].map(([k, v]) => (
            <div key={k} className="flex justify-between gap-3 border-b border-line pb-2"><dt className="text-muted">{k}</dt><dd className="text-right font-semibold">{v}</dd></div>))}
          <div className="flex items-center justify-between gap-3"><dt className="text-muted">État</dt><dd><StatusBadge status={p.etat} map={ETAT_PANNEAU} /></dd></div>
          {!!p.faces?.length && <div className="pt-2"><dt className="mb-1.5 text-muted">Faces</dt>{p.faces.map(x => (
            <dd key={x.id} className="flex justify-between gap-3 py-0.5"><span>Face {x.numFace}{x.legende ? <span className="text-muted"> — {x.legende}</span> : null}</span><span className="font-semibold">{fmtFCFA(x.prix)}</span></dd>))}</div>}
        </dl>
      </div>
    </Modal>
  )
}
