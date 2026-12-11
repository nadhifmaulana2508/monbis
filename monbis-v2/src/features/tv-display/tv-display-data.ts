import { apiEndpoint } from "@/lib/api-base"

export type TvMode = "direksi" | "cabang"
export type TvFilters = {
  closingDate: string
  dailyDate: string
  office: string
}
export type TvData = Record<string, unknown>
export type TvOffice = { kode_kantor: string; nama_kantor?: string; nama_cabang?: string }

export const tvQueryTypes = [
  "saldo_bank",
  "realisasi_by_produk",
  "test tren npl",
  "test rr cabang",
  "test runoff korwil",
  "test flow recovery npl",
  "test top bottom npl",
  "test top realisasi",
  "test delta npl",
  "test perkembangan deposito",
  "test perkembangan tabungan",
  "tv realisasi monitoring",
  "tv_makro_summary",
  "dashboard_acc_history_kpi",
  "tren_portofolio_kredit",
  "tren_runoff_realisasi",
  "tren_makro_mingguan",
  "distribusi_makro_kantor",
] as const

export type TvQueryType = typeof tvQueryTypes[number]

type ApiEnvelope<T> = { status?: number | string; message?: string; data?: T }

async function request<T>(path: string, init: RequestInit = {}, kiosk = true): Promise<ApiEnvelope<T>> {
  const headers = new Headers(init.headers)
  headers.set("Accept", "application/json")
  if (init.body) headers.set("Content-Type", "application/json")
  if (kiosk) headers.set("X-Monbis-TV-Request", "kiosk")

  let response: Response
  try {
    response = await fetch(apiEndpoint(path), {
      ...init,
      headers,
      credentials: "include",
      cache: "no-store",
    })
  } catch {
    throw new Error("Server MONBIS tidak dapat dihubungi.")
  }

  let payload: ApiEnvelope<T>
  try { payload = await response.json() as ApiEnvelope<T> }
  catch { throw new Error("Server MONBIS memberikan respons yang tidak valid.") }
  if (!response.ok) {
    if (kiosk && response.status === 401) window.dispatchEvent(new Event("tv:session-expired"))
    throw new Error(payload.message || "Data TV tidak dapat dimuat.")
  }
  return payload
}

let pendingTvCabangSession: Promise<{ branch: string; korwil: string; expires_at: number }> | null = null

export function createTvCabangSession() {
  if (pendingTvCabangSession) return pendingTvCabangSession
  pendingTvCabangSession = request<{ branch: string; korwil: string; expires_at: number }>(
    "auth/tv-cabang-session",
    { method: "POST", body: "{}" },
    false,
  ).then((payload) => {
    if (!payload.data?.branch || !payload.data.korwil) {
      throw new Error(payload.message || "Akun ini belum memiliki akses TV Cabang.")
    }
    return payload.data
  }).finally(() => { pendingTvCabangSession = null })
  return pendingTvCabangSession
}

export async function verifyTvDireksiPin(pin: string) {
  const payload = await request<{ expires_at: number }>(
    "auth/tv-kiosk-login",
    { method: "POST", body: JSON.stringify({ pin }) },
    false,
  )
  return payload.data
}

export async function logoutTvSession() {
  await request("auth/tv-session-logout", { method: "POST", body: "{}" })
}

export async function loadTvDefaults(signal: AbortSignal) {
  const [dateResult, officeResult] = await Promise.allSettled([
    request<{ last_closing?: string; last_created?: string }>("date/", { signal }),
    request<TvOffice[]>("kode/", { method: "POST", body: JSON.stringify({ type: "kode_kantor" }), signal }),
  ])
  if (dateResult.status === "rejected") throw dateResult.reason
  if (signal.aborted) throw new DOMException("Aborted", "AbortError")
  return {
    dates: dateResult.value.data || {},
    offices: officeResult.status === "fulfilled" && Array.isArray(officeResult.value.data)
      ? officeResult.value.data
      : [],
  }
}

function applyOfficeFilter(payload: Record<string, unknown>, office: string, endpoint: "dashboard" | "lapkeu") {
  if (office === "konsolidasi") {
    if (endpoint === "lapkeu") payload.kode_kantor = "konsolidasi"
    return payload
  }
  if (["SEMARANG", "SOLO", "BANYUMAS", "PEKALONGAN"].includes(office)) payload.korwil = office
  else payload.kode_kantor = office
  return payload
}

