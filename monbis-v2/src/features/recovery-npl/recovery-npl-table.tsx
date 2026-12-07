import type { RefObject } from "react"
import { ReportSortHeader } from "@/components/report-sort-header"
import { Card, CardContent } from "@/components/ui/card"
import type { RecoveryDetailType, RecoveryFilters, RecoveryRow, RecoverySort } from "./recovery-npl-data"
import { recoveryCode, recoveryDetailHasAccess, recoveryMoney, recoveryName, recoveryNumber, recoveryPercent, recoveryRatio, recoveryMetric } from "./recovery-npl-data"

type Props = {
  rows: RecoveryRow[]
  total: RecoveryRow | null
  sort: RecoverySort
  filters: RecoveryFilters
  userCode: string
  onSort: (column: string) => void
  onDetail: (row: RecoveryRow, type: RecoveryDetailType) => void
  tableRef: RefObject<HTMLTableElement | null>
}

const codeWidth = "w-[6%] min-w-0"
const nameWidth = "w-[15%] min-w-0"
const metricGroups: Array<{ label: string; noa: string; nominal: string; detailType: RecoveryDetailType | null }> = [
  { label: "Lunas NPL", noa: "noa_lunas", nominal: "baki_debet_lunas", detailType: "lunas" },
  { label: "Backflow", noa: "noa_backflow", nominal: "baki_debet_backflow", detailType: "backflow" },
  { label: "Angsuran NPL", noa: "noa_angsuran_npl", nominal: "baki_debet_angsuran_npl", detailType: "angsuran" },
  { label: "Total Recovery", noa: "total_noa_recovery", nominal: "total_recovery", detailType: "total_recovery" },
  { label: "Flow NPL", noa: "noa_flow_npl", nominal: "baki_debet_flow_npl", detailType: null },
]

function nominalValue(row: RecoveryRow, key: string) {
  if (key === "total_recovery") return Number(row.total_recovery ?? (recoveryMetric(row, "baki_debet_lunas") + recoveryMetric(row, "baki_debet_backflow") + recoveryMetric(row, "baki_debet_angsuran_npl")))
  return recoveryMetric(row, key)
}

function noaValue(row: RecoveryRow, group: typeof metricGroups[number]) {
  if (group.noa === "total_noa_recovery") return Number(row.total_noa_recovery ?? (recoveryMetric(row, "noa_lunas") + recoveryMetric(row, "noa_backflow") + recoveryMetric(row, "noa_angsuran_npl")))
  return recoveryMetric(row, group.noa)
}

function compactMoney(value: number) {
  if (value === 0) return "-"
  const abs = Math.abs(value)
  if (abs >= 1e12) return `${(value / 1e12).toLocaleString("id-ID", { maximumFractionDigits: 1 })} T`
  if (abs >= 1e9) return `${(value / 1e9).toLocaleString("id-ID", { maximumFractionDigits: 1 })} M`
  if (abs >= 1e6) return `${(value / 1e6).toLocaleString("id-ID", { maximumFractionDigits: 1 })} Jt`
  return recoveryMoney(value)
}

