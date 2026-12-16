import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Database, Pencil, Plus, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { API_URL, tokens } from '@/lib/api'
import { useAuth } from '@/lib/auth'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { DataTable, type Column } from '../../components/ui/DataTable'
import { Input } from '../../components/ui/Field'
import { ErrorState, PageHeader } from '../../components/ui/misc'
import { ConfirmDialog, Modal } from '../../components/ui/Modal'
import { useToast } from '../../components/ui/Toast'

interface Champ { cle: string; label: string; type?: 'text' | 'number' }
interface Ref { slug: string; label: string; aide: string; champs: Champ[] }
const LIB: Champ[] = [{ cle: 'libelle', label: 'Libellé' }, { cle: 'code', label: 'Code' }]
const REFS: Ref[] = [
  { slug: 'taille', label: 'Tailles / formats', aide: 'Dimensions des panneaux (ex. 12 m², 4 x 3 m).', champs: [{ cle: 'dimension', label: 'Dimension' }, { cle: 'code', label: 'Code' }] },
  { slug: 'illumination', label: 'Éclairages', aide: 'Rétro-éclairé, non éclairé…', champs: LIB },
  { slug: 'type', label: 'Types de panneau', aide: 'Familles de supports.', champs: LIB },
  { slug: 'soustype', label: 'Sous-types', aide: 'Précisions sur le type de support.', champs: LIB },
  { slug: 'zone', label: 'Zones', aide: 'Zones géographiques commerciales.', champs: [...LIB, { cle: 'zoom', label: 'Zoom carte', type: 'number' }, { cle: 'centreLat', label: 'Latitude du centre' }, { cle: 'centreLng', label: 'Longitude du centre' }] },
  { slug: 'localite', label: 'Localités', aide: 'Quartiers et localités.', champs: [{ cle: 'libelle', label: 'Libellé' }] },
  { slug: 'taxe', label: 'Taxes', aide: 'Taxes applicables aux panneaux.', champs: [{ cle: 'libelle', label: 'Libellé' }, { cle: 'pourcent', label: 'Taux (%)' }] },
  { slug: 'orientation', label: 'Orientations', aide: 'Orientation des faces.', champs: LIB },
  { slug: 'substrat', label: 'Substrats', aide: 'Supports d\'impression.', champs: LIB },
  { slug: 'superficie', label: 'Superficies', aide: 'Catégories de superficie.', champs: LIB },
  { slug: 'specification', label: 'Spécifications', aide: 'Caractéristiques techniques.', champs: LIB },
  { slug: 'typeclient', label: 'Types de client', aide: 'Entreprise, particulier, institution…', champs: LIB },
  { slug: 'civilite', label: 'Civilités', aide: 'M., Mme…', champs: LIB },
  { slug: 'fonction', label: 'Fonctions', aide: 'Fonctions des contacts.', champs: LIB },
  { slug: 'genre', label: 'Genres', aide: '', champs: LIB },
]
type Ligne = Record<string, unknown> & { id: number }

async function appel(path: string, init: RequestInit = {}) {
  const res = await fetch(`${API_URL}${path}`, { ...init, headers: { Authorization: `Bearer ${tokens.access}`, ...(init.body instanceof FormData ? {} : { 'Content-Type': 'application/json' }) } })
  const data = await res.json().catch(() => null)
  if (!res.ok || (data && typeof data.code === 'number' && data.code >= 300)) throw new Error(data?.message || data?.errors?.[0] || 'Opération impossible (valeur peut-être utilisée ailleurs).')
  return data
}

