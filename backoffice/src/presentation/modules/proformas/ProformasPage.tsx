import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Calculator, FileDown, FileSpreadsheet, Pencil, Plus, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { api } from '@/lib/api'
import { fmtDate, fmtFCFA } from '@/lib/format'
import type { Page } from '@/lib/api'
import type { ProformaResume } from '@/lib/types'
import { Badge } from '../../components/ui/Badge'
import { Button, IconButton } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { DataTable, type Column } from '../../components/ui/DataTable'
import { Input } from '../../components/ui/Field'
import { ErrorState, PageHeader } from '../../components/ui/misc'
import { ConfirmDialog } from '../../components/ui/Modal'
import { PdfViewer, type SourcePdf } from '../../components/ui/PdfViewer'
import { useToast } from '../../components/ui/Toast'
import { ProformaEditeur, TYPES } from './ProformaEditeur'

/** Liste des proformas enregistrées ; l'éditeur s'ouvre en pleine page (création, modification). */
export function ProformasPage() {
  const toast = useToast(), qc = useQueryClient()
  const [q, setQ] = useState('')
  const [edition, setEdition] = useState<{ id: number | null; depart?: Record<string, any> | null } | null>(() => {
    const d = sessionStorage.getItem('proforma-depart')
    if (!d) return null
    sessionStorage.removeItem('proforma-depart')
    return { id: null, depart: JSON.parse(d) }
  })
  const [apercu, setApercu] = useState<{ src: SourcePdf; titre: string } | null>(null)
  const [suppr, setSuppr] = useState<ProformaResume | null>(null)
  const list = useQuery({ queryKey: ['proformas', q], queryFn: () => api.get<Page<ProformaResume>>('/gestion/proformas', { q, pageSize: 100 }) })
  const del = useMutation({ mutationFn: (p: ProformaResume) => api.del(`/gestion/proformas/${p.id}`), onSuccess: () => { toast.success('Proforma supprimée.'); qc.invalidateQueries({ queryKey: ['proformas'] }); setSuppr(null) }, onError: e => { toast.error(e); setSuppr(null) } })
  const xl = useMutation({ mutationFn: (p: ProformaResume) => api.download(`/gestion/proformas/${p.id}/excel`, undefined, `Proforma-${p.numero}.xlsx`), onError: toast.error })

  if (edition) return <ProformaEditeur id={edition.id} depart={edition.depart} onClose={() => setEdition(null)} />

  const columns: Column<ProformaResume>[] = [
    { key: 'n', header: 'N°', cell: p => <b className="font-mono text-xs">{p.numero}</b> },
    { key: 'c', header: 'Client', cell: p => p.clientNom },
    { key: 't', header: 'Modèle', cell: p => <Badge tone="brand">{TYPES.find(t => t.v === p.type)?.t ?? p.type}</Badge> },
    { key: 'm', header: 'Total TTC', align: 'right', cell: p => <span className="tabular-nums font-semibold">{fmtFCFA(p.totalTtc)}</span> },
    { key: 'd', header: 'Modifiée le', cell: p => <span className="text-xs text-muted">{fmtDate(p.modifieLe)}{p.auteurNom ? ` · ${p.auteurNom}` : ''}</span> },
    { key: 'a', header: 'Actions', cell: p => (
      <div className="flex justify-end gap-1">
        <IconButton label="Aperçu PDF" onClick={() => setApercu({ titre: `Proforma ${p.numero}`, src: { path: `/gestion/proformas/${p.id}/pdf`, nom: `Proforma-${p.numero}.pdf` } })}><FileDown className="size-4" /></IconButton>
        <IconButton label="Excel" onClick={() => xl.mutate(p)}><FileSpreadsheet className="size-4" /></IconButton>
        <IconButton label="Modifier" onClick={() => setEdition({ id: p.id })}><Pencil className="size-4" /></IconButton>
        <IconButton label="Supprimer" onClick={() => setSuppr(p)}><Trash2 className="size-4 text-bad" /></IconButton>
      </div>) },
  ]
  return (
    <>
      <PageHeader icon={<Calculator className="size-5" />} title="Proformas" subtitle="Devis envoyés aux clients : enregistrés, numérotés, modifiables et exportables en PDF ou Excel avec signature."
        actions={<Button icon={<Plus className="size-4" />} onClick={() => setEdition({ id: null })}>Nouvelle proforma</Button>} />
      <Card>
        <div className="border-b border-line p-3"><Input placeholder="Rechercher un numéro ou un client…" value={q} onChange={e => setQ(e.target.value)} /></div>
        {list.isError ? <div className="p-5"><ErrorState error={list.error} /></div>
          : <DataTable columns={columns} rows={list.data?.results} rowKey={p => p.id} loading={list.isLoading} onRowClick={p => setEdition({ id: p.id })} empty="Aucune proforma. Créez la première." />}
      </Card>
      <PdfViewer source={apercu?.src ?? null} titre={apercu?.titre ?? ''} onClose={() => setApercu(null)} />
      <ConfirmDialog open={!!suppr} onClose={() => setSuppr(null)} danger title="Supprimer cette proforma ?" message={suppr ? `La proforma ${suppr.numero} (${suppr.clientNom}) sera supprimée définitivement.` : ''} confirmLabel="Supprimer" loading={del.isPending} onConfirm={() => suppr && del.mutate(suppr)} />
    </>
  )
}
