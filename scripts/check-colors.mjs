#!/usr/bin/env node
// Enforces the closed AFMS color palette. Zero dependencies.
// Usage: `node scripts/check-colors.mjs` from agro/, or `npm run check:colors` inside backend/ or frontend/
// (package.json: "check:colors": "node ../scripts/check-colors.mjs"). It always scans both apps.
// Escape hatch for a truly unavoidable line (e.g. third-party logo SVG): add the text
// `check-colors:allow` on that line. Every allowed line is listed in the output for review.
import { readFileSync, readdirSync, statSync, existsSync } from 'node:fs';
import { join, resolve, dirname, sep } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const ADMIN_THEME = 'backend/public/css/theme.css';
const ADMIN_THEME_IMPORT = 'backend/resources/css/theme.css';
const PORTAL_THEME = 'frontend/src/styles/theme.css';
const SCAN_DIRS = ['backend/resources/js', 'backend/resources/views', 'backend/resources/css', 'frontend/src', 'frontend/index.html'];
const EXTS = ['.vue', '.ts', '.js', '.css', '.html', '.blade.php'];
const SKIP_DIRS = new Set(['node_modules', 'vendor', 'dist', 'build', '.git']);
const THEME_FILES = new Set([ADMIN_THEME, ADMIN_THEME_IMPORT, PORTAL_THEME]);

const PALETTE_NAMES =
  '(?:slate|gray|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose)';
const UTIL = '(?:bg|text|border|ring|ring-offset|fill|stroke|from|via|to|divide|outline|decoration|shadow|accent|caret|placeholder)';

