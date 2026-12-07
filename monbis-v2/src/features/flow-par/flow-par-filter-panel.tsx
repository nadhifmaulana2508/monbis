import { CalendarDays, Filter, SlidersHorizontal } from "lucide-react"

import { SearchableSelect, type SearchableOption } from "@/components/searchable-select"
import type { FlowParFilters } from "./flow-par-data"

export function FlowParFilterPanel({ filters, areas, disabled, onChange }: { filters: FlowParFilters; areas: SearchableOption[]; disabled: boolean; onChange: (next: Partial<FlowParFilters>) => void }) {
  const field = "h-12 min-w-0 rounded-xl border bg-muted/30 px-3 text-sm font-semibold text-foreground outline-none focus-visible:ring-2 focus-visible:ring-ring/50"
  return <div className="grid min-w-0 grid-cols-2 gap-3">
    <label className="grid min-w-0 gap-1 text-[0.68rem] font-medium text-muted-foreground"><span className="flex items-center gap-1.5"><CalendarDays className="size-3.5" aria-hidden="true" />Closing (M-1)</span><input type="date" value={filters.closingDate} disabled={disabled} onChange={(event) => onChange({ closingDate: event.target.value })} className={field} /></label>
    <label className="grid min-w-0 gap-1 text-[0.68rem] font-medium text-muted-foreground"><span className="flex items-center gap-1.5"><CalendarDays className="size-3.5" aria-hidden="true" />Actual (Harian)</span><input type="date" value={filters.actualDate} disabled={disabled} onChange={(event) => onChange({ actualDate: event.target.value })} className={field} /></label>
    <label className="grid min-w-0 gap-1 text-[0.68rem] font-medium text-muted-foreground"><span className="flex items-center gap-1.5"><SlidersHorizontal className="size-3.5" aria-hidden="true" />Basis Nominal</span><select value={filters.nominalField} disabled={disabled} onChange={(event) => onChange({ nominalField: event.target.value as FlowParFilters["nominalField"] })} className={`${field} cursor-pointer`}><option value="saldo_bank">Saldo Bank</option><option value="baki_debet">Baki Debet</option></select></label>
    <label className="grid min-w-0 gap-1.5 text-xs font-semibold text-muted-foreground"><span className="flex items-center gap-1.5"><Filter className="size-3.5" aria-hidden="true" />Area / Cabang</span><SearchableSelect value={filters.area} options={areas} placeholder="Pilih area" disabled={disabled} onChange={(area) => onChange({ area })} className="h-12 rounded-xl px-3 text-sm font-semibold" /></label>
  </div>
}
