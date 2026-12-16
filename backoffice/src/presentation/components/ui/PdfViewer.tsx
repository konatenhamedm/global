import { Download } from 'lucide-react'
import { useEffect, useState } from 'react'
import { api } from '@/lib/api'
import { Button } from './Button'
import { Modal } from './Modal'
import { Spinner } from './misc'

export interface SourcePdf { path: string; nom: string; body?: unknown; params?: Record<string, string | number | boolean> }

/** Aperçu d'un PDF dans une modale (visionneuse du navigateur) avec bouton de téléchargement. */
export function PdfViewer({ source, titre, onClose }: { source: SourcePdf | null; titre: string; onClose: () => void }) {
  const [doc, setDoc] = useState<{ url: string; nom: string } | null>(null)
  const [erreur, setErreur] = useState(false)
  useEffect(() => {
    if (!source) return
    let url: string | null = null, annule = false
    setDoc(null); setErreur(false)
    api.fichier(source.path, source.nom, source.body, source.params).then(d => { url = d.url; if (annule) URL.revokeObjectURL(d.url); else setDoc(d) }).catch(() => !annule && setErreur(true))
    return () => { annule = true; if (url) URL.revokeObjectURL(url) }
  }, [source])
  const telecharger = () => { if (doc) Object.assign(document.createElement('a'), { href: doc.url, download: doc.nom }).click() }
  return (
    <Modal open={!!source} onClose={onClose} size="4xl" title={titre} description={doc?.nom}
      footer={<><Button variant="secondary" onClick={onClose}>Fermer</Button><Button icon={<Download className="size-4" />} disabled={!doc} onClick={telecharger}>Télécharger</Button></>}>
      <div className="h-[72vh] overflow-hidden rounded-xl border border-line bg-surface-2">
        {erreur ? <p className="p-8 text-center text-sm text-bad">Impossible de générer le document.</p>
          : !doc ? <div className="flex h-full items-center justify-center"><Spinner /></div>
          : <iframe title={titre} src={doc.url} className="size-full" />}
      </div>
    </Modal>
  )
}
