// Huella de los fuentes de los assets de Vite (UI-MODERNA.md §8): md5 de package-lock.json, vite.config.js,
// resources/css y resources/js, en orden de ruta. «npm run build» la guarda en public/build/.fuente (postbuild);
// scripts/en-docker.sh calcula la misma con md5sum y no reutiliza un public/build cuya huella no coincide.
// Uso: node vite-huella.mjs           → escribe public/build/.fuente
//      node vite-huella.mjs --print   → solo la muestra
import { createHash } from 'node:crypto';
import { existsSync, readdirSync, readFileSync, statSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

const FUENTES = ['package-lock.json', 'vite.config.js', 'resources/css', 'resources/js'];

function archivos(ruta) {
    if (!existsSync(ruta)) return [];
    if (statSync(ruta).isFile()) return [ruta];
    return readdirSync(ruta).flatMap((nombre) => archivos(`${ruta}/${nombre}`));
}

// Mismo orden que «LC_ALL=C sort» (rutas ASCII)
const lista = FUENTES.flatMap(archivos).sort((a, b) => (a < b ? -1 : a > b ? 1 : 0));
const md5 = createHash('md5');
for (const archivo of lista) md5.update(readFileSync(archivo));
const huella = md5.digest('hex');

if (process.argv.includes('--print')) {
    console.log(huella);
} else {
    writeFileSync(join('public', 'build', '.fuente'), huella + '\n');
    console.log(`public/build/.fuente: ${huella}`);
}