/** Écran unique pour toutes les données de référence historiques (listes déroulantes de l'application). */
export function ReferentielsPage() {
  const toast = useToast(), qc = useQueryClient(), { user: me } = useAuth()
  const [slug, setSlug] = useState(REFS[0].slug)
  const ref = REFS.find(r => r.slug === slug)!
  const list = useQuery({ queryKey: ['ref', slug], queryFn: async () => ((await appel(`/${slug}/`)).data ?? []) as Ligne[] })
  const [edit, setEdit] = useState<Ligne | 'nouveau' | null>(null), [suppr, setSuppr] = useState<Ligne | null>(null)
  const del = useMutation({
    mutationFn: (l: Ligne) => appel(`/${slug}/delete/${l.id}`, { method: 'DELETE' }),
    onSuccess: () => { toast.success('Supprimé.'); qc.invalidateQueries({ queryKey: ['ref', slug] }); setSuppr(null) }, onError: e => { toast.error(e); setSuppr(null) },
  })
  const columns: Column<Ligne>[] = [
    ...ref.champs.map(c => ({ key: c.cle, header: c.label, cell: (l: Ligne) => <span className={c.cle === 'code' ? 'font-mono text-xs' : 'font-medium'}>{String(l[c.cle] ?? '—')}</span> })),
    { key: 'act', header: 'Actions', align: 'right', cell: l => <div className="flex justify-end gap-2"><Button size="sm" variant="secondary" icon={<Pencil className="size-3.5" />} onClick={() => setEdit(l)}>Modifier</Button>
      <Button size="sm" variant="secondary" icon={<Trash2 className="size-3.5" />} onClick={() => setSuppr(l)}>Supprimer</Button></div> },
  ]
  return (
    <>
      <PageHeader icon={<Database className="size-5" />} title="Référentiels" subtitle="Toutes les listes de l'application (formats, éclairages, zones, taxes…) à gérer en un seul endroit."
        actions={<Button icon={<Plus className="size-4" />} onClick={() => setEdit('nouveau')}>Ajouter</Button>} />
      <div className="grid gap-4 lg:grid-cols-[260px_1fr]">
        <Card className="h-fit p-2"><nav aria-label="Référentiels">{REFS.map(r => (
          <button key={r.slug} type="button" onClick={() => setSlug(r.slug)} className={`block w-full rounded-lg px-3 py-2 text-left text-sm font-semibold ${r.slug === slug ? 'bg-[#1b3b6f] text-white' : 'text-fg hover:bg-surface-2'}`}>{r.label}</button>))}</nav></Card>
        <Card>
          <div className="border-b border-line p-4"><h2 className="text-sm font-bold">{ref.label}</h2>{ref.aide && <p className="text-xs text-muted">{ref.aide}</p>}</div>
          {list.isError ? <div className="p-5"><ErrorState error={list.error} /></div> : <DataTable columns={columns} rows={list.data} rowKey={l => l.id} loading={list.isLoading} empty="Aucune valeur." />}
        </Card>
      </div>
      {edit && <RefForm key={slug} ref_={ref} ligne={edit === 'nouveau' ? null : edit} userId={me?.id} onClose={() => setEdit(null)} />}
      <ConfirmDialog open={!!suppr} onClose={() => setSuppr(null)} danger title="Supprimer cette valeur ?" confirmLabel="Supprimer" loading={del.isPending} message="Impossible si elle est utilisée par des panneaux." onConfirm={() => suppr && del.mutate(suppr)} />
    </>
  )
}

function RefForm({ ref_, ligne, userId, onClose }: { ref_: Ref; ligne: Ligne | null; userId?: number; onClose: () => void }) {
  const toast = useToast(), qc = useQueryClient()
  const [v, setV] = useState<Record<string, string>>(Object.fromEntries(ref_.champs.map(c => [c.cle, String(ligne?.[c.cle] ?? '')])))
  const m = useMutation({
    mutationFn: () => { const fd = new FormData(); Object.entries(v).forEach(([k, x]) => fd.append(k, x)); fd.append('userUpdate', String(userId ?? '')); return appel(ligne ? `/${ref_.slug}/update/${ligne.id}` : `/${ref_.slug}/create`, { method: 'POST', body: fd }) },
    onSuccess: () => { toast.success('Enregistré.'); qc.invalidateQueries({ queryKey: ['ref', ref_.slug] }); onClose() }, onError: toast.error,
  })
  return (
    <Modal open onClose={onClose} size="md" title={`${ligne ? 'Modifier' : 'Ajouter'} — ${ref_.label}`}
      footer={<><Button variant="secondary" onClick={onClose}>Annuler</Button><Button loading={m.isPending} onClick={() => m.mutate()}>Enregistrer</Button></>}>
      <div className="grid gap-4 sm:grid-cols-2">{ref_.champs.map(c => <Input key={c.cle} label={c.label} type={c.type ?? 'text'} value={v[c.cle]} onChange={e => setV(s => ({ ...s, [c.cle]: e.target.value }))} />)}</div>
    </Modal>
  )
}
