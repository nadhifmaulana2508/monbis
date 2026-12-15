import type { ReactNode } from "react"

import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { TvSkeleton } from "./tv-display-panels"
import type { TvData } from "./tv-display-data"

type Row = Record<string, unknown>

function record(value: unknown): Row {
  return value && typeof value === "object" && !Array.isArray(value) ? value as Row : {}
}

function firstDefined(...values: unknown[]) {
  return values.find((value) => value !== null && value !== undefined && value !== "")
}

function numeric(value: unknown): number | null {
  if (value === null || value === undefined || value === "") return null
  const number = Number(value)
  return Number.isFinite(number) ? number : null
}

function compactMoney(value: unknown) {
  const amount = numeric(value)
  if (amount === null) return "—"
  const abs = Math.abs(amount)
  if (abs >= 1e12) return `Rp ${(amount / 1e12).toFixed(3)} T`
  if (abs >= 1e9) return `Rp ${(amount / 1e9).toFixed(2)} M`
  if (abs >= 1e6) return `Rp ${(amount / 1e6).toFixed(1)} Jt`
  return `Rp ${new Intl.NumberFormat("id-ID", { maximumFractionDigits: 0 }).format(amount)}`
}

function percentage(value: unknown) {
  const number = numeric(value)
  return number === null ? "—" : `${number.toFixed(2)}%`
}

function trendColor(value: number | null, invert = false) {
  if (!value) return "text-muted-foreground"
  const positive = invert ? value < 0 : value > 0
  return positive ? "text-emerald-600 dark:text-emerald-400" : "text-destructive"
}

function Delta({ value, percent = false, invert = false }: { value: unknown; percent?: boolean; invert?: boolean }) {
  const delta = numeric(value)
  if (delta === null) return <span className="text-muted-foreground">—</span>
  const absolute = percent ? percentage(Math.abs(delta)) : compactMoney(Math.abs(delta)).replace(/^Rp\s?/, "")
  if (delta === 0) return <span className="text-muted-foreground">Tetap · {absolute}</span>
  return <span className={`inline-flex items-center gap-1 font-semibold tabular-nums ${trendColor(delta, invert)}`}>
    <span aria-hidden="true">{delta > 0 ? "↑" : "↓"}</span>{absolute}
  </span>
}

function KpiCard({ title, value, children }: { title: string; value: string; children: ReactNode }) {
  return <Card className="min-w-0 border border-border/70 bg-card shadow-sm ring-0">
    <CardContent className="p-3 sm:p-3.5">
      <p className="truncate text-[clamp(0.62rem,0.72vw,0.78rem)] font-medium uppercase tracking-wide text-muted-foreground">{title}</p>
      <p className="mt-1 truncate text-[clamp(1.05rem,1.55vw,1.65rem)] font-semibold tracking-tight tabular-nums" title={value}>{value}</p>
      <div className="mt-2 min-h-5 text-[clamp(0.63rem,0.76vw,0.82rem)]">{children}</div>
    </CardContent>
  </Card>
}

function Panel({ title, section, className = "", children }: { title: string; section: string; className?: string; children: ReactNode }) {
  return <Card className={`flex min-h-0 flex-col border border-border/70 bg-card shadow-sm ring-0 ${className}`}>
    <CardHeader className="flex min-h-10 grid-cols-[auto_1fr] items-center gap-2 border-b border-border/70 px-3 py-2.5 sm:px-4">
      <span className="text-[0.62rem] font-semibold uppercase tracking-[0.12em] text-muted-foreground">{section}</span>
      <CardTitle className="truncate text-[clamp(0.78rem,0.9vw,0.98rem)] font-semibold">{title}</CardTitle>
    </CardHeader>
    <CardContent className="flex min-h-0 flex-1 flex-col p-3 sm:p-4">{children}</CardContent>
  </Card>
}

