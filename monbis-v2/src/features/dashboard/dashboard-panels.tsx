import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { dashboardAmount, dashboardNumber, type DashboardRecord } from "./dashboard-data"

type Rows = DashboardRecord[]
type ValueUnit = "percent" | "amount"

function unwrap(data: DashboardRecord | null, key: string) {
  const nested = data?.[key]
  return nested && typeof nested === "object" && !Array.isArray(nested) ? nested as DashboardRecord : data
}

function rowsOf(value: unknown): Rows {
  return Array.isArray(value) ? value.filter((row): row is DashboardRecord => Boolean(row) && typeof row === "object") : []
}

function branchName(value: unknown) {
  return String(value || "-").replace(/Kc\.\s*/gi, "")
}

function metricValue(value: unknown, unit: ValueUnit, signed = false) {
  const number = dashboardNumber(value)
  const formatted = unit === "percent"
    ? `${Math.abs(number).toLocaleString("id-ID", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}%`
    : dashboardAmount(Math.abs(number))
  return `${signed && number < 0 ? "−" : ""}${formatted}`
}

function subValue(row: DashboardRecord, field: string, label: string) {
  const value = dashboardNumber(row[field])
  if (label === "NOA") return `${value.toLocaleString("id-ID")} NOA`
  if (label === "NPL saat ini") return `NPL saat ini: ${metricValue(value, "percent")}`
  if (label === "Rp") return dashboardAmount(value)
  return `${value.toLocaleString("id-ID")} ${label}`
}

function RankingList({
  title,
  rows,
  valueField,
  subField,
  subLabel,
  unit = "amount",
  color = "bg-primary",
  signed = false,
  nameField = "nama_cabang",
  customName,
}: {
  title: string
  rows: Rows
  valueField: string
  subField: string
  subLabel: string
  unit?: ValueUnit
  color?: string
  signed?: boolean
  nameField?: string
  customName?: (row: DashboardRecord) => string
}) {
  const maximum = Math.max(0, ...rows.map((row) => Math.abs(dashboardNumber(row[valueField])))) || 1
  return <section className="min-w-0">
    <h3 className="mb-2 border-b pb-2 text-xs font-semibold text-foreground sm:text-sm">{title}</h3>
    {rows.length ? <div className="space-y-3">
      {rows.map((row, index) => {
        const value = dashboardNumber(row[valueField])
        const width = Math.max(2, Math.abs(value) / maximum * 100)
        const name = customName?.(row) || branchName(row[nameField])
        const key = String(row.kode_cabang || row.kode_kantor || row.kode_ao || row.kode_group2 || row[nameField] || index)
        return <div key={`${key}-${index}`} className="min-w-0">
          <div className="mb-1 flex min-w-0 items-end justify-between gap-2">
            <div className="flex min-w-0 flex-1 flex-col">
              <span className="truncate text-xs font-semibold" title={name}>{name}</span>
              <span className="text-[0.65rem] text-muted-foreground sm:text-xs">{subValue(row, subField, subLabel)}</span>
            </div>
            <span className="shrink-0 text-xs font-semibold tabular-nums" title={metricValue(value, unit, signed)}>{metricValue(value, unit, signed)}</span>
          </div>
          <div className="h-1.5 overflow-hidden rounded-full bg-muted"><div className={`h-full rounded-full ${color}`} style={{ width: `${width}%` }} /></div>
        </div>
      })}
    </div> : <p className="py-2 text-center text-[0.7rem] italic text-muted-foreground">Tidak ada data.</p>}
  </section>
}

