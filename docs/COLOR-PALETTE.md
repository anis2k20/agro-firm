# AFMS Color Palettes (9bx design tokens, closed set)

Single source of truth: `backend/public/css/theme.css`. Both the admin panel
(`backend/resources/css/theme.css`) and the customer portal
(`frontend/src/styles/theme.css`) import it, so colors are defined once. This
file is the human-readable copy; if they disagree, the CSS wins and this file
must be fixed.
**Nothing outside this table may be used as a color.** Tailwind's default
palette is disabled, so `bg-blue-500` does not exist.

## Brand palettes

Selected with `<html data-theme="theme_1">` … `data-theme="theme_4"`.
`theme_1` is the default (`:root`).

| Palette | Attribute | 50 | 100 | 200 | 300 | 400 | 500 | 600 | 700 | 800 | 900 | 950 |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| Blue | `theme_1` | `#e9f0fc` | `#bbd1f4` | `#9abaef` | `#6c9be8` | `#5087e4` | `#2469dd` | `#2160c9` | `#143a7a` | `#0f2c5d` | `#312e81` | `#093073` |
| Green | `theme_2` | `#ecfdf5` | `#d1fae5` | `#a7f3d0` | `#6ee7b7` | `#34d399` | `#10b981` | `#059669` | `#047857` | `#065f46` | `#064e3b` | `#022c22` |
| Violet | `theme_3` | `#f5f3ff` | `#ede9fe` | `#ddd6fe` | `#c4b5fd` | `#a78bfa` | `#8b5cf6` | `#7c3aed` | `#6d28d9` | `#5b21b6` | `#4c1d95` | `#2e1065` |
| Orange | `theme_4` | `#fff7ed` | `#ffedd5` | `#fed7aa` | `#fdba74` | `#fb923c` | `#f97316` | `#ea580c` | `#c2410c` | `#9a3412` | `#7c2d12` | `#431407` |

## Raw scales (mode-independent)

| Scale | 50 | 100 | 500 | 600 | 700 |
|---|---|---|---|---|---|
| `gray` | `#f8fafc` | `#f1f5f9` | `#64748b` | `#475569` | `#334155` |
| `success` | `#f0fdf4` | `#dcfce7` | `#22c55e` | `#16a34a` | `#15803d` |
| `warning` | `#fffbeb` | `#fef3c7` | `#f59e0b` | `#d97706` | `#b45309` |
| `error` | `#fef2f2` | `#fee2e2` | `#ef4444` | `#dc2626` | `#b91c1c` |
| `info` | `#eff6ff` | `#dbeafe` | `#3b82f6` | `#2563eb` | `#1d4ed8` |

`gray` also provides 200 `#e2e8f0`, 300 `#cbd5e1`, 400 `#94a3b8`, 800 `#1e293b`,
900 `#0f172a`, 950 `#020617`.

## Semantic tokens

Dark mode is activated by the `dark` class on `<html>` (existing behaviour) or
`data-mode="dark"`.

| Token | Utility examples | Use | Light | Dark |
|---|---|---|---|---|
| `bg-app` | `bg-app` | Page background | `#fafbfc` | `#08090b` |
| `bg-canvas` | `bg-canvas` | Base canvas | `#ffffff` | `#0a0b0e` |
| `bg-panel` | `bg-panel` | Cards, panels, dialogs | `#ffffff` | `#0f1014` |
| `bg-elevated` | `bg-elevated` | Quiet / striped areas | `#f8fafc` | `#15171c` |
| `bg-elevated-2` | `bg-elevated-2` | Secondary surfaces | `#f1f5f9` | `#1a1c22` |
| `bg-input` | `bg-input` | Input field surface | `#ffffff` | `#15171c` |
| `bg-hover` | `bg-hover` | Hover overlay | `rgba(15,23,42,0.04)` | `rgba(255,255,255,0.04)` |
| `bg-active` | `bg-active` | Active / selected overlay | `rgba(15,23,42,0.06)` | `rgba(255,255,255,0.07)` |
| `border` | `border-border` | Borders, dividers | `#e2e8f0` | `#1c1f26` |
| `border-strong` | `border-border-strong` | Input borders, emphasis | `#cbd5e1` | `#2a2e38` |
| `border-faint` | `border-border-faint` | Hairlines | `#f1f5f9` | `#14161b` |
| `fg-primary` | `text-fg-primary` | Default text | `#0f172a` | `#ecedef` |
| `fg-secondary` | `text-fg-secondary` | Secondary text | `#334155` | `#b4b7be` |
| `fg-tertiary` | `text-fg-tertiary` | Helper text, captions | `#64748b` | `#82868f` |
| `fg-quaternary` | `text-fg-quaternary` | Placeholders, quiet icons | `#94a3b8` | `#5b5f68` |
| `fg-disabled` | `text-fg-disabled` | Disabled text | `#cbd5e1` | `#3b3f47` |
| `accent-fg` | `text-accent-fg` | Accent text | `brand-700` | `brand-300` |
| `accent-bg` | `bg-accent-bg` | Accent soft background | `brand-50` | `brand-500` @ 15% |
| `accent-border` | `border-accent-border` | Accent border | `brand-200` | `brand-500` @ 30% |
| `accent-solid` | `bg-accent-solid` | Solid accent (buttons) | `brand-600` | `brand-500` |
| `accent-on` | `text-accent-on` | Text on solid accent | `#ffffff` | `#0a0b0e` |

