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

  const appBasePath = import.meta.env.BASE_URL.replace(/\/+$/, "").replace(/\/[^/]*$/, "")
  return `${appBasePath}/api`
}

export function apiEndpoint(request: string) {
  const base = getApiBaseUrl()
  return `${base}/${request.replace(/^\/+/, "")}/`
}
