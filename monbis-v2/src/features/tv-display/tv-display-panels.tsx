import { useMemo } from "react"

import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"

type JsonRecord = Record<string, unknown>

function isRecord(value: unknown): value is JsonRecord {
  return Boolean(value) && typeof value === "object" && !Array.isArray(value)
}

export function TvSkeleton({ className = "" }: { className?: string }) {
  return <div aria-hidden="true" className={`animate-pulse rounded-md bg-muted ${className}`} />
}

function titleCase(value: string) {
  const labels: Record<string, string> = { os: "OS", npl: "NPL", rr: "RR", noa: "NOA", ytd: "YTD", bopo: "BOPO", dpk: "DPK", ao: "AO", roa: "ROA", roe: "ROE", nim: "NIM", ldr: "LDR", casa: "CASA" }
  return value.split(/[_.\-\s]+/).filter(Boolean).map((word) => labels[word.toLowerCase()] || `${word[0].toUpperCase()}${word.slice(1)}`).join(" ")
}

function formatValue(key: string, value: unknown) {
  if (value === null || value === undefined || value === "") return "—"
  if (typeof value === "number" || (typeof value === "string" && value.trim() !== "" && Number.isFinite(Number(value)))) {
    const numeric = Number(value)
    if (!Number.isFinite(numeric)) return String(value)
    if (/(persen|percent|_pct|ratio|growth_rate|rr_persen|npl_persen)/i.test(key)) {
      return `${new Intl.NumberFormat("id-ID", { maximumFractionDigits: 2 }).format(numeric)}%`
    }
    if (/(saldo|nominal|realisasi|aset|laba|pendapatan|beban|biaya|kredit|runoff|recovery|flow|npl_amt|osc_|total_os)/i.test(key)) {
      return new Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", notation: "compact", maximumFractionDigits: 2 }).format(numeric)
    }
    return new Intl.NumberFormat("id-ID", { maximumFractionDigits: 2 }).format(numeric)
  }
  if (typeof value === "boolean") return value ? "Ya" : "Tidak"
  return String(value)
}

function collectMetrics(value: unknown, path = "", depth = 0): Array<{ key: string; value: unknown }> {
  if (!isRecord(value) || depth > 2) return []
  return Object.entries(value).flatMap(([key, child]) => {
    if (["status", "message", "type", "success"].includes(key.toLowerCase())) return []
    const label = path ? `${path}.${key}` : key
    if (isRecord(child)) return collectMetrics(child, label, depth + 1)
    if (Array.isArray(child) || child === null || child === undefined || typeof child === "object") return []
    return [{ key: label, value: child }]
  })
}

function collectTables(value: unknown, path = "", depth = 0): Array<{ title: string; rows: JsonRecord[] }> {
  if (depth > 3) return []
  if (Array.isArray(value)) {
    if (value.length > 0 && value.every(isRecord)) {
      return [{ title: path ? titleCase(path) : "Detail", rows: value as JsonRecord[] }]
    }
    return []
  }
  if (!isRecord(value)) return []
  return Object.entries(value).flatMap(([key, child]) => {
    if (child === null || typeof child !== "object") return []
    const nextPath = path ? `${path}.${key}` : key
    return collectTables(child, nextPath, depth + 1)
  })
}

function tableFields(rows: JsonRecord[]) {
  const orderedKeys = rows.flatMap((row) => Object.keys(row))
  return Array.from(new Set(orderedKeys)).filter((key) => rows.some((row) => row[key] !== null && row[key] !== undefined && typeof row[key] !== "object")).slice(0, 5)
}

