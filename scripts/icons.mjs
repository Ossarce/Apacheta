// Descarga Material Symbols Rounded solo con los íconos de resources/fonts/material-symbols.json y los ejes que usa
// el CSS. Correr tras agregar o quitar un ícono: npm run icons
import { readFile, writeFile } from 'node:fs/promises';

const LIST = new URL('../resources/fonts/material-symbols.json', import.meta.url);
const OUT = new URL('../resources/fonts/material-symbols-rounded.woff2', import.meta.url);
// Otro valor en font-variation-settings no se verá si no está aquí
const AXES = 'opsz,wght,FILL,GRAD@20..24,400,0..1,0';

const names = [...new Set(JSON.parse(await readFile(LIST, 'utf8')))].sort(); // Google exige orden alfabético
const css = await fetch(
    `https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:${AXES}&icon_names=${names.join(',')}&display=block`,
    // Sin un User-Agent de navegador moderno, Google responde con TTF en vez de woff2
    { headers: { 'User-Agent': 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130 Safari/537.36' } },
).then((response) => response.text());

const url = css.match(/url\((https:[^)]+)\) format\('woff2'\)/)?.[1];
if (!url) throw new Error(`Google no devolvió una fuente woff2:\n${css}`);

const font = Buffer.from(await (await fetch(url)).arrayBuffer());
await writeFile(OUT, font);
console.log(`${names.length} íconos · ${(font.length / 1024).toFixed(0)} KB → resources/fonts/material-symbols-rounded.woff2`);
