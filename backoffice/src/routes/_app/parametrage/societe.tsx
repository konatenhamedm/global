import { createFileRoute } from '@tanstack/react-router'
import { requireRoles } from '@/lib/guards'
import { SocietePage } from '@/presentation/modules/parametrage/SocietePage'

export const Route = createFileRoute('/_app/parametrage/societe')({
  beforeLoad: () => requireRoles(),
  component: SocietePage,
})
