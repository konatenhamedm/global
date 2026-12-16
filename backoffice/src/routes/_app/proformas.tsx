import { createFileRoute } from '@tanstack/react-router'
import { requireRoles } from '@/lib/guards'
import { ProformasPage } from '@/presentation/modules/proformas/ProformasPage'

export const Route = createFileRoute('/_app/proformas')({
  beforeLoad: () => requireRoles('ROLE_COMMERCIAL'),
  component: ProformasPage,
})