function FinancialRow({ title, actual, previous, growth, invert = false }: { title: string; actual: unknown; previous: unknown; growth: unknown; invert?: boolean }) {
  return <div className="flex min-h-0 items-center justify-between gap-3 rounded-lg border border-border/60 bg-muted/20 px-3 py-2.5">
    <div className="min-w-0">
      <p className="truncate text-[clamp(0.62rem,0.72vw,0.78rem)] font-medium uppercase tracking-wide text-muted-foreground">{title}</p>
      <p className="mt-0.5 truncate text-[clamp(0.84rem,1.05vw,1.12rem)] font-semibold tabular-nums" title={compactMoney(actual)}>{compactMoney(actual)}</p>
    </div>
    <div className="shrink-0 text-right text-[clamp(0.59rem,0.68vw,0.74rem)] leading-tight">
      <p className="text-muted-foreground">Bulan lalu</p>
      <p className="mt-0.5 font-medium tabular-nums">{compactMoney(previous)}</p>
      <p className="mt-1 text-muted-foreground">MoM <Delta value={growth} percent invert={invert} /></p>
    </div>
  </div>
}

const ratioConfig = [
  { key: "bopo", label: "BOPO", value: "bopo_persen", invert: true },
  { key: "ldr", label: "LDR", value: "ldr_persen" },
  { key: "casa", label: "CASA", value: "casa_persen" },
  { key: "roa", label: "ROA", value: "roa_persen" },
  { key: "roe", label: "ROE", value: "roe_persen" },
  { key: "cash", label: "Cash Ratio", value: "cash_ratio_persen" },
  { key: "nim", label: "NIM", value: "nim_persen" },
  { key: "aset_likuid", label: "Aset Likuid", value: "aset_likuid_persen" },
] as const

function RatioCard({ label, value, previous, delta, invert = false }: { label: string; value: unknown; previous: unknown; delta: unknown; invert?: boolean }) {
  return <div className="flex min-h-[4.2rem] min-w-0 flex-col justify-between rounded-lg border border-border/70 bg-muted/20 p-2.5 sm:min-h-[4.8rem] sm:p-3">
    <p className="truncate text-[0.62rem] font-medium uppercase tracking-wide text-muted-foreground">{label}</p>
    <div className="flex items-end justify-between gap-2">
      <p className="truncate text-[clamp(0.95rem,1.25vw,1.35rem)] font-semibold tabular-nums" title={percentage(value)}>{percentage(value)}</p>
      <div className="shrink-0 text-right text-[0.62rem] leading-tight">
        <p className="text-muted-foreground">M-1 {percentage(previous)}</p>
        <p className="mt-0.5"><Delta value={delta} percent invert={invert} /></p>
      </div>
    </div>
  </div>
}

function CostList({ entries }: { entries: unknown }) {
  const rows = Array.isArray(entries) ? entries.map(record).slice(0, 5) : []
  const maximum = Math.max(0, ...rows.map((row) => numeric(row.nominal) || 0))
  if (!rows.length) return <div className="grid flex-1 place-items-center rounded-lg border border-dashed border-border/70 text-sm text-muted-foreground">Belum ada data beban biaya.</div>
  return <div className="flex min-h-0 flex-1 flex-col justify-evenly gap-2.5">
    {rows.map((row, index) => {
      const amount = numeric(row.nominal) || 0
      const width = maximum > 0 ? Math.max(3, (amount / maximum) * 100) : 0
      return <div key={`${String(row.kode || row.nama || "biaya")}-${index}`} className="min-w-0">
        <div className="flex items-end justify-between gap-2">
          <div className="min-w-0">
            <p className="truncate text-[clamp(0.68rem,0.83vw,0.9rem)] font-medium" title={String(row.nama || "Beban lainnya")}>{String(row.nama || "Beban lainnya")}</p>
            <p className="truncate text-[0.62rem] text-muted-foreground">{String(row.kode || "")}</p>
          </div>
          <p className="shrink-0 text-[clamp(0.78rem,0.98vw,1.05rem)] font-semibold tabular-nums">{compactMoney(amount).replace(/^Rp\s?/, "")}</p>
        </div>
        <div className="mt-1 h-1.5 overflow-hidden rounded-full bg-muted"><div className="h-full rounded-full bg-primary/80" style={{ width: `${width}%` }} /></div>
      </div>
    })}
  </div>
}

