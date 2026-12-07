import { useEffect, useLayoutEffect, useState, type MouseEvent, type ReactNode } from "react"
import type { LucideIcon } from "lucide-react"
import {
  BarChart3,
  ChevronRight,
  LayoutDashboard,
  Landmark,
  LogOut,
  Menu,
  Moon,
  PanelLeftClose,
  PanelLeftOpen,
  Sun,
  X,
  UserRound,
} from "lucide-react"

import { Button } from "@/components/ui/button"
import { cn } from "@/lib/utils"
import { appRoutes, navigateApp } from "@/lib/routes"
import { logoutMonbisSession } from "@/lib/monbis-auth"
import { ProfileSettingsModal } from "./profile-settings-modal"
import { ReportFilterProvider } from "./report-filter"
import {
  defaultPreferences,
  getCurrentUser,
  loadAppearancePreferences,
  saveAppearancePreferences,
  type AppearancePreferences,
} from "@/lib/user-preferences"

type NavItem = {
  label: string
  href?: string
  icon?: LucideIcon
  children?: NavItem[]
}

type NavGroup = {
  label: string
  items: NavItem[]
  hideLabel?: boolean
}

type AppShellProps = {
  children: ReactNode
  title: string
  description: string
  activeHref: string
  reportFilterContent?: ReactNode
  showPageTitle?: boolean
}

type ThemeMode = "system" | "light" | "dark"

function getStoredTheme(): ThemeMode {
  if (typeof window === "undefined") return "system"
  const value = window.localStorage.getItem("monbis-theme")
  return value === "light" || value === "dark" ? value : "system"
}

function themeLabel(theme: ThemeMode) {
  return theme === "system" ? "Sistem" : theme === "light" ? "Terang" : "Gelap"
}

function applyTheme(theme: ThemeMode, systemDark: boolean) {
  const isDark = theme === "dark" || (theme === "system" && systemDark)
  document.documentElement.classList.toggle("dark", isDark)
  document.documentElement.style.colorScheme = isDark ? "dark" : "light"
}

function handleAppLinkClick(event: MouseEvent<HTMLAnchorElement>, href: string, afterNavigate?: () => void) {
  if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return
  const target = new URL(href, window.location.href)
  if (target.origin !== window.location.origin) return
  event.preventDefault()
  navigateApp(`${target.pathname}${target.search}${target.hash}`)
  afterNavigate?.()
}

const navGroups: NavGroup[] = [
  {
    label: "Ringkasan",
    hideLabel: true,
    items: [{ label: "Dashboard", href: appRoutes.dashboard, icon: LayoutDashboard }],
  },
  {
    label: "Laporan kredit",
    hideLabel: true,
    items: [{
      label: "Laporan Kredit",
      icon: BarChart3,
      children: [
        {
          label: "Realisasi kredit",
          href: appRoutes.realisasiGrowth,
        },
        {
          label: "Jatuh tempo kredit",
          href: appRoutes.jatuhTempo,
        },
          {
            label: "Pipeline Kredit",
            href: appRoutes.pipelineKredit,
          },
        {
          label: "NPL",
          href: appRoutes.npl,
        },
        {
          label: "RBB Realisasi Kredit",
          href: appRoutes.rbbRealisasiKredit,
        },
        {
          label: "Repayment Rate",
          href: appRoutes.repaymentRate,
        },
        {
          label: "Recovery NPL",
          href: appRoutes.recoveryNpl,
        },
        {
          label: "Potensi NPL",
          href: appRoutes.potensiNpl,
        },
        {
          label: "Flow PAR",
          href: appRoutes.flowPar,
        },
      ],
    }],
  },
  {
    label: "Laporan keuangan",
    hideLabel: true,
    items: [{
      label: "Laporan Keuangan",
      icon: Landmark,
      children: [{ label: "Laba Rugi", href: appRoutes.labaRugi }],
    }],
  },
]