const RULES = [
  { id: 'hex', re: /#(?:[0-9a-fA-F]{8}|[0-9a-fA-F]{6}|[0-9a-fA-F]{3,4})\b/, msg: 'hex color: use a token class', skipIf: (l) => /&#\d|href=["']#|\burl\(#/.test(l) },
  { id: 'color-fn', re: /\b(?:rgb|rgba|hsl|hsla|oklch|oklab|lch|lab|hwb)\s*\(/, msg: 'color function: use a token class', skipIf: (l) => l.includes('var(--') },
  { id: 'default-palette', re: new RegExp(`\\b${UTIL}-${PALETTE_NAMES}-\\d{2,3}\\b`), msg: 'Tailwind default palette class: use a token class' },
  { id: 'arbitrary-color', re: new RegExp(`\\b${UTIL}-\\[(?:#|rgb|hsl|oklch|color:|var\\(--(?!background|foreground|card|popover|primary|secondary|muted|accent|border|input|ring|destructive|success|warning|info|sector|sidebar|chart))`), msg: 'arbitrary color value: use a token class' },
  { id: 'dark-variant', re: new RegExp(`\\bdark:${UTIL}-`), msg: 'dark: color class: tokens flip automatically, remove it' },
  { id: 'white-black', re: /\b(?:bg|text|border|ring|fill|stroke)-(?:white|black)\b/, msg: 'white/black are reserved for overlays inside components/ui', onlyOutside: 'backend/resources/js/components/ui/' },
];

const INLINE_STYLE_RE = /(?:^|[;"'{\s])(?:color|background(?:-color)?|border(?:-color)?|fill|stroke|outline-color)\s*:\s*(?!var\(|inherit|initial|unset|transparent|currentColor|none\b)[#a-zA-Z(]/;

const problems = [];
const allowed = [];

function walk(p, out) {
  const abs = join(ROOT, p);
  if (!existsSync(abs)) return;
  const st = statSync(abs);
  if (st.isFile()) { if (EXTS.some((e) => p.endsWith(e))) out.push(p); return; }
  for (const name of readdirSync(abs)) {
    if (SKIP_DIRS.has(name)) continue;
    walk(join(p, name), out);
  }
}

const files = [];
SCAN_DIRS.forEach((d) => walk(d, files));

for (const rel of files) {
  const file = rel.split(sep).join('/');
  if (THEME_FILES.has(file)) continue;
  const lines = readFileSync(join(ROOT, file), 'utf8').split('\n');
  lines.forEach((line, i) => {
    const where = `${file}:${i + 1}`;
    if (line.includes('check-colors:allow')) { allowed.push(`${where}  ${line.trim().slice(0, 100)}`); return; }
    for (const rule of RULES) {
      if (rule.onlyOutside && file.startsWith(rule.onlyOutside)) continue;
      if (rule.skipIf && rule.skipIf(line)) continue;
      const m = line.match(rule.re);
      if (m) problems.push(`${where}  [${rule.id}] ${rule.msg}  -> ${m[0]}`);
    }
    const styled = file.endsWith('.css') || /style\s*=|:style/.test(line);
    if (styled && INLINE_STYLE_RE.test(line) && !/var\(--/.test(line)) {
      problems.push(`${where}  [inline-style] literal color in style: use a token class  -> ${line.trim().slice(0, 80)}`);
    }
  });
}

// Theme integrity: both applications and the print stylesheet import one source.
function checkImport(file, expected) {
  const abs = join(ROOT, file);
  if (!existsSync(abs) || readFileSync(abs, 'utf8').trim() !== expected) {
    problems.push(`${file}  [theme] must import ${expected}`);
  }
}

checkImport(ADMIN_THEME_IMPORT, "@import '../../public/css/theme.css';");
checkImport(PORTAL_THEME, "@import '../../../backend/public/css/theme.css';");
if (!readFileSync(join(ROOT, 'backend/public/css/admin.css'), 'utf8').includes("@import url('./theme.css');")) {
  problems.push('backend/public/css/admin.css  [theme] must import ./theme.css');
}

function topLevelBlocks(css) {
  const blocks = [];
  let i = 0;
  while (i < css.length) {
    const open = css.indexOf('{', i);
    if (open === -1) break;
    const selector = css
      .slice(i, open)
      .replace(/\/\*[\s\S]*?\*\//g, '')
      .split(';')
      .pop()
      .trim();
    let depth = 1;
    let j = open + 1;
    while (j < css.length && depth > 0) {
      if (css[j] === '{') depth += 1;
      else if (css[j] === '}') depth -= 1;
      j += 1;
    }
    blocks.push({ selector, body: css.slice(open + 1, j - 1) });
    i = j;
  }
  return blocks;
}

function tokensOf(body) {
  return new Set([...body.matchAll(/--([a-z0-9-]+)\s*:/g)].map((m) => m[1]));
}

if (existsSync(join(ROOT, ADMIN_THEME))) {
  const css = readFileSync(join(ROOT, ADMIN_THEME), 'utf8');
  const blocks = topLevelBlocks(css);
  const lightBlock = blocks.find(
    (b) => /(^|,)\s*:root\s*(,|$)/.test(b.selector) && !/\.dark\b|data-mode/.test(b.selector),
  );
  const darkBlock = blocks.find((b) => /\.dark\b|data-mode\s*=\s*['"]?dark/.test(b.selector));
  const light = lightBlock ? tokensOf(lightBlock.body) : null;
  const dark = darkBlock ? tokensOf(darkBlock.body) : null;
  if (!light || !dark) problems.push(`${ADMIN_THEME}  [theme] missing :root or dark block`);
  else {
    for (const t of dark) if (!light.has(t)) problems.push(`${ADMIN_THEME}  [theme] token --${t} missing in :root`);
    const required = [
      'bg-app', 'bg-canvas', 'bg-panel', 'bg-elevated', 'bg-elevated-2', 'bg-input',
      'border', 'border-strong', 'border-faint',
      'fg-primary', 'fg-secondary', 'fg-tertiary', 'fg-quaternary', 'fg-disabled',
      'accent-fg', 'accent-bg', 'accent-border', 'accent-solid', 'accent-on',
    ];
    for (const t of required) {
      if (!light.has(t)) problems.push(`${ADMIN_THEME}  [theme] token --${t} missing in :root`);
      if (!dark.has(t)) problems.push(`${ADMIN_THEME}  [theme] token --${t} missing in dark block`);
    }
  }
} else {
  problems.push(`${ADMIN_THEME}  [theme] file not found`);
}

if (allowed.length) { console.log(`Allowed exceptions (review):\n  ${allowed.join('\n  ')}\n`); }
if (problems.length) {
  console.error(`Color check FAILED (${problems.length}):\n  ${problems.join('\n  ')}`);
  process.exit(1);
}
console.log(`Color check passed (${files.length} files scanned).`);
