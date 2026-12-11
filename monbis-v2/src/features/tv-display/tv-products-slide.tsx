import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { TvSkeleton } from "./tv-display-panels"

type Row = Record<string, unknown>

function asRecord(value: unknown): Row {
  return value && typeof value === "object" && !Array.isArray(value) ? value as Row : {}
}

function asRows(value: unknown, nestedKey: string) {
  const root = asRecord(value)
  const data = asRecord(root.data)
  const result = root[nestedKey] ?? data[nestedKey] ?? root.data ?? value
  return Array.isArray(result) ? result.map(asRecord) : []
}

function number(value: unknown) {
  const result = Number(value ?? 0)
  return Number.isFinite(result) ? result : 0
}

function formatMoney(value: unknown) {
  const amount = number(value)
  const absolute = Math.abs(amount)
  if (absolute >= 1e12) return `${(amount / 1e12).toLocaleString("id-ID", { maximumFractionDigits: 2 })} T`
  if (absolute >= 1e9) return `${(amount / 1e9).toLocaleString("id-ID", { maximumFractionDigits: 2 })} M`
  if (absolute >= 1e6) return `${(amount / 1e6).toLocaleString("id-ID", { maximumFractionDigits: 1 })} Jt`
  return new Intl.NumberFormat("id-ID", { maximumFractionDigits: 0 }).format(amount)
}

function formatPercent(value: number) {
  return `${value.toLocaleString("id-ID", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}%`
}

function formatAxis(value: number) {
  return `${value.toLocaleString("id-ID", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}%`
}

function segmentPath(start: { x: number; y: number }, end: { x: number; y: number }) {
  const third = (end.x - start.x) / 3
  return `M ${start.x} ${start.y} C ${start.x + third} ${start.y}, ${end.x - third} ${end.y}, ${end.x} ${end.y}`
}

function segmentAreaPath(start: { x: number; y: number }, end: { x: number; y: number }, baseline: number) {
  return `${segmentPath(start, end)} L ${end.x} ${baseline} L ${start.x} ${baseline} Z`
}

function movementTone(change: number | null) {
  if (change === null || change === 0) return { text: "text-muted-foreground", stroke: "stroke-muted-foreground" }
  return change > 0
    ? { text: "text-red-500", stroke: "stroke-red-500" }
    : { text: "text-emerald-600 dark:text-emerald-400", stroke: "stroke-emerald-600 dark:stroke-emerald-400" }
}

function NplTrend({ rows, loading }: { rows: Row[]; loading: boolean }) {
  const points = rows.map((row, index) => ({
    x: 100 + index * (940 / Math.max(1, rows.length - 1)),
    value: number(row.npl_persen),
    label: String(row.label || row.tanggal || ""),
  }))
  const values = points.map((point) => point.value)
  const min = Math.max(0, Math.min(...values) - 0.4)
  const max = Math.max(...values) + 0.4
  const range = max - min || 1
  const y = (value: number) => 500 - ((value - min) / range) * 390
  const plotted = points.map((point, index) => ({
    ...point,
    y: y(point.value),
    change: index > 0 ? point.value - points[index - 1].value : null,
  }))
  const ticks = Array.from({ length: 5 }, (_, index) => min + (range * index) / 4).reverse()

  return <div className="flex min-h-0 flex-1 flex-col gap-1.5 px-2 pb-2 sm:px-3">
    <div className="flex shrink-0 flex-wrap items-center justify-center gap-x-3 gap-y-1 text-xs font-medium text-muted-foreground">
      <span>NPL (%)</span>
      <span className="inline-flex items-center gap-1"><span className="size-2 rounded-full bg-red-500" aria-hidden="true" />Naik</span>
      <span className="inline-flex items-center gap-1"><span className="size-2 rounded-full bg-emerald-600 dark:bg-emerald-400" aria-hidden="true" />Turun</span>
    </div>
    {points.length > 1 ? <svg className="min-h-0 w-full flex-1" viewBox="0 0 1100 570" role="img" aria-label={`Tren NPL bulanan: ${points.map((point) => `${point.label} ${formatPercent(point.value)}`).join(", ")}`} preserveAspectRatio="xMidYMid meet">
      {ticks.map((tick, index) => {
        const lineY = 110 + index * 97.5
        return <g key={index}>
          <line x1="90" x2="1080" y1={lineY} y2={lineY} className="stroke-border" strokeDasharray="4 6" />
          <text x="4" y={lineY + 5} className="fill-muted-foreground" fontSize="16">{formatAxis(tick)}</text>
        </g>
      })}
      {plotted.slice(1).map((point, index) => {
        const tone = movementTone(point.change)
        const previous = plotted[index]
        return <g key={`${point.label}-${index}`}>
          <path d={segmentAreaPath(previous, point, 500)} fill="currentColor" className={tone.text} fillOpacity="0.12" />
          <path d={segmentPath(previous, point)} fill="none" stroke="currentColor" className={tone.text} strokeWidth="4" strokeLinecap="round" strokeLinejoin="round" />
        </g>
      })}
      {plotted.map((point, index) => <g key={`${point.label}-${index}`}>
        <circle cx={point.x} cy={point.y} r="7" className={`fill-background ${movementTone(point.change).stroke}`} strokeWidth="4" />
        <text x={point.x} y={Math.max(88, point.y - 18)} textAnchor="middle" className={`fill-current ${movementTone(point.change).text}`} fontSize="15" fontWeight="700">{formatPercent(point.value)}</text>
        <text x={point.x} y="548" textAnchor="middle" className="fill-muted-foreground" fontSize="14">{point.label}</text>
      </g>)}
    </svg> : loading ? <div role="status" aria-label="Memuat tren NPL" className="grid min-h-0 flex-1 content-center gap-4 px-4">{Array.from({ length: 5 }, (_, index) => <TvSkeleton key={index} className="h-1 w-full" />)}<TvSkeleton className="mx-auto h-4 w-36" /></div> : <div className="grid min-h-0 flex-1 place-items-center text-sm text-muted-foreground">Tren NPL belum tersedia.</div>}
  </div>
}

