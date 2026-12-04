import sys, json
from fontTools.ttLib import TTFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.pens.boundsPen import BoundsPen
def text_path(fontfile, text, size, tracking=0):
    f = TTFont(fontfile); gs = f.getGlyphSet(); cmap = f.getBestCmap()
    upm = f['head'].unitsPerEm; s = size/upm; x = 0; pen = SVGPathPen(gs)
    bp = BoundsPen(gs)
    for ch in text:
        g = cmap[ord(ch)]
        tp = TransformPen(pen, (s,0,0,-s,x,0)); gs[g].draw(tp)
        tb = TransformPen(bp, (s,0,0,-s,x,0)); gs[g].draw(tb)
        x += gs[g].width*s + tracking
    return pen.getCommands(), bp.bounds, x - tracking
if __name__ == '__main__':
    font, text, size, tr = sys.argv[1], sys.argv[2], float(sys.argv[3]), float(sys.argv[4])
    d, b, w = text_path(font, text, size, tr)
    print(json.dumps({'d': d, 'bounds': b, 'advance': w}))
