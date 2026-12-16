import 'leaflet/dist/leaflet.css'
import { useQuery } from '@tanstack/react-query'
import L from 'leaflet'
import { Crosshair, Map as MapIcon, X } from 'lucide-react'
import { useEffect, useMemo, useState } from 'react'
import { Circle, MapContainer, Marker, Popup, TileLayer, useMap, useMapEvents } from 'react-leaflet'
import { api, type Page } from '@/lib/api'
import { ETAT_PANNEAU, fmtFCFA } from '@/lib/format'
import { useReseaux } from '@/lib/queries'
import { uploadUrl } from '@/lib/media'
import type { EtatPanneau, Panneau } from '@/lib/types'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { Select } from '../../components/ui/Field'
import { PageHeader } from '../../components/ui/misc'

const COULEUR: Record<EtatPanneau, string> = { LIBRE: '#16a34a', RESERVE: '#e0a526', OCCUPE: '#1b3b6f' }
const icone = (etat: EtatPanneau, choisi = false) => L.divIcon({
  className: '', iconSize: [30, 38], iconAnchor: [15, 36], popupAnchor: [0, -32],
  html: `<svg width="30" height="38" viewBox="0 0 30 38"><path d="M15 37C15 37 2 23 2 14a13 13 0 0 1 26 0c0 9-13 23-13 23z" fill="${COULEUR[etat]}" stroke="${choisi ? '#d0202f' : '#fff'}" stroke-width="2.5"/><rect x="8.5" y="9" width="13" height="8" rx="1.5" fill="#fff"/></svg>`,
})

/** Distance à vol d'oiseau (haversine), en mètres. */
export function distanceM(a: [number, number], b: [number, number]) {
  const r = (x: number) => (x * Math.PI) / 180, R = 6371000
  const h = Math.sin(r(b[0] - a[0]) / 2) ** 2 + Math.cos(r(a[0])) * Math.cos(r(b[0])) * Math.sin(r(b[1] - a[1]) / 2) ** 2
  return 2 * R * Math.asin(Math.sqrt(h))
}
const fmtDist = (m: number) => (m < 1000 ? `${Math.round(m)} m` : `${(m / 1000).toFixed(m < 10000 ? 1 : 0).replace('.', ',')} km`)

function Cadrage({ points }: { points: [number, number][] }) {
  const map = useMap()
  useEffect(() => { if (points.length) map.fitBounds(L.latLngBounds(points), { padding: [40, 40], maxZoom: 13 }) }, [points.length]) // eslint-disable-line react-hooks/exhaustive-deps
  return null
}
function Clic({ actif, onPoint }: { actif: boolean; onPoint: (p: [number, number]) => void }) {
  useMapEvents({ click: e => { if (actif) onPoint([e.latlng.lat, e.latlng.lng]) } })
  return null
}

