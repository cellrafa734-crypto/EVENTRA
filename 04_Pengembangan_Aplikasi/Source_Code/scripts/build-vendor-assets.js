import { copyFileSync, mkdirSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { build } from 'esbuild';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');

function copy(source, destination) {
    const target = resolve(root, destination);
    mkdirSync(dirname(target), { recursive: true });
    copyFileSync(resolve(root, source), target);
}

const vendorFiles = [
    ['node_modules/bootstrap-icons/font/bootstrap-icons.min.css', 'public/assets/vendor/bootstrap-icons/bootstrap-icons.min.css'],
    ['node_modules/bootstrap-icons/font/fonts/bootstrap-icons.woff2', 'public/assets/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2'],
    ['node_modules/bootstrap-icons/font/fonts/bootstrap-icons.woff', 'public/assets/vendor/bootstrap-icons/fonts/bootstrap-icons.woff'],
    ['node_modules/bootstrap-icons/LICENSE', 'public/assets/vendor/bootstrap-icons/LICENSE'],
    ['node_modules/chart.js/dist/chart.umd.js', 'public/assets/vendor/chart.umd.js'],
    ['node_modules/chart.js/LICENSE.md', 'public/assets/vendor/chart.js.LICENSE.md'],
    ['node_modules/@fontsource/inter/files/inter-latin-400-normal.woff2', 'public/assets/vendor/fonts/inter-latin-400-normal.woff2'],
    ['node_modules/@fontsource/inter/files/inter-latin-500-normal.woff2', 'public/assets/vendor/fonts/inter-latin-500-normal.woff2'],
    ['node_modules/@fontsource/inter/files/inter-latin-600-normal.woff2', 'public/assets/vendor/fonts/inter-latin-600-normal.woff2'],
    ['node_modules/@fontsource/inter/LICENSE', 'public/assets/vendor/fonts/Inter-OFL.txt'],
    ['node_modules/@fontsource/plus-jakarta-sans/files/plus-jakarta-sans-latin-600-normal.woff2', 'public/assets/vendor/fonts/plus-jakarta-sans-latin-600-normal.woff2'],
    ['node_modules/@fontsource/plus-jakarta-sans/files/plus-jakarta-sans-latin-700-normal.woff2', 'public/assets/vendor/fonts/plus-jakarta-sans-latin-700-normal.woff2'],
    ['node_modules/@fontsource/plus-jakarta-sans/files/plus-jakarta-sans-latin-800-normal.woff2', 'public/assets/vendor/fonts/plus-jakarta-sans-latin-800-normal.woff2'],
    ['node_modules/@fontsource/plus-jakarta-sans/LICENSE', 'public/assets/vendor/fonts/Plus-Jakarta-Sans-OFL.txt'],
    ['node_modules/three/LICENSE', 'public/assets/js/vendor/THREE-LICENSE.txt'],
];

for (const [source, destination] of vendorFiles) {
    copy(source, destination);
}

await build({
    entryPoints: [resolve(root, 'node_modules/three/build/three.module.js')],
    bundle: true,
    minify: true,
    format: 'esm',
    target: ['es2020'],
    legalComments: 'none',
    outfile: resolve(root, 'public/assets/js/vendor/three.module.min.js'),
});
