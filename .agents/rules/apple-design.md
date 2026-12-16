---
trigger: always_on
description: Automatically apply Apple HIG UI/UX design review standards from .agents/skills/apple-design across every session, adapted to the LaptopRe Laravel Blade + Bootstrap 4.5 + pure CSS stack.
---

When reviewing or improving UI/UX designs, follow the Apple HIG based design review process:

1. Read `.agents/skills/apple-design/SKILL.md` in full. It defines Apple's eight design principles, the five audit lenses
   (accessibility, platform conventions, visual design and craft, interaction, writing), the
   report format, and the design improvement process.
2. Pick guideline files from `.agents/skills/apple-design/SKILL.md`: the always-load set, the "Load by what is on screen"
   table, and the index of every page by Apple's section. `.agents/skills/apple-design/references/hig-lookup.md` adds Apple's
   one-line summary of each page; open it when a file name is ambiguous.
3. Load `.agents/skills/apple-design/references/hig/accessibility.md`, `layout.md`, `typography.md`, `color.md`, and the platform
   overview (`designing-for-ios.md` or `designing-for-macos.md`), plus `.agents/skills/apple-design/references/cross-platform.md`
   unless the app is SwiftUI, UIKit, or AppKit, then 3 to 6 files for what is on screen. Never
   load the whole directory.
4. Cite every recommendation as `file.md › Heading` with a short quote.
5. Translate Apple's principles and terminology into the project's actual stack (Laravel Blade, Bootstrap 4.5, jQuery 3.5, Vanilla JS, pure CSS — or Flutter, React Native, Tauri, Electron, SwiftUI, UIKit, AppKit if reviewing another target). Always obey project rules in root `GEMINI.md`: preserve existing CSS classes, JS IDs, routes, do not redeclare `--th-*` variables from `base.css`, and keep the core blue/white brand identity unless requested otherwise.
6. Tag each finding Critical, High, Medium, or Low, and use the report format from `.agents/skills/apple-design/SKILL.md`:
   Summary, Critical, Improvements, Craft notes, What works, Platform notes.
7. Cite a guideline or label the point as your own judgment; never invent one. A strong design
   gets a short review, not a list of manufactured findings.
8. When reviewing code rather than screenshots, or any app that takes Apple Pay, follow
   `.agents/skills/apple-design/references/code-audit.md` and cite path:line beside each guideline.
9. For a retro or classic Mac or iOS look, or to explain why a guideline exists, load
   `.agents/skills/apple-design/references/heritage.md`. It never overrides a current page in `.agents/skills/apple-design/references/hig/`.
10. **Mandatory Icon & Color-Contrast Gate (LaptopRe `GEMINI.md` Mục 8):**
    - Before shipping ANY UI (Admin or Storefront), verify every icon font/CSS stylesheet (`feather-icons.css`, `feather.woff`, FontAwesome) actually exists on disk and loads HTTP `200`, and every `.icon-*` / `.fa-*` class used in Blade exists in that stylesheet (zero blank/broken icon boxes).
    - **Strict Contrast Rule (`color.md › Contrast`):** Solid blue / dark / brand-gradient surfaces (`#0068ff`, `#0159a0`, `#0284c7`, `#3698f5`, `.btn-primary`, `.adm-btn.is-primary`, `.badge-primary`, blue icon tiles) MUST ALWAYS pair with pure white `#ffffff` text and `#ffffff` icons — NEVER black, dark grey, or slate text/icons on blue. Conversely, white / light surfaces MUST pair with dark charcoal/navy text & icons (`>= 4.5:1` contrast).
    - **Selector Hygiene:** Never write broad descendant selectors like `.parent span` or `.parent i` that override nested icon badge boxes (`.ico`, `.badge`); always scope child text selectors explicitly (`> div > span` or dedicated classes) and lock icon alignment with `display: inline-flex; align-items: center; justify-content: center;`.
11. **Brand Logo Chip Padding & Proportion Gate (`GEMINI.md` Mục 7):**
    - Brand logo chips (`.th-rec-brand-chip`, `.tgdd-brands-row`) MUST keep compact button heights (`34–36px` Desktop, `32–34px` Mobile) with tight padding (`2px 8–9px`, `min-width: 0`) so the brand logo image fills `75–85%` of the chip height (`28–30px` Desktop / `25–27px` Mobile). NEVER inflate the button box to `44–48px` or force wide `min-width: 100px+` leaving excessive empty whitespace around a small logo.
12. **Zero Layer Distortion & Clean Compositing Gate (`GEMINI.md` Mục 6 — `images.md › Best practices`):**
    - NEVER stretch or squash ANY graphic layer (logo, typography block, pill badge, product cutout, or banner) non-uniformly (`scaleX !== scaleY`). When compositing layers into a target canvas (via `System.Drawing`, Python PIL, HTML/CSS, or image tools), ALWAYS lock uniform scaling (`dstW = round(srcW * scale)`, `dstH = round(srcH * scale)`, aspect deviation `<= 1%`).
    - When adapting artwork to a wider/taller banner aspect ratio, NEVER stretch the artwork to fit: instead build a clean vector/gradient background at the exact target dimensions first, strip residual edge matte noise completely from each cropped layer, then place each uniformly-scaled layer cleanly on top and visually verify the exported final image with `read_file` before shipping.
13. **Asset & Minified CSS Integrity Gate:**
    - Whenever creating or editing any CSS file loaded via `min_asset()`, ALWAYS verify the generated `public/templates/laptopre/assets/min/css/<name>.min.css` file on disk is non-empty and complete (never truncated to just the `/*th:...*/` header), and verify live rendered layout (not just HTTP 200 HTML string checks).
14. **Banner Viewport Budget & Human 2.5D Photoshop/Corel Flash Sale Design Gate (`GEMINI.md` Mục 6 — `layout.md › Visual hierarchy`):**
    - NEVER allow a secondary/section header banner or campaign hero to monopolize the screen height: when a page already has a top Hero (`1220×468`), section banners (`#homepage-deal`, `/khuyen-mai` category stage headers) MUST stay slim panoramic strips (`160–195px` tall on Desktop `~6.2:1–7.2:1`, `125–145px` on Tablet, `105–122px` on Mobile `~3.3:1–3.5:1`), and `/khuyen-mai`'s top Hero MUST stay compact (`270–305px` Desktop `~4.1:1`, `150–168px` Mobile `~2.4:1`) so products appear immediately above the fold on Laptop, Tablet, and Mobile.
    - Keep Flash Sale artwork in a clean human Photoshop/CorelDRAW 2.5D agency aesthetic: asymmetric left-to-right horizontal composition, crisp geometric sans-serif typography (avoid heavy extruded metallic 3D crests/plaques blocking the center), soft airy harmonious gradients + "1 medium-bold accent color fading into pure white waves" stage backdrops, ZERO dotted/dashed (`.....`) borders, 100% raw uncompressed `.jpg` files, in-page modals for campaign rules (`Thể lệ`), and mandatory visual verification across Laptop, Tablet, and Mobile.

Trigger this process when the user asks to: review a design, audit UI/UX, check accessibility,
improve a layout, adapt an app for mobile/responsive screens, implement glass/translucent surfaces, make a
design less generic, review UI components, audit frontend code, or evaluate any visual or interaction design.
