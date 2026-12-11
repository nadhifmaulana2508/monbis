import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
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

function list(value: unknown) {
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

function branchName(row: Row) {
  return String(row.nama_cabang || "—").replace(/^Kc\.\s*/i, "")
}

function aoDisplayName(row: Row) {
  const rawAoName = String(row.nama_ao_full || row.nama_ao || "").trim()
  const bracketedBranch = rawAoName.match(/^\[([^\]]+)\]\s*(.*)$/)
  const branch = String(row.nama_cabang || "").trim().replace(/^Kc\.\s*/i, "")
  const cleanBranch = [branch, bracketedBranch?.[1]?.trim()].find((name) => name && !/^[-\u2014]+$/.test(name))
  const aoName = (bracketedBranch?.[2] || rawAoName).trim()
  return [cleanBranch, aoName].filter(Boolean).join(" - ") || "AO tidak diketahui"
}

function displayName(row: Row, kind: "branch" | "ao") {
  if (kind === "ao") return aoDisplayName(row)
  return branchName(row)
}

function RankedSection({
  number: sectionNumber,
  title,
  rows,
  loading,
  name,
  detail,
  value,
  valueText,
  className = "",
}: {
  number: number
  title: string
  rows: Row[]
  loading: boolean
  name: (row: Row) => string
  detail: (row: Row) => string
  value: (row: Row) => number
  valueText: (row: Row) => string
  className?: string
}) {
  const maximum = Math.max(1, ...rows.map((row) => Math.abs(value(row))))

  return <section className={`flex min-h-0 min-w-0 flex-col ${className}`}>
    <h3 className="mb-1.5 flex min-w-0 shrink-0 items-baseline gap-1.5 text-[0.68rem] font-semibold sm:text-sm">
      <span className="shrink-0 text-muted-foreground">{sectionNumber}.</span><span className="min-w-0 truncate">{title}</span>
    </h3>
    {loading && rows.length === 0 ? <div role="status" aria-label={`Memuat ${title}`} className="grid min-h-0 flex-1 grid-rows-5 divide-y divide-border/60">
      {Array.from({ length: 5 }, (_, index) => <div key={index} className="flex min-h-0 flex-col justify-center gap-2 py-1.5"><TvSkeleton className="h-3 w-2/3" /><TvSkeleton className="h-1.5 w-full" /></div>)}
    </div> : rows.length === 0 ? <p className="py-3 text-xs text-muted-foreground">Data belum tersedia.</p> : <ol className="grid min-h-0 flex-1 grid-rows-5 divide-y divide-border/50">
      {rows.map((row, index) => {
        const amount = value(row)
        const width = amount !== 0 ? Math.max(2, Math.abs(amount) / maximum * 100) : 0
        const label = name(row)
        const key = String(row.kode_cabang || row.kode_ao || `${label}-${index}`)
        return <li key={`${key}-${index}`} className="flex min-h-0 flex-col justify-center gap-1 py-1.5">
          <div className="grid min-w-0 grid-cols-[minmax(0,1fr)_auto] items-center gap-2">
            <div className="min-w-0 overflow-hidden">
              <p className="truncate text-[0.68rem] font-semibold leading-tight sm:text-xs" title={label}>{label}</p>
              <p className="truncate text-[0.58rem] leading-tight text-muted-foreground sm:text-[0.65rem]">{detail(row)}</p>
            </div>
            <p className="shrink-0 whitespace-nowrap text-right text-[0.64rem] font-bold leading-tight tabular-nums sm:text-[0.7rem]" title={valueText(row)}>{valueText(row)}</p>
          </div>
          <div className="h-1.5 overflow-hidden rounded-full bg-muted" aria-hidden="true"><div className="h-full rounded-full bg-foreground/70" style={{ width: `${width}%` }} /></div>
        </li>
      })}
    </ol>}
  </section>
}

function KeyInsights({ items, loading }: { items: Array<{ label: string; value: string }>; loading: boolean }) {
  return <Card className="flex min-h-[20rem] min-w-0 flex-col gap-0 border border-border/70 bg-muted/40 py-0 ring-0 xl:min-h-0">
    <CardHeader className="shrink-0 border-b border-border/60 px-3 py-2.5 sm:px-4">
      <CardTitle className="text-sm font-semibold sm:text-base">Key Insights</CardTitle>
    </CardHeader>
    <CardContent className="flex min-h-0 flex-1 flex-col gap-3 overflow-auto p-3 sm:gap-4 sm:p-4">
      {loading ? Array.from({ length: 5 }, (_, index) => <div key={index} className="space-y-1.5"><TvSkeleton className="h-2.5 w-1/2" /><TvSkeleton className="h-3.5 w-4/5" /></div>) : items.map((item) => <div key={item.label} className="space-y-1">
        <p className="text-[0.62rem] font-semibold text-muted-foreground sm:text-xs">{item.label}</p>
        <p className="break-words text-[0.7rem] font-medium leading-snug sm:text-sm">{item.value || "Data belum tersedia"}</p>
      </div>)}
    </CardContent>
  </Card>
}

