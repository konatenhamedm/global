import { createFileRoute } from '@tanstack/react-router'

import { ImpressionsPage } from '@/presentation/modules/impressions/ImpressionsPage'

export const Route = createFileRoute('/_app/impressions')({

  component: ImpressionsPage,
})
