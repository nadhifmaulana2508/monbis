import { apiEndpoint } from "@/lib/api-base"

export type DashboardRecord = Record<string, unknown>
export type DashboardOffice = { kode_kantor?: string; nama_kantor?: string }
export type DashboardFilters = {
  actualDate: string
  closingDate: string
  nominalField: "saldo_bank" | "baki_debet"
  area: string
}
export type DashboardData = {
  saldo: DashboardRecord | null
  repayment: DashboardRecord | null
  financial: DashboardRecord | null
  products: DashboardRecord | null
  recovery: DashboardRecord | null
  runoff: DashboardRecord | null
}
export type DashboardTrend = DashboardRecord[]
type Envelope<T> = { status?: number | string; message?: string; data?: T }

const korwil = [
  { key: "SEMARANG", label: "Korwil Semarang", start: 1, end: 7 },
  { key: "SOLO", label: "Korwil Solo", start: 8, end: 14 },
  { key: "BANYUMAS", label: "Korwil Banyumas", start: 15, end: 21 },
  { key: "PEKALONGAN", label: "Korwil Pekalongan", start: 22, end: 28 },
] as const

export const emptyDashboardData: DashboardData = {
  saldo: null,
  repayment: null,
  financial: null,
  products: null,
  recovery: null,
  runoff: null,
}

export async function requestDashboard<T>(request: string, options: RequestInit = {}) {
  const fetcher = window.apiFetch?.bind(window) || fetch
  const response = await fetcher(apiEndpoint(request), {
    ...options,
    headers: { Accept: "application/json", ...(options.body ? { "Content-Type": "application/json" } : {}), ...options.headers },
  })
  let payload: Envelope<T>
  try { payload = await response.json() as Envelope<T> }
  catch { throw new Error(`API ${request} tidak mengembalikan JSON (${response.status})`) }
  if (!response.ok || Number(payload.status) !== 200) throw new Error(payload.message || `Request gagal (${response.status})`)
  return payload
}

export function dashboardUserCode() {
  const raw = String(window.getUser?.()?.kode_kantor || window.getUser?.()?.kode || "000").replace(/\D/g, "")
  const code = raw ? raw.padStart(3, "0") : "000"
  return code === "099" ? "000" : code
}

export function dashboardAreaOptions(offices: DashboardOffice[], userCode: string) {
  const ownOffice = offices.find((office) => String(office.kode_kantor || "").padStart(3, "0") === userCode)
  if (userCode !== "000") return [{ value: `CAB-${userCode}`, label: `${userCode} - ${ownOffice?.nama_kantor || "Cabang login"}` }]
  return [
    { value: "ALL", label: "Konsolidasi" },
    ...korwil.map((item) => ({ value: `KOR-${item.key}`, label: item.label })),
    ...offices
      .filter((office) => String(office.kode_kantor || "") !== "000")
      .sort((a, b) => String(a.kode_kantor || "").localeCompare(String(b.kode_kantor || ""), "id-ID", { numeric: true }))
      .map((office) => {
        const code = String(office.kode_kantor || "").padStart(3, "0")
        return { value: `CAB-${code}`, label: `${code} - ${office.nama_kantor || `Cabang ${code}`}` }
      }),
  ]
}

export function dashboardPayload(type: string, filters: DashboardFilters, extra: DashboardRecord = {}) {
  const area = filters.area
  return {
    type,
    closing_date: filters.closingDate,
    harian_date: filters.actualDate,
    harian_date_realisasi: filters.actualDate,
    hitung_berdasarkan: filters.nominalField,
    ...extra,
    ...(area.startsWith("CAB-") ? { kode_kantor: area.slice(4) } : area.startsWith("KOR-") ? { korwil: area.slice(4) } : { kode_kantor: "000" }),
  }
}

export function localDate() {
  const date = new Date()
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}-${String(date.getDate()).padStart(2, "0")}`
}

export function previousMonthEnd(dateValue: string) {
  const date = new Date(`${dateValue}T00:00:00`)
  const end = new Date(date.getFullYear(), date.getMonth(), 0)
  return `${end.getFullYear()}-${String(end.getMonth() + 1).padStart(2, "0")}-${String(end.getDate()).padStart(2, "0")}`
}

export function previousDay(dateValue: string) {
  const date = new Date(`${dateValue}T00:00:00`)
  date.setDate(date.getDate() - 1)
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}-${String(date.getDate()).padStart(2, "0")}`
}

export function dashboardNumber(value: unknown) {
  return Number(value ?? 0)
}

export function dashboardAmount(value: unknown) {
  const amount = dashboardNumber(value)
  const abs = Math.abs(amount)
  const short = abs >= 1e12 ? `${(amount / 1e12).toFixed(3)} T`
    : abs >= 1e9 ? `${(amount / 1e9).toFixed(2)} M`
      : abs >= 1e6 ? `${(amount / 1e6).toFixed(1)} Jt`
        : new Intl.NumberFormat("id-ID", { maximumFractionDigits: 0 }).format(amount)
  return `Rp ${short}`
}

export function dashboardDateLabel(value: unknown) {
  const match = String(value || "").match(/^(\d{4})-(\d{2})-(\d{2})$/)
  return match ? `${match[3]}/${match[2]}/${match[1]}` : "-"
}
