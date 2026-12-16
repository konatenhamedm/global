import { ImageOff } from 'lucide-react'
import { useState } from 'react'
import { uploadUrl } from '@/lib/media'
import { cn } from '@/lib/utils'

/** Photo d'identification d'un panneau ; repli explicite quand elle est absente ou introuvable. */
export function PanneauImage({ photo, alt, className }: { photo: string | null | undefined; alt: string; className?: string }) {
  const [erreur, setErreur] = useState(false)
  const src = uploadUrl(photo)
  if (!src || erreur) {
    return <div className={cn('flex items-center justify-center rounded-lg bg-surface-2 text-subtle ring-1 ring-line', className)} title="Pas de photo"><ImageOff className="size-5" /></div>
  }
  return <img src={src} alt={alt} loading="lazy" onError={() => setErreur(true)} className={cn('rounded-lg bg-surface-2 object-cover ring-1 ring-line', className)} />
}
