import { useQuery } from '@tanstack/react-query'
import { api } from './api'
import type { Client, Panneau, Reseau, Ville } from './types'
import type { Page } from './api'

export const useClients = (q: string) =>
  useQuery({ queryKey: ['clients', q], queryFn: () => api.get<Client[]>('/gestion/clients', { q, limite: 200 }), staleTime: 60_000 })

/** Panneaux pour les listes déroulantes (jusqu'à 200, filtrables). */
export const usePanneauxSelect = (q: string) =>
  useQuery({ queryKey: ['panneaux-select', q], queryFn: () => api.get<Page<Panneau>>('/gestion/panneaux', { q, pageSize: 200 }), staleTime: 60_000 })

/** Réseaux paramétrés par l'administrateur (filtres, listes déroulantes, exports). */
export const useReseaux = () =>
  useQuery({ queryKey: ['reseaux'], queryFn: () => api.get<Reseau[]>('/gestion/parametrage/reseaux'), staleTime: 60_000 })

/** Toutes les villes du référentiel (Paramétrage → Pays & villes). */
export const useVilles = () =>
  useQuery({ queryKey: ['villes', 'toutes'], queryFn: () => api.get<Ville[]>('/gestion/parametrage/villes'), staleTime: 60_000 })
