import { createFileRoute } from '@tanstack/react-router'
import { CalendrierPage } from '@/presentation/modules/calendrier/CalendrierPage'

export const Route = createFileRoute('/_app/calendrier')({
  component: CalendrierPage,
})
