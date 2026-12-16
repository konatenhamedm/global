import logo from '@/assets/logo.png'
import logoBlanc from '@/assets/logo-blanc.png'
import { cn } from '@/lib/utils'

/** Pastille compacte (menu réduit, favicon) : globe bleu marine et swoosh rouge de la charte Global. */
export function LogoMark({ className }: { className?: string }) {
  return (
    <svg viewBox="0 0 64 64" className={cn('size-9', className)} aria-hidden>
      <rect width="64" height="64" rx="16" fill="#1b3b6f" />
      <circle cx="32" cy="34" r="15" fill="none" stroke="#fff" strokeWidth="5" />
      <path d="M14 22C26 6 52 8 56 26" fill="none" stroke="#d0202f" strokeWidth="5" strokeLinecap="round" />
    </svg>
  )
}

/** Logo officiel Global (tiré des documents contractuels). `light` = version blanche pour fonds sombres. */
export function Logo({ compact, light, className }: { compact?: boolean; light?: boolean; className?: string }) {
  if (compact) return <LogoMark className={className} />
  return (
    <div className={cn('flex flex-col items-start gap-1', className)}>
      <img src={light ? logoBlanc : logo} alt="Global Outdoor Systems" className="h-9 w-auto" draggable={false} />
      <span className={cn('pl-0.5 text-[10px] font-bold uppercase tracking-[.22em]', light ? 'text-white/60' : 'text-muted')}>Backoffice</span>
    </div>
  )
}
