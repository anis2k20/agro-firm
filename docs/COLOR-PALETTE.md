# AFMS Color Palettes (closed set)

Single source of truth: `backend/public/css/theme.css`. This file is the human-readable copy; if they disagree, the CSS wins and this file must be fixed.
**Nothing outside this table may be used as a color.** Tailwind's default palette is disabled, so `bg-blue-500` does not exist.

## Tokens
| Token | Class | Use | Light | Dark |
|---|---|---|---|---|
| `background` | `bg-background` / `text-background` | Page background | `#F8FAF5` | `#0E1611` |
| `foreground` | `bg-foreground` / `text-foreground` | Default text | `#14231A` | `#E6EEE7` |
| `card` | `bg-card` / `text-card` | Cards, panels, table surface | `#FFFFFF` | `#151F18` |
| `card-foreground` | `bg-card-foreground` / `text-card-foreground` | Text on card | `#14231A` | `#E6EEE7` |
| `popover` | `bg-popover` / `text-popover` | Dropdowns, dialogs | `#FFFFFF` | `#151F18` |
| `popover-foreground` | `bg-popover-foreground` / `text-popover-foreground` | Text in popovers | `#14231A` | `#E6EEE7` |
| `primary` | `bg-primary` / `text-primary` | Main buttons, links, active state, brand | `#2E7D32` | `#6CCB74` |
| `primary-foreground` | `bg-primary-foreground` / `text-primary-foreground` | Text/icon on primary | `#FFFFFF` | `#0A1A0D` |
| `secondary` | `bg-secondary` / `text-secondary` | Secondary buttons, subtle fills | `#E6EFE1` | `#1E2D22` |
| `secondary-foreground` | `bg-secondary-foreground` / `text-secondary-foreground` | Text on secondary | `#1E3A24` | `#D7E6D9` |
| `muted` | `bg-muted` / `text-muted` | Disabled/quiet areas, table stripes | `#EEF2EA` | `#1A261D` |
| `muted-foreground` | `bg-muted-foreground` / `text-muted-foreground` | Helper text, placeholders, captions | `#566657` | `#9DB1A0` |
| `accent` | `bg-accent` / `text-accent` | Hover/selected row & menu item | `#E1EEDD` | `#223527` |
| `accent-foreground` | `bg-accent-foreground` / `text-accent-foreground` | Text on accent | `#1E3A24` | `#E6EEE7` |
| `border` | `bg-border` / `text-border` | Borders, dividers | `#D5DFD0` | `#2A3A2E` |
| `input` | `bg-input` / `text-input` | Input borders | `#C5D2BF` | `#34463A` |
| `ring` | `bg-ring` / `text-ring` | Focus ring | `#2E7D32` | `#6CCB74` |
| `destructive` | `bg-destructive` / `text-destructive` | Delete, errors, loss, overdue | `#C62828` | `#F28B8B` |
| `destructive-foreground` | `bg-destructive-foreground` / `text-destructive-foreground` | Text on destructive | `#FFFFFF` | `#2A0808` |
| `destructive-soft` | `bg-destructive-soft` / `text-destructive-soft` | Error/loss badge & alert background | `#FDE4E4` | `#3A1414` |
| `destructive-soft-foreground` | `bg-destructive-soft-foreground` / `text-destructive-soft-foreground` | Text on soft error | `#8E1B1B` | `#FCA5A5` |
| `success` | `bg-success` / `text-success` | Success, profit, paid, in stock | `#047857` | `#34D399` |
| `success-foreground` | `bg-success-foreground` / `text-success-foreground` | Text on success | `#FFFFFF` | `#04221A` |
| `success-soft` | `bg-success-soft` / `text-success-soft` | Success badge & alert background | `#DDF3E9` | `#0F2E22` |
| `success-soft-foreground` | `bg-success-soft-foreground` / `text-success-soft-foreground` | Text on soft success | `#065F46` | `#A7F3D0` |
| `warning` | `bg-warning` / `text-warning` | Warning, due soon, low stock, withdrawal period | `#B45309` | `#FBBF24` |
| `warning-foreground` | `bg-warning-foreground` / `text-warning-foreground` | Text on warning | `#FFFFFF` | `#2B1A00` |
| `warning-soft` | `bg-warning-soft` / `text-warning-soft` | Warning badge & alert background | `#FEF3C7` | `#33260A` |
| `warning-soft-foreground` | `bg-warning-soft-foreground` / `text-warning-soft-foreground` | Text on soft warning | `#78350F` | `#FDE68A` |
| `info` | `bg-info` / `text-info` | Info, vouchers, neutral notices | `#0369A1` | `#60A5FA` |
| `info-foreground` | `bg-info-foreground` / `text-info-foreground` | Text on info | `#FFFFFF` | `#06182E` |
| `info-soft` | `bg-info-soft` / `text-info-soft` | Info badge & alert background | `#DFF0FA` | `#0F2740` |
| `info-soft-foreground` | `bg-info-soft-foreground` / `text-info-soft-foreground` | Text on soft info | `#0C4A6E` | `#BFDBFE` |
| `sector-fish` | `bg-sector-fish` / `text-sector-fish` | Fish sector (charts, tags) | `#1E5FC0` | `#6AA6F0` |
| `sector-poultry` | `bg-sector-poultry` / `text-sector-poultry` | Poultry sector | `#C2620A` | `#F59E0B` |
| `sector-waterfowl` | `bg-sector-waterfowl` / `text-sector-waterfowl` | Waterfowl (duck) sector | `#12806F` | `#3DBFA9` |
| `sector-goat` | `bg-sector-goat` / `text-sector-goat` | Goat sector | `#8E4FB5` | `#C093E6` |
| `sector-cattle` | `bg-sector-cattle` / `text-sector-cattle` | Cattle sector | `#8B5E3C` | `#C79A74` |
| `sidebar` | `bg-sidebar` / `text-sidebar` | Sidebar background | `#EFF4EB` | `#111B14` |
| `sidebar-foreground` | `bg-sidebar-foreground` / `text-sidebar-foreground` | Sidebar text | `#1E3A24` | `#D7E6D9` |
| `sidebar-primary` | `bg-sidebar-primary` / `text-sidebar-primary` | Sidebar active item | `#2E7D32` | `#6CCB74` |
| `sidebar-primary-foreground` | `bg-sidebar-primary-foreground` / `text-sidebar-primary-foreground` | Text on sidebar active | `#FFFFFF` | `#0A1A0D` |
| `sidebar-accent` | `bg-sidebar-accent` / `text-sidebar-accent` | Sidebar hover | `#DDE9D8` | `#1E2D22` |
| `sidebar-accent-foreground` | `bg-sidebar-accent-foreground` / `text-sidebar-accent-foreground` | Text on sidebar hover | `#1E3A24` | `#E6EEE7` |
| `sidebar-border` | `bg-sidebar-border` / `text-sidebar-border` | Sidebar border | `#D5DFD0` | `#24342A` |
| `sidebar-ring` | `bg-sidebar-ring` / `text-sidebar-ring` | Sidebar focus ring | `#2E7D32` | `#6CCB74` |

