import { describe, expect, it } from 'vitest'
import { addDaysIso, fmtFCFA, fmtPct } from '../format'
import { hasRole } from '../auth'
import type { Me } from '../types'

const me = (role: Me['role']): Me => ({ id: 1, email: 'a@b.ci', nom: 'A', role, roleLibelle: role })

describe('format', () => {
  it('formate les F CFA et les pourcentages', () => {
    expect(fmtFCFA(1250800).replace(/\s/g, ' ')).toContain('1')
    expect(fmtPct(null)).toBe('—')
  })
  it('ajoute des jours à une date ISO', () => { expect(addDaysIso('2026-01-31', 1)).toBe('2026-02-01') })
})

describe('rôles', () => {
  it('la direction englobe tous les rôles', () => { expect(hasRole(me('ROLE_DIRECTION'), 'ROLE_OPERATION')).toBe(true) })
  it('un commercial n\'a pas accès aux opérations', () => { expect(hasRole(me('ROLE_COMMERCIAL'), 'ROLE_OPERATION')).toBe(false) })
  it('sans utilisateur, aucun accès', () => { expect(hasRole(null, 'ROLE_COMMERCIAL')).toBe(false) })
})
