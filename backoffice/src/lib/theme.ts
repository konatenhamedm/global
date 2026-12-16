import { useEffect, useState } from 'react'

export function useTheme() {
  const [dark, setDark] = useState(() => document.documentElement.classList.contains('dark'))
  useEffect(() => {
    document.documentElement.classList.toggle('dark', dark)
    try { localStorage.setItem('go_theme', dark ? 'dark' : 'light') } catch { /* noop */ }
    document.querySelector('meta[name="theme-color"]')?.setAttribute('content', dark ? '#08142a' : '#0d1f3e')
  }, [dark])
  return [dark, () => setDark(d => !d)] as const
}