export function TvOverviewSlide({ data, stacked = false, loading = false }: { data: TvData; stacked?: boolean; loading?: boolean }) {
  if (loading && Object.keys(data).length === 0) return <div role="status" aria-label="Memuat ringkasan makro" className="grid min-h-0 flex-1 gap-3">
    <div className={`grid shrink-0 gap-2.5 ${stacked ? "grid-cols-2" : "grid-cols-2 sm:grid-cols-3 xl:grid-cols-5"}`}>{Array.from({ length: 5 }, (_, index) => <Card key={index} className="border border-border/70 bg-card shadow-none ring-0"><CardContent className="space-y-2 p-3"><TvSkeleton className="h-2.5 w-2/3" /><TvSkeleton className="h-6 w-full" /><TvSkeleton className="h-3 w-4/5" /></CardContent></Card>)}</div>
    <div className={`grid min-h-0 flex-1 gap-3 ${stacked ? "grid-cols-1 overflow-y-auto" : "grid-cols-1 xl:grid-cols-[minmax(0,3fr)_minmax(0,5.5fr)_minmax(0,3.5fr)]"}`}>{[0, 1, 2].map((panel) => <Card key={panel} className={`min-h-0 border border-border/70 bg-card shadow-none ring-0 ${stacked ? "min-h-64" : "xl:min-h-0"}`}><CardHeader className="border-b border-border/70 px-3 py-2.5"><TvSkeleton className="h-3.5 w-2/3" /></CardHeader><CardContent className="grid min-h-0 flex-1 content-start grid-cols-2 gap-2.5 p-3 sm:grid-cols-3">{Array.from({ length: panel === 1 ? 8 : 5 }, (_, index) => <TvSkeleton key={index} className={panel === 1 ? "h-16 w-full" : "h-10 w-full"} />)}</CardContent></Card>)}</div>
  </div>

  const summary = record(data["tv_makro_summary"])
  const macro = record(summary.makro)
  const ratios = record(summary.rasio)
  const ratioSummary = record(summary.kesehatan_rasio)
  const nplResponse = record(data["test tren npl"])
  const nplRows = Array.isArray(data["test tren npl"])
    ? data["test tren npl"] as Row[]
    : Array.isArray(nplResponse.tren_npl)
      ? nplResponse.tren_npl as Row[]
      : Array.isArray(nplResponse.tren_portofolio)
        ? nplResponse.tren_portofolio as Row[]
        : []
  const latestNpl = record(nplRows.at(-1))
  const previousNpl = record(nplRows.at(-2) || nplRows.at(-1))
  const accHistorySnapshots = record(record(data.dashboard_acc_history_kpi).snapshots)
  const dpkActual = record(accHistorySnapshots.actual)
  const dpkClosing = record(accHistorySnapshots.closing)
  const rrResponse = record(data["test rr cabang"])
  const rrData = record(rrResponse.repayment_rate || rrResponse)
  const rrTotal = record(rrData.grand_total)
  const saldo = record(data.saldo_bank)
  const osActual = firstDefined(rrTotal.os_total, latestNpl.total_kredit, latestNpl.osc_total)
  const osPrevious = firstDefined(previousNpl.total_kredit, previousNpl.osc_total)
  const nplActual = firstDefined(latestNpl.npl_amt, latestNpl.osc_npl)
  const nplDelta = numeric(latestNpl.npl_persen) !== null && numeric(previousNpl.npl_persen) !== null
    ? Number(latestNpl.npl_persen) - Number(previousNpl.npl_persen)
    : null
  const nplActualPercent = latestNpl.npl_persen
  const topCosts = summary.top_5_biaya

  return <div className={`grid min-h-0 flex-1 gap-3 overflow-y-auto ${stacked ? "grid-rows-[auto_auto]" : "grid-rows-[auto_auto] xl:grid-rows-[auto_minmax(0,1fr)] xl:overflow-hidden"}`}>
    <div className={`grid gap-2.5 ${stacked ? "grid-cols-2" : "grid-cols-2 sm:grid-cols-3 xl:grid-cols-5"}`}>
      <KpiCard title="Total Baki Debet (OS)" value={compactMoney(osActual)}>
        <span className="text-muted-foreground">Closing: {compactMoney(osPrevious)}</span><span className="ml-2"><Delta value={numeric(osActual) !== null && numeric(osPrevious) !== null ? Number(osActual) - Number(osPrevious) : null} /></span>
      </KpiCard>
      <KpiCard title="Saldo Bank" value={compactMoney(saldo.actual)}>
        <span className="text-muted-foreground">Closing: {compactMoney(saldo.closing)}</span><span className="ml-2"><Delta value={saldo.delta} /></span>
      </KpiCard>
      <KpiCard title="Total OSC NPL" value={compactMoney(nplActual)}>
        <span className="inline-flex flex-wrap gap-x-2 gap-y-1 text-muted-foreground">Closing: {percentage(previousNpl.npl_persen)} <span className="rounded bg-muted px-1.5 py-0.5 text-foreground">Act: {percentage(nplActualPercent)}</span></span>
        <span className="ml-2"><Delta value={nplDelta} percent invert /></span>
      </KpiCard>
      <KpiCard title="Repayment Rate (RR)" value={compactMoney(rrTotal.os_lancar)}>
        <span className="inline-flex flex-wrap gap-x-2 gap-y-1 text-muted-foreground">Closing: {percentage(rrTotal.rr_persen_prev)} <span className="rounded bg-muted px-1.5 py-0.5 text-foreground">Act: {percentage(rrTotal.rr_persen_curr)}</span></span>
        <span className="ml-2"><Delta value={rrTotal.delta_rr} percent /></span>
      </KpiCard>
      <KpiCard title="Simpanan" value={compactMoney(dpkActual.simpanan)}>
        <span className="text-muted-foreground">Closing: {compactMoney(dpkClosing.simpanan)}</span><span className="ml-2"><Delta value={numeric(dpkActual.simpanan) !== null && numeric(dpkClosing.simpanan) !== null ? Number(dpkActual.simpanan) - Number(dpkClosing.simpanan) : null} /></span>
      </KpiCard>
    </div>

    <div className={`grid min-h-0 gap-3 ${stacked ? "grid-cols-1" : "grid-cols-1 xl:grid-cols-[minmax(0,3fr)_minmax(0,5.5fr)_minmax(0,3.5fr)]"}`}>
      <Panel title="Ringkasan Keuangan (Actual)" section="Bank" className={stacked ? "min-h-72" : "min-h-72 xl:min-h-0"}>
        <div className="grid min-h-0 flex-1 grid-rows-4 gap-2.5">
          <FinancialRow title="Total Aset" actual={record(macro.aset).nominal_aktual} previous={record(macro.aset).nominal_bulan_lalu} growth={record(macro.aset).growth_mom} />
          <FinancialRow title="Laba Rugi" actual={record(macro.laba_rugi).nominal_aktual} previous={record(macro.laba_rugi).nominal_bulan_lalu} growth={record(macro.laba_rugi).growth_mom} />
          <FinancialRow title="Pendapatan" actual={record(macro.pendapatan).nominal_aktual} previous={record(macro.pendapatan).nominal_bulan_lalu} growth={record(macro.pendapatan).growth_mom} />
          <FinancialRow title="Biaya Beban" actual={record(macro.biaya).nominal_aktual} previous={record(macro.biaya).nominal_bulan_lalu} growth={record(macro.biaya).growth_mom} invert />
        </div>
      </Panel>

      <Panel title="Indikator Kesehatan Bank (Actual)" section="Rasio" className={stacked ? "min-h-72" : "min-h-72 xl:min-h-0"}>
        <div className="grid min-h-0 flex-1 content-start grid-cols-2 gap-2.5 sm:grid-cols-3">
          {ratioConfig.map((ratio) => {
            const compare = record(ratioSummary[ratio.key])
            return <RatioCard key={ratio.key} label={ratio.label} value={ratios[ratio.value]} previous={compare.persen_bulan_lalu} delta={compare.delta_mom} invert={"invert" in ratio ? ratio.invert : false} />
          })}
        </div>
      </Panel>

      <Panel title="Top 5 Beban Biaya (Actual)" section="Biaya" className={stacked ? "min-h-72" : "min-h-72 xl:min-h-0"}>
        <CostList entries={topCosts} />
      </Panel>
    </div>
  </div>
}
