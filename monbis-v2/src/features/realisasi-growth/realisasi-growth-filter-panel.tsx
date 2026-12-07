import { CalendarDays, Filter } from "lucide-react"

import { cn } from "@/lib/utils"
import { SearchableSelect } from "@/components/searchable-select"

import { previousMonthEnd } from "./realisasi-growth-data"
import type { AreaOption, Filters, NominalField } from "./realisasi-growth-types"

type RealisasiGrowthFilterPanelProps = {
  filters: Filters
  areas: AreaOption[]
  onChange: (next: Partial<Filters>) => void
}

const fieldClassName = "h-12 min-w-0 rounded-xl border bg-muted/30 px-3 text-sm font-semibold text-foreground outline-none focus-visible:ring-2 focus-visible:ring-ring/50"

export function RealisasiGrowthFilterPanel({
  filters,
  areas,
  onChange,
}: RealisasiGrowthFilterPanelProps) {
  return (
    <div className="grid min-w-0 grid-cols-2 gap-3">
      <label className="grid min-w-0 gap-1.5 text-xs font-semibold text-muted-foreground">
        <span className="flex items-center gap-1.5"><CalendarDays className="size-3.5" aria-hidden="true" />Closing (M-1)</span>
        <input
          type="date"
          value={filters.closingDate}
          onChange={(event) => onChange({ closingDate: event.target.value })}
          className={fieldClassName}
        />
      </label>
      <label className="grid min-w-0 gap-1.5 text-xs font-semibold text-muted-foreground">
        <span className="flex items-center gap-1.5"><CalendarDays className="size-3.5" aria-hidden="true" />Harian / actual</span>
        <input
          type="date"
          value={filters.actualDate}
          onChange={(event) => onChange({
            actualDate: event.target.value,
            closingDate: previousMonthEnd(event.target.value),
          })}
          className={fieldClassName}
        />
      </label>
      <label className="order-4 grid min-w-0 gap-1.5 text-xs font-semibold text-muted-foreground">
        <span className="flex items-center gap-1.5"><Filter className="size-3.5" aria-hidden="true" />Area / cabang</span>
        <SearchableSelect value={filters.area} onChange={(value) => onChange({ area: value })} placeholder="Pilih area" options={areas} className="h-12 rounded-xl px-3 text-sm font-semibold" />
      </label>
      <label className="order-3 grid min-w-0 gap-1.5 text-xs font-semibold text-muted-foreground">
        <span>Hitung berdasarkan</span>
        <select
          value={filters.nominalField}
          onChange={(event) => onChange({ nominalField: event.target.value as NominalField })}
          className={cn(fieldClassName, "cursor-pointer")}
        >
          <option value="saldo_bank">Saldo bank</option>
          <option value="baki_debet">Baki debet</option>
        </select>
      </label>
    </div>
  )
}
