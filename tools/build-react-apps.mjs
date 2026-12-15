import { existsSync, readFileSync } from "node:fs"
import path from "node:path"
import { fileURLToPath } from "node:url"
import { spawnSync } from "node:child_process"

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), "..")
const suffix = process.platform === "win32" ? ".cmd" : ""
const apps = [
  { name: "KPI Tukin", directory: "kpi-tukin", scripts: ["build"] },
  { name: "MONBIS V-2", directory: "monbis-v2", scripts: ["build", "build:tv"] },
  { name: "RBB Bisnis", directory: "rbb-bisnis", scripts: ["build"] },
]

function runNpm(args, cwd) {
  const npmCli = process.env.npm_execpath
  const command = npmCli ? process.execPath : `npm${suffix}`
  const commandArgs = npmCli ? [npmCli, ...args] : args
  const result = spawnSync(command, commandArgs, {
    cwd,
    stdio: "inherit",
    ...(process.platform === "win32" && !npmCli ? { shell: true } : {}),
  })

  if (result.error) throw result.error
  if (result.status !== 0) process.exit(result.status ?? 1)
}

for (const app of apps) {
  const directory = path.join(root, app.directory)
  const packageFile = path.join(directory, "package.json")
  const lockFile = path.join(directory, "package-lock.json")
  const packageJson = JSON.parse(readFileSync(packageFile, "utf8"))
  const tsc = path.join(directory, "node_modules", ".bin", `tsc${suffix}`)
  const vite = path.join(directory, "node_modules", ".bin", `vite${suffix}`)

  if (!existsSync(lockFile)) throw new Error(`package-lock.json tidak ditemukan: ${app.directory}`)
  for (const script of app.scripts) {
    if (!packageJson.scripts?.[script]) throw new Error(`Script ${script} tidak ditemukan: ${app.directory}`)
  }

  if (!existsSync(tsc) || !existsSync(vite)) {
    console.log(`\n==> Memasang dependency ${app.name}`)
    runNpm(["ci", "--no-audit", "--no-fund"], directory)
  }

  for (const script of app.scripts) {
    console.log(`\n==> Build ${app.name} (${script})`)
    runNpm(["run", script], directory)
  }
}

console.log("\nSemua frontend React berhasil dibuild.")
