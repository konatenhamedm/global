/** Même règle que le backend (Periode::nombreDeMois) : mois entiers + prorata jours/30, bornes incluses. */
export function nombreDeMois(debut: string, fin: string): number {
  if (!debut || !fin) return 0
  const d = new Date(debut + 'T12:00:00'), f = new Date(fin + 'T12:00:00')
  if (f < d) return 0
  const fe = new Date(f); fe.setDate(fe.getDate() + 1)
  const plus = (n: number) => { const x = new Date(d); const day = x.getDate(); x.setDate(1); x.setMonth(x.getMonth() + n); x.setDate(Math.min(day, new Date(x.getFullYear(), x.getMonth() + 1, 0).getDate())); return x }
  let m = 0
  while (plus(m + 1) <= fe) m++
  const reste = Math.round((fe.getTime() - plus(m).getTime()) / 86400000)
  return m + Math.min(reste, 30) / 30
}