export function CartePage() {
  const reseaux = useReseaux().data ?? []
  const [reseau, setReseau] = useState(''), [etat, setEtat] = useState(''), [mesure, setMesure] = useState(false), [ref, setRef] = useState<[number, number] | null>(null), [rayon, setRayon] = useState(0)
  const q = useQuery({ queryKey: ['carte', reseau], queryFn: () => api.get<Page<Panneau>>('/gestion/panneaux', { reseau, pageSize: 200 }) })
  const tous = q.data?.results ?? []
  const points = useMemo(() => tous.filter(p => p.gpsLat && p.gpsLong && (!etat || p.etat === etat)).map(p => ({ p, pos: [Number(p.gpsLat), Number(p.gpsLong)] as [number, number] })).filter(x => !Number.isNaN(x.pos[0])), [tous, etat])
  const sansGps = tous.length - tous.filter(p => p.gpsLat && p.gpsLong).length
  const proches = useMemo(() => (ref ? points.map(x => ({ ...x, d: distanceM(ref, x.pos) })).sort((a, b) => a.d - b.d).filter(x => !rayon || x.d <= rayon * 1000).slice(0, 8) : []), [ref, points, rayon])
  const compte = (e: EtatPanneau) => tous.filter(p => p.etat === e).length
  return (
    <>
      <PageHeader icon={<MapIcon className="size-5" />} title="Carte du réseau" subtitle="Tous les panneaux géolocalisés de Côte d'Ivoire, colorés selon leur occupation du jour. Utilisez « Mesurer » pour trouver les faces proches d'un point." />
      <div className="grid gap-4 xl:grid-cols-[1fr_340px]">
        <Card className="overflow-hidden">
          <div className="flex flex-wrap items-end gap-3 border-b border-line p-3">
            <Select label="Réseau" value={reseau} onChange={e => setReseau(e.target.value)} wrapperClassName="w-56"><option value="">Tous les réseaux</option>{reseaux.map(r => <option key={r.code} value={r.code}>{r.libelle}</option>)}</Select>
            <Select label="État" value={etat} onChange={e => setEtat(e.target.value)} wrapperClassName="w-40"><option value="">Tous</option>{(Object.keys(ETAT_PANNEAU) as EtatPanneau[]).map(k => <option key={k} value={k}>{ETAT_PANNEAU[k].label}</option>)}</Select>
            <Button variant={mesure ? 'primary' : 'secondary'} icon={<Crosshair className="size-4" />} onClick={() => setMesure(m => !m)}>{mesure ? 'Cliquez sur la carte…' : 'Mesurer'}</Button>
            {ref && <Button variant="secondary" icon={<X className="size-4" />} onClick={() => { setRef(null); setMesure(false) }}>Effacer le point</Button>}
            <div className="ml-auto flex flex-wrap gap-3 text-xs font-semibold">{(['LIBRE', 'RESERVE', 'OCCUPE'] as EtatPanneau[]).map(e => <span key={e} className="flex items-center gap-1.5"><i className="size-3 rounded-full" style={{ background: COULEUR[e] }} />{ETAT_PANNEAU[e].label} <b className="tabular-nums">{compte(e)}</b></span>)}</div>
          </div>
          <div className="h-[calc(100vh-320px)] min-h-[460px]" style={{ cursor: mesure ? 'crosshair' : undefined }}>
            <MapContainer center={[7.54, -5.55]} zoom={7} scrollWheelZoom className="size-full" style={{ zIndex: 0 }}>
              <TileLayer attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png" />
              <Cadrage points={points.map(x => x.pos)} />
              <Clic actif={mesure} onPoint={p => { setRef(p); setMesure(false) }} />
              {ref && <><Marker position={ref} icon={L.divIcon({ className: '', iconSize: [22, 22], iconAnchor: [11, 11], html: '<div style="width:22px;height:22px;border-radius:50%;background:#d0202f;border:4px solid #fff;box-shadow:0 0 0 2px #d0202f"></div>' })} />
                {rayon > 0 && <Circle center={ref} radius={rayon * 1000} pathOptions={{ color: '#d0202f', weight: 1.5, fillOpacity: 0.06 }} />}</>}
              {points.map(({ p, pos }) => (
                <Marker key={p.id} position={pos} icon={icone(p.etat, proches.some(x => x.p.id === p.id))}>
                  <Popup minWidth={230}>
                    <div className="space-y-2 text-sm">
                      {p.photo && <img src={uploadUrl(p.photo) ?? ''} alt={p.reference} className="h-28 w-full rounded-lg object-cover" />}
                      <div><b className="font-mono text-[#1b3b6f]">{p.reference}</b> <span className="rounded-full px-2 py-0.5 text-[10px] font-bold text-white" style={{ background: COULEUR[p.etat] }}>{ETAT_PANNEAU[p.etat].label}</span></div>
                      <div className="text-xs text-slate-600">{[p.commune, p.localisation].filter(Boolean).join(' — ')}</div>
                      <div className="text-xs">{[p.format, p.eclairage].filter(Boolean).join(' · ')}</div>
                      <div className="text-xs font-semibold">{fmtFCFA(p.tarifMensuelHt)} / mois HT{ref && <span className="ml-2 text-[#d0202f]">à {fmtDist(distanceM(ref, pos))}</span>}</div>
                    </div>
                  </Popup>
                </Marker>))}
            </MapContainer>
          </div>
        </Card>
        <Card className="h-fit p-4">
          <h2 className="text-sm font-bold text-[#1b3b6f]">Faces proches d'un point</h2>
          {!ref ? <p className="mt-2 text-sm text-muted">Cliquez sur « Mesurer » puis sur la carte (ou un lieu cible : stade, aéroport, client…). Les 8 panneaux les plus proches s'affichent ici avec la distance à vol d'oiseau.</p> : (
            <>
              <Select label="Rayon maximum" value={String(rayon)} onChange={e => setRayon(Number(e.target.value))} wrapperClassName="my-3"><option value="0">Sans limite</option><option value="1">1 km</option><option value="5">5 km</option><option value="20">20 km</option><option value="100">100 km</option></Select>
              <ol className="space-y-2">{proches.map(({ p, d }) => (
                <li key={p.id} className="flex items-center gap-3 rounded-xl border border-line p-2.5">
                  <i className="size-3 shrink-0 rounded-full" style={{ background: COULEUR[p.etat] }} />
                  <div className="min-w-0 flex-1"><div className="font-mono text-xs font-bold text-[#1b3b6f]">{p.reference}</div><div className="truncate text-[11px] text-muted">{p.commune} · {p.localisation}</div></div>
                  <b className="shrink-0 text-sm tabular-nums">{fmtDist(d)}</b>
                </li>))}{!proches.length && <li className="text-sm text-muted">Aucun panneau dans ce rayon.</li>}</ol>
            </>)}
          {sansGps > 0 && <p className="mt-4 rounded-lg bg-surface-2 p-2.5 text-xs text-muted">{sansGps} panneau(x) sans coordonnées GPS : renseignez-les dans la fiche du panneau pour les voir ici.</p>}
        </Card>
      </div>
    </>
  )
}