function Navigation({
  activeHref,
  compact,
  onNavigate,
  onExpand,
}: {
  activeHref: string
  compact: boolean
  onNavigate?: () => void
  onExpand?: () => void
}) {
  const [openItem, setOpenItem] = useState<string | null>(() => (
    navGroups.flatMap((group) => group.items)
      .filter((item) => item.label === "KPI Bisnis" || item.children?.some((child) => child.href === activeHref))
      .map((item) => item.label)[0] || null
  ))

  const toggleItem = (label: string) => {
    setOpenItem((current) => current === label ? null : label)
  }

  return (
    <nav aria-label="Navigasi utama" className="space-y-3 sm:space-y-5">
      {navGroups.map((group) => (
        <div key={group.label}>
          {!group.hideLabel && (
            <p
              className={cn(
                "mb-2 px-3 text-[0.68rem] font-semibold uppercase tracking-[0.12em] text-muted-foreground",
                compact && "sr-only",
              )}
            >
              {group.label}
            </p>
          )}
          <div className="space-y-1">
            {group.items.map((item) => {
              const Icon = item.icon
              const hasChildren = Boolean(item.children?.length)
              const isOpen = openItem === item.label
              const isActive = item.href === activeHref || item.children?.some((child) => child.href === activeHref)

              return (
                <div key={item.href || item.label}>
                  {hasChildren ? (
                    <button
                      type="button"
                      aria-expanded={compact ? undefined : isOpen}
                      aria-label={compact ? item.label : undefined}
                      title={compact ? item.label : undefined}
                      onClick={() => compact ? onExpand?.() : toggleItem(item.label)}
                      className={cn(
                        "group flex min-h-10 w-full items-center gap-3 rounded-lg px-3 text-left text-sm font-medium text-muted-foreground outline-none transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-3 focus-visible:ring-ring/50 sm:min-h-11",
                        compact && "justify-center px-0",
                        isActive && "bg-muted text-foreground",
                      )}
                    >
                      {Icon && <Icon className="size-[1.05rem] shrink-0" aria-hidden="true" />}
                      <span className={cn("min-w-0 truncate", compact && "sr-only")}>{item.label}</span>
                      {!compact && <ChevronRight className={cn("ml-auto size-4 transition-transform", isOpen && "rotate-90")} aria-hidden="true" />}
                    </button>
                  ) : item.href ? (
                    <a
                      href={item.href}
                      aria-current={isActive ? "page" : undefined}
                      onClick={(event) => handleAppLinkClick(event, item.href!, onNavigate)}
                      className={cn(
                        "group flex min-h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium text-muted-foreground outline-none transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-3 focus-visible:ring-ring/50 sm:min-h-11",
                        compact && "justify-center px-0",
                        isActive && "bg-muted text-foreground hover:bg-muted",
                      )}
                    >
                      {Icon && <Icon className="size-[1.05rem] shrink-0" aria-hidden="true" />}
                      <span className={cn("min-w-0 truncate", compact && "sr-only")}>{item.label}</span>
                      {!compact && isActive && <ChevronRight className="ml-auto size-4" aria-hidden="true" />}
                    </a>
                  ) : null}

                  {hasChildren && isOpen && !compact && (
                    <div className="ml-4 mt-1 space-y-1 border-l border-border pl-3">
                      {item.children?.map((child) => {
                        const childActive = child.href === activeHref
                        return child.href ? (
                          <a
                            key={child.href}
                            href={child.href}
                            aria-current={childActive ? "page" : undefined}
                            onClick={(event) => handleAppLinkClick(event, child.href!, onNavigate)}
                            className={cn(
                              "flex min-h-9 min-w-0 items-center rounded-lg px-3 py-1.5 text-sm font-medium text-muted-foreground outline-none transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-3 focus-visible:ring-ring/50 sm:min-h-10",
                              childActive && "bg-muted text-foreground hover:bg-muted",
                            )}
                          >
                            <span className="min-w-0 whitespace-normal leading-5">{child.label}</span>
                          </a>
                        ) : null
                      })}
                    </div>
                  )}
                </div>
              )
            })}
          </div>
        </div>
      ))}
    </nav>
  )
}

function Brand({ compact, onNavigate }: { compact: boolean; onNavigate?: () => void }) {
  return (
    <a
      href={appRoutes.dashboard}
      aria-label="MONBIS, buka halaman utama"
      onClick={(event) => handleAppLinkClick(event, appRoutes.dashboard, onNavigate)}
      className={cn(
        "flex min-h-11 items-center gap-3 rounded-lg px-2 outline-none focus-visible:ring-3 focus-visible:ring-ring/50",
        compact && "justify-center px-0",
      )}
    >
      <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary text-sm font-bold text-primary-foreground">
        M
      </span>
      <span className={cn("min-w-0", compact && "sr-only")}>
        <span className="block truncate text-sm font-semibold tracking-tight text-foreground">
          MONBIS
        </span>
        <span className="block truncate text-xs text-muted-foreground">
          Laporan bisnis
        </span>
      </span>
    </a>
  )
}

