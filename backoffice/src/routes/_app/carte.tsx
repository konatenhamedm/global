import { createFileRoute } from '@tanstack/react-router'
import { CartePage } from '@/presentation/modules/carte/CartePage'

export const Route = createFileRoute('/_app/carte')({
  component: CartePage,
})
