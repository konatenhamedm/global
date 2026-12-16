import { createFileRoute } from '@tanstack/react-router'
import { requireRoles } from '@/lib/guards'
import { ReseauxPage } from '@/presentation/modules/parametrage/ReseauxPage'

export const Route = createFileRoute('/_app/parametrage/reseaux')({
  beforeLoad: () => requireRoles(),
  component: ReseauxPage,
})
