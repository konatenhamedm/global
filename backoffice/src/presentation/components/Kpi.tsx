import type { ReactNode } from 'react'
import { Card } from './ui/Card'

export function Kpi({ label, value, hint, icon }: { label: string; value: ReactNode; hint?: ReactNode; icon?: ReactNode }) {
  return (
    <Card className="p-4">
      <div className="flex items-start justify-between gap-2"><p className="text-[11px] font-semibold uppercase tracking-wider text-muted">{label}</p>{icon && <span className="text-brand">{icon}</span>}</div>
      <p className="mt-1.5 text-xl font-extrabold tabular-nums text-fg">{value}</p>
      {hint && <p className="mt-0.5 text-xs text-muted">{hint}</p>}
    </Card>
  )
}
