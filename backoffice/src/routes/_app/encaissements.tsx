import { createFileRoute } from '@tanstack/react-router'
import { requireRoles } from '@/lib/guards'
import { EncaissementsPage } from '@/presentation/modules/encaissements/EncaissementsPage'

export const Route = createFileRoute('/_app/encaissements')({
  beforeLoad: () => requireRoles('ROLE_COMMERCIAL'),
  component: EncaissementsPage,
})
