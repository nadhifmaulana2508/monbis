import { useEffect, useState } from "react"
import { LoaderCircle } from "lucide-react"

import { validateMonbisSession } from "@/lib/monbis-auth"
import { LoginPage } from "@/features/login/login-page"

type SessionState = "checking" | "signed-out" | "signed-in"

function isCabangDestination() {
  const path = window.location.pathname
  const next = new URLSearchParams(window.location.search).get("next") || ""
  return [path, next].some((value) => /(?:^|\/)tv[-_]cabang(?:-2)?(?:\/|$)/i.test(value))
}

function phpTvHref() {
  const isCabang = isCabangDestination()
  if (import.meta.env.DEV) return isCabang ? "/tv.html?mode=cabang" : "/tv.html"

  const pathPrefix = window.location.pathname.match(/^(.*)\/(?:v2-react|v-2)(?:\/|$)/i)?.[1] || ""
  const destination = isCabang ? "tv-cabang" : "tv"
  return `${window.location.origin}${pathPrefix}/${destination}`
}

function SessionCheck() {
  return <main className="grid min-h-[100dvh] place-items-center bg-background px-4 text-sm text-muted-foreground"><div className="flex items-center gap-2"><LoaderCircle className="size-4 animate-spin" aria-hidden="true" />Memverifikasi sesi MONBIS...</div></main>
}

function App() {
  const isLoginRoute = window.location.pathname.endsWith("/login-monbis-v2")
  const [session, setSession] = useState<SessionState>("checking")

  useEffect(() => {
    if (!isLoginRoute) return
    let active = true
    void validateMonbisSession().then((user) => {
      if (active) setSession(user ? "signed-in" : "signed-out")
    })
    return () => { active = false }
  }, [isLoginRoute])

  useEffect(() => {
    if (!isLoginRoute || session === "checking" || session === "signed-out") return
    window.location.replace(phpTvHref())
  }, [isLoginRoute, session])

  if (!isLoginRoute || session === "checking" || session === "signed-in") return <SessionCheck />
  return <LoginPage onLogin={() => setSession("signed-in")} />
}

export default App