export function DashboardComparePanel({
  title,
  data,
  firstField,
  secondField,
  firstLabel,
  secondLabel,
  firstColor,
  secondColor,
  specificBranch,
}: {
  title: string
  data: DashboardRecord | null
  firstField: string
  secondField: string
  firstLabel: string
  secondLabel: string
  firstColor: string
  secondColor: string
  specificBranch: boolean
}) {
  const normalized = unwrap(data, title === "Realisasi & Run-off" ? "runoff_vs_realisasi" : "flow_vs_recovery_npl")
  const detail = rowsOf(normalized?.detail_korwil)
  const grand = normalized?.grand_total && typeof normalized.grand_total === "object" ? normalized.grand_total as DashboardRecord : null
  const allRows = grand && (!specificBranch || detail.length >= 2) ? [{ ...grand, nama_korwil: "TOTAL" }, ...detail] : detail
  const maximum = Math.max(0, ...allRows.flatMap((row) => [dashboardNumber(row[firstField]), dashboardNumber(row[secondField])])) || 1
  return <Card className="min-w-0">
    <CardHeader className="border-b py-3"><CardTitle>{title}</CardTitle><div className="flex flex-wrap gap-x-4 gap-y-1 text-[0.68rem] text-muted-foreground"><span className="inline-flex items-center gap-1.5"><span className={`size-2 rounded-full ${firstColor}`} />{firstLabel}</span><span className="inline-flex items-center gap-1.5"><span className={`size-2 rounded-full ${secondColor}`} />{secondLabel}</span></div></CardHeader>
    <CardContent className="space-y-4 pt-3">
      {allRows.length ? allRows.map((row, index) => {
        const first = dashboardNumber(row[firstField])
        const second = dashboardNumber(row[secondField])
        const label = String(row.nama_korwil || row.nama_area || "Area")
        return <div key={`${label}-${index}`} className="min-w-0">
          <p className={`mb-1 truncate text-xs ${label === "TOTAL" ? "font-bold" : "font-medium"}`} title={label}>{label}</p>
          <div className="space-y-2">
            {[[firstLabel, first, firstColor], [secondLabel, second, secondColor]].map(([name, value, color]) => {
              const amount = Number(value)
              return <div key={String(name)} className="relative min-w-0 pt-3">
                <div className="h-1.5 overflow-hidden rounded-r-full bg-muted"><div className={`h-full rounded-r-full ${String(color)}`} style={{ width: `${Math.max(amount > 0 ? 2 : 0, amount / maximum * 100)}%` }} /></div>
                <span className="absolute right-0 top-0 max-w-full truncate text-[0.62rem] tabular-nums text-muted-foreground" title={`Rp ${dashboardAmount(amount).replace(/^Rp\s*/, "")}`}>{dashboardAmount(amount)}</span>
              </div>
            })}
          </div>
        </div>
      }) : <p className="py-5 text-center text-xs text-muted-foreground">Data tidak tersedia.</p>}
    </CardContent>
  </Card>
}

export function DashboardAttentionPanels({ realData, deltaData, loading }: { realData: DashboardRecord | null; deltaData: DashboardRecord | null; loading: boolean }) {
  const real = unwrap(realData, "top_bottom_realisasi")
  const delta = unwrap(deltaData, "kenaikan_penurunan_npl")
  const npl = (deltaData?.top_bottom_npl && typeof deltaData.top_bottom_npl === "object" ? deltaData.top_bottom_npl : null) as DashboardRecord | null
  const topNpl = rowsOf(npl?.top || deltaData?.top_npl)
  const rising = rowsOf(delta?.top_kenaikan)
  const lowReal = rowsOf(real?.bottom_cabang)
  return <Card className="min-w-0">
    <CardHeader className="border-b py-3"><CardTitle>Perlu ditindaklanjuti</CardTitle><p className="text-xs text-muted-foreground">Cabang dengan NPL tinggi, kenaikan NPL, atau realisasi rendah</p></CardHeader>
    <CardContent className="grid min-w-0 gap-5 pt-4 md:grid-cols-3">
      {loading ? <p className="col-span-full py-8 text-center text-sm text-muted-foreground">Memuat daftar tindak lanjut...</p> : <>
        <RankingList title="NPL tertinggi" rows={topNpl} valueField="npl_persen" subField="npl_amt" subLabel="Rp" unit="percent" color="bg-primary" />
        <RankingList title="Kenaikan NPL terbesar" rows={rising} valueField="delta_npl" subField="npl_persen_curr" subLabel="NPL saat ini" unit="percent" color="bg-primary" signed />
        <RankingList title="Realisasi terendah" rows={lowReal} valueField="total_realisasi" subField="noa_realisasi" subLabel="NOA" color="bg-primary" />
      </>}
    </CardContent>
  </Card>
}