function Sidebar({
  compact,
  mobile = false,
  activeHref,
  onClose,
  onToggleCollapse,
  onToggleTheme,
  onOpenProfile,
  onLogout,
  theme,
  systemDark,
  currentUserName,
}: {
  compact: boolean
  mobile?: boolean
  activeHref: string
  onClose?: () => void
  onToggleCollapse?: () => void
  onToggleTheme: () => void
  onOpenProfile: () => void
  onLogout: () => void
  theme: ThemeMode
  systemDark: boolean
  currentUserName: string
}) {
  const dark = theme === "dark" || (theme === "system" && systemDark)
  const actionClass = cn(
    "min-h-10 w-full justify-start gap-3 rounded-lg px-3 text-sm font-medium text-muted-foreground",
    compact && "justify-center px-0",
  )

  return (
    <aside
      aria-label="Navigasi MONBIS"
      className={cn(
        "flex h-full min-h-0 flex-col border-r border-sidebar-border bg-sidebar text-sidebar-foreground",
        mobile ? "w-[min(90vw,320px)] shadow-xl" : compact ? "w-[76px]" : "w-64",
      )}
    >
      <div
        className={cn(
          "flex min-h-16 items-center border-b border-sidebar-border px-2",
          compact && !mobile && "min-h-24 flex-col justify-center gap-1 py-2",
          compact && !mobile ? "justify-center" : "justify-between",
        )}
      >
        <Brand compact={compact && !mobile} onNavigate={onClose} />
        {!mobile && onToggleCollapse && (
          <Button
            type="button"
            variant="ghost"
            size="icon"
            className="size-9 shrink-0"
            aria-label={compact ? "Bentangkan sidebar" : "Ciutkan sidebar"}
            aria-expanded={!compact}
            title={compact ? "Bentangkan sidebar" : "Ciutkan sidebar"}
            onClick={onToggleCollapse}
          >
            {compact ? <PanelLeftOpen aria-hidden="true" /> : <PanelLeftClose aria-hidden="true" />}
          </Button>
        )}
        {mobile && (
          <Button
            type="button"
            variant="ghost"
            size="icon"
            className="size-11"
            aria-label="Tutup menu navigasi"
            onClick={onClose}
          >
            <X aria-hidden="true" />
          </Button>
        )}
      </div>

      <div className="min-h-0 flex-1 overscroll-contain overflow-y-auto px-2.5 py-4 sm:px-3 sm:py-5">
        <Navigation activeHref={activeHref} compact={compact && !mobile} onNavigate={onClose} onExpand={onToggleCollapse} />
      </div>

      {!mobile && <div className="mt-auto space-y-1 border-t border-sidebar-border p-2">
        <Button type="button" variant="ghost" className={actionClass} onClick={onToggleTheme} aria-label={`Ganti tema, saat ini ${themeLabel(theme)}`} title={`Tema ${themeLabel(theme)}`}>
          {dark ? <Moon aria-hidden="true" /> : <Sun aria-hidden="true" />}
          {!compact && <span>Tema {dark ? "gelap" : "terang"}</span>}
        </Button>
        <Button type="button" variant="ghost" className={actionClass} onClick={onOpenProfile} aria-label={`Buka profil ${currentUserName}`} title={`Profil ${currentUserName}`}>
          <UserRound aria-hidden="true" />
          {!compact && <span className="min-w-0 truncate">Profil</span>}
        </Button>
        <Button type="button" variant="ghost" className={cn(actionClass, "hover:text-destructive")} onClick={onLogout} aria-label="Keluar dari MONBIS" title="Keluar dari MONBIS">
          <LogOut aria-hidden="true" />
          {!compact && <span>Keluar</span>}
        </Button>
      </div>}
    </aside>
  )
}

