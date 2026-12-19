import { readdir, readFile } from 'node:fs/promises';
import { join, relative, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const backendRoot = resolve(fileURLToPath(new URL('..', import.meta.url)));
const jsRoot = join(backendRoot, 'resources', 'js');

const allowedStorageKeys = new Set(['afms-theme']);
const errors = [];
let scanned = 0;

async function walk(dir) {
    const entries = await readdir(dir, { withFileTypes: true });
    const files = [];

    for (const entry of entries) {
        const fullPath = join(dir, entry.name);

        if (entry.isDirectory()) {
            files.push(...(await walk(fullPath)));
        } else if (/\.(vue|ts)$/.test(entry.name)) {
            files.push(fullPath);
        }
    }

    return files;
}

function checkLine(line, location) {
    if (/\bv-html\b/.test(line)) {
        errors.push(`${location}: v-html is forbidden`);
    }

    if (/\binnerHTML\b/.test(line)) {
        errors.push(`${location}: innerHTML is forbidden`);
    }

    if (/\beval\s*\(/.test(line)) {
        errors.push(`${location}: eval() is forbidden`);
    }

    if (/\bnew\s+Function\b/.test(line)) {
        errors.push(`${location}: new Function() is forbidden`);
    }

    if (/\bdocument\.write\s*\(/.test(line)) {
        errors.push(`${location}: document.write() is forbidden`);
    }

    if (/\bwindow\.location\s*=/.test(line)) {
        errors.push(`${location}: direct window.location assignment is forbidden`);
    }

    if (/\bfetch\s*\(/.test(line)) {
        errors.push(`${location}: raw fetch() is forbidden; use Inertia router/useForm`);
    }

    const storageMatch = line.match(/(?:localStorage|sessionStorage)\.setItem\(\s*['"`]([^'"`]+)['"`]/);

    if (storageMatch && !allowedStorageKeys.has(storageMatch[1])) {
        errors.push(`${location}: storage key "${storageMatch[1]}" is not allowlisted`);
    }

    if (/target=["']_blank["']/.test(line) && !/rel=["'][^"']*noopener[^"']*noreferrer/.test(line)) {
        errors.push(`${location}: target="_blank" requires rel="noopener noreferrer"`);
    }
}

const files = await walk(jsRoot);

for (const file of files) {
    const content = await readFile(file, 'utf8');
    const locationBase = relative(backendRoot, file);
    const lines = content.split('\n');

    scanned += 1;

    lines.forEach((line, index) => checkLine(line, `${locationBase}:${index + 1}`));

    if (/target=["']_blank["']/.test(content) && !/rel=["'][^"']*noopener[^"']*noreferrer/.test(content)) {
        errors.push(`${locationBase}: target="_blank" requires rel="noopener noreferrer"`);
    }
}

if (errors.length > 0) {
    console.error('Lint guard failed:');
    for (const error of errors) {
        console.error(`  - ${error}`);
    }
    process.exit(1);
}

console.log(`Lint guard passed: ${scanned} files scanned.`);
