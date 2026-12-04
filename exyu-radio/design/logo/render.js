const { chromium } = require('playwright');
const fs = require('fs'), path = require('path');
(async () => {
  const [src, out, w, h, bg] = process.argv.slice(2);
  const b = await chromium.launch(); const p = await b.newPage({ viewport: { width: +w, height: +h }, deviceScaleFactor: 1 });
  const svg = fs.readFileSync(src, 'utf8');
  await p.setContent(`<html><body style="margin:0;background:${bg||'transparent'}"><img src="data:image/svg+xml;base64,${Buffer.from(svg).toString('base64')}" style="width:${w}px;height:${h}px;display:block"></body></html>`);
  await p.screenshot({ path: out, omitBackground: !bg });
  await b.close();
})();
