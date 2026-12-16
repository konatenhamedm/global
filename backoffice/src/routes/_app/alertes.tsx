import { createFileRoute } from '@tanstack/react-router'
import { AlertesPage } from '@/presentation/modules/alertes/AlertesPage'

export const Route = createFileRoute('/_app/alertes')({ component: AlertesPage })
