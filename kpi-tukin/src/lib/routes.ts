const configuredBase = import.meta.env.BASE_URL.replace(/\/+$/, "")
const pathBase = typeof window !== "undefined"
  ? window.location.pathname.match(/^(.*\/kpi)(?:\/|$)/)?.[1]
  : undefined

export const kpiBasePath = pathBase || (configuredBase.endsWith("/kpi") ? configuredBase : "/kpi")
const appPrefix = kpiBasePath.replace(/\/kpi$/, "")

export const kpiRoutes = {
  setting: `${kpiBasePath}/setting_kpi_jabatan`,
  nilai: `${kpiBasePath}/nilai_kpi_ao`,
  generate: `${kpiBasePath}/generate_kpi_ao`,
  rekap: `${kpiBasePath}/rekap_kpi_ao`,
  cabang: `${kpiBasePath}/report_cabang`,
} as const

export type KpiRoute = typeof kpiRoutes[keyof typeof kpiRoutes]

export function isKpiRoute(pathname: string): pathname is KpiRoute {
  return Object.values(kpiRoutes).includes(pathname as KpiRoute)
}

export function legacyPageUrl(pathname: string) {
  const path = pathname.startsWith("/") ? pathname : `/${pathname}`
  if (import.meta.env.DEV) return `http://localhost${path.startsWith("/report-dpk/") ? path : `/report-dpk${path}`}`
  return `${appPrefix}${path}`
}

export function isKpiEntryPath(pathname: string) {
  return pathname === "/" || pathname === "/kpi-tukin" || pathname === kpiBasePath || pathname === `${kpiBasePath}/`
}
