function posterUrl() {
  const appPath = window.location.pathname.match(/^(.*)\/tv(?:[-_]cabang)?\/?$/i)?.[1] || ""
  return `${appPath}/img/tv-media/poster/award-poster-a3.webp`
}

export function TvPosterOverlay() {
  return <div className="fixed inset-0 z-10 overflow-hidden bg-black" role="img" aria-label="Poster pencapaian terbaik AO dan cabang">
    <div className="absolute inset-0 grid place-items-center">
      <img
        src={posterUrl()}
        alt="Pencapaian terbaik AO dan cabang"
        className="block h-full w-full object-contain"
      />
    </div>
  </div>
}
