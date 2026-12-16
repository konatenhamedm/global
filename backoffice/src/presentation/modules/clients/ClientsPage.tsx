import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Pencil, Plus, Users } from 'lucide-react'
import { useState } from 'react'
import { api } from '@/lib/api'
import type { Client } from '@/lib/types'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { DataTable, type Column } from '../../components/ui/DataTable'
import { Input } from '../../components/ui/Field'
import { ErrorState, FilterBar, PageHeader } from '../../components/ui/misc'
import { Modal } from '../../components/ui/Modal'
import { useToast } from '../../components/ui/Toast'

export function ClientsPage() {
  const [q, setQ] = useState(''), [edit, setEdit] = useState<Client | 'nouveau' | null>(null)
  const list = useQuery({ queryKey: ['clients', q], queryFn: () => api.get<Client[]>('/gestion/clients', { q, limite: 300 }) })
  const columns: Column<Client>[] = [
    { key: 'n', header: 'Client', cell: c => <div><div className="font-semibold">{c.nom}</div><div className="text-[11px] text-muted">{c.adresse}</div></div> },
    { key: 'c', header: 'Contact', cell: c => <div><div>{c.contactNom ?? '—'}</div><div className="text-[11px] text-muted">{c.contact}</div></div> },
    { key: 'e', header: 'E-mail', cell: c => c.email ?? '—' },
    { key: 'k', header: 'Contrats', align: 'right', cell: c => <span className="tabular-nums">{c.nombreContrats ?? 0}</span> },
    { key: 'act', header: 'Actions', align: 'right', cell: c => <Button size="sm" variant="secondary" icon={<Pencil className="size-3.5" />} onClick={() => setEdit(c)}>Modifier</Button> },
  ]
  return (
    <>
      <PageHeader icon={<Users className="size-5" />} title="Clients" count={list.data?.length} subtitle="Annuaire des clients, utilisé pour les contrats, impressions, propositions et rapports."
        actions={<Button icon={<Plus className="size-4" />} onClick={() => setEdit('nouveau')}>Nouveau client</Button>} />
      <Card>
        <FilterBar><Input label="Recherche" placeholder="Nom, entreprise, e-mail…" value={q} onChange={e => setQ(e.target.value)} wrapperClassName="min-w-[260px]" /></FilterBar>
        {list.isError ? <div className="p-5"><ErrorState error={list.error} /></div> : <DataTable columns={columns} rows={list.data} rowKey={c => c.id} loading={list.isLoading} empty="Aucun client." />}
      </Card>
      {edit && <ClientForm c={edit === 'nouveau' ? null : edit} onClose={() => setEdit(null)} />}
    </>
  )
}

function ClientForm({ c, onClose }: { c: Client | null; onClose: () => void }) {
  const toast = useToast(), qc = useQueryClient()
  const [v, setV] = useState({ entreprise: c?.entreprise ?? c?.nom ?? '', contact: c?.contactNom ?? '', email: c?.email ?? '', telephone: c?.contact ?? '', adresse: c?.adresse ?? '' })
  const set = (k: keyof typeof v) => (e: { target: { value: string } }) => setV(s => ({ ...s, [k]: e.target.value }))
  const m = useMutation({
    mutationFn: () => (c ? api.put(`/gestion/clients/${c.id}`, v) : api.post('/gestion/clients', v)),
    onSuccess: () => { toast.success('Client enregistré.'); qc.invalidateQueries({ queryKey: ['clients'] }); onClose() }, onError: toast.error,
  })
  return (
    <Modal open onClose={onClose} size="lg" title={c ? `Modifier — ${c.nom}` : 'Nouveau client'}
      footer={<><Button variant="secondary" onClick={onClose}>Annuler</Button><Button loading={m.isPending} onClick={() => m.mutate()}>Enregistrer</Button></>}>
      <div className="grid gap-4 sm:grid-cols-2">
        <Input label="Entreprise / raison sociale *" value={v.entreprise} onChange={set('entreprise')} wrapperClassName="sm:col-span-2" />
        <Input label="Nom du contact" value={v.contact} onChange={set('contact')} />
        <Input label="Téléphone" value={v.telephone} onChange={set('telephone')} />
        <Input label="E-mail" type="email" value={v.email} onChange={set('email')} />
        <Input label="Adresse" value={v.adresse} onChange={set('adresse')} />
      </div>
    </Modal>
  )
}
