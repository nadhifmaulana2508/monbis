import { useCallback, useEffect, useLayoutEffect, useMemo, useRef, useState, type FormEvent } from "react"
import {
  Check,
  ChevronDown,
  ChevronLeft,
  ChevronRight,
  Eye,
  EyeOff,
  Expand,
  LoaderCircle,
  LogIn,
  Moon,
  Pause,
  Play,
  RefreshCw,
  Settings2,
  Sun,
  X,
} from "lucide-react"

import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import tvLogo from "./monbis-tv-logo.webp"
import {
  createTvCabangSession,
  loadTvData,
  loadTvDefaults,
  logoutTvSession,
  verifyTvDireksiPin,
  type TvData,
  type TvFilters,
  type TvMode,
  type TvOffice,
} from "./tv-display-data"
import { TvDataPanel, TvTrendPanel } from "./tv-display-panels"
import { TvMacroTrendSlide } from "./tv-macro-trend-slide"
import { TvMonitoringRealisasiSlide } from "./tv-monitoring-realisasi-slide"
import { TvOverviewSlide } from "./tv-overview-slide"
import { TvPerformanceSlide } from "./tv-performance-slide"
import { TvProductsSlide } from "./tv-products-slide"
import { TvCreditQualitySlide } from "./tv-credit-quality-slide"
import { TvRunoffRecoverySlide } from "./tv-runoff-recovery-slide"
import { TvSavingsDepositsSlide } from "./tv-savings-deposits-slide"
import { TvMacroDistributionSlide } from "./tv-macro-distribution-slide"
import { TvPosterOverlay } from "./tv-poster-overlay"
import "./tv-display-page.css"

const slides = [
  { title: "Ringkasan Makro", caption: "Posisi portofolio, pendanaan, dan indikator utama", panels: [
    { title: "Saldo Bank", key: "saldo_bank" }, { title: "Tren Kredit dan NPL", key: "test tren npl" },
    { title: "Repayment Rate", key: "test rr cabang" }, { title: "Ringkasan Keuangan", key: "tv_makro_summary" },
  ] },
  { title: "Monitoring Realisasi", caption: "Pergerakan realisasi per periode", panels: [
    { title: "Realisasi Cabang", key: "tv realisasi monitoring" },
  ] },
  { title: "Tren Portofolio", caption: "Perkembangan metrik dari waktu ke waktu", panels: [
    { title: "Tren Makro Mingguan", key: "tren_makro_mingguan", trend: true },
    { title: "Indikator Makro", key: "tv_makro_summary" },
  ] },
  { title: "Run-off dan Recovery", caption: "Perbandingan realisasi, pelunasan, flow, dan pemulihan NPL", panels: [
    { title: "Run-off dan Realisasi", key: "test runoff korwil" },
    { title: "Flow dan Recovery NPL", key: "test flow recovery npl" },
    { title: "Tren Run-off", key: "tren_runoff_realisasi", trend: true },
  ] },
  { title: "Realisasi dan Produk", caption: "Capaian berdasarkan produk dan kantor", panels: [
    { title: "Tren Portofolio Kredit", key: "tren_portofolio_kredit", trend: true },
    { title: "Realisasi per Produk", key: "realisasi_by_produk" },
  ] },
  { title: "Performa Terbaik", caption: "Perbandingan realisasi, kualitas kredit, dan repayment rate", panels: [
    { title: "Top Realisasi", key: "test top realisasi" },
    { title: "Performa NPL", key: "test top bottom npl" },
    { title: "Repayment Rate", key: "test rr cabang" },
  ] },
  { title: "Kualitas Kredit", caption: "Posisi NPL dan perubahan kualitas kredit", panels: [
    { title: "Top dan Bottom NPL", key: "test top bottom npl" },
    { title: "Perubahan NPL", key: "test delta npl" },
    { title: "Bottom Realisasi Cabang", key: "test top realisasi" },
  ] },
  { title: "Simpanan", caption: "Rekapitulasi tabungan dan deposito per cabang", panels: [
    { title: "Deposito", key: "test perkembangan deposito" },
    { title: "Tabungan", key: "test perkembangan tabungan" },
  ] },
  { title: "Aset dan Laba", caption: "Distribusi aset dan laba rugi per kantor", panels: [
    { title: "Aset dan Laba per Kantor", key: "distribusi_makro_kantor", category: "asset-profit" },
  ] },
  { title: "Pendapatan dan Beban", caption: "Distribusi pendapatan dan beban per kantor", panels: [
    { title: "Pendapatan dan Beban per Kantor", key: "distribusi_makro_kantor", category: "income-expense" },
  ] },
] as const
const tvMonthLabels = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"]

type TvDisplayPageProps = { mode: TvMode }
type TvAccess = "checking" | "pin" | "ready" | "error"
type TvPicker = "office" | "screen-profile"

const screenProfiles = [
  { value: "auto", label: "Otomatis" },
  { value: "tv_sd", label: "SD · 854 × 480" },
  { value: "tv_nhd", label: "nHD · 640 × 360" },
  { value: "tv_xga", label: "XGA · 1024 × 576" },
  { value: "tv_hd", label: "HD · 1366 × 768" },
  { value: "tv_fhd", label: "Full HD · 1920 × 1080" },
  { value: "tv_qhd", label: "QHD · 2560 × 1440" },
  { value: "tv_4k", label: "4K UHD · 3840 × 2160" },
  { value: "tablet", label: "Tablet" },
  { value: "mobile", label: "Mobile" },
]

