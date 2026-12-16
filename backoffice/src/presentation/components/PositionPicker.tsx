import 'leaflet/dist/leaflet.css'
import L from 'leaflet'
import { LocateFixed, Search } from 'lucide-react'
import { useEffect, useRef, useState } from 'react'
import { MapContainer, Marker, TileLayer, useMap, useMapEvents } from 'react-leaflet'
import { Button } from './ui/Button'
import { Input } from './ui/Field'
import { useToast } from './ui/Toast'

const PIN = L.divIcon({
  className: '', iconSize: [30, 38], iconAnchor: [15, 36],
  html: '<svg width="30" height="38" viewBox="0 0 30 38"><path d="M15 37C15 37 2 23 2 14a13 13 0 0 1 26 0c0 9-13 23-13 23z" fill="#d0202f" stroke="#fff" stroke-width="2.5"/><circle cx="15" cy="14" r="5" fill="#fff"/></svg>',
})
const CI: [number, number] = [7.54, -5.55]
const valide = (lat: string, lng: string) => lat !== '' && lng !== '' && Math.abs(Number(lat)) <= 90 && Math.abs(Number(lng)) <= 180 && !Number.isNaN(Number(lat)) && !Number.isNaN(Number(lng))

function Suivi({ pos }: { pos: [number, number] | null }) {
  const map = useMap()
  useEffect(() => { const t = setTimeout(() => map.invalidateSize(), 250); return () => clearTimeout(t) }, [map])
  useEffect(() => { if (pos) map.setView(pos, Math.max(map.getZoom(), 15)) }, [pos?.[0], pos?.[1]]) // eslint-disable-line react-hooks/exhaustive-deps
  return null
}
function Clic({ onPick }: { onPick: (lat: number, lng: number) => void }) {
  useMapEvents({ click: e => onPick(e.latlng.lat, e.latlng.lng) })
  return null
}

/**
 * Position GPS d'un panneau, trois façons de la renseigner :
 *  1. saisir latitude / longitude ; 2. « Ma position » (GPS de l'appareil, sur le lieu) ; 3. cliquer / glisser le repère sur la carte ou rechercher un lieu.
 */
export function PositionPicker({ lat, lng, onChange }: { lat: string; lng: string; onChange: (lat: string, lng: string) => void }) {
  const toast = useToast()
  const [recherche, setRecherche] = useState(''), [busy, setBusy] = useState<'gps' | 'search' | null>(null)
  const pos: [number, number] | null = valide(lat, lng) ? [Number(lat), Number(lng)] : null
  const fixer = (a: number, b: number) => onChange(a.toFixed(6), b.toFixed(6))
  const marker = useRef<L.Marker>(null)

  const maPosition = () => {
    if (!navigator.geolocation) return toast.error(new Error('La géolocalisation n\'est pas disponible sur cet appareil.'))
    setBusy('gps')
    navigator.geolocation.getCurrentPosition(
      p => { fixer(p.coords.latitude, p.coords.longitude); setBusy(null); toast.success(`Position relevée (précision ≈ ${Math.round(p.coords.accuracy)} m).`) },
      e => { setBusy(null); toast.error(new Error(e.code === 1 ? 'Autorisez la localisation dans votre navigateur.' : 'Position introuvable, réessayez en extérieur.')) },
      { enableHighAccuracy: true, timeout: 15000 })
  }
  const chercher = async () => {
    if (!recherche.trim()) return
    setBusy('search')
    try {
      const r = await fetch(`https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&countrycodes=ci&q=${encodeURIComponent(recherche)}`, { headers: { Accept: 'application/json' } })
      const j = (await r.json()) as { lat: string; lon: string }[]
      if (!j[0]) toast.error(new Error('Lieu introuvable. Précisez la ville ou cliquez sur la carte.'))
      else fixer(Number(j[0].lat), Number(j[0].lon))
    } catch { toast.error(new Error('Recherche indisponible (connexion).')) } finally { setBusy(null) }
  }

  return (
    <div className="space-y-3 rounded-xl border border-line p-4">
      <div className="flex flex-wrap items-end gap-3">
        <Button type="button" variant="secondary" icon={<LocateFixed className="size-4" />} loading={busy === 'gps'} onClick={maPosition}>Ma position actuelle</Button>
        <form className="flex min-w-[260px] flex-1 items-end gap-2" onSubmit={e => { e.preventDefault(); chercher() }}>
          <Input label="Rechercher un lieu" placeholder="Carrefour Siporex, Yopougon…" value={recherche} onChange={e => setRecherche(e.target.value)} wrapperClassName="flex-1" />
          <Button type="submit" variant="secondary" icon={<Search className="size-4" />} loading={busy === 'search'}>Chercher</Button>
        </form>
        <Input label="Latitude" value={lat} onChange={e => onChange(e.target.value, lng)} placeholder="5.3599" wrapperClassName="w-36" />
        <Input label="Longitude" value={lng} onChange={e => onChange(lat, e.target.value)} placeholder="-4.0083" wrapperClassName="w-36" />
        {pos && <Button type="button" variant="secondary" onClick={() => onChange('', '')}>Effacer</Button>}
      </div>
      <div className="h-72 overflow-hidden rounded-xl ring-1 ring-line">
        <MapContainer center={pos ?? CI} zoom={pos ? 15 : 7} scrollWheelZoom className="size-full" style={{ zIndex: 0 }}>
          <TileLayer attribution='&copy; OpenStreetMap' url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png" />
          <Suivi pos={pos} />
          <Clic onPick={fixer} />
          {pos && <Marker ref={marker} position={pos} icon={PIN} draggable eventHandlers={{ dragend: () => { const p = marker.current?.getLatLng(); if (p) fixer(p.lat, p.lng) } }} />}
        </MapContainer>
      </div>
      <p className="text-xs text-muted">{pos ? 'Glissez le repère ou cliquez ailleurs sur la carte pour affiner la position.' : 'Cliquez sur la carte pour placer le panneau, ou utilisez « Ma position actuelle » une fois sur place.'}</p>
    </div>
  )
}
