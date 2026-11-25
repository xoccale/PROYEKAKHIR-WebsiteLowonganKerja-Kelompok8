---
name: PloyeeHub Design System
colors:
  surface: '#f8f9ff'
  surface-dim: '#cddbf0'
  surface-bright: '#f8f9ff'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#eef4ff'
  surface-container: '#e5efff'
  surface-container-high: '#dbe9fe'
  surface-container-highest: '#d6e4f9'
  on-surface: '#0f1c2c'
  on-surface-variant: '#434652'
  inverse-surface: '#243141'
  inverse-on-surface: '#e9f1ff'
  outline: '#747784'
  outline-variant: '#c3c6d4'
  surface-tint: '#2e59b8'
  primary: '#002e79'
  on-primary: '#ffffff'
  primary-container: '#0f44a2'
  on-primary-container: '#9fb8ff'
  inverse-primary: '#b2c5ff'
  secondary: '#9e4200'
  on-secondary: '#ffffff'
  secondary-container: '#fc7214'
  on-secondary-container: '#592200'
  tertiary: '#003365'
  on-tertiary: '#ffffff'
  tertiary-container: '#004a8d'
  on-tertiary-container: '#90bbff'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#dae2ff'
  primary-fixed-dim: '#b2c5ff'
  on-primary-fixed: '#001848'
  on-primary-fixed-variant: '#06409e'
  secondary-fixed: '#ffdbcb'
  secondary-fixed-dim: '#ffb691'
  on-secondary-fixed: '#341100'
  on-secondary-fixed-variant: '#793100'
  tertiary-fixed: '#d5e3ff'
  tertiary-fixed-dim: '#a7c8ff'
  on-tertiary-fixed: '#001c3b'
  on-tertiary-fixed-variant: '#004788'
  background: '#f8f9ff'
  on-background: '#0f1c2c'
  surface-variant: '#d6e4f9'
typography:
  display:
    fontFamily: Plus Jakarta Sans
    fontSize: 44px
    fontWeight: '800'
    lineHeight: 52px
  display-mobile:
    fontFamily: Plus Jakarta Sans
    fontSize: 32px
    fontWeight: '800'
    lineHeight: 40px
  headline-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 32px
    fontWeight: '700'
    lineHeight: 40px
  headline-lg-mobile:
    fontFamily: Plus Jakarta Sans
    fontSize: 24px
    fontWeight: '700'
    lineHeight: 32px
  headline-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 22px
    fontWeight: '700'
    lineHeight: 30px
  headline-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 18px
    fontWeight: '600'
    lineHeight: 26px
  body-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 16px
    fontWeight: '400'
    lineHeight: 24px
  body-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 14px
    fontWeight: '400'
    lineHeight: 22px
  body-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 12px
    fontWeight: '400'
    lineHeight: 18px
  label-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 14px
    fontWeight: '700'
    lineHeight: 20px
  label-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 12px
    fontWeight: '600'
    lineHeight: 16px
  label-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 10px
    fontWeight: '700'
    lineHeight: 14px
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  gutter: 1rem
  gutter-desktop: 1.5rem
  margin: 1rem
  margin-desktop: 2.5rem
  space-xs: 0.25rem
  space-sm: 0.5rem
  space-md: 1rem
  space-lg: 1.5rem
  space-xl: 2.5rem
---

## Brand & Style

This design system establishes the visual and functional identity for an Indonesian digital career discovery ecosystem. Rooted in the promise "Your Next Career Chapter Starts Here," the interface balances corporate institutional trust with vibrant, accessible energy.

### Visual Character
- **Empathetic & Professional:** Grounded in corporate stability through deep maritime blues, while instilling warmth and human optimism through soft cream canvas backings and high-energy orange action triggers.
- **Modern Clean Functionalism:** Embraces generous breathing room, crisp container hierarchy, tactile elevation cues, and organic rounded contours. Avoids cold clinical sterile tech aesthetics in favor of a warm, inviting marketplace.
- **Indonesian Cultural Nuance:** Clear typographic hierarchies tailored for mixed Indonesian and English professional terminology (e.g., *Lamar Cepat*, *Gaji Kompetitif*, *WFO/WFH*, *Unggulan*).

## Colors

The palette delivers strict accessibility contrast while establishing an energetic, modern tone.

