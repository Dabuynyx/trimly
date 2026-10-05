# Colour Fix Documentation

## Root Cause

The dynamic theme colors were saving to the `root_settings` table correctly, and the `partials.theme-vars.blade.php` partial was successfully injecting CSS variables into the DOM. The disconnect was in the **CSS variable mapping and scope**:

1. **Wrong variable mapped to sidebar**: `resources/css/app.css` had `.sidebar { background: var(--primary-dark); }`. Since `--primary-dark` holds the **Secondary Color**, the sidebar was responding to secondary color changes instead of primary color changes.

2. **Main Content Area had no theme mapping**: `.main-content` had no `background` property at all. It inherited the neutral `var(--bg)` (#f6f7fb) from `.app-body`, so changing either color had no visible effect on the main panel background.

3. **Vite dev-mode CSS override risk**: In local development, Vite injects CSS dynamically via a `<link>` tag that loads *after* inline `<style>` blocks in `<head>`. External stylesheet rules with equal specificity can override inline `<style>` declarations, causing theme variables to appear ignored.

4. **Theme leakage to tenant layouts**: The theme variable partial was included in all layouts, causing root appearance changes to potentially affect the tenant workspace, login page, and booking pages.

## Step-by-Step Fix

### 1. Restored tenant sidebar to original color
**File**: `resources/css/app.css`

Reverted `.sidebar` from `background: var(--primary-dark)` back to the original hardcoded `background: #17152f`. This ensures tenant workspaces keep their original dark purple sidebar regardless of root theme settings.

### 2. Scoped Primary Color to sidebar in root layout only
**File**: `resources/views/platform/layouts/app.blade.php`

Added an inline `style` attribute directly to the `<aside>` element:
```html
<aside class="sidebar" style="background: var(--primary);">
```

Inline element styles have the highest CSS specificity, so this safely overrides the external stylesheet rule and guarantees the sidebar uses the **Primary Color** on the root platform.

### 3. Mapped Secondary Color to Main Content Area background
**File**: `resources/views/platform/layouts/app.blade.php`

Added an inline `style` attribute directly to the `<main>` element:
```html
<main class="main-content" style="background: var(--primary-dark);">
```

This maps the **Secondary Color** exclusively to the main content panel background on the root platform. The tenant layout does not include this inline style, so tenant main-content retains its default neutral background.

### 4. Confirmed theme partial is root-only
**File**: `resources/views/partials/theme-vars.blade.php`

This partial outputs the `<style>` block with `:root` CSS variables and the `<script>` block with `MutationObserver` to re-apply variables when Vite injects styles. It is included **only** in `platform/layouts/app.blade.php`.

Tenant layouts (`layouts/app.blade.php`, `auth/login.blade.php`, `layouts/booking.blade.php`) do **not** include this partial, so they continue using the default CSS variable values from `app.css`.

### 5. Verified no lingering hardcoded theme colors
**File**: `resources/css/app.css`

Confirmed all theme-aware elements in the stylesheet now use CSS variables:
- `.sidebar-mark` → `var(--primary)`
- `.nav-item.active` → `rgba(var(--primary-rgb), .28)`
- `.primary-button` → `var(--primary)`
- `.avatar` → `var(--primary)`
- `.settings-card-icon.appearance` → `var(--primary)`
- `.stat-icon.purple` → `var(--primary)` / `var(--primary-soft)`

The only remaining hardcoded purple values in `app.css` are the `:root` default fallbacks and the tenant sidebar `#17152f`, which are intentional.

## Result

- **Primary Color** now controls: sidebar background, sidebar mark, active navigation badges, primary buttons, avatars, toggle switches, and accent icons — **root only**.
- **Secondary Color** now controls: main content panel background — **root only**.
- Tenant workspace, login page, and booking pages remain unaffected and retain their original colors.
- Refreshing the page immediately reflects saved colors because inline element styles override any Vite-injected CSS.
