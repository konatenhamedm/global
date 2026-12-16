import { useQuery } from '@tanstack/react-query'
import { CalendarClock } from 'lucide-react'
import { useState } from 'react'
import { api } from '@/lib/api'
import { addDaysIso, fmtDate, STATUT_POSE, todayIso } from '@/lib/format'
import type { PlanningPose } from '@/lib/types'
import { StatusBadge } from '../../components/ui/Badge'
import { Card } from '../../components/ui/Card'
import { DataTable, type Column } from '../../components/ui/DataTable'
import { Input } from '../../components/ui/Field'
import { ErrorState, FilterBar, PageHeader } from '../../components/ui/misc'

export function PlanningPage() {
  const [du, setDu] = useState(addDaysIso(todayIso(), -7)), [au, setAu] = useState(addDaysIso(todayIso(), 45))
  const q = useQuery({ queryKey: ['planning', du, au], queryFn: () => api.get<PlanningPose[]>('/gestion/planning-poses', { du, au }) })
  const columns: Column<PlanningPose>[] = [
    { key: 'n', header: 'Commande', cell: p => <span className="font-mono text-xs font-bold text-brand">{p.numero}</span> },
    { key: 'c', header: 'Client', cell: p => <span className="font-semibold">{p.clientNom}</span> },
    { key: 'p', header: 'Panneau', cell: p => <span className="font-mono text-xs">{p.panneau}</span> },
    { key: 'pp', header: 'Pose prévue', cell: p => fmtDate(p.datePosePrevue) },
    { key: 'pr', header: 'Pose réelle', cell: p => fmtDate(p.datePoseReelle) },
    { key: 'rp', header: 'Retrait prévu', cell: p => fmtDate(p.dateRetraitPrevue) },
    { key: 'rr', header: 'Retrait réel', cell: p => fmtDate(p.dateRetraitReel) },
    { key: 's', header: 'Statut', cell: p => <StatusBadge status={p.statutPose} map={STATUT_POSE} /> },
  ]
  return (
    <>
      <PageHeader icon={<CalendarClock className="size-5" />} title="Planning des poses" count={q.data?.length} subtitle="Poses et retraits prévus sur la période, pour l'équipe opérations." />
      <Card>
        <FilterBar><Input label="Du" type="date" value={du} onChange={e => setDu(e.target.value)} /><Input label="Au" type="date" min={du} value={au} onChange={e => setAu(e.target.value)} /></FilterBar>
        {q.isError ? <div className="p-5"><ErrorState error={q.error} /></div> : <DataTable columns={columns} rows={q.data} rowKey={p => p.id} loading={q.isLoading} empty="Aucune pose ni retrait sur cette période." />}
      </Card>
    </>
  )
}
