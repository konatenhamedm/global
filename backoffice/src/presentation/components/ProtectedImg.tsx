import { useEffect, useState } from 'react'
import { api } from '@/lib/api'

/** Image servie par l'API derrière le JWT : récupérée en blob puis affichée. */
export function ProtectedImg({ path, className, alt = '' }: { path: string; className?: string; alt?: string }) {
  const [src, setSrc] = useState<string>()
  useEffect(() => {
    let url: string | undefined, alive = true
    api.blobUrl(path).then(u => { url = u; if (alive) setSrc(u) }).catch(() => { /* image indisponible */ })
    return () => { alive = false; if (url) URL.revokeObjectURL(url) }
  }, [path])
  return src ? <img src={src} alt={alt} className={className} /> : <div className={`skeleton ${className ?? ''}`} />
}
