import type { Canal, EtatPanneau, EtatRapport, ModePaiement, Role, StatutContrat, StatutPaiement, StatutPose, StatutProposition, TypePhoto } from './types'

export type Tone = 'ok' | 'warn' | 'bad' | 'info' | 'pending' | 'neutral' | 'brand'

export const fmtDate = (d: string | Date | null | undefined, opts: Intl.DateTimeFormatOptions = { day: '2-digit', month: 'short', year: 'numeric' }) => {
  if (!d) return '—'
  // « AAAA-MM-JJ » est un jour calendaire : on évite tout décalage de fuseau.
  if (typeof d === 'string' && d.length === 10) return new Intl.DateTimeFormat('fr-FR', { ...opts, timeZone: 'UTC' }).format(new Date(d + 'T12:00:00Z'))
  return new Intl.DateTimeFormat('fr-FR', opts).format(new Date(d))
}
export const isoDate = (d: Date) => {
  const p = (n: number) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`
}
export const todayIso = () => isoDate(new Date())
export const addDaysIso = (iso: string, n: number) => { const d = new Date(iso + 'T12:00:00'); d.setDate(d.getDate() + n); return isoDate(d) }

export const fmtFCFA = (n: number | string | null | undefined) =>
  n == null ? '—' : `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Number(n))} FCFA`
export const fmtNum = (n: number | null | undefined) => (n == null ? '—' : new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(n))
export const fmtPct = (v: number | null | undefined) => (v == null ? '—' : `${v.toLocaleString('fr-FR', { maximumFractionDigits: 1 })} %`)
export const initials = (name: string) => name.split(/\s+/).filter(Boolean).slice(0, 2).map(s => s[0]?.toUpperCase()).join('') || '?'

export const MOIS = ['Janv', 'Févr', 'Mars', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sept', 'Oct', 'Nov', 'Déc']

type Entry = { label: string; tone: Tone }
export const STATUT_CONTRAT: Record<StatutContrat, Entry> = {
  BROUILLON: { label: 'Brouillon', tone: 'neutral' }, EN_ATTENTE: { label: 'À signer', tone: 'warn' }, SIGNE: { label: 'Signé', tone: 'ok' }, ANNULE: { label: 'Annulé', tone: 'bad' },
}
export const STATUT_PAIEMENT: Record<StatutPaiement, Entry> = {
  EN_ATTENTE: { label: 'Impayé', tone: 'bad' }, PARTIEL: { label: 'Partiel', tone: 'warn' }, PAYE: { label: 'Payé', tone: 'ok' },
}
export const MODE_PAIEMENT: Record<ModePaiement, string> = { VIREMENT: 'Virement', CHEQUE: 'Chèque', ESPECES: 'Espèces', MOBILE_MONEY: 'Mobile money', AUTRE: 'Autre' }
export const STATUT_POSE: Record<StatutPose, Entry> = {
  A_PLANIFIER: { label: 'À planifier', tone: 'pending' }, PLANIFIEE: { label: 'Planifiée', tone: 'info' }, POSEE: { label: 'Posée', tone: 'ok' }, RETIREE: { label: 'Retirée', tone: 'neutral' },
}
export const STATUT_PROPOSITION: Record<StatutProposition, Entry> = {
  EN_ATTENTE: { label: 'En attente', tone: 'warn' }, ACCEPTEE: { label: 'Acceptée', tone: 'ok' }, REFUSEE: { label: 'Refusée', tone: 'bad' },
}
export const ETAT_PANNEAU: Record<EtatPanneau, Entry> = {
  LIBRE: { label: 'Libre', tone: 'ok' }, RESERVE: { label: 'Réservé', tone: 'warn' }, OCCUPE: { label: 'Occupé', tone: 'info' },
}
export const ETAT_RAPPORT: Record<EtatRapport, Entry> = {
  A_ENVOYER: { label: 'À envoyer', tone: 'pending' }, ATTENTE_VALIDATION: { label: 'Validation attendue', tone: 'warn' }, VALIDE: { label: 'Validé par le client', tone: 'ok' },
}
export const PHOTOS: Record<TypePhoto, string> = { PRES: 'De près', MI_CHEMIN: 'À mi-chemin', LOIN: 'De loin' }
export const CANAUX: Record<Canal, string> = { TELEPHONE: 'Téléphone', EMAIL: 'E-mail', WHATSAPP: 'WhatsApp', VISITE: 'Visite' }
export const ROLE_LABEL: Record<Role, string> = { ROLE_DIRECTION: 'Direction', ROLE_COMMERCIAL: 'Commercial', ROLE_OPERATION: 'Opération' }
