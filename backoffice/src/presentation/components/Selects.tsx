import { useClients, usePanneauxSelect } from '@/lib/queries'
import { fmtFCFA } from '@/lib/format'
import { uploadUrl } from '@/lib/media'
import { SearchSelect } from './ui/SearchSelect'

export function ClientSelect({ value, onChange, error, label = 'Client' }: { value: number | string | null | undefined; onChange: (id: number) => void; error?: string; label?: string }) {
  const q = useClients('')
  return <SearchSelect label={label} value={value} loading={q.isLoading} error={error} placeholder="Choisir un client…"
    options={(q.data ?? []).map(c => ({ value: c.id, label: c.nom, hint: c.email ?? c.contact ?? undefined }))} onChange={v => onChange(Number(v))} />
}

export function PanneauSelect({ value, onChange, error, label = 'Panneau' }: { value: number | string | null | undefined; onChange: (id: number, tarif: number) => void; error?: string; label?: string }) {
  const q = usePanneauxSelect('')
  const rows = q.data?.results ?? []
  return <SearchSelect label={label} value={value} loading={q.isLoading} error={error} placeholder="Choisir un panneau…"
    options={rows.map(p => ({ value: p.id, label: p.reference, hint: [p.commune, p.format, p.tarifMensuelHt ? fmtFCFA(p.tarifMensuelHt) : null].filter(Boolean).join(' · '), image: uploadUrl(p.photo) }))}
    onChange={v => onChange(Number(v), rows.find(p => p.id === Number(v))?.tarifMensuelHt ?? 0)} />
}