function localDate() {
  const now = new Date()
  return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, "0")}-${String(now.getDate()).padStart(2, "0")}`
}

function readStorage(key: string) {
  try { return localStorage.getItem(key) || "" } catch { return "" }
}

function writeStorage(key: string, value: string) {
  try { localStorage.setItem(key, value) } catch { /* Continue without saved kiosk preferences. */ }
}

function clearStorage(key: string) {
  try { localStorage.removeItem(key) } catch { /* Continue if storage is unavailable. */ }
}

function asRecord(value: unknown): Record<string, unknown> {
  return value && typeof value === "object" && !Array.isArray(value) ? value as Record<string, unknown> : {}
}

function distributionForCategory(value: unknown, category: string | undefined) {
  if (!category || !value || typeof value !== "object" || Array.isArray(value)) return value
  const source = value as Record<string, unknown>
  const metrics = source.metrics && typeof source.metrics === "object" && !Array.isArray(source.metrics)
    ? source.metrics as Record<string, unknown>
    : null
  if (!metrics) return value
  const keys = category === "asset-profit" ? ["aset", "laba"] : ["pendapatan", "beban"]
  const selectedMetrics = Object.fromEntries(keys.filter((key) => key in metrics).map((key) => [key, metrics[key]]))
  return { metrics: selectedMetrics, ...(source.branch_ytd ? { branch_ytd: source.branch_ytd } : {}) }
}

function loginHref() {
  const appPath = window.location.pathname.match(/^(.*)\/tv(?:[-_]cabang)?\/?$/i)?.[1] || ""
  const login = new URL(`${appPath}/login`, window.location.origin)
  login.searchParams.set("next", "tv-cabang")
  return login.toString()
}

function officeLabel(value: string, offices: TvOffice[]) {
  if (value === "konsolidasi") return "Konsolidasi"
  if (["SEMARANG", "SOLO", "BANYUMAS", "PEKALONGAN"].includes(value)) {
    return `Korwil ${value.charAt(0)}${value.slice(1).toLowerCase()}`
  }
  const office = offices.find((item) => String(item.kode_kantor).padStart(3, "0") === value)
  return `${value} · ${office?.nama_kantor || office?.nama_cabang || "Kantor"}`
}

function compactOfficeLabel(value: string, offices: TvOffice[]) {
  if (value === "konsolidasi") return "KONSOLIDASI"
  if (value === "000") return "KANTOR PUSAT"
  if (["SEMARANG", "SOLO", "BANYUMAS", "PEKALONGAN"].includes(value)) return `KORWIL ${value}`
  const office = offices.find((item) => String(item.kode_kantor).padStart(3, "0") === value)
  const name = String(office?.nama_kantor || office?.nama_cabang || value).replace(/^Kc\.\s*/i, "")
  return `KC. ${name}`.toLocaleUpperCase("id-ID")
}

function TvAccessCard({ mode, error, onRetry }: { mode: TvMode; error: string; onRetry: () => void }) {
  const branch = mode === "cabang"
  return <main className="grid min-h-dvh place-items-center bg-background px-4 py-6 text-foreground">
      <Card className="w-full max-w-md border border-border/80 shadow-lg ring-0">
      <CardHeader className="space-y-2">
        <img src={tvLogo} alt="MONBIS" className="size-12 rounded-xl object-cover" />
        <CardTitle className="text-xl">TV MONBIS</CardTitle>
        <CardDescription>{branch ? "Gunakan sesi MONBIS dengan akses kantor cabang." : "Masukkan PIN untuk membuka tampilan konsolidasi."}</CardDescription>
      </CardHeader>
      <CardContent className="space-y-4">
        <div role="alert" className="rounded-lg border border-border bg-muted/50 px-3 py-2.5 text-sm text-muted-foreground">{error}</div>
        <div className="flex flex-wrap gap-2">
          {branch ? <>
            <Button onClick={onRetry}><RefreshCw data-icon="inline-start" /> Coba lagi</Button>
            <Button variant="outline" render={<a href={loginHref()} />}><LogIn data-icon="inline-start" /> Login MONBIS</Button>
          </> : <Button onClick={onRetry}><RefreshCw data-icon="inline-start" /> Masukkan PIN lagi</Button>}
        </div>
      </CardContent>
    </Card>
  </main>
}

export function TvDisplayPage({ mode }: TvDisplayPageProps) {
  const [viewport, setViewport] = useState(() => ({ width: window.innerWidth || 1920, height: window.innerHeight || 1080, screenWidth: window.screen.width || window.innerWidth || 1920 }))
  const [slideFitScale, setSlideFitScale] = useState(1)
  const [access, setAccess] = useState<TvAccess>(() => {
    if (mode !== "direksi") return "checking"
    const expiresAt = Number(readStorage("tv_kiosk_expires_at"))
    const authorized = readStorage("tv_kiosk_authorized") === "true" && expiresAt > Date.now()
    if (!authorized) {
      clearStorage("tv_kiosk_authorized")
      clearStorage("tv_kiosk_expires_at")
    }
    return authorized ? "ready" : "pin"
  })
  const [accessError, setAccessError] = useState("")
  const [accessAttempt, setAccessAttempt] = useState(0)
  const [branchScope, setBranchScope] = useState<{ branch: string; korwil: string } | null>(null)
  const [pin, setPin] = useState("")
  const [pinBusy, setPinBusy] = useState(false)
  const [pinError, setPinError] = useState("")
  const [datesReady, setDatesReady] = useState(false)
  const [initialDailyDate, setInitialDailyDate] = useState("")
  const [offices, setOffices] = useState<TvOffice[]>([])
  const [filters, setFilters] = useState<TvFilters>({ closingDate: "", dailyDate: "", office: mode === "cabang" ? "001" : "konsolidasi" })
  const [draftFilters, setDraftFilters] = useState<TvFilters>(filters)
  const [showSettings, setShowSettings] = useState(false)
  const [activePicker, setActivePicker] = useState<TvPicker | null>(null)
  const [posterVisible, setPosterVisible] = useState(() => mode === "direksi" && readStorage("tv_kiosk_authorized") === "true" && Number(readStorage("tv_kiosk_expires_at")) > Date.now())
  const [posterCycle, setPosterCycle] = useState(0)
  const [theme, setTheme] = useState<"dark" | "light">(() => readStorage("tv_theme_preference") === "dark" ? "dark" : "light")
  const [zoom, setZoom] = useState(() => Math.min(120, Math.max(80, Number(readStorage("tv_zoom")) || 100)))
  const [draftZoom, setDraftZoom] = useState(zoom)
  const [slideDurationSeconds, setSlideDurationSeconds] = useState(() => Math.min(120, Math.max(5, Number(readStorage("tv_slide_duration_seconds")) || 30)))
  const [draftSlideDurationSeconds, setDraftSlideDurationSeconds] = useState(slideDurationSeconds)
  const [textScale, setTextScale] = useState(() => Math.min(3, Math.max(1, Number(readStorage("tv_text_scale")) || 1)))
  const [draftTextScale, setDraftTextScale] = useState(textScale)
  const [screenProfile, setScreenProfile] = useState(() => {
    const saved = readStorage("tv_screen_profile")
    return screenProfiles.some((profile) => profile.value === saved) ? saved : "auto"
  })
  const [draftScreenProfile, setDraftScreenProfile] = useState(screenProfile)
  const [data, setData] = useState<TvData>({})
  const [loading, setLoading] = useState(false)
  const [dataError, setDataError] = useState("")
  const [lastUpdated, setLastUpdated] = useState("")
  const [refreshVersion, setRefreshVersion] = useState(0)
  const [currentSlide, setCurrentSlide] = useState(0)
  const [paused, setPaused] = useState(() => readStorage("tv_slideshow_paused") === "1")
  const [fullScreen, setFullScreen] = useState(false)
  const [fullScreenError, setFullScreenError] = useState("")
  const [controlsVisible, setControlsVisible] = useState(true)
  const [compactControlsHidden, setCompactControlsHidden] = useState(false)
  const fitStageRef = useRef<HTMLElement>(null)
  const fitContentRef = useRef<HTMLDivElement>(null)
  const pinInputRef = useRef<HTMLInputElement>(null)
  const tvBrowser = /BRAVIA|Android TV|Google TV|SmartTV|SMART-TV|HbbTV/i.test(navigator.userAgent)
  const detectedScreenProfile = tvBrowser
    ? "tv_sd"
    : Math.max(viewport.width, viewport.screenWidth) <= 640
      ? "mobile"
      : Math.max(viewport.width, viewport.screenWidth) <= 1024
        ? "tablet"
        : viewport.screenWidth >= 3200
          ? "tv_4k"
          : viewport.screenWidth >= 2200
            ? "tv_qhd"
            : viewport.screenWidth >= 1600
              ? "tv_fhd"
              : "tv_hd"
  const effectiveScreenProfile = screenProfile === "auto" ? detectedScreenProfile : screenProfile
  const screenMaxWidth = screenProfile === "auto" ? null : effectiveScreenProfile === "tablet" ? 1024 : effectiveScreenProfile === "mobile" ? 430 : null
  const displayWidth = screenMaxWidth ? Math.min(viewport.width, screenMaxWidth) : viewport.width
  const officeOptions = useMemo(() => {
    if (mode === "cabang") {
      const options = [
        { value: branchScope?.branch || "001", label: officeLabel(branchScope?.branch || "001", offices) },
        { value: branchScope?.korwil || "SEMARANG", label: officeLabel(branchScope?.korwil || "SEMARANG", offices) },
      ]
      return options.filter((option, index) => options.findIndex((item) => item.value === option.value) === index)
    }

    const options = [
      { value: "konsolidasi", label: "Konsolidasi" },
      { value: "000", label: "000 - Kantor Pusat" },
      ...["SEMARANG", "SOLO", "BANYUMAS", "PEKALONGAN"].map((value) => ({ value, label: officeLabel(value, offices) })),
      ...offices.filter((office) => String(office.kode_kantor) !== "000").map((office) => {
        const value = String(office.kode_kantor).padStart(3, "0")
        return { value, label: `${value} - ${office.nama_kantor || office.nama_cabang || "Kantor"}` }
      }),
    ]
    return options.filter((option, index) => options.findIndex((item) => item.value === option.value) === index)
  }, [branchScope, mode, offices])
  const showPoster = useCallback(() => {
    setPosterVisible(true)
    setPosterCycle((cycle) => cycle + 1)
  }, [])

  const showControls = () => {
    setCompactControlsHidden(false)
    setControlsVisible(true)
  }

  const selectedSlide = slides[currentSlide]
  const stackedProfile = effectiveScreenProfile === "tablet" || effectiveScreenProfile === "mobile"
  const mobileFlowLayout = stackedProfile
  const locationLabel = useMemo(() => branchScope && mode === "cabang"
    ? officeLabel(filters.office, offices)
    : officeLabel(filters.office, offices), [branchScope, filters.office, mode, offices])
  const isSingleBranchFilter = /^\d{3}$/.test(filters.office) && Number(filters.office) >= 1 && Number(filters.office) <= 28
  const distributionData = asRecord(data.distribusi_makro_kantor)
  const branchYtd = asRecord(distributionData.branch_ytd)
  const branchYtdRows = Array.isArray(branchYtd.items) ? branchYtd.items.map(asRecord) : []
  const distributionBranchMode = isSingleBranchFilter
  const firstBranchMonth = Number(branchYtdRows[0]?.bulan)
  const lastBranchMonth = Number(branchYtdRows.at(-1)?.bulan)
  const fallbackMonth = Number(filters.dailyDate.slice(5, 7))
  const branchPeriod = `Tren ${tvMonthLabels[(firstBranchMonth || 1) - 1] || "Jan"} – ${tvMonthLabels[(lastBranchMonth || fallbackMonth || 12) - 1] || "Des"} ${String(branchYtd.tahun || filters.dailyDate.slice(0, 4))} | ${locationLabel}`
  const slideTitle = distributionBranchMode && currentSlide === 8
    ? "Tren Aset dan Laba Cabang"
    : distributionBranchMode && currentSlide === 9
      ? "Tren Pendapatan dan Beban Cabang"
      : selectedSlide.title
  const slideCaption = distributionBranchMode && (currentSlide === 8 || currentSlide === 9)
    ? branchPeriod
    : selectedSlide.caption

  const startTvAccess = useCallback(() => {
    setAccessError("")
    if (mode === "direksi") {
      clearStorage("tv_kiosk_authorized")
      clearStorage("tv_kiosk_expires_at")
      setAccess("pin")
      setPin("")
      setPinError("")
      setDatesReady(false)
      return
    }
    setDatesReady(false)
    setAccess("checking")
    setAccessAttempt((value) => value + 1)
  }, [mode])

  useEffect(() => {
    if (mode === "direksi") return

    let active = true
    void createTvCabangSession().then((session) => {
      if (!active) return
      setBranchScope({ branch: session.branch, korwil: session.korwil })
      showPoster()
      setAccess("ready")
    }).catch((error: unknown) => {
      if (!active) return
      setAccessError(error instanceof Error ? error.message : "Sesi MONBIS tidak dapat diverifikasi.")
      setAccess("error")
    })
    return () => { active = false }
  }, [accessAttempt, mode, showPoster])

  useEffect(() => {
    if (access !== "ready") return
    const controller = new AbortController()
    let active = true
    void loadTvDefaults(controller.signal).then(({ dates, offices: loadedOffices }) => {
      if (!active) return
      const latestClosing = dates.last_closing || localDate()
      const latestDaily = dates.last_created || localDate()
      const savedClosing = readStorage("tv_filter_closing")
      const savedDaily = readStorage("tv_filter_harian")
      const savedOffice = readStorage("tv_kantor_filter")
      const office = mode === "cabang" && branchScope
        ? branchScope.branch
        : savedOffice || "konsolidasi"
      const nextFilters = {
        closingDate: savedClosing || latestClosing,
        dailyDate: savedDaily || latestDaily,
        office,
      }
      setInitialDailyDate(latestDaily)
      setOffices(loadedOffices)
      setFilters(nextFilters)
      setDraftFilters(nextFilters)
      setDatesReady(true)
    }).catch((error: unknown) => {
      if (!active || controller.signal.aborted) return
      setDataError(error instanceof Error ? error.message : "Tanggal data MONBIS tidak dapat dimuat.")
      setDatesReady(true)
      const fallback = { closingDate: localDate(), dailyDate: localDate(), office: mode === "cabang" && branchScope ? branchScope.branch : "konsolidasi" }
      setFilters(fallback)
      setDraftFilters(fallback)
      setInitialDailyDate(fallback.dailyDate)
    })
    return () => { active = false; controller.abort() }
  }, [access, accessAttempt, branchScope, mode])

  useEffect(() => {
    if (access !== "ready" || !datesReady) return
    const controller = new AbortController()
    let active = true
    void Promise.resolve().then(async () => {
      if (!active) return
      setLoading(true)
      setData({})
      setDataError("")
      try {
        const result = await loadTvData(filters, initialDailyDate, controller.signal)
        if (!active) return
        setData(result.data)
        setDataError(result.errors[0] || "")
        setLastUpdated(new Intl.DateTimeFormat("id-ID", { dateStyle: "medium", timeStyle: "short" }).format(new Date()))
      } catch (error) {
        if (active) setDataError(error instanceof Error ? error.message : "Data TV tidak dapat dimuat.")
      } finally {
        if (active) setLoading(false)
      }
    })
    return () => { active = false; controller.abort() }
  }, [access, datesReady, filters, initialDailyDate, refreshVersion])

  useEffect(() => {
    if (access !== "ready") return
    const timer = window.setInterval(() => setRefreshVersion((version) => version + 1), 10 * 60 * 1000)
    return () => window.clearInterval(timer)
  }, [access])

  useEffect(() => {
    const root = document.documentElement
    const previousDark = root.classList.contains("dark")
    const previousColorScheme = root.style.colorScheme
    root.classList.toggle("dark", theme === "dark")
    root.style.colorScheme = theme
    return () => {
      root.classList.toggle("dark", previousDark)
      root.style.colorScheme = previousColorScheme
    }
  }, [theme])

  useEffect(() => {
    const updateViewport = () => setViewport({ width: window.innerWidth || 1920, height: window.innerHeight || 1080, screenWidth: window.screen.width || window.innerWidth || 1920 })
    window.addEventListener("resize", updateViewport, { passive: true })
    window.addEventListener("orientationchange", updateViewport, { passive: true })
    return () => {
      window.removeEventListener("resize", updateViewport)
      window.removeEventListener("orientationchange", updateViewport)
    }
  }, [])

  useEffect(() => {
    if (access !== "ready") return
    const html = document.documentElement
    const body = document.body
    const previous = {
      htmlHeight: html.style.height,
      bodyHeight: body.style.height,
      htmlOverflow: html.style.overflow,
      bodyOverflow: body.style.overflow,
      htmlOverflowX: html.style.overflowX,
      bodyOverflowX: body.style.overflowX,
      htmlOverflowY: html.style.overflowY,
      bodyOverflowY: body.style.overflowY,
    }
    html.style.height = mobileFlowLayout ? "auto" : "100%"
    body.style.height = mobileFlowLayout ? "auto" : "100%"
    html.style.overflowX = "hidden"
    body.style.overflowX = "hidden"
    html.style.overflowY = mobileFlowLayout ? "auto" : "hidden"
    body.style.overflowY = mobileFlowLayout ? "auto" : "hidden"
    return () => {
      html.style.height = previous.htmlHeight
      body.style.height = previous.bodyHeight
      html.style.overflow = previous.htmlOverflow
      body.style.overflow = previous.bodyOverflow
      html.style.overflowX = previous.htmlOverflowX
      body.style.overflowX = previous.bodyOverflowX
      html.style.overflowY = previous.htmlOverflowY
      body.style.overflowY = previous.bodyOverflowY
    }
  }, [access, mobileFlowLayout])

  useEffect(() => {
    if (access !== "ready" || paused || posterVisible) return
    const timer = window.setInterval(() => setCurrentSlide((index) => (index + 1) % slides.length), slideDurationSeconds * 1000)
    return () => window.clearInterval(timer)
  }, [access, paused, posterVisible, slideDurationSeconds])

  useEffect(() => {
    if (mobileFlowLayout) window.scrollTo({ top: 0, behavior: "auto" })
  }, [currentSlide, mobileFlowLayout])

  useEffect(() => {
    if (access !== "ready" || !posterVisible) return
    const timer = window.setTimeout(() => setPosterVisible(false), 10_000)
    return () => window.clearTimeout(timer)
  }, [access, posterCycle, posterVisible])

  useLayoutEffect(() => {
    const root = document.querySelector<HTMLElement>(".tv-slide-grid")
    if (!root || textScale === 1) return

    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT)
    const textElements = new Set<HTMLElement | SVGElement>()
    while (walker.nextNode()) {
      const node = walker.currentNode
      if (node.textContent?.trim()) {
        const parent = node.parentElement as Element | null
        if (parent instanceof HTMLElement || parent instanceof SVGElement) textElements.add(parent)
      }
    }

    const originalFontSizes = [...textElements].map((element) => ({
      element,
      inlineSize: element.style.fontSize,
      computedSize: Number.parseFloat(window.getComputedStyle(element).fontSize),
    }))

    originalFontSizes.forEach(({ element, computedSize }) => {
      element.style.fontSize = `${computedSize * textScale}px`
    })

    return () => {
      originalFontSizes.forEach(({ element, inlineSize }) => {
        element.style.fontSize = inlineSize
      })
    }
  }, [currentSlide, data, loading, screenProfile, textScale])

  useLayoutEffect(() => {
    const stage = fitStageRef.current
    const fit = fitContentRef.current
    if (!stage || !fit) return

    fit.style.width = "100%"
    fit.style.height = mobileFlowLayout ? "auto" : "100%"
    fit.style.transform = mobileFlowLayout ? "none" : "scale(1)"
    if (mobileFlowLayout) {
      return
    }
    const frame = window.requestAnimationFrame(() => {
      const stageWidth = stage.clientWidth
      const stageHeight = stage.clientHeight
      const fitRect = fit.getBoundingClientRect()
      let contentWidth = fit.clientWidth
      let contentHeight = fit.clientHeight
      const descendants = [...fit.querySelectorAll<HTMLElement>("*")]
      const scrollContainers = new Set(descendants.filter((element) => {
        const { overflowX, overflowY } = getComputedStyle(element)
        return ["auto", "scroll", "overlay"].includes(overflowX) || ["auto", "scroll", "overlay"].includes(overflowY)
      }))

      descendants.forEach((element) => {
        if (!(element instanceof HTMLElement) || getComputedStyle(element).display === "none") return
        let ancestor = element.parentElement
        while (ancestor && ancestor !== fit && !scrollContainers.has(ancestor)) ancestor = ancestor.parentElement
        if (ancestor !== fit) return

        const rect = element.getBoundingClientRect()
        if (!rect.width && !rect.height) return
        const right = rect.right - fitRect.left
        const bottom = rect.bottom - fitRect.top
        contentWidth = Math.max(contentWidth, right)
        contentHeight = Math.max(contentHeight, bottom)
      })

      const autoScale = Math.max(0.56, Math.min(1, stageWidth / Math.max(contentWidth, 1), stageHeight / Math.max(contentHeight, 1)) * 0.985)
      const nextScale = Math.max(0.48, Math.min(1.2, autoScale * zoom / 100))
      fit.style.width = `calc(100% / ${nextScale})`
      fit.style.height = `calc(100% / ${nextScale})`
      fit.style.transform = `scale(${nextScale})`
      setSlideFitScale(nextScale)
    })

    return () => window.cancelAnimationFrame(frame)
  }, [currentSlide, data, dataError, controlsVisible, displayWidth, filters, lastUpdated, loading, locationLabel, mobileFlowLayout, screenProfile, showSettings, slideCaption, slideTitle, textScale, viewport.height, viewport.width, zoom])

  useEffect(() => {
    const onFullscreenChange = () => setFullScreen(Boolean(document.fullscreenElement))
    document.addEventListener("fullscreenchange", onFullscreenChange)
    return () => document.removeEventListener("fullscreenchange", onFullscreenChange)
  }, [])

  useEffect(() => {
    if (access !== "ready" || showSettings || !controlsVisible) return

    const hideControls = () => {
      setControlsVisible(false)
      setCompactControlsHidden(true)
    }
    let timer = window.setTimeout(hideControls, 3000)
    const resetTimer = () => {
      window.clearTimeout(timer)
      timer = window.setTimeout(hideControls, 3000)
    }

    document.addEventListener("pointermove", resetTimer, { passive: true })
    document.addEventListener("pointerdown", resetTimer, { passive: true })
    document.addEventListener("keydown", resetTimer)
    return () => {
      window.clearTimeout(timer)
      document.removeEventListener("pointermove", resetTimer)
      document.removeEventListener("pointerdown", resetTimer)
      document.removeEventListener("keydown", resetTimer)
    }
  }, [access, controlsVisible, showSettings])

  useEffect(() => {
    const onExpired = () => {
      setDatesReady(false)
      setData({})
      setPosterVisible(false)
      if (mode === "direksi") {
        clearStorage("tv_kiosk_authorized")
        clearStorage("tv_kiosk_expires_at")
        setAccess("pin")
      } else {
        setAccessError("Sesi MONBIS untuk TV Cabang sudah berakhir. Login kembali untuk melanjutkan.")
        setAccess("error")
      }
    }
    window.addEventListener("tv:session-expired", onExpired)
    return () => window.removeEventListener("tv:session-expired", onExpired)
  }, [mode])

  useEffect(() => {
    const onKeyDown = (event: KeyboardEvent) => {
      showControls()
      const target = event.target as HTMLElement | null
      if (["INPUT", "SELECT", "TEXTAREA"].includes(target?.tagName || "")) return
      if (event.key === "ArrowRight" || event.key === "ArrowLeft") {
        if (posterVisible) setPosterVisible(false)
        else {
          const direction = event.key === "ArrowRight" ? 1 : -1
          setCurrentSlide((index) => (index + direction + slides.length) % slides.length)
        }
      }
      if (event.key === "Escape") {
        setActivePicker(null)
        setShowSettings(false)
      }
      if (event.key === " ") setPaused((value) => !value)
    }
    window.addEventListener("keydown", onKeyDown)
    return () => window.removeEventListener("keydown", onKeyDown)
  }, [posterVisible])

  useEffect(() => {
    if (access !== "pin") return
    const timer = window.setTimeout(() => pinInputRef.current?.focus(), 50)
    return () => window.clearTimeout(timer)
  }, [access])

  const changeSlide = (direction: number) => {
    setPosterVisible(false)
    setCurrentSlide((index) => (index + direction + slides.length) % slides.length)
  }

  const submitPin = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    if (!/^\d{6}$/.test(pin)) {
      setPinError("Masukkan PIN 6 digit.")
      return
    }
    setPinBusy(true)
    setPinError("")
    try {
      const result = await verifyTvDireksiPin(pin)
      const expiresAt = Number(result?.expires_at || 0) * 1000
      writeStorage("tv_kiosk_authorized", "true")
      writeStorage("tv_kiosk_expires_at", String(expiresAt > Date.now() ? expiresAt : Date.now() + 24 * 60 * 60 * 1000))
      setDatesReady(false)
      showPoster()
      setAccess("ready")
      setPin("")
    } catch (error) {
      setPinError(error instanceof Error ? error.message : "PIN TV belum dapat diverifikasi.")
    } finally {
      setPinBusy(false)
    }
  }

  const applyFilters = () => {
    writeStorage("tv_filter_closing", draftFilters.closingDate)
    writeStorage("tv_filter_harian", draftFilters.dailyDate)
    writeStorage("tv_kantor_filter", draftFilters.office)
    writeStorage("tv_zoom", String(draftZoom))
    writeStorage("tv_slide_duration_seconds", String(draftSlideDurationSeconds))
    writeStorage("tv_text_scale", String(draftTextScale))
    writeStorage("tv_screen_profile", draftScreenProfile)
    setZoom(draftZoom)
    setSlideDurationSeconds(draftSlideDurationSeconds)
    setTextScale(draftTextScale)
    setScreenProfile(draftScreenProfile)
    setFilters({ ...draftFilters })
    setShowSettings(false)
  }

  const toggleTheme = () => {
    const nextTheme = theme === "dark" ? "light" : "dark"
    setTheme(nextTheme)
    writeStorage("tv_theme_preference", nextTheme)
  }

  const toggleFullscreen = async () => {
    try {
      if (document.fullscreenElement) await document.exitFullscreen()
      else await document.documentElement.requestFullscreen()
      setFullScreenError("")
    } catch {
      setFullScreenError("Browser menolak layar penuh. Klik tombol ini untuk mencoba lagi.")
    }
  }

  const closeTvSession = async () => {
    try { await logoutTvSession() } catch { /* The browser still moves to the locked state locally. */ }
    setPosterVisible(false)
    if (mode === "direksi") {
      clearStorage("tv_kiosk_authorized")
      clearStorage("tv_kiosk_expires_at")
      setAccess("pin")
    } else {
      setBranchScope(null)
      setAccessError("Sesi TV Cabang sudah ditutup.")
      setAccess("error")
    }
    setDatesReady(false)
    setData({})
  }

  if (access === "pin") return <main className="grid min-h-dvh place-items-center bg-background px-4 py-6 text-foreground">
      <Card className="w-full max-w-md border border-border/80 shadow-lg ring-0">
      <CardHeader className="space-y-2">
        <img src={tvLogo} alt="MONBIS" className="size-12 rounded-xl object-cover" />
        <CardTitle className="text-xl">TV MONBIS</CardTitle>
        <CardDescription>Masukkan PIN untuk membuka tampilan konsolidasi.</CardDescription>
      </CardHeader>
      <CardContent>
        <form className="space-y-4" onSubmit={(event) => void submitPin(event)}>
          <label className="grid gap-2 text-sm font-medium" htmlFor="tv-direksi-pin">PIN TV
            <input ref={pinInputRef} id="tv-direksi-pin" autoComplete="one-time-code" inputMode="numeric" maxLength={6} pattern="[0-9]{6}" value={pin} onChange={(event) => setPin(event.target.value.replace(/\D/g, "").slice(0, 6))} className="h-11 rounded-lg border border-input bg-background px-3 text-lg tracking-[0.35em] outline-none focus-visible:ring-2 focus-visible:ring-ring" placeholder="••••••" />
          </label>
          {pinError ? <p role="alert" className="rounded-lg border border-destructive/30 bg-destructive/10 px-3 py-2 text-sm text-destructive">{pinError}</p> : null}
          <Button className="w-full" size="lg" type="submit" disabled={pinBusy}>{pinBusy ? <LoaderCircle className="animate-spin" data-icon="inline-start" /> : <Check data-icon="inline-start" />} Buka TV Direksi</Button>
        </form>
      </CardContent>
    </Card>
  </main>

  if (access === "checking") return <main className="grid min-h-dvh place-items-center bg-background text-sm text-muted-foreground"><div className="flex items-center gap-2"><LoaderCircle className="size-4 animate-spin" />Memverifikasi akses TV Cabang…</div></main>
  if (access === "error") return <TvAccessCard mode={mode} error={accessError || "Akses TV tidak dapat diverifikasi."} onRetry={startTvAccess} />

  return <main data-screen-profile={effectiveScreenProfile} data-tv-layout={mobileFlowLayout ? "mobile" : "desktop"} data-theme={theme} onPointerDownCapture={(event) => {
    if (mode !== "cabang" || document.fullscreenElement) return
    if (event.target instanceof Element && event.target.closest("button[aria-label='Layar penuh'], button[aria-label='Tutup sesi TV']")) return
    void document.documentElement.requestFullscreen().catch(() => {})
  }} className={`tv-display ${theme === "dark" ? "dark" : ""} flex min-h-0 flex-col bg-background text-foreground ${mobileFlowLayout ? "relative w-full overflow-visible" : "fixed left-1/2 top-1/2 overflow-hidden"}`} style={{ colorScheme: theme, fontSize: effectiveScreenProfile === "tv_nhd" ? "13px" : effectiveScreenProfile === "tv_sd" || effectiveScreenProfile === "tv_xga" || effectiveScreenProfile === "tablet" ? "14px" : effectiveScreenProfile === "tv_hd" ? "15px" : effectiveScreenProfile === "tv_qhd" ? "18px" : effectiveScreenProfile === "tv_4k" ? "21px" : "16px", width: `${displayWidth}px`, height: mobileFlowLayout ? "auto" : `${viewport.height}px`, minHeight: mobileFlowLayout ? "100vh" : undefined, position: mobileFlowLayout ? "relative" : "fixed", left: mobileFlowLayout ? "auto" : "50%", top: mobileFlowLayout ? "auto" : "50%", transform: mobileFlowLayout ? "none" : "translate(-50%, -50%)", overflow: mobileFlowLayout ? "visible" : "hidden", marginInline: mobileFlowLayout ? "auto" : undefined }}>
    {!controlsVisible ? <button type="button" tabIndex={-1} aria-label="Tampilkan header kontrol TV" title="Arahkan pointer ke sini untuk menampilkan header" className="fixed inset-x-0 top-0 z-50 h-5 cursor-default bg-transparent" onPointerEnter={showControls} onPointerDown={showControls} /> : null}
    {!controlsVisible && !compactControlsHidden ? <div className="fixed left-1/2 top-3 z-40 flex max-w-[min(92vw,22rem)] -translate-x-1/2 items-center gap-0.5 rounded-full border border-border/80 bg-background/95 p-1 shadow-lg backdrop-blur">
      <Button variant="ghost" size="icon" className="size-9 shrink-0 rounded-full" aria-label={theme === "dark" ? "Gunakan tema terang" : "Gunakan tema gelap"} title="Ganti tema" onClick={toggleTheme}>{theme === "dark" ? <Sun /> : <Moon />}</Button>
      <Button variant="ghost" size="icon" className="size-9 shrink-0 rounded-full" aria-label="Buka pengaturan TV" title="Pengaturan TV" onClick={() => { setDraftFilters(filters); setDraftZoom(zoom); setDraftSlideDurationSeconds(slideDurationSeconds); setDraftTextScale(textScale); setDraftScreenProfile(screenProfile); showControls(); setShowSettings(true) }}><Settings2 /></Button>
      <span className="truncate pr-3 text-xs font-semibold text-primary sm:text-sm">{compactOfficeLabel(filters.office, offices)}</span>
    </div> : null}
    <header aria-hidden={!controlsVisible} className={`${controlsVisible ? "flex" : "hidden"} relative z-20 shrink-0 flex-wrap items-center justify-between gap-2 border-b ${theme === "dark" ? "border-border/80" : "border-background"} bg-background/95 px-3 py-2 sm:gap-3 sm:px-5 lg:px-7`}>
      <div className="flex min-w-0 items-center gap-2.5">
        <img src={tvLogo} alt="" className="size-9 shrink-0 rounded-lg object-cover" />
        <div className="min-w-0">
          <p className="truncate text-sm font-semibold leading-tight sm:text-base">MONBIS <span className="font-normal text-muted-foreground">/ TV</span></p>
          <p className="truncate text-xs text-muted-foreground">{locationLabel} · {filters.dailyDate || "—"}</p>
        </div>
      </div>
      <nav className="hidden min-w-0 flex-1 items-center justify-center gap-1 overflow-x-auto px-2 xl:flex" aria-label="Pilih slide">
        {slides.map((slide, index) => <button key={slide.title} className={`h-1.5 shrink-0 rounded-full transition-all ${index === currentSlide ? "w-6 bg-foreground" : "w-3 bg-muted hover:bg-muted-foreground/50"}`} aria-label={`Slide ${index + 1}: ${slide.title}`} aria-current={index === currentSlide ? "step" : undefined} onClick={() => setCurrentSlide(index)} />)}
      </nav>
      <div className="flex shrink-0 items-center gap-0.5" aria-label="Kontrol slide">
        <Button variant="ghost" size="icon" className="size-8" aria-label="Slide sebelumnya" title="Slide sebelumnya" onClick={() => changeSlide(-1)}><ChevronLeft /></Button>
        <span className="min-w-12 text-center text-xs tabular-nums text-muted-foreground">{currentSlide + 1} / {slides.length}</span>
        <Button variant="ghost" size="icon" className="size-8" aria-label={paused ? "Lanjutkan pergantian slide" : "Jeda pergantian slide"} title={paused ? "Lanjutkan slide" : "Jeda slide"} onClick={() => { const next = !paused; setPaused(next); writeStorage("tv_slideshow_paused", next ? "1" : "0") }}>{paused ? <Play /> : <Pause />}</Button>
        <Button variant="ghost" size="icon" className="size-8" aria-label="Slide berikutnya" title="Slide berikutnya" onClick={() => changeSlide(1)}><ChevronRight /></Button>
      </div>
      <div className="flex shrink-0 items-center gap-1.5">
        <Button variant="ghost" size="icon" aria-label={theme === "dark" ? "Gunakan tema terang" : "Gunakan tema gelap"} title="Tema" onClick={toggleTheme}>{theme === "dark" ? <Sun /> : <Moon />}</Button>
        <Button variant="ghost" size="icon" className="size-8" aria-label={posterVisible ? "Sembunyikan poster" : "Tampilkan poster"} aria-pressed={posterVisible} title={posterVisible ? "Sembunyikan poster" : "Tampilkan poster"} onClick={() => posterVisible ? setPosterVisible(false) : showPoster()}>{posterVisible ? <EyeOff /> : <Eye />}</Button>
        <Button variant="outline" size="sm" onClick={() => { setDraftFilters(filters); setDraftZoom(zoom); setDraftSlideDurationSeconds(slideDurationSeconds); setDraftTextScale(textScale); setDraftScreenProfile(screenProfile); setShowSettings((value) => !value) }} aria-expanded={showSettings}><Settings2 data-icon="inline-start" /><span className="hidden sm:inline">Filter</span></Button>
        <Button variant="ghost" size="icon" aria-label="Perbarui data" title="Perbarui data" onClick={() => setRefreshVersion((value) => value + 1)} disabled={loading}><RefreshCw className={loading ? "animate-spin" : ""} /></Button>
        <Button variant="ghost" size="icon" aria-label={fullScreen ? "Keluar dari layar penuh" : "Layar penuh"} title="Layar penuh" onClick={() => void toggleFullscreen()}><Expand /></Button>
        <Button variant="ghost" size="icon" aria-label="Tutup sesi TV" title="Tutup sesi" onClick={() => void closeTvSession()}><X /></Button>
      </div>
      {showSettings ? <>
        <button className="fixed inset-0 z-20 cursor-default bg-black/20" aria-label="Tutup filter" onClick={() => setShowSettings(false)} />
          <Card className="absolute right-3 top-[calc(100%+0.5rem)] z-30 flex max-h-[min(90dvh,36rem)] w-[min(94vw,34rem)] flex-col overflow-hidden border border-border shadow-xl ring-0 sm:right-5">
          <CardHeader className="relative shrink-0 grid grid-cols-1 gap-1 bg-background px-4 py-3 pr-12">
            <div><CardTitle className="text-base">Pengaturan TV</CardTitle><CardDescription>Atur periode dan tampilan laporan.</CardDescription></div>
            <Button variant="ghost" size="icon-sm" className="absolute right-2 top-2" aria-label="Tutup filter" onClick={() => setShowSettings(false)}><X /></Button>
          </CardHeader>
          <CardContent className="grid min-h-0 grid-cols-1 gap-3 overflow-y-auto px-4 pb-4 sm:grid-cols-2">
            <label className="grid gap-1.5 text-xs font-medium text-muted-foreground">Closing M-1
              <input type="date" value={draftFilters.closingDate} onChange={(event) => setDraftFilters((value) => ({ ...value, closingDate: event.target.value }))} className="h-10 rounded-lg border border-input bg-background px-3 text-sm font-medium text-foreground outline-none focus-visible:ring-2 focus-visible:ring-ring" />
            </label>
            <label className="grid gap-1.5 text-xs font-medium text-muted-foreground">Harian / Actual
              <input type="date" value={draftFilters.dailyDate} onChange={(event) => setDraftFilters((value) => ({ ...value, dailyDate: event.target.value }))} className="h-10 rounded-lg border border-input bg-background px-3 text-sm font-medium text-foreground outline-none focus-visible:ring-2 focus-visible:ring-ring" />
            </label>
            <label className="grid gap-1.5 text-xs font-medium text-muted-foreground sm:col-span-2">Area / Cabang
              <Button type="button" variant="outline" disabled={mode === "cabang" && !branchScope} onClick={() => setActivePicker("office")} aria-haspopup="dialog" aria-expanded={activePicker === "office"} className="h-10 min-w-0 justify-between gap-3 px-3 text-left text-sm font-medium text-foreground">
                <span className="truncate">{officeOptions.find((option) => option.value === draftFilters.office)?.label || officeLabel(draftFilters.office, offices)}</span><ChevronDown className="size-4 shrink-0 text-muted-foreground" />
              </Button>
            </label>
            <label className="grid gap-1.5 text-xs font-medium text-muted-foreground">Profil layar
              <Button type="button" variant="outline" onClick={() => setActivePicker("screen-profile")} aria-haspopup="dialog" aria-expanded={activePicker === "screen-profile"} className="h-10 min-w-0 justify-between gap-3 px-3 text-left text-sm font-medium text-foreground">
                <span className="truncate">{screenProfiles.find((profile) => profile.value === draftScreenProfile)?.label || "Otomatis"}</span><ChevronDown className="size-4 shrink-0 text-muted-foreground" />
              </Button>
            </label>
            <label className="grid gap-1.5 text-xs font-medium text-muted-foreground">Zoom · {draftZoom}%
              <input type="range" min="80" max="120" step="5" value={draftZoom} onChange={(event) => setDraftZoom(Number(event.target.value))} className="h-10 accent-foreground" />
            </label>
            <label className="grid gap-1.5 text-xs font-medium text-muted-foreground">Durasi tiap slide · {draftSlideDurationSeconds} detik
              <input type="range" min="5" max="120" step="1" value={draftSlideDurationSeconds} onChange={(event) => setDraftSlideDurationSeconds(Number(event.target.value))} className="h-10 accent-foreground" />
            </label>
            <label className="grid gap-1.5 text-xs font-medium text-muted-foreground">Ukuran teks · {draftTextScale.toLocaleString("id-ID", { maximumFractionDigits: 1 })}x
              <input type="range" min="1" max="3" step="0.1" value={draftTextScale} onChange={(event) => setDraftTextScale(Number(event.target.value))} className="h-10 accent-foreground" />
            </label>
            <div className="flex justify-end gap-2 pt-1 sm:col-span-2">
              <Button variant="outline" onClick={() => setShowSettings(false)}>Batal</Button>
              <Button onClick={applyFilters}><Check data-icon="inline-start" /> Terapkan</Button>
            </div>
          </CardContent>
        </Card>
      </> : null}
    </header>

    {activePicker ? <div className="fixed inset-0 z-[80] grid place-items-center bg-black/40 p-4" onMouseDown={(event) => { if (event.target === event.currentTarget) setActivePicker(null) }}>
      <Card role="dialog" aria-modal="true" aria-labelledby="tv-picker-title" className="flex max-h-[80vh] w-full max-w-xl flex-col overflow-hidden border border-border shadow-2xl ring-0">
        <CardHeader className="flex shrink-0 flex-row items-center justify-between gap-3 border-b border-border/70 px-4 py-3">
          <div><CardTitle id="tv-picker-title" className="text-base">{activePicker === "office" ? "Pilih area / cabang" : "Pilih profil layar"}</CardTitle><CardDescription className="mt-1">{activePicker === "office" ? "Pilih cakupan data yang akan ditampilkan." : "Pilih profil yang sesuai dengan layar TV."}</CardDescription></div>
          <Button type="button" variant="ghost" size="icon" aria-label="Tutup pilihan" onClick={() => setActivePicker(null)}><X /></Button>
        </CardHeader>
        <CardContent className="min-h-0 space-y-1 overflow-y-auto p-2">
          {(activePicker === "office" ? officeOptions : screenProfiles).map((option) => {
            const selected = activePicker === "office" ? draftFilters.office === option.value : draftScreenProfile === option.value
            return <button key={option.value} type="button" aria-current={selected ? "true" : undefined} onClick={() => {
              if (activePicker === "office") setDraftFilters((value) => ({ ...value, office: option.value }))
              else setDraftScreenProfile(option.value)
              setActivePicker(null)
            }} className={`flex min-h-11 w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium transition-colors hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring ${selected ? "bg-muted text-foreground" : "text-muted-foreground"}`}>
              <span className="min-w-0 truncate">{option.label}</span>{selected ? <Check className="size-4 shrink-0 text-primary" /> : null}
            </button>
          })}
        </CardContent>
      </Card>
    </div> : null}

    {posterVisible ? <TvPosterOverlay /> : null}
    {mode === "cabang" && access === "ready" && !fullScreen ? <div className="fixed inset-x-0 bottom-3 z-[60] mx-auto flex w-fit max-w-[calc(100vw-1.5rem)] items-center gap-3 rounded-lg border border-border bg-background/95 px-3 py-2 text-foreground shadow-lg">
      <p className="text-xs text-muted-foreground sm:text-sm" role="status" aria-live="polite">{fullScreenError || "TV Cabang siap. Klik untuk layar penuh."}</p>
      <Button size="sm" aria-label="Layar penuh" onClick={() => void toggleFullscreen()}><Expand data-icon="inline-start" />Layar penuh</Button>
    </div> : null}

    <section ref={fitStageRef} className={`flex flex-col ${mobileFlowLayout ? "w-full flex-none overflow-visible" : "min-h-0 flex-1 overflow-hidden"} ${currentSlide === 2 ? "px-3 pb-1 pt-1 sm:px-5 sm:pb-1 sm:pt-1.5 lg:px-7" : "px-3 pb-1.5 pt-2 sm:px-5 sm:pb-2 sm:pt-2.5 lg:px-7"}`} aria-label="Tampilan presentasi TV MONBIS">
      <div ref={fitContentRef} className={`tv-slide-fit flex min-w-0 flex-col ${mobileFlowLayout ? "w-full flex-none overflow-visible" : "h-full min-h-0 shrink-0 overflow-hidden"} origin-top-left`} style={mobileFlowLayout ? { width: "100%", height: "auto", transform: "none" } : { width: `calc(100% / ${slideFitScale})`, height: `calc(100% / ${slideFitScale})`, transform: `scale(${slideFitScale})` }}>
      {currentSlide === 2 ? <div className="flex shrink-0 items-center justify-between gap-2 pb-1">
        <div className="flex min-w-0 items-baseline gap-2">
          <p className="shrink-0 text-[0.56rem] font-medium uppercase tracking-[0.1em] text-muted-foreground">{String(currentSlide + 1).padStart(2, "0")} / {String(slides.length).padStart(2, "0")}</p>
          <h1 className="truncate text-sm font-semibold tracking-tight sm:text-base">{selectedSlide.title}</h1>
          <p className="hidden truncate text-[0.68rem] text-muted-foreground lg:block">{selectedSlide.caption}</p>
        </div>
        <div className="hidden shrink-0 items-center gap-3 text-[0.6rem] text-muted-foreground sm:flex">
          <span>{filters.closingDate ? `Closing ${filters.closingDate}` : "Closing —"}</span>
          <span>{loading ? "Memperbarui…" : lastUpdated ? `Diperbarui ${lastUpdated}` : "Menunggu data"}</span>
        </div>
      </div> : currentSlide !== 1 && currentSlide !== 3 && (distributionBranchMode || (currentSlide !== 8 && currentSlide !== 9)) ? <div className="flex shrink-0 items-end justify-between gap-3 pb-1.5 sm:pb-2">
        <div className="min-w-0">
          <p className="text-[0.58rem] font-medium uppercase tracking-[0.12em] text-muted-foreground">{String(currentSlide + 1).padStart(2, "0")} / {String(slides.length).padStart(2, "0")}</p>
          <h1 className="truncate text-base font-semibold tracking-tight sm:text-lg">{slideTitle}</h1>
          <p className="hidden truncate text-xs text-muted-foreground sm:block">{slideCaption}</p>
        </div>
        <div className="hidden shrink-0 text-right text-[0.65rem] text-muted-foreground sm:block">
          <p>{filters.closingDate ? `Closing ${filters.closingDate}` : "Closing —"}</p>
          <p>{loading ? "Memperbarui…" : lastUpdated ? `Diperbarui ${lastUpdated}` : "Menunggu data"}</p>
        </div>
      </div> : null}

      {dataError ? <p role="status" className="mb-2 flex shrink-0 items-center gap-2 rounded-lg border border-border bg-muted/60 px-3 py-2 text-xs text-muted-foreground"><LoaderCircle className={`size-3.5 ${loading ? "animate-spin" : "hidden"}`} />{dataError}</p> : null}

      <div className={`tv-slide-grid grid min-w-0 gap-3 ${mobileFlowLayout ? "w-full flex-none auto-rows-auto grid-cols-1 overflow-visible" : "min-h-0 flex-1"} ${currentSlide <= 3 || selectedSlide.panels.length === 1 || stackedProfile ? "grid-cols-1" : selectedSlide.panels.length === 2 ? "grid-cols-1 lg:grid-cols-2" : selectedSlide.panels.length === 3 ? "grid-cols-1 md:grid-cols-2 2xl:grid-cols-3" : "grid-cols-1 sm:grid-cols-2"}`}>
        {currentSlide === 0 ? <TvOverviewSlide data={data} stacked={stackedProfile} loading={loading} /> : currentSlide === 1
          ? <TvMonitoringRealisasiSlide data={data["tv realisasi monitoring"]} location={locationLabel} loading={loading} profile={effectiveScreenProfile === "mobile" ? "mobile" : effectiveScreenProfile === "tablet" ? "tablet" : "tv"} />
          : currentSlide === 2 ? <TvMacroTrendSlide data={data.tren_makro_mingguan} loading={loading} />
          : currentSlide === 3 ? <TvRunoffRecoverySlide runoff={data["test runoff korwil"]} flow={data["test flow recovery npl"]} trend={data.tren_runoff_realisasi} date={filters.dailyDate} loading={loading} profile={effectiveScreenProfile === "mobile" ? "mobile" : effectiveScreenProfile === "tablet" ? "tablet" : "tv"} />
          : currentSlide === 4 ? <TvProductsSlide trend={data.tren_portofolio_kredit} products={data.realisasi_by_produk} loading={loading} />
          : currentSlide === 5 ? <TvPerformanceSlide realization={data["test top realisasi"]} nplPerformance={data["test top bottom npl"]} nplDelta={data["test delta npl"]} repayment={data["test rr cabang"]} loading={loading} />
          : currentSlide === 6 ? <TvCreditQualitySlide nplPerformance={data["test top bottom npl"]} nplDelta={data["test delta npl"]} realization={data["test top realisasi"]} loading={loading} />
          : currentSlide === 7 ? <TvSavingsDepositsSlide deposits={data["test perkembangan deposito"]} savings={data["test perkembangan tabungan"]} loading={loading} />
          : currentSlide === 8 ? <TvMacroDistributionSlide data={data.distribusi_makro_kantor} metrics={["aset", "laba"]} loading={loading} branchFilter={isSingleBranchFilter} />
          : currentSlide === 9 ? <TvMacroDistributionSlide data={data.distribusi_makro_kantor} metrics={["pendapatan", "beban"]} loading={loading} branchFilter={isSingleBranchFilter} />
          : selectedSlide.panels.map((panel) => {
          const panelData = distributionForCategory(data[panel.key], "category" in panel ? panel.category : undefined)
          return "trend" in panel && panel.trend
            ? <TvTrendPanel key={`${currentSlide}-${panel.key}`} title={panel.title} data={panelData} loading={loading} />
            : <TvDataPanel key={`${currentSlide}-${panel.key}`} title={panel.title} data={panelData} loading={loading} />
        })}
      </div>

      </div>
    </section>
  </main>
}
