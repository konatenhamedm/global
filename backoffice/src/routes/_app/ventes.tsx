import { createFileRoute } from '@tanstack/react-router'
import { requireRoles } from '@/lib/guards'
import { VentesPage } from '@/presentation/modules/ventes/VentesPage'

export const Route = createFileRoute('/_app/ventes')({
  beforeLoad: () => requireRoles('ROLE_COMMERCIAL'),
  component: VentesPage,
})
