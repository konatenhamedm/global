import { Camera, ImagePlus } from 'lucide-react'
import { useRef } from 'react'
import { compresserImage, estTactile } from '@/lib/photo'
import { Button } from './Button'

/**
 * Deux façons d'ajouter une photo : « Prendre une photo » (ouvre directement l'appareil photo arrière du téléphone)
 * et « Importer » (galerie / fichiers). Sur ordinateur, seul « Importer » est proposé. La photo est réduite avant envoi.
 */
export function useChoixPhoto(onFile: (f: File) => void, accepter = 'image/*') {
  const cam = useRef<HTMLInputElement>(null), gal = useRef<HTMLInputElement>(null)
  const traiter = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const f = e.target.files?.[0]
    e.target.value = ''
    if (f) onFile(await compresserImage(f))
  }
  const inputs = (
    <>
      <input ref={cam} type="file" accept="image/*" capture="environment" hidden onChange={traiter} />
      <input ref={gal} type="file" accept={accepter} hidden onChange={traiter} />
    </>
  )
  return { camera: () => cam.current?.click(), galerie: () => gal.current?.click(), inputs }
}

export function BoutonsPhoto({ onFile, loading, size = 'sm', accepter, labelImporter = 'Importer', labelPrendre = 'Prendre une photo', className }: {
  onFile: (f: File) => void; loading?: boolean; size?: 'sm' | 'md'; accepter?: string; labelImporter?: string; labelPrendre?: string; className?: string
}) {
  const { camera, galerie, inputs } = useChoixPhoto(onFile, accepter)
  return (
    <div className={className ?? 'flex flex-wrap gap-2'}>
      {inputs}
      {estTactile() && <Button size={size} icon={<Camera className="size-4" />} loading={loading} onClick={camera}>{labelPrendre}</Button>}
      <Button size={size} variant="secondary" icon={<ImagePlus className="size-4" />} loading={loading && !estTactile()} onClick={galerie}>{labelImporter}</Button>
    </div>
  )
}