export function AppShell({
  children,
  title,
  description,
  activeHref,
  reportFilterContent,
  showPageTitle = true,
}: AppShellProps) {
  const [collapsed, setCollapsed] = useState(false)
  const [mobileOpen, setMobileOpen] = useState(false)
  const [profileOpen, setProfileOpen] = useState(false)
  const [theme, setTheme] = useState<ThemeMode>(getStoredTheme)
  const [currentUser] = useState(getCurrentUser)
  const [appearance, setAppearance] = useState<AppearancePreferences>(() => loadAppearancePreferences(getCurrentUser().key))
  const [systemDark, setSystemDark] = useState(() => (
    typeof window !== "undefined" && window.matchMedia("(prefers-color-scheme: dark)").matches
  ))

  const toggleTheme = () => setTheme((current) => {
    const isDark = current === "dark" || (current === "system" && systemDark)
    const next = isDark ? "light" : "dark"
    document.documentElement.classList.add("theme-switching")
    applyTheme(next, systemDark)
    window.requestAnimationFrame(() => {
      window.requestAnimationFrame(() => document.documentElement.classList.remove("theme-switching"))
    })
    return next
  })

  async function logout() {
    const next = `${window.location.pathname}${window.location.search}`
    await logoutMonbisSession()
    window.location.replace(`${appRoutes.loginMonbisV2}?next=${encodeURIComponent(next)}`)
  }

  useEffect(() => {
    const media = window.matchMedia("(prefers-color-scheme: dark)")
    const syncSystemTheme = () => setSystemDark(media.matches)
    syncSystemTheme()
    media.addEventListener("change", syncSystemTheme)
    return () => media.removeEventListener("change", syncSystemTheme)
  }, [])

  useLayoutEffect(() => {
    applyTheme(theme, systemDark)
    window.localStorage.setItem("monbis-theme", theme)
  }, [systemDark, theme])

  useEffect(() => {
    const root = document.documentElement
    root.dataset.uiDensity = appearance.density
    root.dataset.uiFontScale = appearance.fontScale
    saveAppearancePreferences(currentUser.key, appearance)
  }, [appearance, currentUser.key])

  useEffect(() => {
    if (!profileOpen) return undefined
    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === "Escape") setProfileOpen(false)
    }
    window.addEventListener("keydown", onKeyDown)
    return () => window.removeEventListener("keydown", onKeyDown)
  }, [profileOpen])

  useEffect(() => {
    if (!mobileOpen) {
      document.body.style.overflow = ""
      return undefined
    }

    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === "Escape") {
        setMobileOpen(false)
      }
    }

    document.body.style.overflow = "hidden"
    window.addEventListener("keydown", onKeyDown)

    return () => {
      document.body.style.overflow = ""
      window.removeEventListener("keydown", onKeyDown)
    }
  }, [mobileOpen])

  return (
    <div className="density-app flex h-[100dvh] min-h-0 overflow-hidden bg-muted/35 text-foreground">
      <div className="flex h-full min-h-0 w-full flex-col lg:flex-row">
        <div
          className={cn(
            "relative z-40 hidden h-full shrink-0 border-sidebar-border transition-[width] duration-150 lg:block",
            collapsed ? "w-[76px]" : "w-64",
          )}
        >
          <Sidebar
            compact={collapsed}
            activeHref={activeHref}
            onToggleCollapse={() => setCollapsed((value) => !value)}
            onToggleTheme={toggleTheme}
            onOpenProfile={() => setProfileOpen(true)}
            onLogout={() => void logout()}
            theme={theme}
            systemDark={systemDark}
            currentUserName={currentUser.name}
          />
        </div>

        {mobileOpen && (
          <div className="fixed inset-0 z-[60] lg:hidden">
            <button
              type="button"
              aria-label="Tutup menu navigasi"
              className="absolute inset-0 cursor-default bg-foreground/35"
              onClick={() => setMobileOpen(false)}
            />
            <div className="relative h-full">
              <Sidebar
                compact={false}
                mobile
                activeHref={activeHref}
                onClose={() => setMobileOpen(false)}
                onToggleTheme={toggleTheme}
                onOpenProfile={() => { setProfileOpen(true); setMobileOpen(false) }}
                onLogout={() => void logout()}
                theme={theme}
                systemDark={systemDark}
                currentUserName={currentUser.name}
              />
            </div>
          </div>
        )}

        <header className="flex h-14 shrink-0 items-center justify-between gap-2 border-b bg-background px-3 lg:hidden">
          <Button type="button" variant="outline" size="icon-lg" className="size-11" aria-label={mobileOpen ? "Tutup navigasi" : "Buka navigasi"} aria-expanded={mobileOpen} onClick={() => setMobileOpen((open) => !open)}>
            {mobileOpen ? <X aria-hidden="true" /> : <Menu aria-hidden="true" />}
          </Button>
          <div className="flex items-center gap-2">
            <Button type="button" variant="outline" size="icon-lg" className="size-11" aria-label={`Beralih ke mode ${theme === "dark" || (theme === "system" && systemDark) ? "terang" : "gelap"}`} onClick={toggleTheme}>
              {theme === "dark" || (theme === "system" && systemDark) ? <Sun aria-hidden="true" /> : <Moon aria-hidden="true" />}
            </Button>
            <Button type="button" variant="outline" size="icon-lg" className="size-11" aria-label={`Buka profil ${currentUser.name}`} onClick={() => setProfileOpen(true)}>
              <UserRound aria-hidden="true" />
            </Button>
          </div>
        </header>

        <div className="flex min-h-0 min-w-0 flex-1 flex-col lg:h-full">
          <main className="relative z-0 min-h-0 min-w-0 flex-1 overflow-hidden">
            {showPageTitle && <div className="border-b bg-background px-4 py-3 sm:px-6 lg:px-8"><h1 className="text-sm font-semibold">{title}</h1><p className="mt-0.5 text-xs text-muted-foreground">{description}</p></div>}
            <ReportFilterProvider value={reportFilterContent}>{children}</ReportFilterProvider>
          </main>
        </div>
      </div>
      <ProfileSettingsModal
        open={profileOpen}
        user={currentUser}
        preferences={appearance}
        onChange={setAppearance}
        onReset={() => setAppearance(defaultPreferences)}
        onLogout={() => void logout()}
        onClose={() => setProfileOpen(false)}
      />
    </div>
  )
}
