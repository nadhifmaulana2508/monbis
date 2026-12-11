import { StrictMode } from "react"
import { createRoot } from "react-dom/client"
import "./index.css"
import { TvDisplayPage } from "@/features/tv-display/tv-display-page"
import { installMonbisApiFetch } from "@/lib/monbis-auth"

installMonbisApiFetch()

const isCabang = new URLSearchParams(window.location.search).get("mode") === "cabang"
  || /(?:^|\/)tv[-_]cabang(?:-2)?\/?$/i.test(window.location.pathname)

createRoot(document.getElementById("root")!).render(
  <StrictMode>
    <TvDisplayPage mode={isCabang ? "cabang" : "direksi"} />
  </StrictMode>,
)
