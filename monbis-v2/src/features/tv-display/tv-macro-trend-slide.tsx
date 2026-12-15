import { TvSkeleton } from "./tv-display-panels"

type TrendRecord = Record<string, unknown>

type Point = {
  label: string
  date: string
  value: number | null
}

type SeriesConfig = {
  key: string
  title: string
}

const series: SeriesConfig[] = [
  { key: "aset_gabungan", title: "Aset Gabungan" },
  { key: "kredit_baki_debet", title: "Kredit Baki Debet" },
  { key: "dpk", title: "DPK" },
  { key: "laba_net", title: "Laba Net" },
]

const weekLabels = ["Minggu 1", "Minggu 2", "Minggu 3", "Minggu 4 · Akhir bulan"]

function record(value: unknown): TrendRecord {
  return value && typeof value === "object" && !Array.isArray(value) ? value as TrendRecord : {}
}

function numberOrNull(value: unknown): number | null {
  if (value === null || value === undefined || value === "") return null
  const number = Number(value)
  return Number.isFinite(number) ? number : null
}

function isMonthEnd(date: string) {
  const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(date)
  if (!match) return false
  const [, year, month, day] = match
  return Number(day) === new Date(Number(year), Number(month), 0).getDate()
}

function compactMoney(value: number | null) {
  if (value === null) return "—"
  const abs = Math.abs(value)
  if (abs >= 1e12) return `${(value / 1e12).toLocaleString("id-ID", { maximumFractionDigits: 2 })} T`
  if (abs >= 1e9) return `${(value / 1e9).toLocaleString("id-ID", { maximumFractionDigits: 2 })} M`
  if (abs >= 1e6) return `${(value / 1e6).toLocaleString("id-ID", { maximumFractionDigits: 1 })} Jt`
  return new Intl.NumberFormat("id-ID", { maximumFractionDigits: 0 }).format(value)
}

function makePoints(data: TrendRecord, key: string): Point[] {
  const summary = record(data.summary)
  const closing = record(summary.previous_closing ?? summary.previous)
  const weeks = Array.isArray(data.weeks) ? data.weeks.map(record) : []
  const closingDate = String(closing.tanggal || "")
  const monthEndPoint = record(data.month_end_point)
  const lastWeek = monthEndPoint.tanggal && isMonthEnd(String(monthEndPoint.tanggal))
    ? monthEndPoint
    : weeks.find((week) => {
      const weekNumber = Number(String(week.label || "").match(/\d+/)?.[0])
      return weekNumber >= 4 && isMonthEnd(String(week.tanggal || ""))
    })

  return [
    { label: "Closing", date: closingDate, value: numberOrNull(closing[key]) },
    ...weekLabels.map((label, index) => {
      const week = index === 3
        ? lastWeek
        : weeks.find((item) => Number(String(item.label || "").match(/\d+/)?.[0]) === index + 1)
      return { label, date: String(week?.tanggal || ""), value: week ? numberOrNull(week[key]) : null }
    }),
  ]
}

function changeText(points: Point[]) {
  const first = points[0]?.value
  const current = [...points].reverse().find((point) => point.value !== null)?.value
  if (first === null || first === undefined || current === null || current === undefined) return "Belum ada pembanding"
  const delta = current - first
  const sign = delta > 0 ? "+" : delta < 0 ? "−" : ""
  const percent = first === 0 ? null : Math.abs((delta / Math.abs(first)) * 100)
  return `${sign} Rp ${compactMoney(Math.abs(delta))}${percent === null ? "" : ` (${percent.toLocaleString("id-ID", { maximumFractionDigits: 2 })}%)`}`
}

