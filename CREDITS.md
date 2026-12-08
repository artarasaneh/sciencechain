# Credits and third-party licenses

ArtaCMS, the Arta Builder (ArtMentor) page builder and the bundled modules are
proprietary software by Arta Rasaneh (see `LICENSE.txt`). They are built on top of
the open-source components listed below. Each component stays under its own
license; nothing in the ArtaCMS licence changes those terms.

The full license texts are in the `licenses/` folder. PHP packages installed by
Composer also keep their own license file inside `vendor/<vendor>/<package>/`.

Last audited: 2026-12-08. Update this file in the same commit whenever a
dependency, font, icon set or bundled asset is added, removed or upgraded.

---

## 1. JavaScript and CSS libraries (bundled by Vite into `public/build/`)

| Component (package) | Version | License | Copyright | Source | License text |
|---|---|---|---|---|---|
| Alpine.js (`alpinejs`) | 3.15.12 | MIT | Caleb Porzio and contributors | https://github.com/alpinejs/alpine | `licenses/alpinejs.txt` |
| Axios (`axios`) | 1.16.1 | MIT | Matt Zabriskie & Collaborators | https://github.com/axios/axios | `licenses/axios.txt` |
| Chart.js (`chart.js`) | 4.4.0 | MIT | Chart.js Contributors | https://github.com/chartjs/Chart.js | `licenses/chart.js.txt` |
| `@kurkle/color` (bundled in Chart.js) | 0.3.4 | MIT | Jukka Kurkela | https://github.com/kurkle/color | `licenses/kurkle-color.txt` |
| CodeMirror (`codemirror`) | 5.65.21 | MIT | Marijn Haverbeke and others | https://github.com/codemirror/codemirror5 | `licenses/codemirror.txt` |
| interact.js (`interactjs`) | 1.10.27 | MIT | Taye Adeyemi | https://github.com/taye/interact.js | `licenses/interactjs.txt` |
| SortableJS (`sortablejs`) | 1.15.7 | MIT | All contributors to Sortable | https://github.com/SortableJS/Sortable | `licenses/sortablejs.txt` |
| tsParticles (`tsparticles`, `tsparticles-engine` and their plugins) | 2.12.0 | MIT | Matteo Bruni | https://github.com/tsparticles/tsparticles | `licenses/tsparticles.txt` |
| Tailwind CSS (`tailwindcss`, generated admin/builder CSS) | 3.4.19 | MIT | Tailwind Labs, Inc. | https://github.com/tailwindlabs/tailwindcss | `licenses/tailwindcss.txt` |
| `@tailwindcss/forms` | 0.5.11 | MIT | Tailwind Labs, Inc. | https://github.com/tailwindlabs/tailwindcss-forms | `licenses/tailwindcss-forms.txt` |

Build-only tools (Vite, laravel-vite-plugin, PostCSS, Autoprefixer, Playwright,
concurrently) are not shipped inside the product.

## 2. Libraries shipped as static files

