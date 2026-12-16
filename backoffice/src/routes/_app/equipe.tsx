import { createFileRoute } from '@tanstack/react-router'
import { requireRoles } from '@/lib/guards'
import { EquipePage } from '@/presentation/modules/equipe/EquipePage'

export const Route = createFileRoute('/_app/equipe')({
  beforeLoad: () => requireRoles(),
  component: EquipePage,
})
