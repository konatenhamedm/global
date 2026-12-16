import { useNavigate, useSearch } from '@tanstack/react-router'
import { useEffect } from 'react'

/** Ouvre un formulaire quand l'URL contient `?<param>=…` (ex. /employees?new=1 depuis une action rapide), puis nettoie l'URL. */
export function useSearchTrigger(param: string, onTrigger: (value: string) => void) {
  const search = useSearch({ strict: false }) as Record<string, unknown>
  const nav = useNavigate()
  const v = search[param]
  useEffect(() => {
    if (v == null || v === '') return
    onTrigger(String(v))
    nav({ to: '.', search: ((prev: Record<string, unknown>) => { const { [param]: _drop, ...rest } = prev; return rest }) as never, replace: true })
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [v])
}
