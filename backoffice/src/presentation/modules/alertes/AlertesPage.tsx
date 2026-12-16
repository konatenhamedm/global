import { useQuery } from '@tanstack/react-query'
import { Link } from '@tanstack/react-router'
import { Bell, Phone } from 'lucide-react'
import { useState } from 'react'
import { api } from '@/lib/api'
import { fmtDate } from '@/lib/format'
import type { Alerte } from '@/lib/types'
import { Badge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { DataTable, type Column } from '../../components/ui/DataTable'
import { ErrorState, PageHeader } from '../../components/ui/misc'
import { RelanceModal, type CibleRelance } from '../../components/RelanceModal'

const LIEN = { CONTRAT: '/contrats', PROPOSITION: '/propositions', RAPPORT_POSE: '/rapports', RETRAIT: '/impressions' } as const
const TONE = { CONTRAT: 'warn', PROPOSITION: 'info', RAPPORT_POSE: 'pending', RETRAIT: 'bad' } as const

export function AlertesPage() {
  const q = useQuery({ queryKey: ['alertes'], queryFn: () => api.get<Alerte[]>('/gestion/alertes') })
  const [rel, setRel] = useState<Alerte | null>(null)

  const columns: Column<Alerte>[] = [
    { key: 'type', header: 'Type', cell: a => <Badge tone={TONE[a.type]} dot>{a.libelle}</Badge> },
    { key: 'client', header: 'Client', cell: a => <span className="font-semibold">{a.clientNom}</span> },
    { key: 'ref', header: 'Référence', cell: a => <Link to={LIEN[a.type]} className="font-mono text-xs font-bold text-brand hover:underline">{a.reference}</Link> },
    { key: 'dep', header: 'Depuis', cell: a => <span className="text-xs">{fmtDate(a.depuis)}</span> },
    { key: 'ech', header: 'Échéance', cell: a => <span className="text-xs">{fmtDate(a.echeance)}{a.joursRetard > 0 && <b className="ml-1.5 text-bad">+{a.joursRetard} j</b>}</span> },
    { key: 'last', header: 'Relances', cell: a => <span className="text-xs text-muted">{a.nbRelances ? `${a.nbRelances} · dernière ${fmtDate(a.derniereRelance)}` : 'Aucune'}</span> },
    { key: 'act', header: 'Actions', align: 'right', cell: a => a.type === 'RETRAIT' ? <Link to="/impressions"><Button size="sm" variant="secondary">Ouvrir</Button></Link> :
      <Button size="sm" icon={<Phone className="size-3.5" />} onClick={() => setRel(a)}>Relancer</Button> },
  ]

  return (
    <>
      <PageHeader icon={<Bell className="size-5" />} title="Relances & alertes" count={q.data?.length}
        subtitle="Contrats non signés, propositions sans réponse, rapports non validés (au-delà de 7 jours) et retraits de visuels à venir." />
      <Card>
        {q.isError ? <div className="p-5"><ErrorState error={q.error} /></div> :
          <DataTable columns={columns} rows={q.data} rowKey={a => a.type + a.id} loading={q.isLoading} empty="Aucune relance à faire. 🎉" />}
      </Card>
      {rel && rel.type !== 'RETRAIT' && <RelanceModal cible={rel.type as CibleRelance} id={rel.id} titre={`${rel.clientNom} — ${rel.reference}`} onClose={() => setRel(null)} />}
    </>
  )
}