export function DashboardRankingPanels({ realData, deltaData, rrData, loading }: { realData: DashboardRecord | null; deltaData: DashboardRecord | null; rrData: DashboardRecord | null; loading: boolean }) {
  const real = unwrap(realData, "top_bottom_realisasi")
  const delta = unwrap(deltaData, "kenaikan_penurunan_npl")
  const npl = (deltaData?.top_bottom_npl && typeof deltaData.top_bottom_npl === "object" ? deltaData.top_bottom_npl : null) as DashboardRecord | null
  const rr = unwrap(rrData, "repayment_rate")
  const bestOffice = rowsOf(real?.top_cabang)
  const bestAo = rowsOf(real?.top_ao)
  const bestNpl = rowsOf(npl?.bottom || deltaData?.bottom_npl)
  const nplDecrease = rowsOf(delta?.top_penurunan)
  const bestRr = rowsOf(rr?.top_rr)
  const aoName = (row: DashboardRecord) => {
    const name = String(row.nama_ao || "-")
    const office = String(row.nama_cabang || "")
    const officeShort = office.replace(/Kc\.\s*/gi, "").replace(/Cab\.\s*/gi, "")
    return officeShort && officeShort.toLowerCase() !== "unknown" ? `${name} (${officeShort})` : name
  }
  const highlights: Array<[string, string]> = []
  if (bestOffice[0]) highlights.push(["Realisasi tertinggi", `${branchName(bestOffice[0].nama_cabang)} (${dashboardAmount(bestOffice[0].total_realisasi)})`])
  if (bestAo[0]) highlights.push(["AO terbaik", `${aoName(bestAo[0])} (${dashboardAmount(bestAo[0].total_realisasi)})`])
  if (bestRr[0]) highlights.push(["Rasio pembayaran tertinggi", `${branchName(bestRr[0].nama_cabang)} (${metricValue(bestRr[0].rr_persen_curr, "percent")})`])
  if (bestNpl[0]) highlights.push(["NPL terendah", `${branchName(bestNpl[0].nama_cabang)} (${metricValue(bestNpl[0].npl_persen, "percent")})`])
  if (nplDecrease[0]) highlights.push(["Penurunan NPL terbesar", `${branchName(nplDecrease[0].nama_cabang)} (${metricValue(nplDecrease[0].delta_npl, "percent", true)})`])
  return <Card className="min-w-0">
    <CardHeader className="border-b py-3"><CardTitle>Peringkat cabang &amp; AO</CardTitle><p className="text-xs text-muted-foreground">Realisasi, NPL, dan rasio pembayaran</p></CardHeader>
    <CardContent className="grid min-w-0 gap-x-5 gap-y-6 pt-4 md:grid-cols-2 xl:grid-cols-3">
      {loading ? <p className="col-span-full py-8 text-center text-sm text-muted-foreground">Memuat peringkat...</p> : <>
        <RankingList title="Realisasi tertinggi per cabang" rows={bestOffice} valueField="total_realisasi" subField="noa_realisasi" subLabel="NOA" color="bg-primary" />
        <RankingList title="NPL terendah" rows={bestNpl} valueField="npl_persen" subField="npl_amt" subLabel="Rp" unit="percent" color="bg-primary" />
        <RankingList title="Penurunan NPL terbesar" rows={nplDecrease} valueField="delta_npl" subField="npl_persen_curr" subLabel="NPL saat ini" unit="percent" color="bg-primary" signed />
        <RankingList title="Realisasi tertinggi per AO" rows={bestAo} valueField="total_realisasi" subField="noa_realisasi" subLabel="NOA" color="bg-primary" nameField="nama_ao" customName={aoName} />
        <RankingList title="Rasio pembayaran tertinggi" rows={bestRr} valueField="rr_persen_curr" subField="os_total" subLabel="Rp" unit="percent" color="bg-primary" />
        <section className="min-w-0 rounded-lg border bg-muted/20 p-3 sm:p-4">
          <h3 className="mb-3 border-b pb-2 text-xs font-semibold sm:text-sm">Sorotan utama</h3>
          {highlights.length ? <div className="space-y-3">{highlights.map(([label, value]) => <div key={label} className="min-w-0"><p className="text-[0.68rem] text-muted-foreground">{label}</p><p className="break-words text-xs font-semibold sm:text-sm">{value}</p></div>)}</div> : <p className="py-2 text-center text-xs italic text-muted-foreground">Tidak ada sorotan.</p>}
        </section>
      </>}
    </CardContent>
  </Card>
}