export function TvPerformanceSlide({ realization, nplPerformance, nplDelta, repayment, loading }: {
  realization: unknown
  nplPerformance: unknown
  nplDelta: unknown
  repayment: unknown
  loading: boolean
}) {
  const real = unwrap(realization, "top_bottom_realisasi")
  const npl = unwrap(nplPerformance, "top_bottom_npl")
  const delta = unwrap(nplDelta, "kenaikan_penurunan_npl")
  const rr = unwrap(repayment, "repayment_rate")
  const realizationRows = list(real.top_cabang)
  const nplRows = list(npl.bottom)
  const improvementRows = list(delta.top_penurunan)
  const aoRows = list(real.top_ao)
  const rrRows = list(rr.top_rr)
  const firstReal = realizationRows[0]
  const firstNpl = nplRows[0]
  const firstImprovement = improvementRows[0]
  const firstAo = aoRows[0]
  const firstRr = rrRows[0]
  const insightItems = [
    { label: "Realisasi Tertinggi", value: firstReal ? `${branchName(firstReal)} (Rp ${money(firstReal.total_realisasi)})` : "" },
    { label: "AO Terbaik", value: firstAo ? `${displayName(firstAo, "ao")} (${money(firstAo.total_realisasi)})` : "" },
    { label: "RR Terbaik", value: firstRr ? `${branchName(firstRr)} (${percent(firstRr.rr_persen_curr)})` : "" },
    { label: "NPL Terbaik", value: firstNpl ? `${branchName(firstNpl)} (${percent(firstNpl.npl_persen)})` : "" },
    { label: "Penurunan NPL Terbesar", value: firstImprovement ? `${branchName(firstImprovement)} (${percent(firstImprovement.delta_npl)})` : "" },
  ]

  return <div className="col-span-full grid min-h-0 min-w-0 flex-1 grid-cols-1 gap-2.5 overflow-y-auto xl:grid-cols-[minmax(0,9fr)_minmax(17rem,3fr)] xl:overflow-hidden">
    <Card className="flex min-h-[34rem] min-w-0 flex-col gap-0 border border-border/70 bg-card/95 py-0 shadow-sm ring-0 xl:min-h-0">
      <CardContent className="grid min-h-0 flex-1 grid-cols-1 gap-x-4 gap-y-1 p-3 sm:p-4 md:grid-cols-2 xl:grid-cols-3 xl:grid-rows-2">
        <RankedSection number={1} title="Top Realisasi Cabang" rows={realizationRows} loading={loading} name={(row) => displayName(row, "branch")} detail={(row) => `${numeric(row.noa_realisasi).toLocaleString("id-ID")} NOA`} value={(row) => numeric(row.total_realisasi)} valueText={(row) => `Rp ${money(row.total_realisasi)}`} />
        <RankedSection number={2} title="Top NPL Terendah (Terbaik)" rows={nplRows} loading={loading} name={(row) => displayName(row, "branch")} detail={(row) => `Rp ${money(row.npl_amt)}`} value={(row) => numeric(row.npl_persen)} valueText={(row) => percent(row.npl_persen)} />
        <RankedSection number={3} title="NPL Membaik (Penurunan)" rows={improvementRows} loading={loading} name={(row) => displayName(row, "branch")} detail={(row) => `NPL saat ini: ${percent(row.npl_persen_curr)}`} value={(row) => numeric(row.delta_npl)} valueText={(row) => percent(row.delta_npl)} />
        <RankedSection number={4} title="Top Realisasi AO" rows={aoRows} loading={loading} name={(row) => displayName(row, "ao")} detail={(row) => `${numeric(row.noa_realisasi).toLocaleString("id-ID")} NOA`} value={(row) => numeric(row.total_realisasi)} valueText={(row) => `Rp ${money(row.total_realisasi)}`} className="xl:border-t xl:border-dashed xl:border-border/70 xl:pt-2.5 xl:pr-4" />
        <RankedSection number={5} title="Top Repayment Rate (RR)" rows={rrRows} loading={loading} name={(row) => displayName(row, "branch")} detail={(row) => `Rp ${money(row.os_total)}`} value={(row) => numeric(row.rr_persen_curr)} valueText={(row) => percent(row.rr_persen_curr)} className="xl:border-t xl:border-l xl:border-dashed xl:border-border/70 xl:pt-2.5 xl:pl-4" />
      </CardContent>
    </Card>
    <KeyInsights items={insightItems} loading={loading} />
  </div>
}
