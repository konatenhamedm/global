import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { QueryClientProvider } from '@tanstack/react-query'
import { createRouter, RouterProvider } from '@tanstack/react-router'
import { queryClient } from './lib/query'
import { ToastProvider } from './presentation/components/ui/Toast'
import { routeTree } from './routeTree.gen'
import '@fontsource-variable/geist'
import '@fontsource-variable/geist-mono'
import './index.css'
import { initPwa } from './lib/pwa'

initPwa()

const router = createRouter({ routeTree, defaultPreload: 'intent', context: {}, basepath: import.meta.env.BASE_URL.replace(/\/$/, '') || '/' })
declare module '@tanstack/react-router' { interface Register { router: typeof router } }

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <QueryClientProvider client={queryClient}>
      <ToastProvider><RouterProvider router={router} /></ToastProvider>
    </QueryClientProvider>
  </StrictMode>,
)
