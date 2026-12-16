import { createFileRoute } from '@tanstack/react-router'
import { requireRoles } from '@/lib/guards'
import { PropositionsPage } from '@/presentation/modules/propositions/PropositionsPage'

export const Route = createFileRoute('/_app/propositions')({
  beforeLoad: () => requireRoles('ROLE_COMMERCIAL'),
  component: PropositionsPage,
})
