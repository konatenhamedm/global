import { API_URL } from './api'

/** URL publique d'un fichier du dossier uploads/ de l'API (photos de panneaux), à partir de son chemin relatif. */
export const uploadUrl = (chemin: string | null | undefined): string | null =>
  chemin ? `${API_URL.replace(/\/api\/?$/, '')}/uploads/${chemin.replace(/^\/+/, '')}` : null
