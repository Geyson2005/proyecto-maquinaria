// Revisa que el paquete de producción (carpeta dist) y los archivos de ejemplo no contengan secretos.
// Uso: npm run build && npm run check:bundle
import { existsSync, readdirSync, readFileSync, statSync } from 'node:fs'
import { extname, join, relative } from 'node:path'
import { fileURLToPath } from 'node:url'

const root = fileURLToPath(new URL('..', import.meta.url))
const dist = join(root, 'dist')

const PATTERNS = [
  { name: 'token de Sanctum (id|texto de 40 caracteres)', regex: /\b\d{1,6}\|[A-Za-z0-9]{40}\b/ },
  { name: 'token personal de Botpress', regex: /bp_(pat|bak|sak)_[A-Za-z0-9]+/ },
  { name: 'variable privada del asistente', regex: /ASSISTANT_(TOKEN|USER_EMAIL|RATE_LIMIT)/ },
  { name: 'clave privada', regex: /-----BEGIN [A-Z ]*PRIVATE KEY-----/ },
  { name: 'credenciales del servidor', regex: /(SEED_ADMIN_PASSWORD|DB_PASSWORD)\s*=/ },
]

const TEXT_EXTENSIONS = new Set(['.js', '.mjs', '.css', '.html', '.json', '.txt', '.map', '.example'])

function walk(directory) {
  return readdirSync(directory).flatMap((name) => {
    const path = join(directory, name)

    return statSync(path).isDirectory() ? walk(path) : [path]
  })
}

const findings = []
const warnings = []

if (!existsSync(dist)) {
  console.error('No existe la carpeta dist. Ejecute primero: npm run build')
  process.exit(1)
}

const files = walk(dist)

for (const file of files) {
  const name = relative(root, file)

  if (/(^|[\\/])\.env/.test(name)) {
    findings.push(`${name}: un archivo .env no debe publicarse`)
  }

  if (extname(file) === '.map') {
    warnings.push(`${name}: los mapas de código fuente exponen el código; no los publique en producción`)
  }

  if (!TEXT_EXTENSIONS.has(extname(file))) {
    continue
  }

  const content = readFileSync(file, 'utf8')

  for (const { name: label, regex } of PATTERNS) {
    if (regex.test(content)) {
      findings.push(`${name}: contiene ${label}`)
    }
  }
}

const example = join(root, '.env.example')

if (existsSync(example)) {
  const content = readFileSync(example, 'utf8')

  for (const { name: label, regex } of PATTERNS) {
    if (regex.test(content)) {
      findings.push(`.env.example: contiene ${label}`)
    }
  }
}

const ignores = [join(root, '.gitignore'), join(root, '..', '.gitignore')]
  .filter((path) => existsSync(path))
  .map((path) => readFileSync(path, 'utf8'))
  .join('\n')

if (!/^\s*\.env(\.\*|\.local)?\s*$/m.test(ignores) && !/^\s*\*\.local\s*$/m.test(ignores)) {
  warnings.push('.gitignore no parece excluir los archivos .env; confírmelo antes de subir el repositorio')
}

console.log(`Archivos revisados en dist: ${files.length}`)

for (const warning of warnings) {
  console.warn(`AVISO: ${warning}`)
}

if (findings.length > 0) {
  for (const finding of findings) {
    console.error(`ERROR: ${finding}`)
  }

  process.exit(1)
}

console.log('OK: el paquete de producción no contiene secretos.')