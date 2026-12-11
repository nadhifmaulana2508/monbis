import { Card, CardContent } from "@/components/ui/card"
import { TvSkeleton } from "./tv-display-panels"

type Row = Record<string, unknown>
type Mode = "deposit" | "savings"
type ListConfig = {
  title: string
  rows: Row[]
  valueKey: string
  countKey: string
  countLabel: string
}

function asRecord(value: unknown): Row {
  return value && typeof value === "object" && !Array.isArray(value) ? value as Row : {}
}

function asList(value: unknown): Row[] {
  return Array.isArray(value) ? value.filter((item) => item && typeof item === "object" && !Array.isArray(item)).map(asRecord) : []
}

function number(value: unknown) {
  const amount = Number(value ?? 0)
  return Number.isFinite(amount) ? amount : 0
}

function formatMoney(value: unknown) {
  const amount = number(value)
  const absolute = Math.abs(amount)
  if (absolute >= 1e12) return `${(amount / 1e12).toLocaleString("id-ID", { maximumFractionDigits: 2 })} T`
  if (absolute >= 1e9) return `${(amount / 1e9).toLocaleString("id-ID", { maximumFractionDigits: 2 })} M`
  if (absolute >= 1e6) return `${(amount / 1e6).toLocaleString("id-ID", { maximumFractionDigits: 1 })} Jt`
  return new Intl.NumberFormat("id-ID", { maximumFractionDigits: 0 }).format(amount)
}

function formatCount(value: unknown, label: string) {
  return `${new Intl.NumberFormat("id-ID", { maximumFractionDigits: 0 }).format(number(value))} ${label}`
}

function cleanBranchName(value: unknown) {
  const name = String(value ?? "-").trim()
  return name.replace(/^Kc\.\s*/i, "") || "-"
}

function getPayload(data: unknown, mode: Mode) {
  const root = asRecord(data)
  const nestedKey = mode === "deposit" ? "perkembangan_deposito" : "perkembangan_tabungan"
  const nestedData = asRecord(root.data)
  return asRecord(root[nestedKey] ?? nestedData[nestedKey] ?? root.data ?? data)
}

function ListColumn({ config, loading }: { config: ListConfig; loading: boolean }) {
  const maximum = Math.max(1, ...config.rows.map((row) => Math.abs(number(row[config.valueKey]))))

  return <section className="min-w-0 px-3 py-2 sm:px-4 sm:py-3 xl:px-4 xl:py-2" aria-label={config.title}>
    <h2 className="mb-2 truncate text-[0.58rem] font-bold uppercase tracking-wide text-muted-foreground sm:text-[0.68rem]">{config.title}</h2>
    {loading && config.rows.length === 0 ? <div role="status" aria-label={`Memuat ${config.title}`} className="space-y-4">
      {Array.from({ length: 5 }, (_, index) => <div key={index} className="space-y-1.5">
        <TvSkeleton className="h-3.5 w-2/3" />
        <div className="flex items-center justify-between gap-3"><TvSkeleton className="h-2.5 w-1/3" /><TvSkeleton className="h-3 w-1/4" /></div>
        <TvSkeleton className="h-1.5 w-full" />
      </div>)}
    </div> : config.rows.length ? <ol className="space-y-1.5 sm:space-y-2 xl:space-y-1.5">
      {config.rows.slice(0, 5).map((row, index) => {
        const value = Math.abs(number(row[config.valueKey]))
        const width = value > 0 ? Math.max(2, (value / maximum) * 100) : 0
        const name = cleanBranchName(row.nama_cabang)
        return <li key={`${String(row.kode_cabang ?? name)}-${index}`} className="min-w-0">
          <p className="truncate text-[0.66rem] font-semibold leading-tight sm:text-xs" title={name}>{name}</p>
          <div className="mt-0.5 flex min-w-0 items-center justify-between gap-2">
            <p className="truncate text-[0.56rem] text-muted-foreground sm:text-[0.65rem]">{formatCount(row[config.countKey], config.countLabel)}</p>
            <p className="shrink-0 text-right text-[0.66rem] font-bold tabular-nums sm:text-xs">{formatMoney(value)}</p>
          </div>
          <div className="mt-1 h-1 overflow-hidden rounded-full bg-muted" aria-hidden="true">
            <div className="h-full rounded-full bg-foreground/70" style={{ width: `${width}%` }} />
          </div>
        </li>
      })}
    </ol> : <p className="py-2 text-xs text-muted-foreground">Tidak ada data.</p>}
  </section>
}

function ProductSavingsPanel({ data, mode, loading }: { data: unknown; mode: Mode; loading: boolean }) {
  const payload = getPayload(data, mode)
  const deposit = mode === "deposit"
  const rows = {
    top: asList(payload.top_saldo),
    bottom: asList(payload.bottom_saldo).reverse(),
    new: asList(payload.top_baru),
    out: asList(payload.top_pencairan),
  }
  const config: ListConfig[] = deposit ? [
    { title: "Top Saldo Deposito", rows: rows.top, valueKey: "saldo_curr", countKey: "noa_curr", countLabel: "Rek" },
    { title: "Bottom Saldo Deposito", rows: rows.bottom, valueKey: "saldo_curr", countKey: "noa_curr", countLabel: "Rek" },
    { title: "Deposito Baru Masuk", rows: rows.new, valueKey: "saldo_baru", countKey: "noa_tambah", countLabel: "Rek Baru" },
    { title: "Deposito Keluar", rows: rows.out, valueKey: "saldo_cair", countKey: "noa_kurang", countLabel: "Rek Cair" },
  ] : [
    { title: "Top Saldo Tabungan", rows: rows.top, valueKey: "saldo_curr", countKey: "noa_curr", countLabel: "Rek" },
    { title: "Bottom Saldo Tabungan", rows: rows.bottom, valueKey: "saldo_curr", countKey: "noa_curr", countLabel: "Rek" },
    { title: "Tabungan Baru Masuk", rows: rows.new, valueKey: "saldo_baru", countKey: "noa_tambah", countLabel: "Rek Baru" },
    { title: "Tabungan Keluar", rows: rows.out, valueKey: "saldo_cair", countKey: "noa_kurang", countLabel: "Rek Cair" },
  ]

  return <Card aria-label={deposit ? "Data deposito" : "Data tabungan"} className="flex min-h-[22rem] min-w-0 flex-col gap-0 overflow-hidden border border-border/70 bg-card/95 py-0 shadow-sm ring-0 xl:min-h-0">
    <CardContent className="grid min-h-0 flex-1 grid-cols-1 gap-y-2 overflow-auto p-1.5 sm:grid-cols-2 sm:gap-y-0 sm:p-2 xl:overflow-hidden">
        {config.map((column, index) => <div key={column.title} className={`${index % 2 === 1 ? "border-border/60 sm:border-l" : ""} ${index >= 2 ? "border-t border-border/60 sm:border-t-0" : ""}`}>
          <ListColumn config={column} loading={loading} />
        </div>)}
    </CardContent>
  </Card>
}

export function TvSavingsDepositsSlide({ deposits, savings, loading }: { deposits: unknown; savings: unknown; loading: boolean }) {
  return <div className="col-span-full grid min-h-0 min-w-0 flex-1 grid-cols-1 gap-2.5 overflow-y-auto lg:grid-cols-2 lg:overflow-hidden">
    <ProductSavingsPanel data={deposits} mode="deposit" loading={loading} />
    <ProductSavingsPanel data={savings} mode="savings" loading={loading} />
  </div>
}
