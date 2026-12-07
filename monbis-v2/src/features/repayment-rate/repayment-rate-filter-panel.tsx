import { CalendarDays, Filter, SlidersHorizontal } from "lucide-react"

import { SearchableSelect, type SearchableOption } from "@/components/searchable-select"
import type { RrFilters } from "./repayment-rate-data"

const field = "h-12 min-w-0 rounded-xl border bg-muted/30 px-3 text-sm font-semibold text-foreground outline-none focus-visible:ring-2 focus-visible:ring-ring/50"

export function RepaymentRateFilterPanel({ filters, areas, disabled, showBreakdown, onChange }: { filters: RrFilters; areas: SearchableOption[]; disabled: boolean; showBreakdown: boolean; onChange: (next: Partial<RrFilters>) => void }) {
  return <div className="grid min-w-0 grid-cols-2 gap-3">
    <label className="grid min-w-0 gap-1.5 text-xs font-semibold text-muted-foreground"><span className="flex items-center gap-1.5"><CalendarDays className="size-3.5" />Closing (M-1)</span><input type="date" value={filters.closingDate} onChange={(event) => onChange({ closingDate: event.target.value })} className={field} /></label>
    <label className="grid min-w-0 gap-1.5 text-xs font-semibold text-muted-foreground"><span className="flex items-center gap-1.5"><CalendarDays className="size-3.5" />Harian / actual</span><input type="date" value={filters.actualDate} onChange={(event) => onChange({ actualDate: event.target.value })} className={field} /></label>
    <label className="order-4 grid min-w-0 gap-1.5 text-xs font-semibold text-muted-foreground"><span className="flex items-center gap-1.5"><Filter className="size-3.5" />Area / cabang</span><SearchableSelect value={filters.area} options={areas} placeholder="Pilih area" disabled={disabled} onChange={(area) => onChange({ area })} className="h-12 rounded-xl px-3 text-sm font-semibold" /></label>
    <label className="order-3 grid min-w-0 gap-1.5 text-xs font-semibold text-muted-foreground"><span className="flex items-center gap-1.5"><SlidersHorizontal className="size-3.5" />Tipe saldo</span><select value={filters.nominalField} onChange={(event) => onChange({ nominalField: event.target.value as RrFilters["nominalField"] })} className={`${field} cursor-pointer`}><option value="saldo_bank">Saldo bank</option><option value="baki_debet">Baki debet</option></select></label>
    {showBreakdown && <label className="order-5 grid min-w-0 gap-1.5 text-xs font-semibold text-muted-foreground"><span>Breakdown</span><select value={filters.breakdown} onChange={(event) => onChange({ breakdown: event.target.value as RrFilters["breakdown"] })} className={`${field} cursor-pointer`}><option value="KANKAS">Per Kankas</option><option value="AO">Per AO Kredit</option></select></label>}
  </div>
}
