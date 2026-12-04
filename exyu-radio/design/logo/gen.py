import os, math, sys
sys.path.insert(0, os.path.dirname(__file__))
from txt2path import text_path
F = os.environ.get('FONTSOURCE_DIR', os.path.join(os.path.dirname(__file__), 'node_modules', '@fontsource'))
RUSSO = F + '/russo-one/files/russo-one-latin-400-normal.woff2'
MICH = F + '/michroma/files/michroma-latin-400-normal.woff2'
OUT = sys.argv[1]
os.makedirs(OUT, exist_ok=True)
ORANGE='#FF6B1A'; TEAL='#2EC4B6'; CREAM='#F2E8D5'; BLACK='#111111'; SILVER='#BDBDB8'

def defs(p):
    return f'''<defs>
<linearGradient id="{p}metal" x1="0" y1="0" x2="0" y2="1">
<stop offset="0" stop-color="#EDEDEA"/><stop offset=".45" stop-color="#B9B9B4"/><stop offset=".55" stop-color="#A3A39E"/><stop offset="1" stop-color="#DCDCD8"/></linearGradient>
<linearGradient id="{p}matte" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#232323"/><stop offset="1" stop-color="#0D0D0D"/></linearGradient>
<radialGradient id="{p}reel" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#4A3426"/><stop offset=".8" stop-color="#2B1E16"/><stop offset="1" stop-color="#1A120D"/></radialGradient>
</defs>'''

def hub(cx, cy, r, color):
    # hub ring with 6 drive teeth
    teeth = ''.join(
        f'<rect x="{cx-r*0.12:.2f}" y="{cy-r*0.62:.2f}" width="{r*0.24:.2f}" height="{r*0.3:.2f}" rx="{r*0.05:.2f}" fill="{BLACK}" transform="rotate({a} {cx} {cy})"/>'
        for a in range(0, 360, 60))
    return (f'<circle cx="{cx}" cy="{cy}" r="{r}" fill="{color}"/>'
            f'<circle cx="{cx}" cy="{cy}" r="{r*0.62}" fill="{BLACK}"/>'
            f'<circle cx="{cx}" cy="{cy}" r="{r*0.5}" fill="{color}"/>{teeth}'
            f'<circle cx="{cx}" cy="{cy}" r="{r*0.16}" fill="{BLACK}"/>')

def cassette(p, x=0, y=0, s=1.0):
    """Cassette mark drawn in a 400x272 box."""
    g = f'<g transform="translate({x} {y}) scale({s})">'
    g += f'<rect x="0" y="0" width="400" height="272" rx="26" fill="url(#{p}metal)"/>'
    g += f'<rect x="4" y="4" width="392" height="264" rx="23" fill="none" stroke="#FFFFFF" stroke-opacity=".55" stroke-width="2"/>'
    # screws
    for sx, sy in ((18,18),(382,18),(18,254),(382,254)):
        g += f'<circle cx="{sx}" cy="{sy}" r="6" fill="#7E7E7A"/><path d="M{sx-4} {sy}H{sx+4}" stroke="#3A3A3A" stroke-width="1.6"/>'
    # label
    g += f'<rect x="30" y="26" width="340" height="168" rx="12" fill="{CREAM}"/>'
    g += f'<rect x="30" y="44" width="340" height="16" fill="{ORANGE}"/>'
    g += f'<rect x="30" y="64" width="340" height="6" fill="{TEAL}"/>'
    # window
    g += f'<rect x="92" y="88" width="216" height="84" rx="42" fill="{BLACK}"/>'
    g += f'<circle cx="142" cy="130" r="36" fill="url(#{p}reel)"/>'
    g += hub(142, 130, 24, CREAM)
    g += hub(258, 130, 24, CREAM)
    g += f'<rect x="178" y="118" width="44" height="24" rx="3" fill="#2B1E16" opacity=".9"/>'
    # bottom head area
    g += f'<path d="M96 272 L118 214 H282 L304 272 Z" fill="#1C1C1C"/>'
    g += f'<circle cx="150" cy="246" r="8" fill="#0A0A0A"/><circle cx="250" cy="246" r="8" fill="#0A0A0A"/>'
    g += f'<rect x="188" y="236" width="24" height="18" rx="2" fill="{ORANGE}"/>'
    return g + '</g>'

def wordmark(dark, x, y, scale=1.0):
    """EXYU over RADIO, returns (svg, width, height). y = top."""
    main = CREAM if dark else BLACK
    sub = SILVER if dark else '#4A4A48'
    size = 120*scale
    parts = []
    # letters separately to color X
    adv = 0; svg = ''
    for ch in 'EXYU':
        d, b, w = text_path(RUSSO, ch, size, 0)
        col = ORANGE if ch == 'X' else main
        svg += f'<path transform="translate({x+adv:.2f} {y+size*0.73:.2f})" d="{d}" fill="{col}"/>'
        adv += w + 6*scale
    total = adv - 6*scale
    capH = size*0.73
    # RADIO tracked to match width
    rsize = 30*scale
    d, b, w = text_path(MICH, 'RADIO', rsize, 0)
    tr = (total*0.62 - w)/4
    d, b, w = text_path(MICH, 'RADIO', rsize, tr)
    ry = y + capH + 22*scale + rsize*0.72
    rx = x + (total - w)/2
    svg += f'<path transform="translate({rx:.2f} {ry:.2f})" d="{d}" fill="{sub}"/>'
    # hi-fi lines
    ly = ry - rsize*0.36
    svg += f'<rect x="{x:.2f}" y="{ly-2*scale:.2f}" width="{rx-x-14*scale:.2f}" height="{4*scale:.2f}" fill="{ORANGE}"/>'
    svg += f'<rect x="{rx+w+14*scale:.2f}" y="{ly-2*scale:.2f}" width="{x+total-(rx+w+14*scale):.2f}" height="{4*scale:.2f}" fill="{TEAL}"/>'
    return svg, total, (ry - y) + 4*scale

