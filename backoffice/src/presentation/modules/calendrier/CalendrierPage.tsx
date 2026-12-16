import { useQuery } from '@tanstack/react-query'
import { CalendarRange, ChevronLeft, ChevronRight } from 'lucide-react'
import { useMemo, useState } from 'react'
import { api, type Page } from '@/lib/api'
import { fmtDate } from '@/lib/format'
import { useReseaux } from '@/lib/queries'
import type { Panneau } from '@/lib/types'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { Input, Select } from '../../components/ui/Field'
import { PageHeader } from '../../components/ui/misc'
import { ContratDetail } from '../contrats/ContratDetail'

interface Periode { panneauId: number; reference: string; commune: string | null; reseau: string | null; contratId: number; numero: string; clientNom: string; marque: string | null; statut: 'SIGNE' | 'EN_ATTENTE'; dateDebut: string; dateFin: string }
const JOUR = 86400000
const MOIS_LONG = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre']
const teinte = (nom: string) => [...nom].reduce((a, c) => a + c.charCodeAt(0) * 7, 0) % 360
const utc = (s: string) => Date.parse(s + 'T00:00:00Z')

/** Calendrier d'occupation : une ligne par panneau, une barre par contrat (couleur = client, hachuré = à signer). */
export function CalendrierPage() {
  const now = new Date()
  const [an, setAn] = useState(now.getFullYear()), [mois, setMois] = useState(now.getMonth()), [span, setSpan] = useState(1)
  const [reseau, setReseau] = useState(''), [q, setQ] = useState(''), [contrat, setContrat] = useState<number | null>(null), [seulementOccupes, setSeul] = useState(false)
  const reseaux = useReseaux().data ?? []
  const debut = new Date(Date.UTC(an, mois, 1)), fin = new Date(Date.UTC(an, mois + span, 0))
  const iso = (d: Date) => d.toISOString().slice(0, 10)
  const jours = Math.round((fin.getTime() - debut.getTime()) / JOUR) + 1
  const panneaux = useQuery({ queryKey: ['cal-panneaux', reseau], queryFn: () => api.get<Page<Panneau>>('/gestion/panneaux', { reseau, pageSize: 200 }) })
  const periodes = useQuery({ queryKey: ['cal-periodes', iso(debut), iso(fin)], queryFn: () => api.get<Periode[]>('/gestion/occupation/calendrier', { debut: iso(debut), fin: iso(fin) }) })
  const parPanneau = useMemo(() => { const m = new Map<number, Periode[]>(); periodes.data?.forEach(p => m.set(p.panneauId, [...(m.get(p.panneauId) ?? []), p])); return m }, [periodes.data])
  const lignes = (panneaux.data?.results ?? []).filter(p => (!q || `${p.reference} ${p.commune}`.toLowerCase().includes(q.toLowerCase())) && (!seulementOccupes || parPanneau.has(p.id)))
  const aujourdhui = Math.floor((Date.UTC(now.getFullYear(), now.getMonth(), now.getDate()) - debut.getTime()) / JOUR)
  const naviguer = (d: number) => { const t = new Date(Date.UTC(an, mois + d, 1)); setAn(t.getUTCFullYear()); setMois(t.getUTCMonth()) }
  const entetes = Array.from({ length: span }, (_, i) => { const d = new Date(Date.UTC(an, mois + i, 1)); return { label: `${MOIS_LONG[d.getUTCMonth()]} ${d.getUTCFullYear()}`, jours: new Date(Date.UTC(d.getUTCFullYear(), d.getUTCMonth() + 1, 0)).getUTCDate() } })
  const taux = lignes.length ? Math.round((lignes.filter(p => parPanneau.has(p.id)).length / lignes.length) * 100) : 0
  return (
    <>
      <PageHeader icon={<CalendarRange className="size-5" />} title="Calendrier d'occupation" subtitle="Qui occupe quel panneau, et quand. Cliquez sur une barre pour ouvrir le contrat."
        actions={<div className="flex items-center gap-1"><Button variant="secondary" aria-label="Précédent" icon={<ChevronLeft className="size-4" />} onClick={() => naviguer(-1)} /><Button variant="secondary" onClick={() => { setAn(now.getFullYear()); setMois(now.getMonth()) }}>Aujourd'hui</Button><Button variant="secondary" aria-label="Suivant" icon={<ChevronRight className="size-4" />} onClick={() => naviguer(1)} /></div>} />
      <Card className="overflow-hidden">
        <div className="flex flex-wrap items-end gap-3 border-b border-line p-3">
          <Select label="Réseau" value={reseau} onChange={e => setReseau(e.target.value)} wrapperClassName="w-56"><option value="">Tous les réseaux</option>{reseaux.map(r => <option key={r.code} value={r.code}>{r.libelle}</option>)}</Select>
          <Select label="Période" value={String(span)} onChange={e => setSpan(Number(e.target.value))} wrapperClassName="w-36"><option value="1">1 mois</option><option value="2">2 mois</option><option value="3">3 mois</option></Select>
          <Input label="Panneau" placeholder="Référence, commune…" value={q} onChange={e => setQ(e.target.value)} wrapperClassName="w-56" />
          <label className="flex items-center gap-2 pb-2.5 text-sm font-medium"><input type="checkbox" checked={seulementOccupes} onChange={e => setSeul(e.target.checked)} className="size-4 accent-[#1b3b6f]" />Occupés seulement</label>
          <div className="ml-auto pb-2 text-xs text-muted"><b className="text-fg">{taux} %</b> des faces affichées occupées sur la période · <i className="inline-block h-2.5 w-5 rounded-sm bg-[#1b3b6f] align-middle" /> signé · <i className="inline-block h-2.5 w-5 rounded-sm align-middle" style={{ background: 'repeating-linear-gradient(45deg,#e0a526,#e0a526 4px,#f3d58a 4px,#f3d58a 8px)' }} /> à signer</div>
        </div>
        <div className="max-h-[calc(100vh-330px)] min-h-[360px] overflow-auto">
          <div style={{ minWidth: 220 + jours * (span === 1 ? 34 : span === 2 ? 22 : 15) }}>
            <div className="sticky top-0 z-20 flex border-b border-line bg-surface-2 text-[11px] font-bold uppercase tracking-wider text-muted">
              <div className="sticky left-0 z-30 w-[220px] shrink-0 bg-surface-2 px-3 py-2">Panneau</div>
              <div className="flex-1">
                <div className="flex">{entetes.map(e => <div key={e.label} style={{ flex: e.jours }} className="border-l border-line px-2 py-1 capitalize text-[#1b3b6f]">{e.label}</div>)}</div>
                <div className="flex">{Array.from({ length: jours }, (_, i) => { const d = new Date(debut.getTime() + i * JOUR); const we = [0, 6].includes(d.getUTCDay()); return <div key={i} className={`flex-1 border-l border-line/60 py-0.5 text-center text-[10px] ${we ? 'bg-slate-200/50' : ''} ${i === aujourdhui ? 'bg-[#d0202f] text-white' : ''}`}>{d.getUTCDate()}</div> })}</div>
              </div>
            </div>
            {(panneaux.isLoading || periodes.isLoading) && <div className="p-6"><div className="skeleton h-40" /></div>}
            {lignes.map(p => {
              const bars = parPanneau.get(p.id) ?? []
              return (
                <div key={p.id} className="flex border-b border-line/70 hover:bg-surface-2/50">
                  <div className="sticky left-0 z-10 w-[220px] shrink-0 bg-surface px-3 py-2"><div className="font-mono text-xs font-bold text-[#1b3b6f]">{p.reference}</div><div className="truncate text-[11px] text-muted">{p.commune}{p.reseauLibelle ? ` · ${p.reseauLibelle}` : ''}</div></div>
                  <div className="relative h-12 flex-1" style={{ backgroundImage: `repeating-linear-gradient(90deg, transparent 0, transparent calc(100%/${jours} - 1px), rgba(148,163,184,.25) calc(100%/${jours} - 1px), rgba(148,163,184,.25) calc(100%/${jours}))` }}>
                    {aujourdhui >= 0 && aujourdhui < jours && <div className="absolute inset-y-0 z-[5] w-0.5 bg-[#d0202f]/70" style={{ left: `${((aujourdhui + 0.5) / jours) * 100}%` }} />}
                    {bars.map(b => {
                      const s = Math.max(0, (utc(b.dateDebut) - debut.getTime()) / JOUR), e = Math.min(jours, (utc(b.dateFin) - debut.getTime()) / JOUR + 1)
                      const h = teinte(b.clientNom), attente = b.statut === 'EN_ATTENTE'
                      return <button key={b.contratId + '-' + b.dateDebut} type="button" onClick={() => setContrat(b.contratId)} title={`${b.clientNom}${b.marque && b.marque !== b.clientNom ? ` (${b.marque})` : ''}\n${b.numero} · ${fmtDate(b.dateDebut)} → ${fmtDate(b.dateFin)}${attente ? '\nÀ signer' : ''}`}
                        className="absolute top-2 z-10 h-8 overflow-hidden rounded-lg px-2 text-left text-[11px] font-bold leading-8 text-white shadow-sm ring-1 ring-black/10 transition-transform hover:z-20 hover:scale-y-110"
                        style={{ left: `${(s / jours) * 100}%`, width: `calc(${((e - s) / jours) * 100}% - 2px)`, background: attente ? `repeating-linear-gradient(45deg,hsl(${h} 55% 45%),hsl(${h} 55% 45%) 6px,hsl(${h} 55% 58%) 6px,hsl(${h} 55% 58%) 12px)` : `hsl(${h} 55% 36%)` }}>{b.clientNom}</button>
                    })}
                  </div>
                </div>)
            })}
            {panneaux.data && !lignes.length && <p className="p-10 text-center text-sm text-muted">Aucun panneau à afficher.</p>}
          </div>
        </div>
      </Card>
      {contrat && <ContratDetail id={contrat} onClose={() => setContrat(null)} />}
    </>
  )
}
