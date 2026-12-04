const { chromium } = require('playwright'); const fs=require('fs');
(async () => { const b = await chromium.launch();
 const jobs = JSON.parse(process.argv[2]);
 for (const [src,out,w,h] of jobs) {
  const p = await b.newPage({ viewport: { width: w, height: h } });
  const svg = fs.readFileSync(src);
  await p.setContent(`<html><body style="margin:0;background:transparent"><img src="data:image/svg+xml;base64,${svg.toString('base64')}" style="width:${w}px;height:${h}px;display:block"></body></html>`);
  await p.waitForTimeout(50);
  await p.screenshot({ path: out, omitBackground: true }); await p.close(); }
 await b.close(); })();