export function RecoveryNplTable({ rows, total, sort, filters, userCode, onSort, onDetail, tableRef }: Props) {
  const stickyTotal = "sticky top-12 z-30 border-b border-r border-border bg-muted px-2 py-1 font-semibold tabular-nums"
  const headerCell = "sticky top-0 z-40 h-12 min-w-0 border-b border-r border-border bg-muted px-1 text-center text-[0.65rem] font-semibold leading-tight text-muted-foreground sm:px-2 sm:text-xs"

  const metricCell = (row: RecoveryRow, group: typeof metricGroups[number], isTotal: boolean) => {
    const nominal = nominalValue(row, group.nominal)
    const noa = noaValue(row, group)
    const allowed = group.detailType && nominal > 0 && recoveryDetailHasAccess(row, filters, userCode)
    const exactValue = `Rp ${recoveryMoney(nominal)}${noa > 0 ? ` · NOA ${recoveryNumber.format(noa)}` : ""}`
    const inner = <>
      <span className="w-full truncate text-right font-medium tabular-nums" title={exactValue}>{compactMoney(nominal)}</span>
      {noa > 0 && <span className="hidden w-full truncate text-right text-[0.65rem] font-normal text-muted-foreground xl:block">NOA: {recoveryNumber.format(noa)}</span>}
    </>
    const className = "flex min-h-11 w-full min-w-0 flex-col justify-center gap-0.5 overflow-hidden px-1 py-1 text-right text-[0.68rem] text-foreground sm:px-2 sm:text-xs"
    return <td key={group.label} className={`${isTotal ? `${stickyTotal} p-0` : "border-b border-r border-border/70 p-0"} ${!isTotal && group.label === "Total Recovery" ? "bg-primary/[0.03]" : ""}`}>
      {allowed
        ? <button type="button" title={exactValue} className={`${className} cursor-pointer rounded-sm outline-none hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring`} onClick={() => onDetail(row, group.detailType!)} aria-label={`Buka detail ${group.label} ${recoveryName(row)}`}>{inner}</button>
        : <div className={className}>{inner}</div>}
    </td>
  }

  const renderRow = (row: RecoveryRow, isTotal: boolean, index: number) => <tr key={isTotal ? "recovery-total" : `${recoveryCode(row)}-${index}`} className={isTotal ? "report-total-row bg-muted" : "report-data-row group hover:bg-muted/25"}>
    <td className={`${isTotal ? `${stickyTotal} left-0 z-50` : "sticky left-0 z-20 border-b border-r border-border/70 bg-background px-2 py-2.5 font-mono text-[0.68rem] text-muted-foreground group-hover:bg-muted"} ${codeWidth} hidden text-left xl:table-cell`}>{isTotal ? "" : recoveryCode(row).padStart(filters.area.startsWith("CAB-") ? 6 : 3, "0")}</td>
    <td title={isTotal ? "TOTAL" : recoveryName(row)} className={`${isTotal ? `${stickyTotal} left-0 xl:left-[6%] z-50 text-left` : "sticky left-0 xl:left-[6%] z-20 border-b border-r border-border/70 bg-background px-1 py-2.5 text-left font-medium group-hover:bg-muted sm:px-2"} ${nameWidth} truncate`}>{isTotal ? "TOTAL" : recoveryName(row)}</td>
    {metricGroups.map((group) => metricCell(row, group, isTotal))}
    <td className={`${isTotal ? stickyTotal : "border-b border-r border-border/70 px-2 py-2.5"} text-right`}>
      <span className={`inline-flex min-w-0 max-w-full justify-end truncate font-medium tabular-nums ${recoveryRatio(row) <= 0 ? "text-signal-green-foreground" : recoveryRatio(row) > 3 ? "text-destructive" : "text-amber-600 dark:text-amber-400"}`}>{recoveryPercent.format(recoveryRatio(row))}%</span>
    </td>
    {(() => {
      const value = recoveryMetric(row, "net_flow_recovery")
      return <td title={`Rp ${recoveryMoney(value)}`} className={`${isTotal ? stickyTotal : "border-b border-r border-border/70 px-1 py-2.5 sm:px-2"} min-w-0 overflow-hidden text-right tabular-nums ${value > 0 ? "text-destructive" : value < 0 ? "text-signal-green-foreground" : "text-muted-foreground"}`}><span className="block truncate">{value > 0 ? "+" : ""}{compactMoney(value)}</span></td>
    })()}
  </tr>

  const mobileRow = (row: RecoveryRow, isTotal: boolean, index: number) => {
    const netFlow = recoveryMetric(row, "net_flow_recovery")
    return <Card key={isTotal ? "recovery-total-mobile" : `recovery-mobile-${recoveryCode(row)}-${index}`} size="sm" className={isTotal ? "bg-muted/60" : "bg-background"}>
      <CardContent className="min-w-0">
        <div className="flex min-w-0 items-start justify-between gap-3 border-b pb-2">
          <div className="min-w-0"><p className="truncate font-semibold" title={isTotal ? "TOTAL" : recoveryName(row)}>{isTotal ? "TOTAL" : recoveryName(row)}</p><p className="truncate font-mono text-[0.65rem] text-muted-foreground">{isTotal ? "Konsolidasi" : recoveryCode(row).padStart(filters.area.startsWith("CAB-") ? 6 : 3, "0")}</p></div>
          <p className={`shrink-0 text-right text-xs font-semibold tabular-nums ${netFlow > 0 ? "text-destructive" : netFlow < 0 ? "text-signal-green-foreground" : "text-muted-foreground"}`} title={`Rp ${recoveryMoney(netFlow)}`}>{netFlow > 0 ? "+" : ""}{compactMoney(netFlow)}<span className="block text-[0.62rem] font-normal text-muted-foreground">Nominal NPL</span></p>
        </div>
        <div className="mt-2 grid grid-cols-2 gap-2">
          {metricGroups.map((group) => {
            const nominal = nominalValue(row, group.nominal)
            const noa = noaValue(row, group)
            const canOpen = !isTotal && group.detailType && nominal > 0 && recoveryDetailHasAccess(row, filters, userCode)
            const content = <><span className="block truncate text-[0.65rem] text-muted-foreground">{group.label}</span><span className="block truncate text-xs font-medium tabular-nums" title={`Rp ${recoveryMoney(nominal)}`}>{compactMoney(nominal)}</span>{noa > 0 && <span className="block truncate text-[0.62rem] text-muted-foreground">NOA: {recoveryNumber.format(noa)}</span>}</>
            return canOpen
              ? <button key={group.label} type="button" className="min-w-0 rounded-md px-1.5 py-1 text-left outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring" aria-label={`Buka detail ${group.label} ${recoveryName(row)}`} onClick={() => onDetail(row, group.detailType!)}>{content}</button>
              : <div key={group.label} className="min-w-0 px-1.5 py-1">{content}</div>
          })}
          <div className="min-w-0 px-1.5 py-1"><span className="block truncate text-[0.65rem] text-muted-foreground">% Flow PAR</span><span className="block truncate text-xs font-medium tabular-nums">{recoveryPercent.format(recoveryRatio(row))}%</span></div>
        </div>
      </CardContent>
    </Card>
  }

  return <div className="h-full min-w-0 overflow-y-auto">
    <div className="hidden h-full min-w-0 overflow-auto sm:block">
    <div className="report-table-surface min-w-0 w-full text-xs">
    <table ref={tableRef} className="w-full table-fixed border-separate border-spacing-0 tabular-nums">
      <colgroup>
        <col className={`${codeWidth} hidden xl:table-column`} />
        <col className={nameWidth} />
        {metricGroups.map((group) => <col key={group.label} style={{ width: "10%" }} />)}
        <col style={{ width: "10%" }} /><col style={{ width: "19%" }} />
      </colgroup>
      <thead><tr className="h-12">
        <th scope="col" className={`${headerCell} left-0 z-50 ${codeWidth} hidden xl:table-cell`}>Kode</th>
        <th scope="col" className={`${headerCell} left-0 xl:left-[6%] z-50 ${nameWidth} text-left`}>Nama Kantor</th>
        {metricGroups.map((group) => group.label === "Total Recovery"
          ? <ReportSortHeader key={group.label} label={group.label} labelText={`${group.label} nominal`} column="total_recovery" sort={{ column: sort.column === "total_baki" ? "total_recovery" : sort.column === "total_noa" ? "total_recovery_noa" : sort.column, direction: sort.direction }} onSort={() => onSort("total_baki")} alternateSort={{ column: "total_recovery_noa", label: "Urutkan Total Recovery berdasarkan NOA", onSort: () => onSort("total_noa") }} className={`${headerCell} bg-primary/5`} buttonClassName="justify-center text-center" />
          : <th key={group.label} scope="col" className={`${headerCell} ${group.label === "Total Recovery" ? "bg-primary/5" : ""}`}>{group.label}</th>)}
        <th scope="col" className={`${headerCell} w-[10%]`}>% Flow PAR</th>
        <th scope="col" className={`${headerCell} w-[19%]`}>Nominal NPL (- / +)</th>
      </tr></thead>
      <tbody>{total && renderRow(total, true, -1)}{rows.map((row, index) => renderRow(row, false, index))}{!rows.length && <tr><td colSpan={9} className="px-4 py-12 text-center text-sm text-muted-foreground">Tidak ada data recovery untuk filter ini.</td></tr>}</tbody>
    </table>
    </div>
    </div>
    <div className="grid min-w-0 gap-2 p-2 sm:hidden">{total && mobileRow(total, true, -1)}{rows.map((row, index) => mobileRow(row, false, index))}{!rows.length && !total && <p className="px-4 py-12 text-center text-sm text-muted-foreground">Tidak ada data recovery untuk filter ini.</p>}</div>
  </div>
}
