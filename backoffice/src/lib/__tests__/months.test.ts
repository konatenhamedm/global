import { describe, expect, it } from 'vitest'
import { nombreDeMois } from '../months'

describe('nombreDeMois (même règle que Periode::nombreDeMois côté API)', () => {
  it('compte les mois entiers, bornes incluses', () => {
    expect(nombreDeMois('2026-01-01', '2026-12-31')).toBe(12)
    expect(nombreDeMois('2026-03-01', '2026-03-31')).toBe(1)
  })
  it('proratise les jours restants sur 30', () => {
    expect(nombreDeMois('2026-01-01', '2026-01-15')).toBeCloseTo(0.5, 5)
  })
  it('renvoie 0 pour une période invalide', () => {
    expect(nombreDeMois('2026-02-10', '2026-02-01')).toBe(0)
    expect(nombreDeMois('', '')).toBe(0)
  })
})
