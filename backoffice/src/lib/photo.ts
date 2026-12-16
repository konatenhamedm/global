/**
 * Réduit une photo (appareil photo d'un téléphone : 4 000 px et 5 à 10 Mo) avant envoi : 1 920 px max, JPEG qualité 85.
 * L'orientation EXIF est appliquée (pas de photo couchée). Les fichiers qui ne sont pas des images (PDF) et les petites images sont renvoyés tels quels.
 */
export async function compresserImage(f: File, max = 1920, qualite = 0.85): Promise<File> {
  if (!f.type.startsWith('image/') || f.type === 'image/gif' || f.type === 'image/svg+xml') return f
  try {
    const bmp = await createImageBitmap(f, { imageOrientation: 'from-image' })
    const echelle = Math.min(1, max / Math.max(bmp.width, bmp.height))
    if (echelle === 1 && f.size < 1_200_000) { bmp.close(); return f }
    const c = document.createElement('canvas')
    c.width = Math.round(bmp.width * echelle); c.height = Math.round(bmp.height * echelle)
    c.getContext('2d')!.drawImage(bmp, 0, 0, c.width, c.height)
    bmp.close()
    const blob = await new Promise<Blob | null>(r => c.toBlob(r, 'image/jpeg', qualite))
    if (!blob || blob.size >= f.size) return f
    return new File([blob], f.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg', lastModified: Date.now() })
  } catch { return f }
}

/** Appareil tactile (téléphone/tablette) : c'est là que « Prendre une photo » a un sens. */
export const estTactile = (): boolean => typeof matchMedia === 'function' && matchMedia('(pointer: coarse)').matches
