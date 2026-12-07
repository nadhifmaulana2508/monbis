import { createContext, useContext, type ReactNode } from "react"
import { SlidersHorizontal } from "lucide-react"

import { Popover } from "@/components/ui/popover"
import { Button } from "@/components/ui/button"

const ReportFilterContext = createContext<ReactNode>(null)

export const ReportFilterProvider = ReportFilterContext.Provider

export function ReportFilterButton() {
  const filterContent = useContext(ReportFilterContext)
  if (!filterContent) return null

  return (
    <Popover.Root>
      <Popover.Trigger
        render={<Button type="button" variant="outline" size="sm" className="min-h-9" />}
        aria-label="Buka filter laporan"
      >
        <SlidersHorizontal data-icon="inline-start" aria-hidden="true" />
        Filter
      </Popover.Trigger>
      <Popover.Portal>
        <Popover.Positioner side="bottom" align="end" sideOffset={8} className="z-[70]">
          <Popover.Popup className="report-filter-popup max-h-[min(82dvh,46rem)] w-[min(94vw,50rem)] overflow-y-auto rounded-xl border bg-popover p-4 text-popover-foreground shadow-lg outline-none">
            {filterContent}
          </Popover.Popup>
        </Popover.Positioner>
      </Popover.Portal>
    </Popover.Root>
  )
}
