import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { KeyRound, Plus, Users } from 'lucide-react'
import { useState } from 'react'
import { api } from '@/lib/api'
import { ROLE_LABEL } from '@/lib/format'
import type { Membre, Role } from '@/lib/types'
import { Badge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { DataTable, type Column } from '../../components/ui/DataTable'
import { Input, Select } from '../../components/ui/Field'
import { ErrorState, PageHeader, Avatar } from '../../components/ui/misc'
import { Modal } from '../../components/ui/Modal'
import { useToast } from '../../components/ui/Toast'

const ROLES = Object.keys(ROLE_LABEL) as Role[]

export function EquipePage() {
  const toast = useToast(), qc = useQueryClient()
  const q = useQuery({ queryKey: ['equipe'], queryFn: async () => (await api.get<{ membres: Membre[] }>('/gestion/equipe')).membres })
  const [creer, setCreer] = useState(false), [mdp, setMdp] = useState<Membre | null>(null)
  const role = useMutation({ mutationFn: ({ id, role }: { id: number; role: Role }) => api.patch(`/gestion/equipe/${id}/role`, { role }), onSuccess: () => { toast.success('Rôle modifié.'); qc.invalidateQueries({ queryKey: ['equipe'] }) }, onError: toast.error })
  const columns: Column<Membre>[] = [
    { key: 'n', header: 'Membre', cell: m => <div className="flex items-center gap-3"><Avatar name={m.nom} size="sm" /><div><div className="font-semibold">{m.nom}</div><div className="text-[11px] text-muted">{m.email}</div></div></div> },
    { key: 'r', header: 'Rôle', cell: m => <Select aria-label="Rôle" value={m.role} onChange={e => role.mutate({ id: m.id, role: e.target.value as Role })}>{ROLES.map(r => <option key={r} value={r}>{ROLE_LABEL[r]}</option>)}</Select> },
    { key: 'act', header: 'Actions', align: 'right', cell: m => <Button size="sm" variant="secondary" icon={<KeyRound className="size-3.5" />} onClick={() => setMdp(m)}>Mot de passe</Button> },
  ]
  return (
    <>
      <PageHeader icon={<Users className="size-5" />} title="Équipe & accès" count={q.data?.length} subtitle="Commercial : contrats, propositions, ventes. Opération : poses, photos, rapports. Direction : tout, y compris rentabilité."
        actions={<Button icon={<Plus className="size-4" />} onClick={() => setCreer(true)}>Nouveau membre</Button>} />
      <Card>{q.isError ? <div className="p-5"><ErrorState error={q.error} /></div> : <DataTable columns={columns} rows={q.data} rowKey={m => m.id} loading={q.isLoading} empty="Aucun membre." />}</Card>
      {creer && <Nouveau onClose={() => setCreer(false)} />}
      {mdp && <Mdp m={mdp} onClose={() => setMdp(null)} />}
    </>
  )
}

function Nouveau({ onClose }: { onClose: () => void }) {
  const toast = useToast(), qc = useQueryClient()
  const [v, setV] = useState({ email: '', nom: '', prenoms: '', motDePasse: '', role: 'ROLE_COMMERCIAL' as Role })
  const set = (k: keyof typeof v) => (e: { target: { value: string } }) => setV(s => ({ ...s, [k]: e.target.value }))
  const m = useMutation({ mutationFn: () => api.post('/gestion/equipe', v), onSuccess: () => { toast.success('Membre créé.'); qc.invalidateQueries({ queryKey: ['equipe'] }); onClose() }, onError: toast.error })
  return (
    <Modal open onClose={onClose} title="Nouveau membre" footer={<><Button variant="secondary" onClick={onClose}>Annuler</Button><Button loading={m.isPending} disabled={!v.email || !v.nom || v.motDePasse.length < 8} onClick={() => m.mutate()}>Créer</Button></>}>
      <div className="space-y-4">
        <div className="grid grid-cols-2 gap-3"><Input label="Nom" value={v.nom} onChange={set('nom')} /><Input label="Prénoms" value={v.prenoms} onChange={set('prenoms')} /></div>
        <Input label="E-mail (identifiant)" type="email" value={v.email} onChange={set('email')} />
        <Input label="Mot de passe provisoire" type="password" hint="8 caractères minimum" value={v.motDePasse} onChange={set('motDePasse')} />
        <Select label="Rôle" value={v.role} onChange={set('role')}>{ROLES.map(r => <option key={r} value={r}>{ROLE_LABEL[r]}</option>)}</Select>
      </div>
    </Modal>
  )
}

function Mdp({ m, onClose }: { m: Membre; onClose: () => void }) {
  const toast = useToast()
  const [pwd, setPwd] = useState('')
  const r = useMutation({ mutationFn: () => api.post(`/gestion/equipe/${m.id}/mot-de-passe`, { motDePasse: pwd }), onSuccess: () => { toast.success('Mot de passe réinitialisé.'); onClose() }, onError: toast.error })
  return (
    <Modal open onClose={onClose} size="sm" title="Réinitialiser le mot de passe" description={m.nom} footer={<><Button variant="secondary" onClick={onClose}>Annuler</Button><Button loading={r.isPending} disabled={pwd.length < 8} onClick={() => r.mutate()}>Réinitialiser</Button></>}>
      <Input label="Nouveau mot de passe" type="password" hint="8 caractères minimum" value={pwd} onChange={e => setPwd(e.target.value)} />
    </Modal>
  )
}
