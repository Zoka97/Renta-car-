import '@/app/globals.css'
import SiteShell from '@/components/SiteShell'
import { rootMeta } from '@/lib/meta'

export const revalidate = 60
export const generateMetadata = () => rootMeta('en')
export default function Layout({ children }: { children: React.ReactNode }) {
  return <html lang="en"><body><SiteShell lang="en">{children}</SiteShell></body></html>
}