function SummaryMetric({ label, value, emphasis = false, loading }: { label: string; value: string; emphasis?: boolean; loading: boolean }) {
  return <div className={`min-w-0 rounded-lg border px-2.5 py-2 sm:px-3 ${emphasis ? "border-red-200 bg-red-50/80 dark:border-red-900/70 dark:bg-red-950/25" : "border-border/70 bg-muted/30"}`}>
    <p className={`truncate text-[0.55rem] font-bold uppercase tracking-wide sm:text-[0.62rem] ${emphasis ? "text-red-700 dark:text-red-300" : "text-muted-foreground"}`}>{label}</p>
    {loading ? <TvSkeleton className="mt-1.5 h-5 w-3/4" /> : <p className={`mt-0.5 truncate text-[clamp(0.88rem,1.35vw,1.3rem)] font-bold tabular-nums ${emphasis ? "text-red-700 dark:text-red-300" : "text-foreground"}`}>{value}</p>}
  </div>
}

function ProductPanel({ data, loading }: { data: unknown; loading: boolean }) {
  const root = asRecord(data)
  const payload = asRecord(root.realisasi_by_produk ?? asRecord(root.data).realisasi_by_produk ?? root.data ?? data)
  const products = Array.isArray(payload.detail_produk) ? payload.detail_produk.map(asRecord).slice(0, 5) : []
  const total = asRecord(payload.grand_total)
  const maximum = Math.max(1, ...products.map((product) => number(product.total_realisasi)))

  return <Card className="flex min-h-[22rem] min-w-0 flex-col gap-0 border border-border/70 bg-card/95 py-0 shadow-sm ring-0 lg:min-h-0">
    <CardHeader className="flex shrink-0 flex-row items-center justify-between gap-3 border-b border-border/70 px-3 py-2.5 sm:px-4">
      <CardTitle className="truncate text-base font-semibold sm:text-lg">Produk Realisasi</CardTitle>
      <div className="shrink-0 text-right">
        <p className="text-[0.55rem] font-semibold uppercase tracking-wide text-muted-foreground">Total Realisasi</p>
        <p className="text-sm font-bold tabular-nums sm:text-base">Rp {formatMoney(total.total_realisasi)}</p>
      </div>
    </CardHeader>
    <CardContent className="flex min-h-0 flex-1 flex-col gap-3 overflow-auto p-3 sm:p-4">
      {loading && products.length === 0 ? <div role="status" aria-label="Memuat realisasi produk" className="space-y-5 py-2">{Array.from({ length: 5 }, (_, index) => <div key={index} className="space-y-2"><TvSkeleton className="h-3 w-2/3" /><TvSkeleton className="h-2 w-full" /></div>)}</div> : products.length ? products.map((product, index) => {
        const value = number(product.total_realisasi)
        const width = value > 0 ? Math.max(2, (value / maximum) * 100) : 0
        return <div key={`${String(product.kode_produk || product.nama_produk || "produk")}-${index}`} className="space-y-1.5">
          <div className="flex min-w-0 items-end justify-between gap-3">
            <div className="min-w-0">
              <p className="truncate text-[0.72rem] font-semibold sm:text-sm" title={String(product.nama_produk || "—")}>{String(product.nama_produk || "—")}</p>
              <p className="text-[0.62rem] text-muted-foreground sm:text-xs">{new Intl.NumberFormat("id-ID").format(number(product.noa_realisasi))} NOA</p>
            </div>
            <p className="shrink-0 text-right text-[0.72rem] font-bold tabular-nums sm:text-sm">{formatMoney(value)}</p>
          </div>
          <div className="h-1.5 overflow-hidden rounded-full bg-muted" aria-hidden="true"><div className="h-full rounded-full bg-foreground/75" style={{ width: `${width}%` }} /></div>
        </div>
      }) : <p className="py-3 text-center text-sm text-muted-foreground">Belum ada realisasi produk.</p>}
    </CardContent>
  </Card>
}

