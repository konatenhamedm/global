import { createFileRoute } from '@tanstack/react-router'
import { requireRoles } from '@/lib/guards'
import { GeographiePage } from '@/presentation/modules/parametrage/GeographiePage'

export const Route = createFileRoute('/_app/parametrage/geographie')({
  beforeLoad: () => requireRoles(),
  component: GeographiePage,
})
