import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { TvSkeleton } from "./tv-display-panels"

type Row = Record<string, unknown>

function asRecord(value: unknown): Row {
  return value && typeof value === "object" && !Array.isArray(value) ? value as Row : {}
}

function unwrap(value: unknown, key: string) {
  const root = asRecord(value)
  const data = asRecord(root.data)
  return asRecord(root[key] ?? data[key] ?? root.data ?? value)
}

function rows(value: unknown) {
  return Array.isArray(value) ? value.map(asRecord).slice(0, 5) : []
}

function numeric(value: unknown) {
  const result = Number(value ?? 0)
  return Number.isFinite(result) ? result : 0
}

function money(value: unknown) {
  const amount = numeric(value)
  const absolute = Math.abs(amount)
  if (absolute >= 1e12) return `${(amount / 1e12).toLocaleString("id-ID", { maximumFractionDigits: 2 })} T`
  if (absolute >= 1e9) return `${(amount / 1e9).toLocaleString("id-ID", { maximumFractionDigits: 2 })} M`
  if (absolute >= 1e6) return `${(amount / 1e6).toLocaleString("id-ID", { maximumFractionDigits: 1 })} Jt`
  return new Intl.NumberFormat("id-ID", { maximumFractionDigits: 0 }).format(amount)
}

function percent(value: unknown) {
  return `${numeric(value).toLocaleString("id-ID", { maximumFractionDigits: 2 })}%`
}

function name(row: Row) {
  return String(row.nama_cabang || "—").replace(/^Kc\.\s*/i, "")
}

function QualityPanel({
  title,
  description,
  items,
  loading,
  value,
  detail,
  valueText,
}: {
  title: string
  description: string
  items: Row[]
  loading: boolean
  value: (row: Row) => number
  detail: (row: Row) => string
  valueText: (row: Row) => string
}) {
  const max = Math.max(1, ...items.map((item) => Math.abs(value(item))))

  return <Card className="flex min-h-[25rem] min-w-0 flex-col gap-0 border border-border/70 bg-card/95 py-0 shadow-sm ring-0 xl:min-h-0">
    <CardHeader className="shrink-0 border-b border-border/70 px-3 py-2.5 sm:px-4">
      <CardTitle className="truncate text-sm font-semibold sm:text-base">{title}</CardTitle>
      <CardDescription className="mt-0.5 truncate text-[0.65rem] sm:text-xs">{description}</CardDescription>
    </CardHeader>
    <CardContent className="grid min-h-0 flex-1 content-start gap-3 overflow-y-auto px-3 py-3 sm:px-4">
      {loading && items.length === 0 ? Array.from({ length: 5 }, (_, index) => <div key={index} role="status" aria-label={`Memuat ${title}`} className="flex min-h-0 flex-col gap-2 py-1"><TvSkeleton className="h-3 w-2/3" /><TvSkeleton className="h-1.5 w-full" /></div>) : items.length ? items.map((item, index) => {
        const amount = value(item)
        const width = amount !== 0 ? Math.max(2, Math.abs(amount) / max * 100) : 0
        const itemName = name(item)
        const key = String(item.kode_cabang || `${itemName}-${index}`)
        return <div key={`${key}-${index}`} className="flex min-w-0 flex-col gap-1 py-1">
          <div className="flex min-w-0 items-center justify-between gap-2">
            <div className="min-w-0">
              <p className="truncate text-[0.7rem] font-semibold leading-tight sm:text-xs" title={itemName}>{itemName}</p>
              <p className="truncate text-[0.58rem] leading-tight text-muted-foreground sm:text-[0.65rem]">{detail(item)}</p>
            </div>
            <p className="shrink-0 text-right text-[0.7rem] font-bold leading-tight tabular-nums sm:text-xs">{valueText(item)}</p>
          </div>
          <div className="h-1.5 overflow-hidden rounded-full bg-muted" aria-hidden="true"><div className="h-full rounded-full bg-destructive" style={{ width: `${width}%` }} /></div>
        </div>
      }) : <p className="grid min-h-24 place-items-center text-center text-sm text-muted-foreground">Data belum tersedia.</p>}
    </CardContent>
  </Card>
}

export function TvCreditQualitySlide({ nplPerformance, nplDelta, realization, loading }: {
  nplPerformance: unknown
  nplDelta: unknown
  realization: unknown
  loading: boolean
}) {
  const npl = unwrap(nplPerformance, "top_bottom_npl")
  const delta = unwrap(nplDelta, "kenaikan_penurunan_npl")
  const real = unwrap(realization, "top_bottom_realisasi")
  const worstNpl = rows(npl.top)
  const risingNpl = rows(delta.top_kenaikan)
  const lowestRealization = rows(real.bottom_cabang)

  return <div className="col-span-full grid min-h-0 min-w-0 flex-1 grid-cols-1 gap-3 overflow-y-auto md:grid-cols-2 xl:grid-cols-3 xl:overflow-hidden">
    <QualityPanel title="Top NPL Terburuk (Highest)" description="5 cabang dengan rasio NPL tertinggi" items={worstNpl} loading={loading} value={(row) => numeric(row.npl_persen)} detail={(row) => `Rp ${money(row.npl_amt)}`} valueText={(row) => percent(row.npl_persen)} />
    <QualityPanel title="NPL Memburuk (Naik)" description="Kenaikan NPL terbesar dibanding periode sebelumnya" items={risingNpl} loading={loading} value={(row) => numeric(row.delta_npl)} detail={(row) => `NPL saat ini: ${percent(row.npl_persen_curr)}`} valueText={(row) => percent(row.delta_npl)} />
    <QualityPanel title="Bottom Realisasi Cabang" description="5 cabang dengan nilai realisasi terendah" items={lowestRealization} loading={loading} value={(row) => numeric(row.total_realisasi)} detail={(row) => `${numeric(row.noa_realisasi).toLocaleString("id-ID")} NOA`} valueText={(row) => money(row.total_realisasi)} />
  </div>
}