### Palette Architecture
- **Primary Brand Color (`#0F44A2`):** Conveys stability, authority, and institutional credibility. Utilized for major headings, structural headers, navigation text, secondary interactive outlines, and saturated brand blocks.
- **Energetic Accent (`#FF7417`):** The primary conversion driver. Reserved for high-value transactional triggers (*Cari Lowongan*, *Lamar Sekarang*, *Daftar Akun*), urgent alerts, and featured *Unggulan* badges. For maximum accessibility, button labels on orange fills must use Dark Navy (`#0D1B2A`) at semi-bold/bold weights.
- **Supporting Color (`#5E9EF6`):** Soft, open accent used for interface accents, category icons, interactive borders, selection halos, and auxiliary progress meters. It must never be applied to small body text over white or cream surfaces.
- **Canvas Base (`#FFF7EA`):** Warm cream canvas provides an approachable, low-fatigue surface that elevates card containers.
- **Pure Surface (`#FFFFFF`):** High-contrast, clean interior surfaces for interactive cards, input fields, and elevated drawers against the cream canvas.
- **Typography Neutrals:** Primary body text uses `#0D1B2A` (Dark Navy) for crisp readability. Secondary meta details, timestamps, and placeholder labels use `#64748B` (Muted Slate).

### Status Tints
- **Menunggu (Pending):** Light tint background (`#EFF6FF`) with blue border and `#1D4ED8` text.
- **Diproses (Under Review):** Warm amber tint (`#FFF7ED`) with orange border and `#C2410C` text.
- **Diterima (Accepted):** Fresh mint tint (`#ECFDF5`) with emerald border and `#047857` text.
- **Ditolak (Rejected):** Subtle rose tint (`#FEF2F2`) with red border and `#B91C1C` text.

## Typography

The design system standardizes on **Plus Jakarta Sans** across all breakpoints. Its geometric precision and wide aperture ensure clear legibility across dense mobile job cards and multi-column salary grids.

### Hierarchy & Role Distribution
- **Headlines & Display:** Set in bold and extra-bold weights (`700` and `800`) to create strong anchoring points for candidate skimming.
- **Body:** Standardized at `14px` (`body-md`) and `16px` (`body-lg`) in regular weight (`400`) to maximize legibility across extended job descriptions and requirements.
- **Labels & Tags:** Rendered in semi-bold (`600`) and bold (`700`) weights with tight line heights to maintain visual cohesion within pill tags, filter chips, and application status badges.

## Layout & Spacing

Layout orchestration centers on responsive fluidity with distinct mobile-first ergonomic adaptations.

### Grid & Breakpoints
- **Mobile (< 768px):** 4-column fluid layout with `1rem` outer canvas margin and `1rem` gutters. Touch targets must span full-width or minimum `48px` vertical footprint.
- **Tablet (768px - 1024px):** 8-column layout with `1.5rem` margins and `1rem` gutters. Job cards transition into 2-column discovery matrices.
- **Desktop (> 1024px):** 12-column fixed-max layout (`1280px` max-width content container) centered with `2.5rem` margins and `1.5rem` gutters. Supports a sticky split-screen view: search filters and job lists on the left, full job dossier on the right.

### Spacing Architecture
- Component internal paddings rely strictly on the `space-*` scale:
  - Micro metadata tags: `space-xs` (vertical) by `space-sm` (horizontal).
  - Standard card interiors: `space-md` on mobile, scaling to `space-lg` on desktop.
  - Section structural gaps: `space-xl`.

## Elevation & Depth

Visual hierarchy uses crisp surface separation and warm-tinted soft shadows rather than heavy structural borders.

### Surface Tiers
- **Tier 0 (Base Canvas):** Warm cream (`#FFF7EA`) defines the overall background plane.
- **Tier 1 (Surface Cards):** Pure White (`#FFFFFF`) card containers placed directly on the cream canvas with soft separation: `box-shadow: 0 2px 8px -2px rgba(13, 27, 42, 0.06), 0 1px 3px -1px rgba(13, 27, 42, 0.04)`.
- **Tier 2 (Interactive Floating Elements):** Sticky bottom navigation bars, search inputs, and dropdown menus utilize a focused lift: `box-shadow: 0 10px 25px -5px rgba(13, 27, 42, 0.08), 0 8px 10px -6px rgba(13, 27, 42, 0.04)`.
- **Tier 3 (Modals & Bottom Drawers):** Overlays featuring an opaque scrim (`rgba(10, 25, 47, 0.5)`) paired with high-radius elevation: `box-shadow: 0 20px 30px -10px rgba(13, 27, 42, 0.16)`.

