import { createFileRoute } from '@tanstack/react-router'
import { requireRoles } from '@/lib/guards'
import { ReferentielsPage } from '@/presentation/modules/parametrage/ReferentielsPage'

export const Route = createFileRoute('/_app/parametrage/referentiels')({
  beforeLoad: () => requireRoles(),
  component: ReferentielsPage,
})
