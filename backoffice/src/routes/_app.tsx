import { createFileRoute } from '@tanstack/react-router'
import { requireAuth } from '@/lib/guards'
import { AppShell } from '@/presentation/layout/AppShell'

export const Route = createFileRoute('/_app')({ beforeLoad: requireAuth, component: AppShell })