Shadows: `sh-xs`, `sh-sm`, `sh-md`, `sh-lg`, `sh-glow` (registered as
`shadow-xs`, `shadow-sm`, `shadow-md`, `shadow-lg`, `shadow-glow`).

## Legacy AFMS semantic tokens (kept as aliases)

Existing components use these names; they now resolve to the 9bx tokens:

| Legacy token | Resolves to |
|---|---|
| `background` / `foreground` | `bg-app` / `fg-primary` |
| `card` / `card-foreground` | `bg-panel` / `fg-primary` |
| `popover` / `popover-foreground` | `bg-panel` / `fg-primary` |
| `primary` / `primary-foreground` | `accent-solid` / `accent-on` |
| `secondary` / `secondary-foreground` | `bg-elevated-2` / `fg-primary` |
| `muted` / `muted-foreground` | `bg-elevated` / `fg-tertiary` |
| `accent` / `accent-foreground` | `bg-active` / `fg-primary` |
| `input` | `border-strong` |
| `ring` | `brand-500` |
| `sidebar` / `sidebar-foreground` | `bg-elevated` / `fg-secondary` |
| `sidebar-primary` / `sidebar-primary-foreground` | `brand-600` (dark `brand-500`) / `#ffffff` (dark `#0a0b0e`) |
| `sidebar-accent` / `sidebar-accent-foreground` | `bg-elevated-2` / `fg-primary` |
| `sidebar-border` / `sidebar-ring` | `border` / `brand-500` |
| `destructive` / `destructive-foreground` | `error-600` (dark `error-500`) / `#ffffff` (dark `#2a0808`) |
| `destructive-soft` / `destructive-soft-foreground` | `error-50` (dark tint) / `error-700` (dark `error-100`) |
| `success` / `success-foreground` | `success-700` (dark `success-500`) / `#ffffff` (dark `#052e16`) |
| `success-soft` / `success-soft-foreground` | `success-50` (dark tint) / `success-700` (dark `success-100`) |
| `warning` / `warning-foreground` | `warning-700` (dark `warning-500`) / `#ffffff` (dark `#2b1a00`) |
| `warning-soft` / `warning-soft-foreground` | `warning-50` (dark tint) / `warning-700` (dark `warning-100`) |
| `info` / `info-foreground` | `info-600` (dark `info-500`) / `#ffffff` (dark `#0b1220`) |
| `info-soft` / `info-soft-foreground` | `info-50` (dark tint) / `info-700` (dark `info-100`) |

Opacity modifiers on tokens are allowed (`bg-primary/90`, `border-border/60`).
`white`/`black` exist only for overlays inside `components/ui`.

## Meaning of status colors (always the same everywhere)

| Meaning | Token |
|---|---|
| Profit, paid, completed, in stock, active | `success` / `success-soft` |
| Loss, error, delete, overdue, cancelled-with-problem, unpaid beyond limit | `destructive` / `destructive-soft` |
| Due amount, low stock, vaccine due soon, withdrawal period active | `warning` / `warning-soft` |
| Voucher, info notices, draft/pending | `info` / `info-soft` |
| Cancelled, void, inactive, disabled | `muted` / `muted-foreground` |
| Sector tags & chart series | `sector-fish`, `sector-poultry`, `sector-waterfowl`, `sector-goat`, `sector-cattle` (= `chart-1..5`) |

## Sector colors (fixed palette steps, independent of brand theme)

| Sector | Light | Dark |
|---|---|---|
| Fish | `#2160c9` | `#5087e4` |
| Poultry | `#ea580c` | `#fb923c` |
| Waterfowl | `#059669` | `#34d399` |
| Goat | `#7c3aed` | `#a78bfa` |
| Cattle | `#9a3412` | `#fdba74` |

## Theme and palette switch

Modes: Light, Dark (admin) and Light, Dark, System (portal), stored in
`localStorage` key `afms-theme`. The `dark` class on `<html>` and
`data-mode="dark"` flip the base tokens.

The admin navbar offers the four brand palettes (Blue, Green, Violet, Orange)
via `data-theme="theme_1..4"`. The selected palette is stored in
`localStorage` key `afms-color-palette`, shared with the customer portal on the
same origin. It changes brand, accent, primary, focus and sidebar active
colors while preserving status and sector colors. Components never use `dark:`
color classes. Print/receipt layouts never apply the `dark` class (always
light).

## Changing or adding a color (owner only)

Edit `backend/public/css/theme.css` (light AND dark, plus the brand block if
applicable), update this table, and run `node scripts/check-colors.mjs` from
the repo root. Then rebuild both apps (`npm run build` in `backend/` and
`frontend/`).