function DataTable({ rows }: { rows: JsonRecord[] }) {
  const fields = tableFields(rows)
  if (fields.length === 0) return null
  return (
    <div className="tv-data-table overflow-auto rounded-lg border border-border/70">
      <table className="w-full min-w-[360px] border-collapse text-left text-[clamp(0.68rem,0.9vw,0.9rem)]">
        <thead className="sticky top-0 bg-muted/90 text-muted-foreground backdrop-blur">
          <tr>{fields.map((field) => <th key={field} className="px-3 py-2 font-medium">{titleCase(field)}</th>)}</tr>
        </thead>
        <tbody>
          {rows.slice(0, 10).map((row, rowIndex) => (
            <tr key={`${rowIndex}-${String(row[fields[0]])}`} className="border-t border-border/60 odd:bg-muted/20">
              {fields.map((field) => <td key={field} className="max-w-[18rem] truncate px-3 py-2 tabular-nums" title={formatValue(field, row[field])}>{formatValue(field, row[field])}</td>)}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}

export function TvDataPanel({ title, data, className = "", loading = false }: { title: string; data: unknown; className?: string; loading?: boolean }) {
  const metrics = useMemo(() => collectMetrics(data).slice(0, 8), [data])
  const tables = useMemo(() => collectTables(data).slice(0, 4), [data])
  const hasData = metrics.length > 0 || tables.length > 0

  return (
    <Card className={`min-h-0 border border-border/70 bg-card/95 shadow-sm ring-0 ${className}`}>
      <CardHeader className="gap-0 border-b border-border/70 px-[clamp(0.75rem,1.4vw,1.25rem)] py-[clamp(0.6rem,1vw,0.9rem)]">
        <CardTitle className="truncate text-[clamp(0.86rem,1.1vw,1.15rem)]">{title}</CardTitle>
      </CardHeader>
      <CardContent className="tv-data-content min-h-0 space-y-3 overflow-auto px-[clamp(0.75rem,1.4vw,1.25rem)] py-[clamp(0.6rem,1vw,0.9rem)]">
        {!hasData && loading ? <div role="status" aria-label={`Memuat ${title}`} className="space-y-3">
          <div className="grid grid-cols-2 gap-2.5 sm:grid-cols-3 xl:grid-cols-4">{Array.from({ length: 8 }, (_, index) => <div key={index} className="space-y-2 rounded-lg border border-border/60 p-2.5"><TvSkeleton className="h-2.5 w-2/3" /><TvSkeleton className="h-5 w-full" /></div>)}</div>
          <div className="space-y-2">{Array.from({ length: 5 }, (_, index) => <TvSkeleton key={index} className="h-8 w-full" />)}</div>
        </div> : null}
        {!hasData && !loading ? <p className="py-2 text-sm text-muted-foreground">Belum ada data untuk filter ini.</p> : null}
        {metrics.length > 0 ? (
          <dl className="grid grid-cols-2 gap-2.5 sm:grid-cols-3 xl:grid-cols-4">
            {metrics.map((metric) => {
              const [group, ...rest] = metric.key.split(".")
              const label = titleCase(rest.join(" ") || group)
              return <div key={metric.key} className="min-w-0 rounded-lg border border-border/60 bg-muted/25 px-2.5 py-2">
                <dt className="truncate text-[clamp(0.62rem,0.75vw,0.76rem)] text-muted-foreground" title={titleCase(metric.key)}>{label}</dt>
                <dd className="mt-0.5 truncate text-[clamp(0.8rem,1.05vw,1.08rem)] font-semibold tabular-nums" title={formatValue(metric.key, metric.value)}>{formatValue(metric.key, metric.value)}</dd>
              </div>
            })}
          </dl>
        ) : null}
        {tables.map((table, index) => (
          <section key={`${table.title}-${index}`} className="space-y-1.5">
            {tables.length > 1 || metrics.length > 0 ? <h4 className="truncate text-xs font-medium text-muted-foreground">{table.title}</h4> : null}
            <DataTable rows={table.rows} />
          </section>
        ))}
      </CardContent>
    </Card>
  )
}

function findFirstRows(value: unknown): JsonRecord[] {
  return collectTables(value)[0]?.rows || []
}

export function TvTrendPanel({ title, data, className = "", loading = false }: { title: string; data: unknown; className?: string; loading?: boolean }) {
  const rows = useMemo(() => findFirstRows(data), [data])
  const chart = useMemo(() => {
    if (rows.length < 2) return null
    const fields = tableFields(rows)
    const xField = fields.find((field) => /(date|tanggal|bulan|month|periode|label|tahun)/i.test(field)) || fields[0]
    const series = fields.filter((field) => field !== xField && !/(kode|noa|id|index)/i.test(field))
      .filter((field) => rows.filter((row) => Number.isFinite(Number(row[field]))).length > 1)
      .slice(0, 3)
    if (series.length === 0) return null
    const values = series.flatMap((field) => rows.map((row) => Number(row[field])).filter(Number.isFinite))
    const minimum = Math.min(...values)
    const maximum = Math.max(...values)
    const range = maximum - minimum || 1
    return { xField, series, minimum, maximum, range }
  }, [rows])

  return (
    <Card className={`min-h-0 border border-border/70 bg-card/95 shadow-sm ring-0 ${className}`}>
      <CardHeader className="gap-0 border-b border-border/70 px-[clamp(0.75rem,1.4vw,1.25rem)] py-[clamp(0.6rem,1vw,0.9rem)]">
        <CardTitle className="truncate text-[clamp(0.86rem,1.1vw,1.15rem)]">{title}</CardTitle>
      </CardHeader>
      <CardContent className="tv-data-content min-h-0 overflow-auto px-[clamp(0.75rem,1.4vw,1.25rem)] py-[clamp(0.6rem,1vw,0.9rem)]">
        {!chart ? <TvDataPanel title={title} data={data} loading={loading} className="border-0 bg-transparent shadow-none [&_[data-slot=card-header]]:hidden [&_[data-slot=card-content]]:px-0 [&_[data-slot=card-content]]:py-0" /> : (
          <div className="flex h-full min-h-48 flex-col justify-between">
            <div className="mb-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
              {chart.series.map((field, index) => <span key={field} className="flex items-center gap-2"><span className={`size-2 rounded-full ${index === 0 ? "bg-foreground" : index === 1 ? "bg-muted-foreground" : "bg-border"}`} />{titleCase(field)}</span>)}
            </div>
            <svg className="h-full min-h-36 w-full overflow-visible" viewBox="0 0 800 300" role="img" aria-label={`Grafik ${title}`} preserveAspectRatio="none">
              {[0, 1, 2, 3].map((step) => {
                const y = 28 + step * 76
                return <line key={step} x1="36" x2="790" y1={y} y2={y} className="stroke-border" strokeDasharray="3 6" />
              })}
              <text x="0" y="32" className="fill-muted-foreground" fontSize="11">{formatValue(chart.series[0], chart.maximum)}</text>
              <text x="0" y="260" className="fill-muted-foreground" fontSize="11">{formatValue(chart.series[0], chart.minimum)}</text>
              {chart.series.map((field, seriesIndex) => {
                const points = rows.map((row, index) => {
                  const x = 40 + index * (740 / Math.max(1, rows.length - 1))
                  const value = Number(row[field])
                  const y = 260 - ((value - chart.minimum) / chart.range) * 220
                  return `${x},${Number.isFinite(y) ? y : 260}`
                }).join(" ")
                return <polyline key={field} points={points} fill="none" stroke="currentColor" className={seriesIndex === 0 ? "text-foreground" : seriesIndex === 1 ? "text-muted-foreground" : "text-border"} strokeWidth="3" strokeLinecap="round" strokeLinejoin="round" />
              })}
              {rows.filter((_, index) => index === 0 || index === rows.length - 1 || index % Math.ceil(rows.length / 6) === 0).map((row, index) => {
                const rowIndex = rows.indexOf(row)
                const x = 40 + rowIndex * (740 / Math.max(1, rows.length - 1))
                return <text key={`${rowIndex}-${index}`} x={x} y="288" textAnchor="middle" className="fill-muted-foreground" fontSize="11">{String(row[chart.xField] ?? "").slice(0, 12)}</text>
              })}
            </svg>
            <p className="mt-2 text-[0.7rem] text-muted-foreground">Skala {formatValue(chart.series[0], chart.minimum)}–{formatValue(chart.series[0], chart.maximum)}</p>
          </div>
        )}
      </CardContent>
    </Card>
  )
}
