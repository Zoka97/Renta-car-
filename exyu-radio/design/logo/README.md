# EXYU RADIO – logo generator

All brand files in `public/brand/` (SVG + PNG: horizontal and square logo for light and dark backgrounds, app icons, favicon, social avatar, Open Graph image and PWA splash screens) were generated from code in this folder. Text is converted to vector paths, so the SVGs do not depend on installed fonts.

Palette: orange `#FF6B1A`, teal `#2EC4B6`, cream `#F2E8D5`, black `#111111`, silver `#BDBDB8`.
Fonts: Russo One (wordmark) and Michroma (panel lettering), both SIL Open Font License.

## Regenerating

```bash
cd design/logo
npm install @fontsource/russo-one @fontsource/michroma playwright   # fonts + PNG renderer
pip install fonttools brotli                                         # text → SVG paths (woff2)
python3 gen.py out/                                                  # writes SVG files to out/
node render.js out/logo-horizontal-dark.svg out/logo-horizontal-dark.png 1200 300
```

`batch.js` renders many PNG files in one go: `node batch.js '[["out/a.svg","out/a.png",512,512]]'`.
Copy the results into `public/brand/`. The site's logo and favicon can also be replaced without code in **Admin → Globalna podešavanja → Logo i dizajn** (uploads through the media library).
