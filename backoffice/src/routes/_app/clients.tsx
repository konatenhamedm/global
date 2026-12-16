import { createFileRoute } from '@tanstack/react-router'
import { requireRoles } from '@/lib/guards'
import { ClientsPage } from '@/presentation/modules/clients/ClientsPage'

export const Route = createFileRoute('/_app/clients')({
  beforeLoad: () => requireRoles('ROLE_COMMERCIAL'),
  component: ClientsPage,
})