function TrendChart({ config, points, index }: { config: SeriesConfig; points: Point[]; index: number }) {
  const available = points.flatMap((point) => point.value === null ? [] : [point.value])
  const min = available.length ? Math.min(...available) : 0
  const max = available.length ? Math.max(...available) : 1
  const padding = max === min ? Math.max(Math.abs(max) * 0.015, 1) : (max - min) * 0.12
  const scaleMin = min - padding
  const scaleMax = max + padding
  const x = (pointIndex: number) => 96 + pointIndex * 204
  const y = (value: number) => 42 + ((scaleMax - value) / (scaleMax - scaleMin)) * 250
  const delta = changeText(points)
  const current = [...points].reverse().find((point) => point.value !== null)
  const baselineValue = points[0]?.value ?? null
  const currentValue = current?.value ?? null
  const isPositive = baselineValue !== null && currentValue !== null && currentValue > baselineValue
  const isNegative = baselineValue !== null && currentValue !== null && currentValue < baselineValue
  const deltaTone = isPositive
    ? "border-green-800 bg-green-50 text-green-800 shadow-[0_0_6px_rgba(22,163,74,0.2)] dark:border-green-300 dark:bg-green-950 dark:text-green-300 dark:shadow-[0_0_8px_rgba(74,222,128,0.28)]"
    : isNegative
      ? "border-red-800 bg-red-50 text-red-800 shadow-[0_0_6px_rgba(220,38,38,0.2)] dark:border-red-300 dark:bg-red-950 dark:text-red-300 dark:shadow-[0_0_8px_rgba(248,113,113,0.28)]"
      : "border-border bg-muted text-muted-foreground"

  return <section className={`flex min-h-[13rem] min-w-0 flex-col py-2 ${index < 2 ? "border-b border-border/70" : ""} ${index % 2 === 0 ? "md:border-r md:border-border/70 md:pr-3" : "md:pl-3"}`} aria-label={`Tren ${config.title}`}>
    <div className="mb-1 flex shrink-0 items-start justify-between gap-3">
      <div className="min-w-0">
        <h2 className="truncate text-sm font-semibold sm:text-base">Tren {config.title}</h2>
        <p className="text-[0.65rem] text-muted-foreground">Closing sampai posisi akhir bulan</p>
      </div>
      <div className="shrink-0 text-right text-[0.68rem]">
        <p className="font-semibold tabular-nums">Rp {compactMoney(current?.value ?? null)}</p>
        <p><span className={`inline-flex whitespace-nowrap rounded border px-1.5 py-0.5 font-semibold ${deltaTone}`}>{delta}</span></p>
      </div>
    </div>
    <svg className="min-h-0 w-full flex-1" viewBox="0 0 1000 430" role="img" aria-label={`${config.title}: ${points.map((point) => `${point.label} ${point.value === null ? "belum tersedia" : `Rp ${compactMoney(point.value)}`}`).join(", ")}`} preserveAspectRatio="xMidYMid meet">
      {[0, 1, 2, 3].map((tick) => {
        const value = scaleMax - ((scaleMax - scaleMin) * tick) / 3
        const lineY = 42 + (250 * tick) / 3
        return <g key={tick}>
          <line x1="82" x2="980" y1={lineY} y2={lineY} className="stroke-border" strokeDasharray="3 6" />
          <text x="0" y={lineY + 5} className="fill-muted-foreground" fontSize="17">{compactMoney(value)}</text>
        </g>
      })}
      {points.slice(0, -1).map((point, pointIndex) => {
        const next = points[pointIndex + 1]
        if (point.value === null || next.value === null) return null
        return <line key={`${point.label}-${next.label}`} x1={x(pointIndex)} x2={x(pointIndex + 1)} y1={y(point.value)} y2={y(next.value)} className="stroke-foreground" strokeWidth="3" strokeLinecap="round" />
      })}
      {points.map((point, pointIndex) => point.value === null ? <g key={point.label}>
        <circle cx={x(pointIndex)} cy="310" r="3" className="fill-muted-foreground/40" />
        <text x={x(pointIndex)} y="357" textAnchor="middle" className="fill-muted-foreground" fontSize="17">{point.label}</text>
        <text x={x(pointIndex)} y="382" textAnchor="middle" className="fill-muted-foreground" fontSize="13">Belum ada data</text>
      </g> : <g key={point.label}>
        <circle cx={x(pointIndex)} cy={y(point.value)} r="5" className="fill-background stroke-foreground" strokeWidth="3">
          <title>{`${point.label}${point.date ? ` · ${point.date}` : ""}: Rp ${compactMoney(point.value)}`}</title>
        </circle>
        <text x={x(pointIndex)} y={y(point.value) - 14} textAnchor="middle" className="fill-foreground" fontSize="17" fontWeight="600">{compactMoney(point.value)}</text>
        <text x={x(pointIndex)} y="357" textAnchor="middle" className="fill-muted-foreground" fontSize="17">{point.label}</text>
        <text x={x(pointIndex)} y="382" textAnchor="middle" className="fill-muted-foreground" fontSize="13">{point.date}</text>
      </g>)}
    </svg>
  </section>
}

