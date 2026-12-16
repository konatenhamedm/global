import { Check } from 'lucide-react'
import type { LucideIcon } from 'lucide-react'
import { cn } from '@/lib/utils'

export interface Step { id: string; title: string; icon: LucideIcon }

/** Indicateur d'étapes (assistant) : numéros, coche quand terminé, libellés masqués sur mobile sauf l'étape courante. */
export function Stepper({ steps, current, onSelect }: { steps: Step[]; current: number; onSelect?: (i: number) => void }) {
  return (
    <ol className="flex items-center" aria-label="Étapes">
      {steps.map((s, i) => {
        const done = i < current, active = i === current
        return (
          <li key={s.id} className={cn('flex items-center', i < steps.length - 1 && 'flex-1')} aria-current={active ? 'step' : undefined}>
            <button type="button" disabled={!done || !onSelect} onClick={() => onSelect?.(i)} className="group flex items-center gap-2.5 disabled:cursor-default">
              <span className={cn('flex size-9 shrink-0 items-center justify-center rounded-full border-2 text-xs font-bold transition-all',
                done && 'border-emerald-500 bg-emerald-500 text-white', active && 'border-sky-500 bg-sky-500 text-white shadow-lg shadow-sky-500/30',
                !done && !active && 'border-slate-300 bg-white text-slate-400 dark:border-slate-700 dark:bg-slate-900')}>
                {done ? <Check className="size-4" /> : <s.icon className="size-4" />}
              </span>
              <span className={cn('text-xs font-bold', active ? 'block text-fg' : 'hidden text-muted sm:block')}>{s.title}</span>
            </button>
            {i < steps.length - 1 && <span className={cn('mx-3 h-0.5 flex-1 rounded-full transition-colors', done ? 'bg-emerald-500' : 'bg-slate-200 dark:bg-slate-700')} />}
          </li>
        )
      })}
    </ol>
  )
}