Opacity modifiers on tokens are allowed (`bg-primary/90`, `border-border/60`). `white`/`black` exist only for overlays inside `components/ui`.

## Meaning of status colors (always the same everywhere)
| Meaning | Token |
|---|---|
| Profit, paid, completed, in stock, active | `success` / `success-soft` |
| Loss, error, delete, overdue, cancelled-with-problem, unpaid beyond limit | `destructive` / `destructive-soft` |
| Due amount, low stock, vaccine due soon, withdrawal period active | `warning` / `warning-soft` |
| Voucher, info notices, draft/pending | `info` / `info-soft` |
| Cancelled, void, inactive, disabled | `muted` / `muted-foreground` |
| Sector tags & chart series | `sector-fish`, `sector-poultry`, `sector-waterfowl`, `sector-goat`, `sector-cattle` (= `chart-1..5` in that order) |

## Contrast (WCAG, verified when generated)
All text pairs (foreground on its background, including `*-soft`) are at least 4.5:1 in light and dark. Sector colors and status colors are at least 3:1 against `card` (charts/icons).

## Theme and palette switch
Modes: Light, Dark, System (default), stored in `localStorage` key `afms-theme`. The `dark` class on `<html>` flips the base tokens.

The admin navbar also offers these swatches:

| Palette | Primary (light) | Primary (dark) |
|---|---|---|
| Agro green (default) | `#2E7D32` | `#6CCB74` |
| Ocean blue | `#1D4ED8` | `#60A5FA` |
| Amber | `#B45309` | `#FBBF24` |
| Violet | `#7E22CE` | `#C084FC` |
| Teal | `#0F766E` | `#2DD4BF` |

The selected palette is stored separately in `localStorage` key `afms-color-palette`, shared with the customer portal on the same origin. It changes the page and sidebar surfaces, muted/table surfaces, primary, focus, secondary/accent and active-sidebar colors while preserving status and sector colors. Table headers and footers use the palette-aware `muted` token. Components never use `dark:` color classes. Print/receipt layouts never apply the `dark` class (always light).

## Install checklist
1. Keep the shared `theme.css` at `backend/public/css/theme.css`; backend and portal import this single source.
2. Pre-paint script in `backend/resources/views/app.blade.php` `<head>` (replace the starter kit's appearance script) and in `frontend/index.html`:
```html
<script>
(function(){try{var m=localStorage.getItem('afms-theme');var d=m==='dark'||((m===null||m==='system')&&window.matchMedia('(prefers-color-scheme: dark)').matches);if(d)document.documentElement.classList.add('dark');document.documentElement.style.colorScheme=d?'dark':'light'}catch(e){}})();
</script>
```
3. Add `<meta name="theme-color" content="#F8FAF5">` to `frontend/index.html` (updated automatically by `useTheme`).
4. Reuse or replace the starter kit's appearance composable with `backend/resources/js/composables/useTheme.ts`; call `initTheme()` once in the app entry (`app.ts` and `frontend/src/main.ts`). Put `<ThemeToggle />` in the header/user menu.
5. Keep the portal's `frontend/src/styles/theme.css` import and theme composable connected to the shared CSS and persisted settings.
6. Add i18n keys: `theme.label` (থিম / Theme), `theme.light` (লাইট / Light), `theme.dark` (ডার্ক / Dark), `theme.system` (সিস্টেম / System).
7. `package.json`: `"check:colors": "node scripts/check-colors.mjs"`; run it with lint and in every milestone.
8. After applying, run `npm run build` and visually scan every shadcn component in light and dark on `/dev/components`. If a component used a removed default color (e.g. `text-white`, `bg-black/50`), fix it with a token; do not re-enable the default palette.

## Changing or adding a color (owner only)
Edit `theme.css` (light AND dark), the portal copy, this table; re-run the contrast check (WCAG 4.5:1 text, 3:1 graphics) and `npm run check:colors`.