## Shapes

The interface balances friendly geometry with structured enterprise clarity.

### Geometric Rules
- **Base Elements & Cards (`roundedness: 2`):** Cards, input groups, and modal dialogs use `12px` to `16px` border radii (`rounded-lg` and `rounded-xl`).
- **Fully Rounded Pills:** Filter chips, quick-search tags, badge containers, and primary hero search bars use full pill contours (`9999px`) to invite touch interactions.
- **Avatars & Company Emblems:** Company logos sit within soft rounded squares (`8px` to `12px` radius) with a subtle neutral-light border (`#E2E8F0`) to preserve corporate logo aspect ratios without awkward clipping.

## Components

### 1. Navigation Bar
- **Mobile:** High-contrast fixed top bar (`#0F44A2` text on `#FFFFFF` or clean `#0F44A2` deep blue background variant). Includes the 'PloyeeHub' brand wordmark, a localized profile avatar, and a quick-save bookmark trigger. A secondary floating pill bar docks to the bottom screen edge for quick tab switching (*Beranda*, *Cari Kerja*, *Lamaran Saya*, *Profil*).
- **Desktop:** Sticky navigation with deep blue wordmark, central discovery links, and a highlighted secondary CTA button for employer posting (*Pasang Lowongan*).

### 2. Buttons
- **Primary CTA (*Lamar Sekarang*, *Cari Lowongan*, *Daftar*):** Background `#FF7417`, foreground `#0D1B2A` (Bold), with smooth hover lift to `#E5630B`. Focused ring styled with `#5E9EF6`.
- **Secondary Action (*Simpan*, *Filter Lanjutan*):** White card background, `#0F44A2` border (1.5px), and `#0F44A2` bold typography. Hover translates to soft blue wash (`#EFF6FF`).
- **Tertiary/Ghost (*Lihat Semua*, *Batal*):** Pure text trigger in `#0F44A2` with an active bottom underline state.

### 3. Search Bar & Filter Chips
- **Hero Search Bar:** Elevated pill container with integrated dual-input fields: Job Title/Role (*Posisi/Perusahaan*) and Location selector (*Kota/Provinsi*), ending in a compact circular or pill `#FF7417` search button.
- **Filter Chips:** Pill shapes using subtle white surfaces with a `#E2E8F0` border. Active filter state flips to solid `#0F44A2` with pure white text and an inline removal "x" glyph.

### 4. Job Card (Kartu Lowongan)
- High-contrast pure white surface (`#FFFFFF`) resting on cream canvas.
- Upper row: Company logo box (48x48px, rounded 8px), job role headline (`headline-sm`, `#0D1B2A`), company name, and location label (`body-md`, `#64748B`).
- Central row: Badge clusters showing workplace arrangement (*WFO*, *Hybrid*, *Remote*) and salary visibility tag (*Gaji Ditampilkan*).
- Footer row: Time posted (*2 jam yang lalu*), featured *Unggulan* badge (when applicable), and a fast-apply bookmark toggle.

### 5. Status Badges
- Pill-shaped badges using a light tint background, a 1px matching border, and bold dark text to communicate application pipeline stages:
  - **Menunggu:** `#EFF6FF` background, `#1D4ED8` text.
  - **Diproses:** `#FFF7ED` background, `#C2410C` text.
  - **Diterima:** `#ECFDF5` background, `#047857` text.
  - **Ditolak:** `#FEF2F2` background, `#B91C1C` text.

### 6. Company Card (Profil Perusahaan)
- Structured vertical container featuring a brand banner, circular company mark, verified employer icon (*Perusahaan Terverifikasi*), active job opening count chip (*8 Lowongan Aktif*), and industry sector tag.

### 7. Form Input Fields
- Text inputs use a pure white surface, a 1.5px neutral border (`#CBD5E1`), 12px rounded corners, and a 48px touch-friendly height. Focus triggers a `#5E9EF6` halo ring.