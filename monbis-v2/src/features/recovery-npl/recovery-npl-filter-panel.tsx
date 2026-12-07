import { CalendarDays, Filter, SlidersHorizontal } from "lucide-react"

import { SearchableSelect, type SearchableOption } from "@/components/searchable-select"
import type { RecoveryFilters } from "./recovery-npl-data"

export function RecoveryNplFilterPanel({ filters, areas, disabled, onChange }: { filters: RecoveryFilters; areas: SearchableOption[]; disabled: boolean; onChange: (next: Partial<RecoveryFilters>) => void }) {
  const fieldClass = "h-12 min-w-0 rounded-xl border bg-muted/30 px-3 text-sm font-semibold text-foreground outline-none focus-visible:ring-2 focus-visible:ring-ring/50"
  return <div className="grid min-w-0 grid-cols-2 gap-3">
    <label className="grid min-w-0 gap-1.5 text-xs font-semibold text-muted-foreground">
      <span className="flex items-center gap-1.5"><CalendarDays className="size-3.5" aria-hidden="true" />Closing (M-1)</span>
      <input type="date" value={filters.closingDate} onChange={(event) => onChange({ closingDate: event.target.value })} className={fieldClass} />
    </label>
    <label className="grid min-w-0 gap-1.5 text-xs font-semibold text-muted-foreground">
      <span className="flex items-center gap-1.5"><CalendarDays className="size-3.5" aria-hidden="true" />Harian / actual</span>
      <input type="date" value={filters.actualDate} onChange={(event) => onChange({ actualDate: event.target.value })} className={fieldClass} />
    </label>
    <label className="order-4 grid min-w-0 gap-1.5 text-xs font-semibold text-muted-foreground">
      <span className="flex items-center gap-1.5"><Filter className="size-3.5" aria-hidden="true" />Area / cabang</span>
      <SearchableSelect value={filters.area} options={areas} placeholder="Pilih area" disabled={disabled} onChange={(area) => onChange({ area })} className="h-12 rounded-xl px-3 text-sm font-semibold" />
    </label>
    <label className="order-3 grid min-w-0 gap-1.5 text-xs font-semibold text-muted-foreground">
      <span className="flex items-center gap-1.5"><SlidersHorizontal className="size-3.5" aria-hidden="true" />Hitung berdasarkan</span>
      <select value={filters.nominalField} onChange={(event) => onChange({ nominalField: event.target.value as RecoveryFilters["nominalField"] })} className={`${fieldClass} cursor-pointer`}>
        <option value="saldo_bank">Saldo Bank</option><option value="baki_debet">Baki Debet</option>
      </select>
    </label>
  </div>
}
