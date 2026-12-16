import { createFileRoute } from '@tanstack/react-router'
import { requireRoles } from '@/lib/guards'
import { RentabilitePage } from '@/presentation/modules/rentabilite/RentabilitePage'

export const Route = createFileRoute('/_app/rentabilite')({
  beforeLoad: () => requireRoles(),
  component: RentabilitePage,
})
