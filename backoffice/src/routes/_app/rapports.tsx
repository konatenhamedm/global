import { createFileRoute } from '@tanstack/react-router'

import { RapportsPage } from '@/presentation/modules/rapports/RapportsPage'

export const Route = createFileRoute('/_app/rapports')({

  component: RapportsPage,
})