function SavingsGroup({ title, rows, valueField, subField, color, subLabel }: { title: string; rows: Rows; valueField: string; subField: string; color: string; subLabel: string }) {
  return <section className="min-w-0">
    <h4 className="mb-2 text-[0.68rem] font-semibold text-muted-foreground sm:text-xs">{title}</h4>
    <div className="space-y-2.5">{rows.length ? rows.map((row, index) => {
      const name = branchName(row.nama_cabang)
      const value = dashboardNumber(row[valueField])
      const key = String(row.kode_cabang || row.kode_kantor || row.nama_cabang || index)
      return <div key={`${key}-${index}`} className="min-w-0">
        <div className="mb-1 flex min-w-0 items-center justify-between gap-2 text-[0.68rem] sm:text-xs"><span className="min-w-0 truncate font-medium" title={name}>{name}</span><span className="shrink-0 font-semibold tabular-nums" title={dashboardAmount(value)}>{dashboardAmount(value)}</span></div>
        <div className="h-1.5 overflow-hidden rounded-full bg-muted"><div className={`h-full rounded-full ${color}`} style={{ width: `${Math.max(value > 0 ? 2 : 0, Math.abs(value) / (Math.max(...rows.map((item) => Math.abs(dashboardNumber(item[valueField])))) || 1) * 100)}%` }} /></div>
        <p className="mt-0.5 text-[0.62rem] text-muted-foreground">{subValue(row, subField, subLabel)}</p>
      </div>
    }) : <p className="py-1 text-[0.68rem] italic text-muted-foreground">Tidak ada data.</p>}</div>
  </section>
}

export function DashboardSavingsPanel({ deposits, savings, depositDate, savingsDate, loading }: { deposits: DashboardRecord | null; savings: DashboardRecord | null; depositDate: string; savingsDate: string; loading: boolean }) {
  const deposit = unwrap(deposits, "perkembangan_deposito")
  const tabungan = unwrap(savings, "perkembangan_tabungan")
  const groups = [
    { name: "Deposito", date: depositDate, rows: deposit, items: [["Saldo tertinggi", "top_saldo", "saldo_curr", "noa_curr", "bg-primary", "Rek"], ["Saldo terendah", "bottom_saldo", "saldo_curr", "noa_curr", "bg-primary", "Rek"], ["Dana masuk", "top_baru", "saldo_baru", "noa_tambah", "bg-primary", "Rek Baru"], ["Dana dicairkan", "top_pencairan", "saldo_cair", "noa_kurang", "bg-primary", "Rek Cair"]] },
    { name: "Tabungan", date: savingsDate, rows: tabungan, items: [["Saldo tertinggi", "top_saldo", "saldo_curr", "noa_curr", "bg-primary", "Rek"], ["Saldo terendah", "bottom_saldo", "saldo_curr", "noa_curr", "bg-primary", "Rek"], ["Dana masuk", "top_baru", "saldo_baru", "noa_tambah", "bg-primary", "Rek Baru"], ["Dana ditarik", "top_pencairan", "saldo_cair", "noa_kurang", "bg-primary", "Rek Cair"]] },
  ] as const
  return <Card className="min-w-0">
    <CardHeader className="border-b py-3"><CardTitle>Simpanan</CardTitle><p className="text-xs text-muted-foreground">Deposito dan tabungan per {depositDate}</p></CardHeader>
    <CardContent className="space-y-5 pt-4">
      {loading ? <p className="py-8 text-center text-sm text-muted-foreground">Memuat data simpanan...</p> : groups.map((group, groupIndex) => <section key={group.name} className={groupIndex ? "border-t pt-5" : ""}>
        <h3 className="mb-3 text-sm font-semibold">{group.name}<span className="ml-1 font-normal text-muted-foreground">· {group.date}</span></h3>
        <div className="grid min-w-0 grid-cols-2 gap-x-4 gap-y-5 xl:grid-cols-4">
          {group.items.map(([title, field, valueField, subField, color, subLabel]) => <SavingsGroup key={title} title={title} rows={rowsOf(group.rows?.[field])} valueField={valueField} subField={subField} color={color} subLabel={subLabel} />)}
        </div>
      </section>)}
    </CardContent>
  </Card>
}
