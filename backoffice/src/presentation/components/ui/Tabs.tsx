import type { ReactNode } from 'react'
import { cn } from '@/lib/utils'

export interface TabDef<T extends string> { key: T; label: string; icon?: ReactNode; badge?: number | string }

/** Onglets : découpent un écran dense en sections pour que l'utilisateur ne se perde pas. */
export function Tabs<T extends string>({ tabs, value, onChange, className }: { tabs: TabDef<T>[]; value: T; onChange: (k: T) => void; className?: string }) {
  return (
    <div role="tablist" className={cn('flex gap-1 overflow-x-auto border-b border-line', className)}>
      {tabs.map(t => (
        <button key={t.key} role="tab" type="button" aria-selected={value === t.key} onClick={() => onChange(t.key)}
          className={cn('-mb-px flex shrink-0 items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-semibold transition-colors',
            value === t.key ? 'border-[#d0202f] text-[#1b3b6f]' : 'border-transparent text-muted hover:text-fg')}>
          {t.icon}{t.label}
          {t.badge !== undefined && <span className="rounded-full bg-surface-2 px-1.5 py-0.5 text-[10px] font-bold text-muted">{t.badge}</span>}
        </button>
      ))}
    </div>
  )
}

/** Bloc titré à l'intérieur d'un onglet. */
export function Section({ title, hint, children, className }: { title: string; hint?: string; children: ReactNode; className?: string }) {
  return (
    <section className={cn('rounded-xl border border-line p-4', className)}>
      <h3 className="text-sm font-bold text-[#1b3b6f]">{title}</h3>
      {hint && <p className="mb-3 text-xs text-muted">{hint}</p>}
      <div className={hint ? '' : 'mt-3'}>{children}</div>
    </section>
  )
}