def save(name, w, h, body, p, title='EXYU RADIO'):
    svg = f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w:.0f} {h:.0f}" width="{w:.0f}" height="{h:.0f}" role="img" aria-label="{title}"><title>{title}</title>{defs(p)}{body}</svg>\n'
    open(os.path.join(OUT, name), 'w').write(svg)

# Horizontal
for dark in (True, False):
    p = 'h' + ('d' if dark else 'l')
    cs = 0.62
    mark = cassette(p, 0, 0, cs)
    wm, ww, wh = wordmark(dark, 400*cs + 40, 0, 1.0)
    H = max(272*cs, wh)
    # vertically center
    off = (H - wh)/2
    mark = cassette(p, 0, (H-272*cs)/2, cs)
    wm, ww, wh = wordmark(dark, 400*cs + 40, off, 1.0)
    W = 400*cs + 40 + ww
    pad = 8
    save(f'logo-horizontal-{"dark" if dark else "light"}.svg', W+2*pad, H+2*pad, f'<g transform="translate({pad} {pad})">{mark}{wm}</g>', p)

# Square (stacked)
for dark in (True, False):
    p = 's' + ('d' if dark else 'l')
    S = 1024
    bg = f'<rect width="{S}" height="{S}" rx="120" fill="url(#{p}matte)"/>' if dark else f'<rect width="{S}" height="{S}" rx="120" fill="#F7F3EA"/>'
    _, ww, wh = wordmark(dark, 0, 0, 1.6)
    cs = 1.45
    total = 272*cs + 70 + wh
    top = (S-total)/2
    mark = cassette(p, (S-400*cs)/2, top, cs)
    wm, _, _ = wordmark(dark, (S-ww)/2, top+272*cs+70, 1.6)
    save(f'logo-square-{"dark" if dark else "light"}.svg', S, S, bg+mark+wm, p)

# App icon (full bleed, maskable safe zone ~80%)
p='ic'
S=512
icon_bg = f'<rect width="{S}" height="{S}" fill="url(#{p}matte)"/>'
cs = 0.98
icon = icon_bg + cassette(p, (S-400*cs)/2, (S-272*cs)/2, cs)
save('app-icon.svg', S, S, icon, p)
save('app-icon-maskable.svg', S, S, icon_bg + cassette(p, (S-400*0.8)/2, (S-272*0.8)/2, 0.8), p)
# rounded icon for general use
save('icon-rounded.svg', S, S, f'<rect width="{S}" height="{S}" rx="112" fill="url(#{p}matte)"/>' + cassette(p, (S-400*cs*0.92)/2, (S-272*cs*0.92)/2, cs*0.92), p)

# Favicon: simplified cassette for tiny sizes
fav = f'''<rect width="64" height="64" rx="12" fill="{BLACK}"/>
<rect x="6" y="14" width="52" height="36" rx="5" fill="{ORANGE}"/>
<rect x="6" y="19" width="52" height="3" fill="{TEAL}"/>
<rect x="14" y="26" width="36" height="15" rx="7.5" fill="{BLACK}"/>
<circle cx="22" cy="33.5" r="5" fill="{CREAM}"/><circle cx="42" cy="33.5" r="5" fill="{CREAM}"/>
<circle cx="22" cy="33.5" r="1.8" fill="{BLACK}"/><circle cx="42" cy="33.5" r="1.8" fill="{BLACK}"/>
<path d="M18 50 L21 44 H43 L46 50 Z" fill="{BLACK}"/>'''
save('favicon.svg', 64, 64, fav, 'f')

# Social: avatar (1080 square) + OG / cover (1200x630)
p='so'
S=1080
_, ww, wh = wordmark(True, 0, 0, 1.7)
cs=1.5
total = 272*cs + 80 + wh
top=(S-total)/2 - 20
body = f'<rect width="{S}" height="{S}" fill="url(#{p}matte)"/>'
body += f'<rect x="0" y="{S-36}" width="{S}" height="14" fill="{ORANGE}"/><rect x="0" y="{S-18}" width="{S}" height="6" fill="{TEAL}"/>'
body += cassette(p, (S-400*cs)/2, top, cs)
wm,_,_ = wordmark(True, (S-ww)/2, top+272*cs+80, 1.7)
save('social-avatar.svg', S, S, body+wm, p)

W,H=1200,630
p='og'
body = f'<rect width="{W}" height="{H}" fill="url(#{p}matte)"/>'
body += f'<rect x="0" y="{H-40}" width="{W}" height="16" fill="{ORANGE}"/><rect x="0" y="{H-20}" width="{W}" height="6" fill="{TEAL}"/>'
cs=1.05
body += cassette(p, 90, (H-272*cs)/2 - 20, cs)
wm, ww, wh = wordmark(True, 90+400*cs+70, 0, 1.25)
oy = (H-wh)/2 - 60
wm, ww, wh = wordmark(True, 90+400*cs+70, oy, 1.25)
d,b,w = text_path(MICH, 'ZVUK KOJI NIKADA NE PROLAZI', 17, 2.2)
sx = 90+400*cs+70 + (ww - w)/2
body += wm + f'<path transform="translate({sx:.2f} {oy+wh+60:.2f})" d="{d}" fill="{CREAM}" fill-opacity=".85"/>'
save('og-default.svg', W, H, body, p)
print('ok')
