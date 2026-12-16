import { useEffect, useState, useSyncExternalStore } from 'react'

/** Événement « installer l'application » (Chrome/Edge/Android) : mémorisé pour proposer un bouton Installer. */
interface InstallEvent extends Event { prompt: () => Promise<void>; userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }> }
let differe: InstallEvent | null = null
const ecouteurs = new Set<() => void>()
const emit = () => ecouteurs.forEach(f => f())

/** Enregistre le service worker (mise à jour automatique) et capte l'invitation d'installation. */
export function initPwa(): void {
  window.addEventListener('beforeinstallprompt', e => { e.preventDefault(); differe = e as InstallEvent; emit() })
  window.addEventListener('appinstalled', () => { differe = null; emit() })
  if ('serviceWorker' in navigator && import.meta.env.PROD) {
    void import('virtual:pwa-register').then(({ registerSW }) => registerSW({ immediate: true }))
  }
}

export const estInstallee = (): boolean => window.matchMedia('(display-mode: standalone)').matches || (navigator as unknown as { standalone?: boolean }).standalone === true
export const estIos = (): boolean => /iphone|ipad|ipod/i.test(navigator.userAgent)

/** Bouton « Installer » : disponible quand le navigateur propose l'installation ; sur iOS, une consigne (Partager → Sur l'écran d'accueil). */
export function useInstallation() {
  const peutInstaller = useSyncExternalStore(f => { ecouteurs.add(f); return () => { ecouteurs.delete(f) } }, () => differe !== null)
  return {
    peutInstaller,
    consigneIos: !estInstallee() && estIos(),
    installer: async () => { if (!differe) return; await differe.prompt(); await differe.userChoice; differe = null; emit() },
  }
}

/** true quand l'appareil n'a plus de connexion. */
export function useHorsLigne(): boolean {
  const [hors, setHors] = useState(!navigator.onLine)
  useEffect(() => {
    const on = () => setHors(false), off = () => setHors(true)
    window.addEventListener('online', on); window.addEventListener('offline', off)
    return () => { window.removeEventListener('online', on); window.removeEventListener('offline', off) }
  }, [])
  return hors
}
