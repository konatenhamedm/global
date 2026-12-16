import { useNavigate } from '@tanstack/react-router'
import { BarChart3, FileSignature, Presentation, Printer, ShieldCheck } from 'lucide-react'
import { useState, type FormEvent } from 'react'
import logoBlanc from '@/assets/logo-blanc.png'
import { ApiError } from '@/lib/api'
import { session } from '@/lib/auth'
import { Button } from '@/presentation/components/ui/Button'
import { Input } from '@/presentation/components/ui/Field'
import { Logo } from '@/presentation/layout/Logo'

const FEATURES = [
  { icon: FileSignature, title: 'Contrats de location', text: 'Saisie, contrat Word, signature, encaissements et relances.' },
  { icon: Printer, title: 'Impressions & poses', text: 'Commandes, planning, photos de pose et rappels de retrait.' },
  { icon: Presentation, title: 'Rapports PowerPoint', text: 'Rapport de pose et catalogue des faces libres en un clic.' },
  { icon: BarChart3, title: 'Pilotage', text: 'Taux d’occupation, ventes par client et rentabilité par panneau.' },
]

export function LoginPage() {
  const nav = useNavigate()
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(false)

  async function submit(e: FormEvent) {
    e.preventDefault()
    setError(''); setLoading(true)
    try { await session.login(email.trim(), password); await nav({ to: '/' }) }
    catch (err) { setError(err instanceof ApiError ? err.message : 'Connexion impossible.') }
    finally { setLoading(false) }
  }

  return (
    <div className="grid min-h-screen bg-surface lg:grid-cols-[1.1fr_1fr]">
      <aside className="relative hidden overflow-hidden p-12 text-white lg:flex lg:flex-col lg:justify-between"
        style={{ background: 'radial-gradient(120% 90% at 0% 0%, #2a5099 0%, #1b3b6f 38%, #0d1f3e 100%)' }}>
        {/* swoosh rouge de la charte, en filigrane */}
        <svg aria-hidden viewBox="0 0 800 800" className="pointer-events-none absolute -right-28 -top-16 w-[78%] max-w-none rotate-[8deg] opacity-90" preserveAspectRatio="xMidYMid meet">
          <path d="M60 330C240 90 640 40 770 230c70 105 0 270-210 410 170-110 230-230 160-320C640 220 330 190 60 330Z" fill="#d0202f" opacity=".92" />
        </svg>
        <div aria-hidden className="pointer-events-none absolute inset-x-0 bottom-0 h-1/2 bg-gradient-to-t from-[#08142a]/80 to-transparent" />

        <div className="relative"><img src={logoBlanc} alt="Global Outdoor Systems" className="h-16 w-auto" draggable={false} /></div>

        <div className="relative max-w-lg">
          <p className="mb-3 inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-[11px] font-semibold uppercase tracking-[.18em] text-white/80 ring-1 ring-white/15">Affichage publicitaire · Côte d’Ivoire</p>
          <h2 className="text-4xl font-semibold leading-[1.15] tracking-tight">Vos espaces publicitaires, <span className="text-[#ff7a85]">sous contrôle</span></h2>
          <p className="mt-4 text-base leading-relaxed text-white/75">Un seul outil pour la direction, l’équipe commerciale et le département opération.</p>
          <ul className="mt-9 grid grid-cols-2 gap-3">
            {FEATURES.map(f => (
              <li key={f.title} className="rounded-2xl bg-white/[0.07] p-4 ring-1 ring-white/10 backdrop-blur-sm">
                <f.icon className="size-5 text-[#ff7a85]" strokeWidth={1.8} />
                <div className="mt-2.5 text-sm font-semibold">{f.title}</div>
                <div className="mt-1 text-xs leading-relaxed text-white/65">{f.text}</div>
              </li>
            ))}
          </ul>
        </div>

        <div className="relative flex items-center gap-2 text-xs text-white/60"><ShieldCheck className="size-4" /> Accès par rôle : direction · commercial · opération</div>
      </aside>

      <main className="relative flex items-center justify-center p-6 sm:p-10">
        <div aria-hidden className="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-[#1b3b6f] via-[#1b3b6f] to-[#d0202f] lg:hidden" />
        <div className="w-full max-w-md">
          <div className="mb-10 lg:hidden"><Logo /></div>
          <span className="mb-4 block h-1 w-12 rounded-full bg-[#d0202f]" />
          <h1 className="text-3xl font-semibold tracking-tight text-fg">Bon retour</h1>
          <p className="mb-8 mt-1.5 text-sm text-muted">Connectez-vous à votre espace de gestion.</p>
          <form onSubmit={submit} className="space-y-5">
            <Input label="Adresse e-mail" type="email" autoComplete="username" required value={email} onChange={e => setEmail(e.target.value)} placeholder="vous@global-outdoor.ci" />
            <Input label="Mot de passe" type="password" autoComplete="current-password" required value={password} onChange={e => setPassword(e.target.value)} placeholder="••••••••" />
            {error && <div role="alert" className="rounded-xl border border-bad/25 bg-bad-soft px-4 py-3 text-sm text-bad">{error}</div>}
            <Button type="submit" size="lg" loading={loading} className="w-full">Se connecter</Button>
          </form>
          <p className="mt-8 text-center text-xs text-subtle">© Global Outdoor Systems Côte d’Ivoire</p>
        </div>
      </main>
    </div>
  )
}
