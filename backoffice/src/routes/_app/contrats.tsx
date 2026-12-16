import { createFileRoute } from '@tanstack/react-router'
import { requireRoles } from '@/lib/guards'
import { ContratsPage } from '@/presentation/modules/contrats/ContratsPage'

export const Route = createFileRoute('/_app/contrats')({
  beforeLoad: () => requireRoles('ROLE_COMMERCIAL'),
  validateSearch: (s: Record<string, unknown>): { new?: string | number } => (s.new == null || s.new === '' ? {} : { new: s.new as string | number }),
  component: ContratsPage,
})