export function TvProductsSlide({ trend, products, loading }: { trend: unknown; products: unknown; loading: boolean }) {
  const trendRows = asRows(trend, "tren_portofolio")
  const current = trendRows.at(-1)
  const previous = trendRows.at(-2) ?? current
  const currentNpl = number(current?.npl_persen)
  const delta = currentNpl - number(previous?.npl_persen)
  const nplAmount = current?.npl_amt ?? current?.osc_npl
  const deltaText = `${delta >= 0 ? "+" : "−"}${Math.abs(delta).toLocaleString("id-ID", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} Poin`
  const deltaTone = delta <= 0 ? "text-green-700 dark:text-green-400" : "text-red-700 dark:text-red-400"

  return <div className="col-span-full grid min-h-0 min-w-0 flex-1 grid-cols-1 gap-3 overflow-y-auto lg:grid-cols-[minmax(0,2fr)_minmax(18rem,1fr)] lg:overflow-hidden">
    <Card className="flex min-h-[28rem] min-w-0 flex-col gap-0 border border-border/70 bg-card/95 py-0 shadow-sm ring-0 lg:min-h-0">
      <CardHeader className="shrink-0 gap-2 border-b border-border/70 px-3 py-2.5 sm:px-4 sm:py-3">
        <div className="flex min-w-0 flex-wrap items-center justify-between gap-3">
          <div className="min-w-0">
            <CardTitle className="truncate text-base font-semibold sm:text-lg"><span className="text-red-500">NPL</span> Tren Portofolio Kredit</CardTitle>
            <p className="mt-0.5 text-[0.65rem] text-muted-foreground sm:text-xs">Periode bulanan konsolidasi</p>
          </div>
          <div className="grid min-w-[min(100%,25rem)] flex-1 grid-cols-3 gap-1.5 sm:gap-2 lg:max-w-[34rem]">
            <SummaryMetric label="NPL Aktual" value={current ? formatPercent(currentNpl) : "—"} emphasis loading={loading} />
            <div className="min-w-0 rounded-lg border border-border/70 bg-muted/30 px-2.5 py-2 sm:px-3">
              <p className="truncate text-[0.55rem] font-bold uppercase tracking-wide text-muted-foreground sm:text-[0.62rem]">Perubahan</p>
              {loading ? <TvSkeleton className="mt-1.5 h-5 w-3/4" /> : <p className={`mt-0.5 truncate text-[clamp(0.8rem,1.15vw,1.15rem)] font-bold tabular-nums ${deltaTone}`}>{current ? deltaText : "—"}</p>}
            </div>
            <SummaryMetric label="Nominal NPL" value={current ? `Rp ${formatMoney(nplAmount)}` : "—"} emphasis loading={loading} />
          </div>
        </div>
      </CardHeader>
      <CardContent className="flex min-h-0 flex-1 flex-col p-2 pt-2 sm:p-3 sm:pt-2">
        <NplTrend rows={trendRows} loading={loading} />
      </CardContent>
    </Card>
    <ProductPanel data={products} loading={loading} />
  </div>
}