function monthEndDate(date: string) {
  const [year, month] = date.split("-").map(Number)
  if (!year || !month) return ""
  const lastDay = new Date(year, month, 0).getDate()
  return `${year}-${String(month).padStart(2, "0")}-${String(lastDay).padStart(2, "0")}`
}

function asRecord(value: unknown): Record<string, unknown> {
  return value && typeof value === "object" && !Array.isArray(value) ? value as Record<string, unknown> : {}
}

function makeWidgetPayload(type: TvQueryType, filters: TvFilters, initialDailyDate: string) {
  let dailyDate = filters.dailyDate
  const isPriorDayWidget = type === "test perkembangan tabungan"
  if (isPriorDayWidget && dailyDate === initialDailyDate && dailyDate) {
    const prior = new Date(`${dailyDate}T12:00:00`)
    prior.setDate(prior.getDate() - 1)
    dailyDate = `${prior.getFullYear()}-${String(prior.getMonth() + 1).padStart(2, "0")}-${String(prior.getDate()).padStart(2, "0")}`
  }
  const now = new Date()
  const realtimeDate = dailyDate === initialDailyDate
    ? `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, "0")}-${String(now.getDate()).padStart(2, "0")}`
    : filters.dailyDate
  const payload: Record<string, unknown> = {
    type,
    closing_date: filters.closingDate,
    harian_date: dailyDate,
    harian_date_realisasi: realtimeDate,
  }
  if (type === "test tren npl" || type === "test rr cabang") payload.hitung_berdasarkan = "saldo_bank"
  if (type === "test perkembangan tabungan") payload.include_ao = false
  return payload
}

async function fetchWidget(
  type: TvQueryType,
  filters: TvFilters,
  initialDailyDate: string,
  signal: AbortSignal,
) {
  const endpoint = type === "tv_makro_summary" || type === "dashboard_acc_history_kpi" || type === "tren_makro_mingguan" || type === "distribusi_makro_kantor"
    ? "lapkeu"
    : "dashboard"
  const isTrend = type === "tren_portofolio_kredit" || type === "tren_runoff_realisasi" || type === "tren_makro_mingguan"
  const payload = isTrend
    ? { type, harian_date: filters.dailyDate, ...(type === "tren_makro_mingguan" ? {} : { periode: "bulanan" }) }
    : type === "distribusi_makro_kantor"
      ? { type, harian_date: filters.dailyDate }
      : makeWidgetPayload(type, filters, initialDailyDate)
  applyOfficeFilter(payload, filters.office, endpoint)
  const result = await request<unknown>(`${endpoint}/`, {
    method: "POST",
    body: JSON.stringify(payload),
    signal,
  })
  const data = result.data ?? null
  if (type !== "tren_makro_mingguan" || !data || !filters.dailyDate) return data

  const endDate = monthEndDate(filters.dailyDate)
  if (!endDate || filters.dailyDate >= endDate) return data

  try {
    const monthEndPayload: Record<string, unknown> = { type, harian_date: endDate }
    applyOfficeFilter(monthEndPayload, filters.office, "lapkeu")
    const monthEndResult = await request<unknown>("lapkeu/", {
      method: "POST",
      body: JSON.stringify(monthEndPayload),
      signal,
    })
    const monthEndData = asRecord(monthEndResult.data)
    const weeks = Array.isArray(monthEndData.weeks) ? monthEndData.weeks.map(asRecord) : []
    const finalWeek = weeks.find((week) => Number(String(week.label || "").match(/\d+/)?.[0]) >= 4 && week.tanggal === endDate)
    if (!finalWeek) return data

    const hasValues = ["aset_gabungan", "kredit_baki_debet", "dpk", "laba_net"]
      .some((key) => Number.isFinite(Number(finalWeek[key])) && Number(finalWeek[key]) !== 0)
    return hasValues ? { ...asRecord(data), month_end_point: finalWeek } : data
  } catch (error) {
    if (signal.aborted) throw error
    return data
  }
}

export async function loadTvData(filters: TvFilters, initialDailyDate: string, signal: AbortSignal) {
  const settled = await Promise.allSettled(tvQueryTypes.map((type) => fetchWidget(type, filters, initialDailyDate, signal)))
  const data: TvData = {}
  const errors: string[] = []
  settled.forEach((result, index) => {
    const type = tvQueryTypes[index]
    if (result.status === "fulfilled") data[type] = result.value
    else if (!signal.aborted) errors.push(result.reason instanceof Error ? result.reason.message : "Sebagian data tidak dapat dimuat.")
  })
  return { data, errors: Array.from(new Set(errors)) }
}
