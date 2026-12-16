import { createFileRoute } from '@tanstack/react-router'

import { PanneauxPage } from '@/presentation/modules/panneaux/PanneauxPage'

export const Route = createFileRoute('/_app/panneaux')({

  component: PanneauxPage,
})