function TrendSkeleton() {
  return <section className="flex min-h-[13rem] min-w-0 flex-col border-b border-border/70 py-2 md:even:pl-3 md:odd:border-r md:odd:border-border/70 md:odd:pr-3" aria-hidden="true">
    <div className="mb-2 flex items-start justify-between gap-3"><div className="space-y-2"><TvSkeleton className="h-4 w-32" /><TvSkeleton className="h-2.5 w-44" /></div><TvSkeleton className="h-4 w-24" /></div>
    <div className="relative min-h-0 flex-1 overflow-hidden">
      <div className="absolute inset-x-2 top-4 bottom-6 flex flex-col justify-between">{Array.from({ length: 4 }, (_, index) => <TvSkeleton key={index} className="h-px w-full rounded-none" />)}</div>
      <svg className="absolute inset-0 size-full" viewBox="0 0 1000 430" preserveAspectRatio="xMidYMid meet"><polyline points="95,300 300,250 505,190 710,145 915,75" fill="none" className="animate-pulse stroke-muted-foreground/40" strokeWidth="4" strokeLinecap="round" strokeLinejoin="round" />{[95, 300, 505, 710, 915].map((x, index) => <circle key={x} cx={x} cy={[300, 250, 190, 145, 75][index]} r="6" className="animate-pulse fill-muted-foreground/40" />)}</svg>
      <div className="absolute inset-x-0 bottom-0 flex justify-between px-1">{["Closing", "Minggu 1", "Minggu 2", "Minggu 3", "Minggu 4"].map((label) => <TvSkeleton key={label} className="h-2.5 w-12" />)}</div>
    </div>
  </section>
}

export function TvMacroTrendSlide({ data, loading }: { data: unknown; loading: boolean }) {
  const result = record(data)
  const hasWeeks = Array.isArray(result.weeks) && result.weeks.length > 0

  if (!hasWeeks && loading) return <div role="status" aria-label="Memuat tren makro" className="tv-macro-trend-panels grid min-h-0 flex-1 grid-cols-1 gap-x-3 gap-y-1 md:grid-cols-2 md:grid-rows-2">{series.map((config) => <TrendSkeleton key={config.key} />)}</div>
  if (!hasWeeks) return <div className="tv-macro-trend-empty grid min-h-0 flex-1 place-items-center rounded-lg border border-dashed border-border text-sm text-muted-foreground">Data tren makro belum tersedia untuk periode ini.</div>

  return <div className="flex min-h-0 flex-1 flex-col overflow-y-auto">
    <div className="tv-macro-trend-panels grid min-h-0 flex-1 grid-cols-1 gap-x-3 gap-y-1 md:grid-cols-2 md:grid-rows-2">
      {series.map((config, index) => <TrendChart key={config.key} config={config} points={makePoints(result, config.key)} index={index} />)}
    </div>
  </div>
}
