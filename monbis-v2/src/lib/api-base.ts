function trimTrailingSlash(value: string) {
  return value.replace(/\/+$/, "")
}

export function getApiBaseUrl() {
  const configured = import.meta.env.VITE_API_BASE_URL?.trim()
  if (configured) return trimTrailingSlash(configured)

  const hostname = typeof window === "undefined"
    ? "localhost"
    : window.location.hostname.toLowerCase()

  const isLocalHost = hostname === "localhost" || hostname === "127.0.0.1" || hostname === "::1"
  if (import.meta.env.DEV || (isLocalHost && window.location.port === "4173")) return "/api"

  const mountedAppPath = window.location.pathname.match(/^(.*)\/(?:v2-react|v-2|tv-react|tv(?:[-_]cabang)?(?:-2)?)(?:\/|$)/i)?.[1]
  if (mountedAppPath !== undefined) return `${mountedAppPath}/api`

  const appBasePath = import.meta.env.BASE_URL.replace(/\/+$/, "").replace(/\/[^/]*$/, "")
  return `${appBasePath}/api`
}

export function apiEndpoint(request: string) {
  const base = getApiBaseUrl()
  return `${base}/${request.replace(/^\/+/, "")}/`
}