| Component | Version | Location | License | Copyright | Source | License text |
|---|---|---|---|---|---|---|
| TinyMCE (`tinymce`, rich text editor of the builder's text widget) | 8.8.2 | `public/tinymce/` | **GPL-2.0-or-later** (used with `license_key: 'gpl'`) | Ephox Corporation DBA Tiny Technologies, Inc. | https://github.com/tinymce/tinymce | `licenses/tinymce.txt`, `licenses/GPL-2.0.txt`, `licenses/GPL-3.0.txt` |
| DOMPurify (bundled inside TinyMCE) | 3.x | `public/tinymce/` | Apache-2.0 (chosen from MPL-2.0 OR Apache-2.0) | Cure53 and contributors | https://github.com/cure53/DOMPurify | `licenses/tinymce-third-party-notices.txt`, `licenses/Apache-2.0.txt` |
| Prism / prism-themes (bundled inside TinyMCE's code sample plugin) | 1.25.0 / 1.9.0 | `public/tinymce/` | MIT | Lea Verou | https://github.com/PrismJS/prism | `licenses/tinymce-third-party-notices.txt` |
| Jodit (`jodit`, rich text editor of the post/page/product forms) | 3.24.6 | `public/vendor/jodit/` | MIT | xdsoft.net (Valeriy Chupurnov) | https://github.com/xdan/jodit | `licenses/jodit.txt` |
| core-js (bundled inside Jodit) | 3.28.0 | `public/vendor/jodit/` | MIT | Denis Pushkarev | https://github.com/zloirock/core-js | `licenses/core-js.txt` |
| Bootstrap (`bootstrap`, theme "bootstrap-classic") | 5.3.8 | `public/themes/bootstrap-classic/vendor/bootstrap/` | MIT | The Bootstrap Authors | https://github.com/twbs/bootstrap | `licenses/bootstrap.txt` |
| Popper (bundled in `bootstrap.bundle.min.js`) | 2.11.8 | `public/themes/bootstrap-classic/vendor/bootstrap/` | MIT | Federico Zivolo | https://github.com/floating-ui/floating-ui | `licenses/popperjs.txt` |

**TinyMCE is GPL software.** ArtaCMS ships it unmodified as a separate program
that the builder loads at run time. Its corresponding source code is available
from the TinyMCE project at https://github.com/tinymce/tinymce/tree/8.8.2 and
from the npm package `tinymce@8.8.2`; directions are also kept next to the files
in `public/tinymce/SOURCE-AND-LICENSE.txt`. You may use, study, change and
redistribute TinyMCE under the GPL; the ArtaCMS licence does not restrict those
rights.

## 3. Fonts

All fonts are self-hosted from npm (`@fontsource/*`); no font is loaded from a CDN.
The SIL Open Font License allows bundling the fonts with software that is sold,
as long as the fonts are not sold on their own and each copy keeps the
copyright notice and the license.

| Font (npm package) | Version | License | Copyright | Source | License text |
|---|---|---|---|---|---|
| Vazirmatn (`@fontsource/vazirmatn`, default UI and site font) | 5.3.0 | OFL-1.1 | The Vazirmatn Project Authors | https://github.com/rastikerdar/vazirmatn | `licenses/font-vazirmatn.txt` |
| Roboto (`@fontsource/roboto`) | 5.3.0 | OFL-1.1 | The Roboto Project Authors | https://github.com/googlefonts/roboto-classic | `licenses/font-roboto.txt` |
| Open Sans (`@fontsource/open-sans`) | 5.3.0 | OFL-1.1 | The Open Sans Project Authors | https://github.com/googlefonts/opensans | `licenses/font-open-sans.txt` |
| Lato (`@fontsource/lato`) | 5.3.0 | OFL-1.1 (Reserved Font Name "Lato") | Łukasz Dziedzic | https://www.latofonts.com | `licenses/font-lato.txt` |
| Montserrat (`@fontsource/montserrat`) | 5.3.0 | OFL-1.1 | The Montserrat Project Authors | https://github.com/JulietaUla/Montserrat | `licenses/font-montserrat.txt` |
| Poppins (`@fontsource/poppins`) | 5.3.0 | OFL-1.1 | The Poppins Project Authors | https://github.com/itfoundry/Poppins | `licenses/font-poppins.txt` |
| Inter (`@fontsource/inter`) | 5.3.0 | OFL-1.1 | The Inter Project Authors | https://github.com/rsms/inter | `licenses/font-inter.txt` |
| Playfair Display (`@fontsource/playfair-display`) | 5.3.0 | OFL-1.1 (Reserved Font Name "Playfair Display") | The Playfair Display Project Authors | https://github.com/clauseggers/Playfair-Display | `licenses/font-playfair-display.txt` |

The fonts are used unmodified; Reserved Font Names are not used for any
derivative font.

## 4. Icons

| Icon set (package) | Version | License | Copyright | Source | License text |
|---|---|---|---|---|---|
| Tabler Icons (`@tabler/icons-webfont`) | 3.46.0 | MIT | Paweł Kuna | https://github.com/tabler/tabler-icons | `licenses/tabler-icons.txt` |
| Font Awesome Free (`@fortawesome/fontawesome-free`) | 7.3.0 | Icons: CC BY 4.0 · Fonts: SIL OFL 1.1 · Code: MIT | Fonticons, Inc. | https://fontawesome.com | `licenses/font-awesome-free.txt`, `licenses/CC-BY-4.0.txt` |
| Material Design Icons (`@mdi/font`, `@mdi/js`) | 7.4.47 | Pictogrammers Free License (icons and fonts: Apache-2.0, code: MIT) | Pictogrammers | https://pictogrammers.com/library/mdi/ | `licenses/material-design-icons.txt`, `licenses/Apache-2.0.txt` |
| Heroicons (admin panel, via `blade-ui-kit/blade-heroicons`) | 2.x | MIT | Tailwind Labs, Inc. | https://github.com/tailwindlabs/heroicons | `vendor/blade-ui-kit/blade-heroicons/LICENSE.md` |

Attribution for Font Awesome Free (CC BY 4.0): "Font Awesome Free by Fonticons,
Inc., https://fontawesome.com". Only the Free set is used; no Font Awesome Pro
file is included.

Brand icons (Font Awesome "brands", MDI brand glyphs, Tabler brand glyphs) depict
trademarks that belong to their owners. They are included only so site owners can
link to their own profiles on those services; no endorsement is implied.

## 5. PHP packages (Composer, `vendor/`)

Every package below keeps its own license file inside its `vendor/` folder.
Only production packages are listed (`composer install --no-dev`).

- **MIT:** laravel/framework 11, laravel/sanctum, laravel/tinker, laravel/prompts,
  laravel/serializable-closure, symfony/* components, guzzlehttp/*, league/flysystem,
  league/uri, monolog/monolog, nesbot/carbon, ramsey/uuid, ramsey/collection,
  spatie/laravel-permission, spatie/laravel-sitemap, spatie/laravel-sluggable,
  spatie/browsershot, spatie/crawler, spatie/robots-txt, artesaos/seotools,
  barryvdh/laravel-dompdf, intervention/image (+ intervention/gif,
  intervention/image-laravel), blade-ui-kit/blade-icons, blade-ui-kit/blade-heroicons,
  anthropic-ai/sdk, egulias/email-validator, brick/math, doctrine/inflector,
  doctrine/lexer, psy/psysh, nunomaduro/termwind, masterminds/html5,
  sabberworm/php-css-parser, thecodingmachine/safe, voku/portable-ascii,
  psr/* interfaces and the remaining small MIT packages listed in `composer.lock`.
- **BSD-3-Clause:** league/commonmark, league/config, nikic/php-parser,
  tijsverkoyen/css-to-inline-styles, vlucas/phpdotenv, nette/schema and
  nette/utils (dual-licensed BSD-3-Clause / GPL-2.0 / GPL-3.0; used under
  BSD-3-Clause).
- **Apache-2.0:** phpoption/phpoption.
- **LGPL (PDF generation):** dompdf/dompdf (LGPL-2.1), dompdf/php-font-lib
  (LGPL-2.1-or-later), dompdf/php-svg-lib (LGPL-3.0-or-later). They are shipped
  unmodified as separate libraries in `vendor/dompdf/`, in source form; you may
  modify or replace them under the LGPL. License texts: `licenses/LGPL-2.1.txt`,
  `licenses/LGPL-3.0.txt`, `licenses/GPL-3.0.txt`. The DejaVu fonts bundled by
  dompdf keep their own license in `vendor/dompdf/dompdf/lib/fonts/`.

## 6. Not part of the marketplace edition

The following folders exist in the development repository but **must not be
included in any package sold or redistributed as ArtaCMS**, because they are, or
are derived from, a third-party commercial item whose licence does not allow
redistribution inside another product:

- `template/` (static HTML reference), `public/themes/default-shop/`,
  `resources/themes/default-shop/`, `public/themes/demo-theme/`,
  `resources/themes/demo-theme/` and the views that load their CSS: derived from
  the **RedParts – Auto Parts HTML Template** by Kos (ThemeForest item 24735474).
  The jQuery, Owl Carousel, PhotoSwipe, Select2, noUiSlider and Font Awesome 5
  copies inside those themes are MIT/OFL/CC BY, but they ship only with these
  themes.

See `docs/MARKETPLACE-LICENSING.md` for the release checklist.
