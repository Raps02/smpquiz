"""Generator paket asset pixel art untuk game taman kuis (16px grid)."""
import os, math, random, json
from PIL import Image, ImageDraw

OUT = '/home/claude/zeep-assets'
SCALE = 3

def hexc(h, a=255):
    h = h.lstrip('#')
    return (int(h[0:2], 16), int(h[2:4], 16), int(h[4:6], 16), a)

def mix(c, k):
    """k<1 darken, k>1 lighten"""
    r, g, b, a = c
    if k < 1:
        return (int(r * k), int(g * k), int(b * k * 1.05) if b * k * 1.05 < 255 else 255, a)
    t = k - 1
    return (int(r + (255 - r) * t), int(g + (255 - g) * t), int(b + (255 - b) * t), a)

# ---------------- PALET ----------------
OUTLINE = '#2b2133'
P = {
    'grass':  ['#2f6b3a', '#3f8f45', '#5bb04f', '#8fd16a', '#c6ec8a'],
    'leaf':   ['#1f4d34', '#2e6e3e', '#46924a', '#71b85a', '#a3d97a'],
    'leaf2':  ['#5c2e2a', '#a3472f', '#d9733a', '#f2a65a', '#ffd38a'],
    'wood':   ['#4a2f27', '#6e4532', '#94603f', '#b8814f', '#d9a873'],
    'dirt':   ['#7a5236', '#a3714a', '#c9965f', '#e0b880'],
    'track':  ['#7d3326', '#b04b36', '#d4673f', '#ec8a5c'],
    'stone':  ['#4b4f63', '#6c7189', '#9298ad', '#bfc4d4', '#e6e8f0'],
    'water':  ['#1d4e7a', '#2a73a8', '#3f9bd1', '#79c8ec', '#c9f0ff'],
    'metal':  ['#2d3142', '#4c5267', '#7a8199', '#b3b9cc'],
    'red':    ['#7d2a35', '#b8403f', '#e0614f', '#f59a7c'],
    'yellow': ['#a8641f', '#d9962b', '#f2c94c', '#fff1a6'],
    'blue':   ['#22406e', '#3466a8', '#4f90d9', '#8cc4f2'],
    'green':  ['#1f5c3a', '#2f8a4c', '#4cb862', '#9ae08c'],
    'pink':   ['#8a3460', '#c95283', '#ef86a8', '#ffc2d4'],
    'purple': ['#4c2f6e', '#7348a3', '#9d74d1', '#c9adf0'],
    'teal':   ['#1d5a5e', '#2a8a86', '#3fbfb0', '#8fe3d4'],
    'orange': ['#8a3f1c', '#c96528', '#ef8f3a', '#ffc27a'],
    'gray':   ['#3d3f4f', '#5d6072', '#8a8ea3', '#c2c5d3'],
    'white':  ['#b8bfd4', '#d9deeb', '#f4f6fb', '#ffffff'],
    'sand':   ['#a07a52', '#c9a473', '#e3c895', '#f5e2b8'],
}
SHADOW = (24, 44, 34, 95)

# ---------------- KANVAS ----------------
class Spr:
    def __init__(s, w, h):
        s.w, s.h = w, h
        s.im = Image.new('RGBA', (w, h), (0, 0, 0, 0))
        s.px = s.im.load()

    def set(s, x, y, c):
        x, y = int(x), int(y)
        if c is None or not (0 <= x < s.w and 0 <= y < s.h):
            return
        s.px[x, y] = hexc(c) if isinstance(c, str) else c

    def get(s, x, y):
        if 0 <= x < s.w and 0 <= y < s.h:
            return s.px[x, y]
        return (0, 0, 0, 0)

    def rect(s, x0, y0, x1, y1, c):
        for y in range(y0, y1 + 1):
            for x in range(x0, x1 + 1):
                s.set(x, y, c)

    def hline(s, x0, x1, y, c):
        s.rect(x0, y, x1, y, c)

    def vline(s, x, y0, y1, c):
        s.rect(x, y0, x, y1, c)

BAYER = [[0, 2], [3, 1]]

def ramp_pick(ramp, v, x, y, th=(-0.35, 0.15, 0.62)):
    v += (BAYER[y % 2][x % 2] - 1.5) * 0.08
    i = 0
    for t in th:
        if v > t:
            i += 1
    i = min(i, len(ramp) - 1)
    return ramp[i]

def blob(s, cx, cy, rx, ry, ramp, th=(-0.35, 0.15, 0.62)):
    for y in range(int(cy - ry - 1), int(cy + ry + 2)):
        for x in range(int(cx - rx - 1), int(cx + rx + 2)):
            nx, ny = (x + 0.5 - cx) / rx, (y + 0.5 - cy) / ry
            d = nx * nx + ny * ny
            if d <= 1:
                v = -0.6 * nx - 0.8 * ny
                v = v * 0.85 + (1 - math.sqrt(d)) * 0.25
                s.set(x, y, ramp_pick(ramp, v, x, y, th))

def outline(s, col=None, k=0.42, solid=False):
    src = s.im.copy()
    sp = src.load()
    for y in range(s.h):
        for x in range(s.w):
            if sp[x, y][3] > 0:
                continue
            best = None
            for dx, dy in ((0, -1), (-1, 0), (1, 0), (0, 1)):
                xx, yy = x + dx, y + dy
                if 0 <= xx < s.w and 0 <= yy < s.h and sp[xx, yy][3] > 128:
                    best = sp[xx, yy]
                    break
            if best:
                if col:
                    s.px[x, y] = hexc(col)
                else:
                    s.px[x, y] = mix(best, k)

def ground_shadow(w, h, cx, cy, rx, ry):
    sh = Image.new('RGBA', (w, h), (0, 0, 0, 0))
    p = sh.load()
    for y in range(h):
        for x in range(w):
            nx, ny = (x + 0.5 - cx) / rx, (y + 0.5 - cy) / ry
            if nx * nx + ny * ny <= 1:
                p[x, y] = SHADOW
    return sh

def finish(s, shadow=None, outl=True, col=None):
    if outl:
        outline(s, col)
    if shadow:
        base = ground_shadow(s.w, s.h, *shadow)
        base.alpha_composite(s.im)
        s.im = base
        s.px = s.im.load()
    return s.im

# ---------------- SIMPAN ----------------
manifest = {}

def save(img, rel, meta=None):
    for scale, root in ((1, '1x'), (SCALE, f'{SCALE}x')):
        path = os.path.join(OUT, root, rel)
        os.makedirs(os.path.dirname(path), exist_ok=True)
        im = img if scale == 1 else img.resize((img.width * scale, img.height * scale), Image.NEAREST)
        im.save(path)
    m = {'size': [img.width, img.height]}
    if meta:
        m.update(meta)
    manifest[rel] = m

# =========================================================
#  TILES (16x16)
# =========================================================
def tile_grass(seed, flowers=False, tall=False):
    s = Spr(16, 16)
    rnd = random.Random(seed)
    g = P['grass']
    s.rect(0, 0, 15, 15, g[2])
    # bercak warna halus
    for _ in range(10):
        x, y = rnd.randrange(16), rnd.randrange(16)
        s.set(x, y, g[1] if rnd.random() < 0.5 else g[3])
    # rumput kecil "v"
    for _ in range(4 if not tall else 9):
        x, y = rnd.randrange(1, 15), rnd.randrange(2, 15)
        s.set(x, y, g[1]); s.set(x - 1, y - 1, g[3]); s.set(x + 1, y - 1, g[3])
        if tall:
            s.set(x - 1, y - 2, g[4]); s.set(x + 1, y - 2, g[3]); s.set(x, y - 1, g[1])
    if flowers:
        cols = [P['white'][2], P['yellow'][2], P['pink'][2]]
        for _ in range(3):
            x, y = rnd.randrange(2, 14), rnd.randrange(2, 14)
            c = rnd.choice(cols)
            s.set(x, y, P['yellow'][3] if c != P['yellow'][2] else P['orange'][2])
            for dx, dy in ((1, 0), (-1, 0), (0, 1), (0, -1)):
                s.set(x + dx, y + dy, c)
    return s.im

def edge_noise(i, seed):
    return [0, 1, 0, 1, 1, 0, 1, 2, 1, 0, 0, 1, 2, 1, 0, 1][(i * 7 + seed) % 16]

def path_tile(kind, ramp, seed=3, grass_bits=True):
    """kind: 'c' center, n/s/e/w edges, nw/ne/sw/se outer corners, inw/ine/isw/ise inner corners"""
    s = Spr(16, 16)
    rnd = random.Random(hash(kind) % 999 + seed)
    B = 3  # lebar tepi

    def inside(x, y):
        top = 'n' in kind and not kind.startswith('i')
        bot = 's' in kind and not kind.startswith('i')
        lef = 'w' in kind and not kind.startswith('i')
        rig = 'e' in kind and not kind.startswith('i')
        if kind == 'c':
            return True
        if kind.startswith('i'):
            cx = 0 if 'w' in kind else 16
            cy = 0 if 'n' in kind else 16
            r = B + 1 + edge_noise(x + y, seed) * 0.6
            return math.hypot(x + 0.5 - cx, y + 0.5 - cy) > r
        if top and y < B + edge_noise(x, seed):
            return False
        if bot and y > 15 - B - edge_noise(x + 5, seed):
            return False
        if lef and x < B + edge_noise(y + 3, seed):
            return False
        if rig and x > 15 - B - edge_noise(y + 9, seed):
            return False
        if (top or bot) and (lef or rig):
            cx = 8 if lef else 8
            cy = 8
            ccx = 16 if lef else 0
            ccy = 16 if top else 0
            # pembulatan sudut luar
            r = 16 - B - 0.5
            if math.hypot(x + 0.5 - ccx, y + 0.5 - ccy) > r + edge_noise(x + y, seed) * 0.5:
                return False
        return True

    for y in range(16):
        for x in range(16):
            if inside(x, y):
                c = ramp[2]
                r = rnd.random()
                if r < 0.07:
                    c = ramp[1]
                elif r < 0.12:
                    c = ramp[3]
                s.set(x, y, c)
    # tepi gelap + sedikit rumput yang menjorok
    src = s.im.copy(); sp = src.load()
    for y in range(16):
        for x in range(16):
            if sp[x, y][3] == 0:
                continue
            edge = False
            for dx, dy in ((0, -1), (-1, 0), (1, 0), (0, 1)):
                xx, yy = x + dx, y + dy
                if 0 <= xx < 16 and 0 <= yy < 16 and sp[xx, yy][3] == 0:
                    edge = True
            if edge:
                if grass_bits and rnd.random() < 0.25:
                    s.set(x, y, P['grass'][3])
                else:
                    s.set(x, y, ramp[1])
    # kerikil kecil
    for _ in range(2):
        x, y = rnd.randrange(4, 12), rnd.randrange(4, 12)
        if s.get(x, y)[3] and s.get(x + 1, y)[3]:
            s.set(x, y, ramp[3]); s.set(x + 1, y, ramp[0] if ramp is P['dirt'] else ramp[1])
    return s.im

def tile_plaza():
    s = Spr(16, 16)
    st = P['stone']
    s.rect(0, 0, 15, 15, st[1])
    rnd = random.Random(7)
    stones = [(0, 0, 7, 7), (8, 0, 15, 7), (-4, 8, 3, 15), (4, 8, 11, 15), (12, 8, 19, 15)]
    for (x0, y0, x1, y1) in stones:
        for y in range(y0, y1 + 1):
            for x in range(x0, x1 + 1):
                xx = x % 16
                if x in (x0, x1) or y in (y0, y1):
                    continue  # nat
                c = st[3]
                if y == y0 + 1 or x == x0 + 1:
                    c = st[4]
                elif y == y1 - 1 or x == x1 - 1:
                    c = st[2]
                elif rnd.random() < 0.06:
                    c = st[2]
                s.set(xx, y, c)
    return s.im

def tile_water(frame):
    s = Spr(16, 16)
    w = P['water']
    s.rect(0, 0, 15, 15, w[2])
    rnd = random.Random(11)
    for _ in range(12):
        x, y = rnd.randrange(16), rnd.randrange(16)
        s.set(x, y, w[1])
    waves = [(2, 3), (9, 6), (4, 11), (12, 13)]
    for (x, y) in waves:
        x = (x + frame * 2) % 16
        s.set(x, y, w[3]); s.set((x + 1) % 16, y - 1, w[3]); s.set((x + 2) % 16, y - 1, w[4]); s.set((x + 3) % 16, y, w[3])
    return s.im

def tile_sand(seed):
    s = Spr(16, 16)
    rnd = random.Random(seed)
    sd = P['sand']
    s.rect(0, 0, 15, 15, sd[2])
    for _ in range(18):
        s.set(rnd.randrange(16), rnd.randrange(16), sd[1] if rnd.random() < 0.6 else sd[3])
    return s.im

# ---------- LINTASAN LARI (lebar 32px) ----------
def track_color(x, y, rnd):
    t = P['track']
    r = rnd.random()
    return t[1] if r < 0.08 else (t[3] if r < 0.13 else t[2])

def track_straight(horizontal=True):
    s = Spr(16, 32) if horizontal else Spr(32, 16)
    rnd = random.Random(5)
    for a in range(16):
        for b in range(32):
            x, y = (a, b) if horizontal else (b, a)
            if b in (0, 31):
                c = P['white'][2]
            elif b in (1, 30):
                c = P['track'][1]
            elif b in (15, 16) and a < 8:
                c = P['white'][2]
            else:
                c = track_color(x, y, rnd)
            s.set(x, y, c)
    return s.im

def track_corner(which):
    """which: nw/ne/sw/se = posisi pusat lengkungan (kotak 48x48)"""
    s = Spr(48, 48)
    rnd = random.Random(9)
    cx = 0 if 'w' in which else 48
    cy = 0 if 'n' in which else 48
    for y in range(48):
        for x in range(48):
            d = math.hypot(x + 0.5 - cx, y + 0.5 - cy)
            if 16 <= d < 48:
                if d < 17 or d >= 47:
                    c = P['white'][2]
                elif d < 18 or d >= 46:
                    c = P['track'][1]
                elif 31 <= d < 33:
                    ang = math.atan2(abs(y + 0.5 - cy), abs(x + 0.5 - cx))
                    arc = ang * 32
                    c = P['white'][2] if int(arc) % 16 < 8 else track_color(x, y, rnd)
                else:
                    c = track_color(x, y, rnd)
                s.set(x, y, c)
    return s.im

def track_finish():
    s = Spr(16, 32)
    for y in range(32):
        for x in range(16):
            if y in (0, 31):
                c = P['white'][2]
            elif 4 <= x < 12:
                c = P['white'][3] if ((x - 4) // 2 + y // 2) % 2 == 0 else OUTLINE
            else:
                c = P['track'][2]
            s.set(x, y, c)
    return s.im

# =========================================================
#  PROPS
# =========================================================
def prop_tree_big(ramp):
    s = Spr(32, 42)
    w = P['wood']
    for y in range(24, 37):
        for x in range(13, 19):
            s.set(x, y, w[3] if x == 13 else (w[1] if x >= 17 else w[2]))
    s.hline(12, 19, 36, w[1]); s.set(11, 36, w[1]); s.set(20, 36, w[1])
    s.set(15, 30, w[1]); s.set(16, 27, w[1])
    low = [ramp[0], ramp[1], ramp[2], ramp[3]]
    hi = [ramp[1], ramp[2], ramp[3], ramp[4]]
    for (cx, cy, rx, ry, rp) in [(9, 20, 7, 6, low), (23, 20, 7, 6, low), (16, 23, 9, 5, low),
                                 (16, 14, 11, 10, hi), (10, 10, 6, 6, hi), (22, 10, 6, 6, hi), (16, 7, 7, 6, hi)]:
        blob(s, cx, cy, rx, ry, rp)
    rnd = random.Random(2)
    for _ in range(22):  # tekstur daun
        x, y = rnd.randrange(5, 27), rnd.randrange(3, 26)
        c = s.get(x, y)
        if c[3] and s.get(x + 1, y)[3]:
            s.set(x, y, mix(c, 0.8)); s.set(x + 1, y - 1, mix(c, 1.15) if s.get(x + 1, y - 1)[3] else None)
    return finish(s, shadow=(16, 37, 12, 4))

def prop_tree_round():
    s = Spr(24, 34)
    w = P['wood']; L = P['leaf']
    for y in range(18, 29):
        for x in range(10, 14):
            s.set(x, y, w[3] if x == 10 else (w[1] if x == 13 else w[2]))
    s.hline(9, 14, 28, w[1])
    blob(s, 12, 11, 10, 9, [L[1], L[2], L[3], L[4]])
    blob(s, 12, 15, 8, 4, [L[0], L[1], L[2], L[3]], th=(-0.2, 0.3, 0.9))
    blob(s, 12, 9, 8, 7, [L[1], L[2], L[3], L[4]])
    rnd = random.Random(4)
    for _ in range(10):
        x, y = rnd.randrange(5, 19), rnd.randrange(3, 17)
        if s.get(x, y)[3]:
            s.set(x, y, mix(s.get(x, y), 0.8))
    return finish(s, shadow=(12, 29, 9, 3))

def prop_pine():
    s = Spr(18, 36)
    w = P['wood']; L = P['leaf']
    s.rect(8, 26, 9, 31, w[2]); s.vline(9, 26, 31, w[1])
    tiers = [(2, 12, 5), (7, 19, 7), (12, 27, 8)]
    for (ay, by, hw) in reversed(tiers):
        for y in range(ay, by + 1):
            half = (y - ay + 1) / (by - ay + 1) * hw
            for x in range(18):
                dx = x + 0.5 - 9
                if abs(dx) <= half:
                    nx = dx / max(half, 1)
                    v = -0.7 * nx - 0.4 * ((y - ay) / (by - ay) * 2 - 1)
                    s.set(x, y, ramp_pick([L[0], L[1], L[2], L[3]], v, x, y))
    return finish(s, shadow=(9, 32, 7, 2.5))

def prop_bush(flowers=False):
    s = Spr(18, 16)
    L = P['leaf']
    blob(s, 5, 9, 4, 4, [L[0], L[1], L[2], L[3]])
    blob(s, 13, 9, 4, 4, [L[0], L[1], L[2], L[3]])
    blob(s, 9, 7, 6, 5, [L[1], L[2], L[3], L[4]])
    if flowers:
        for (x, y, c) in [(5, 6, 'pink'), (11, 4, 'pink'), (13, 8, 'white'), (7, 9, 'white'), (9, 6, 'pink')]:
            s.set(x, y, P[c][2]); s.set(x + 1, y, P[c][3])
    return finish(s, shadow=(9, 13, 8, 2.5))

def prop_flowers():
    s = Spr(16, 16)
    g = P['grass']
    for (x, y, c) in [(3, 5, 'pink'), (9, 3, 'yellow'), (12, 8, 'white'), (5, 10, 'purple'), (11, 12, 'pink')]:
        s.vline(x, y + 2, y + 4, g[1]); s.set(x - 1, y + 3, g[3])
        for dx, dy in ((1, 0), (-1, 0), (0, 1), (0, -1)):
            s.set(x + dx, y + dy, P[c][2])
        s.set(x, y, P['yellow'][3] if c != 'yellow' else P['orange'][2])
    return s.im

def prop_rock(big=False):
    s = Spr(24 if big else 16, 16)
    st = P['stone']
    if big:
        blob(s, 9, 9, 7, 5, [st[1], st[2], st[3], st[4]])
        blob(s, 16, 11, 5, 3.5, [st[0], st[1], st[2], st[3]])
        s.set(11, 7, st[1]); s.set(12, 8, st[1])
        return finish(s, shadow=(12, 13, 10, 2.5))
    blob(s, 8, 9, 5, 4, [st[1], st[2], st[3], st[4]])
    s.set(9, 8, st[1])
    return finish(s, shadow=(8, 12, 6, 2))

def prop_stump():
    s = Spr(16, 16)
    w = P['wood']
    for y in range(7, 13):
        for x in range(3, 13):
            s.set(x, y, w[1] if x > 10 else (w[3] if x < 5 else w[2]))
    s.vline(7, 8, 12, w[1])
    blob(s, 8, 6, 5, 2.6, [P['sand'][1], P['sand'][2], P['sand'][3], P['sand'][3]])
    s.set(8, 6, w[3]); s.hline(6, 10, 5, P['sand'][1]); s.hline(6, 10, 7, P['sand'][1])
    s.set(2, 12, w[1]); s.set(13, 12, w[1])
    return finish(s, shadow=(8, 13, 7, 2))

def prop_bench(vertical=False):
    w = P['wood']; m = P['metal']
    if not vertical:
        s = Spr(34, 22)
        # sandaran
        for y in (3, 4, 6, 7):
            s.hline(3, 30, y, w[3] if y in (3, 6) else w[2])
        # dudukan
        for y in range(10, 14):
            s.hline(2, 31, y, w[4] if y == 10 else (w[3] if y < 13 else w[2]))
        s.hline(2, 31, 14, w[1])
        for x in (4, 29):
            s.vline(x, 2, 9, m[1]); s.vline(x, 15, 19, m[1])
            s.set(x, 15, m[2])
        s.vline(6, 15, 18, m[0]); s.vline(27, 15, 18, m[0])
        return finish(s, shadow=(17, 18, 15, 3))
    s = Spr(20, 34)
    for x in (3, 4):
        s.vline(x, 3, 30, w[2] if x == 4 else w[3])
    for x in range(7, 14):
        s.vline(x, 2, 31, w[4] if x == 7 else (w[3] if x < 12 else w[2]))
    s.vline(14, 2, 31, w[1])
    for y in (4, 29):
        s.hline(2, 6, y, m[1]); s.hline(15, 17, y + 1, m[0])
    return finish(s, shadow=(10, 30, 8, 3))

def prop_lamp(on=False):
    s = Spr(18, 42)
    m = P['metal']; y_ = P['yellow']
    s.rect(7, 10, 10, 36, m[1]); s.vline(7, 10, 36, m[2]); s.vline(10, 10, 36, m[0])
    s.rect(5, 34, 12, 38, m[1]); s.hline(5, 12, 34, m[2]); s.hline(5, 12, 38, m[0])
    s.rect(4, 3, 13, 10, m[0])
    s.rect(5, 4, 12, 9, y_[3] if on else m[2])
    s.rect(6, 5, 7, 6, P['white'][3] if on else m[3])
    s.vline(8, 4, 9, m[0]); s.vline(9, 4, 9, m[0])
    s.hline(3, 14, 2, m[1]); s.hline(5, 12, 1, m[1]); s.set(8, 0, m[2]); s.set(9, 0, m[2])
    img = finish(s, shadow=(9, 38, 6, 2))
    if on:
        glow = Image.new('RGBA', img.size, (0, 0, 0, 0))
        gp = glow.load()
        for y in range(img.height):
            for x in range(img.width):
                d = math.hypot(x + 0.5 - 9, y + 0.5 - 7)
                if d < 9:
                    gp[x, y] = (255, 230, 140, 70 if d < 6 else 35)
        glow.alpha_composite(img)
        img = glow
    return img

def prop_trash():
    s = Spr(16, 18)
    g = P['green']
    for y in range(5, 16):
        for x in range(3, 13):
            s.set(x, y, g[3] if x < 5 else (g[1] if x > 10 else g[2]))
    s.hline(3, 12, 15, g[0])
    blob(s, 8, 4, 6, 2.2, [g[1], g[2], g[3], g[3]])
    s.hline(5, 10, 4, g[0])
    s.rect(6, 9, 9, 11, P['white'][2]); s.set(7, 10, g[2]); s.set(8, 10, g[2])
    return finish(s, shadow=(8, 15, 7, 2))

def prop_fence(vertical=False):
    w = P['wood']
    s = Spr(16, 18)
    if not vertical:
        for y in (7, 12):
            s.hline(0, 15, y, w[3]); s.hline(0, 15, y + 1, w[2])
        for px in (3, 11):
            for y in range(3, 16):
                s.set(px, y, w[4]); s.set(px + 1, y, w[3]); s.set(px + 2, y, w[2])
            s.set(px + 1, 2, w[4])
        img = finish(s)
        # buang outline di tepi kiri/kanan agar tile menyambung
        p = img.load()
        for y in range(18):
            for x in (0, 15):
                if p[x, y][:3] == mix(hexc(w[3]), 0.42)[:3] or p[x, y][:3] == mix(hexc(w[2]), 0.42)[:3]:
                    pass
        return img
    for y in range(0, 18):
        s.set(7, y, w[3]); s.set(8, y, w[2])
    s.rect(5, 3, 10, 14, w[2]); s.vline(5, 3, 14, w[4]); s.vline(10, 3, 14, w[1]); s.hline(5, 10, 3, w[4])
    return finish(s)

def prop_sign():
    s = Spr(26, 26)
    w = P['wood']
    for x in (5, 19):
        s.rect(x, 10, x + 1, 23, w[2]); s.vline(x + 1, 10, 23, w[1])
    s.rect(2, 3, 23, 14, w[1])
    s.rect(3, 4, 22, 13, w[3])
    s.hline(3, 22, 4, w[4]); s.hline(3, 22, 9, w[2])
    s.set(4, 5, w[1]); s.set(21, 5, w[1]); s.set(4, 12, w[1]); s.set(21, 12, w[1])
    return finish(s, shadow=(13, 23, 10, 2))

def prop_swing():
    s = Spr(50, 38)
    m = P['red']; ch = P['metal']
    s.hline(4, 45, 3, m[3]); s.hline(4, 45, 4, m[2]); s.hline(4, 45, 5, m[1])
    for i in range(30):
        y = 5 + i
        s.set(5 - i // 6, y, m[2]); s.set(6 - i // 6, y, m[1])
        s.set(44 + i // 6, y, m[2]); s.set(45 + i // 6, y, m[1])
        s.set(10 + i // 10, y, m[1]) if i < 0 else None
    for sx in (14, 30):
        for y in range(6, 25, 2):
            s.set(sx, y, ch[2]); s.set(sx + 6, y, ch[2])
            s.set(sx, y + 1, ch[1]); s.set(sx + 6, y + 1, ch[1])
        s.rect(sx - 1, 25, sx + 7, 26, P['yellow'][2]); s.hline(sx - 1, sx + 7, 27, P['yellow'][1])
    return finish(s, shadow=(25, 35, 22, 3))

def prop_slide():
    s = Spr(34, 42)
    b = P['blue']; y_ = P['yellow']; m = P['metal']
    # tangga
    for x in (4, 9):
        s.vline(x, 8, 36, m[2])
    for y in range(11, 36, 4):
        s.hline(4, 9, y, m[1])
    # platform
    s.rect(3, 6, 14, 9, b[2]); s.hline(3, 14, 6, b[3]); s.hline(3, 14, 9, b[1])
    for x in (3, 14):
        s.vline(x, 1, 6, b[1])
    s.hline(3, 14, 1, b[2])
    # perosotan
    for i in range(26):
        x = 14 + int(i * 0.72)
        y = 7 + i
        for k in range(6):
            c = y_[3] if k == 0 else (y_[1] if k == 5 else y_[2])
            s.set(x + k, y, c)
    s.rect(30, 33, 33, 34, y_[2])
    return finish(s, shadow=(18, 38, 15, 3))

def prop_fountain(frame):
    s = Spr(50, 44)
    st = P['stone']; w = P['water']
    blob(s, 25, 28, 23, 12, [st[1], st[2], st[3], st[4]])
    for y in range(28, 41):
        for x in range(50):
            nx = (x + 0.5 - 25) / 23
            if abs(nx) <= 1:
                yb = 28 + 12 * math.sqrt(max(0, 1 - nx * nx))
                if 28 <= y <= yb + 3 and y > 28 + 12 * math.sqrt(max(0, 1 - nx * nx)) - 0.5:
                    s.set(x, y, st[1] if nx > 0.3 else st[2])
    blob(s, 25, 27, 19, 8.5, [w[1], w[2], w[2], w[3]])
    rnd = random.Random(20 + frame)
    for _ in range(9):
        x, y = rnd.randrange(10, 40), rnd.randrange(22, 33)
        nx, ny = (x - 25) / 18, (y - 27) / 8
        if nx * nx + ny * ny < 0.85:
            s.set(x, y, w[4]); s.set(x + 1, y, w[3])
    s.rect(22, 12, 28, 26, st[2]); s.vline(22, 12, 26, st[3]); s.vline(28, 12, 26, st[1])
    blob(s, 25, 12, 7, 2.6, [st[1], st[2], st[3], st[4]])
    blob(s, 25, 11, 5, 1.6, [w[2], w[3], w[3], w[4]])
    s.vline(25, 3, 10, w[4]); s.vline(24, 4, 9, w[3])
    drops = [(19, 9), (31, 9), (17, 15), (33, 15), (16, 21), (34, 21)] if frame == 0 else \
            [(20, 7), (30, 7), (18, 12), (32, 12), (16, 18), (34, 18)]
    for (x, y) in drops:
        s.set(x, y, w[3]); s.set(x, y + 1, w[4])
    s.set(23, 2, w[4]); s.set(26, 2, w[3]); s.set(25, 1, w[4])
    return finish(s)

def prop_pond():
    s = Spr(66, 44)
    sd = P['sand']; w = P['water']
    for (cx, cy, rx, ry) in [(33, 22, 30, 17), (20, 20, 16, 13), (46, 24, 17, 14)]:
        blob(s, cx, cy, rx, ry, [sd[1], sd[2], sd[2], sd[3]])
    for (cx, cy, rx, ry) in [(33, 22, 27, 14), (20, 20, 13, 10), (46, 24, 14, 11)]:
        for y in range(44):
            for x in range(66):
                nx, ny = (x + 0.5 - cx) / rx, (y + 0.5 - cy) / ry
                if nx * nx + ny * ny <= 1:
                    s.set(x, y, w[1] if ny < -0.55 else w[2])
    rnd = random.Random(3)
    for _ in range(8):
        x, y = rnd.randrange(14, 54), rnd.randrange(16, 32)
        if s.get(x, y)[:3] == hexc(w[2])[:3]:
            s.hline(x, x + 2, y, w[3]); s.set(x + 1, y - 1, w[4])
    for (x, y) in [(22, 25), (44, 18)]:
        blob(s, x, y, 3.5, 2.2, [P['green'][1], P['green'][2], P['green'][3], P['green'][3]])
        s.set(x + 1, y, P['green'][0])
    s.set(23, 24, P['pink'][2]); s.set(24, 24, P['pink'][3])
    for (x, y) in [(7, 13), (9, 11), (58, 30), (56, 32)]:
        s.vline(x, y, y + 4, P['grass'][1]); s.set(x, y - 1, P['wood'][2]); s.set(x, y - 2, P['wood'][2])
    return finish(s)

def prop_picnic():
    s = Spr(34, 30)
    w = P['wood']
    s.rect(3, 4, 30, 6, w[1]); s.hline(3, 30, 4, w[2])
    s.rect(2, 8, 31, 16, w[3]); s.hline(2, 31, 8, w[4]); s.hline(2, 31, 12, w[2]); s.hline(2, 31, 16, w[1])
    for x in (6, 27):
        s.vline(x, 17, 21, w[1])
    s.rect(3, 22, 30, 24, w[3]); s.hline(3, 30, 22, w[4]); s.hline(3, 30, 25, w[1])
    return finish(s, shadow=(17, 25, 15, 3))

def prop_flag(frame):
    s = Spr(18, 34)
    m = P['metal']; r = P['red']
    s.vline(3, 2, 30, m[2]); s.vline(4, 2, 30, m[1])
    s.set(3, 1, P['yellow'][2]); s.set(4, 1, P['yellow'][1])
    for y in range(3, 13):
        length = 12 - abs(y - 7.5) * 1.4
        off = int(round(math.sin((y + frame * 3) * 0.7)))
        for x in range(5, 5 + int(length)):
            xx = x + (off if x > 8 else 0)
            s.set(xx, y, r[3] if y < 6 else (r[1] if y > 10 else r[2]))
    s.rect(1, 30, 6, 31, m[1])
    return finish(s, shadow=(4, 31, 4, 1.5))

# ---------- POS KUIS ----------
QMARK = ["..###..", ".#...#.", ".....#.", "....#..", "...#...", "...#...", ".......", "...#..."]
CHECK = [".......#", "......##", "#....##.", "##..##..", ".####...", "..##...."]
LOCK = ["..###..", ".#...#.", ".#...#.", "#######", "#######", "###.###", "###.###", "#######"]
STATE = {'idle': 'blue', 'active': 'yellow', 'done': 'green', 'locked': 'gray'}

def stamp(s, art, x0, y0, c):
    for j, row in enumerate(art):
        for i, ch in enumerate(row):
            if ch == '#':
                s.set(x0 + i, y0 + j, c)

def prop_quiz_post(state):
    s = Spr(34, 50)
    c = P[STATE[state]]; w = P['wood']; st = P['stone']
    # alas batu
    blob(s, 17, 44, 13, 4, [st[1], st[2], st[3], st[4]])
    s.hline(6, 28, 47, st[1]); s.hline(8, 26, 48, st[0])
    # tiang
    s.rect(15, 22, 18, 44, w[2]); s.vline(15, 22, 44, w[3]); s.vline(18, 22, 44, w[1])
    # papan angka (kosong, angka digambar dari kode)
    s.rect(10, 27, 23, 34, P['white'][2]); s.hline(10, 23, 27, P['white'][3]); s.hline(10, 23, 34, P['white'][1])
    # papan bulat soal
    for y in range(3, 24):
        for x in range(3, 31):
            dx = (x + 0.5 - 17) / 14; dy = (y + 0.5 - 13) / 10.5
            if dx * dx + dy * dy <= 1:
                inner = dx * dx * 1.35 + dy * dy * 1.45 <= 1
                if inner:
                    s.set(x, y, P['white'][2] if dy > 0.1 or dx > 0.3 else P['white'][3])
                else:
                    v = -0.6 * dx - 0.8 * dy
                    s.set(x, y, ramp_pick([c[0], c[1], c[2], c[3]], v + 0.2, x, y))
    if state == 'done':
        stamp(s, CHECK, 13, 10, P['green'][1])
    elif state == 'locked':
        stamp(s, LOCK, 14, 9, P['gray'][1]); s.set(17, 14, P['gray'][3])
    else:
        stamp(s, QMARK, 14, 9, c[1] if state == 'idle' else P['orange'][1])
    if state == 'active':
        for (x, y) in [(2, 3), (31, 5), (1, 18), (32, 20)]:
            s.set(x, y, P['yellow'][3])
            for dx, dy in ((1, 0), (-1, 0), (0, 1), (0, -1)):
                s.set(x + dx, y + dy, P['yellow'][2])
    img = finish(s)
    if state == 'active':
        glow = Image.new('RGBA', img.size, (0, 0, 0, 0))
        gp = glow.load()
        for y in range(img.height):
            for x in range(img.width):
                d = math.hypot((x + 0.5 - 17) / 16.5, (y + 0.5 - 13) / 12.5)
                if d < 1:
                    gp[x, y] = (255, 214, 102, 60)
        glow.alpha_composite(img)
        img = glow
    return img

def prop_quiz_marker(state):
    s = Spr(36, 18)
    c = P[STATE[state]]
    for y in range(18):
        for x in range(36):
            dx = (x + 0.5 - 18) / 17; dy = (y + 0.5 - 9) / 8.4
            d = dx * dx + dy * dy
            if d <= 1:
                if d > 0.72:
                    col = hexc(c[2]) if dy < 0.2 else hexc(c[1])
                    s.set(x, y, col)
                elif d > 0.6:
                    s.set(x, y, hexc(c[3]))
                else:
                    r, g, b, _ = hexc(c[2])
                    s.set(x, y, (r, g, b, 70))
    # garis putus di dalam
    for k in range(0, 360, 30):
        a = math.radians(k)
        x = 18 + math.cos(a) * 10; y = 9 + math.sin(a) * 4.8
        s.set(x, y, hexc(c[3], 200))
    return s.im

# ---------- BINTANG ----------
def star_poly(cx, cy, R, r, sx=1.0):
    pts = []
    for i in range(10):
        a = -math.pi / 2 + i * math.pi / 5
        rad = R if i % 2 == 0 else r
        pts.append((cx + math.cos(a) * rad * sx, cy + math.sin(a) * rad))
    return pts

def prop_star(frame=0, size=16):
    s = Spr(size, size)
    sx = [1.0, 0.65, 0.18, 0.65][frame]
    tmp = Image.new('RGBA', (size, size), (0, 0, 0, 0))
    d = ImageDraw.Draw(tmp)
    c = size / 2
    d.polygon(star_poly(c - 0.5, c, size * 0.44, size * 0.2, sx), fill=hexc(P['yellow'][2]))
    tp = tmp.load()
    y_ = P['yellow']
    for y in range(size):
        for x in range(size):
            if tp[x, y][3]:
                v = -0.6 * (x - c) / c - 0.8 * (y - c) / c
                s.set(x, y, ramp_pick([y_[1], y_[2], y_[2], y_[3]], v, x, y, th=(-0.5, 0.0, 0.5)))
    if frame != 2:
        s.set(int(c - 2), int(c - 2), P['white'][3])
    return finish(s)

# =========================================================
#  KARAKTER (16x24, 4 arah x 4 frame)
# =========================================================
FRONT = [
    "......OOOO......", "....OOHHHHOO....", "...OHHLLHHHHO...", "..OHHLHHHHHHHO..",
    "..OHHHHHHHRRhO..", ".OHHHHHHHHHHHhO.", ".OHHSHHHHSHHhhO.", ".OHSSSSSSSSSShO.",
    ".OHSSESSSSESShO.", ".OHSSESSSSESShO.", ".OhSKSSSSSSKSsO.", "..OSSSSMMSSSsO..",
    "...OOSSSSSSOO...", "....OWWTTWWO....", "...OWWWTTWWWO...", "..OSWWWTTWWwSO..",
    "..OSWWWTTWWwSO..", "..OsWWWWWWWwsO..", "...OPPPPPPPPO...", "...OPPPPPPPpO...",
]
FRONT_GIRL = {
    5: "OHHHHHHHHHHHHHhO", 6: "OHHHSHHHHSHHHhhO", 7: "OHHSSSSSSSSSShhO",
    8: "OHHSSESSSSESShhO", 9: "OHHSSESSSSESShhO", 10: "OHhSKSSSSSSKShhO",
    11: "OHhOSSSMMSSSOhhO", 12: ".OhOOSSSSSSOOhO.", 13: ".OO.OWWTTWWO.OO.",
    18: "..OPPPPPPPPPPO..", 19: "..OPPPPPPPPPpO..",
}
BACK = [
    "......OOOO......", "....OOHHHHOO....", "...OHHLLHHHHO...", "..OHHLHHHHHHHO..",
    "..OHHHHHHHRRhO..", ".OHHHHHHHHHHHhO.", ".OHHHHHHHHHHhhO.", ".OHHHHHHHHHHHhO.",
    ".OHHHHHHHHHHHhO.", ".OHHHHHHHHHHHhO.", ".OhHHHHHHHHHHhO.", "..OhHHHHHHHHhO..",
    "...OOSSSSSSOO...", "....OAAAAAAO....", "...OWAAAAAAWO...", "..OSWAAAAAAwSO..",
    "..OSWAaaaaAwSO..", "..OsWOOOOOOwsO..", "...OPPPPPPPPO...", "...OPPPPPPPpO...",
]
BACK_NOBAG = {13: "....OWWWWWWO....", 14: "...OWWWWWWWWO...", 15: "..OSWWWWWWWwSO..",
              16: "..OSWWWWWWWwSO..", 17: "..OsWWWWWWWwsO.."}
BACK_GIRL = {5: "OHHHHHHHHHHHHHhO", 6: "OHHHHHHHHHHHHhhO", 7: "OHHHHHHHHHHHHhhO",
             8: "OHHHHHHHHHHHHhhO", 9: "OHHHHHHHHHHHHhhO", 10: "OHhHHHHHHHHHHhhO",
             11: "OHhHHHHHHHHHHhhO", 12: ".OhHHHHHHHHHHhO.", 13: "..OHHHHHHHHHhO..",
             18: "..OPPPPPPPPPPO..", 19: "..OPPPPPPPPPpO.."}
SIDE = [
    "......OOOO......", "....OOHHHHOO....", "...OHHLLHHHHO...", "..OHHLHHHHHHHO..",
    "..OHHHHHHHHHHHO.", ".OHHHHHHHHHHHHO.", ".OHHHHHHHSHSSSO.", ".OhHHHHHSSSSSSO.",
    ".OhHHHHSSSSSESO.", ".OhHHSsSSSSSESO.", ".OhhHSSSSSSKSSO.", "..OhSSSSSSSMSO..",
    "...OOSSSSSSOO...", "....OAWWWTWO....", "...OAAWWWWWWO...", "...OAAWWSWWwO...",
    "...OAaWWSWWwO...", "...OOOWWsWWwO...", "....OPPPPPPO....", "....OPPPPPpO....",
]
SIDE_NOBAG = {13: "....OWWWWTWO....", 14: "...OWWWWWWWWO...", 15: "...OWWWWSWWwO...",
              16: "...OWWWWSWWwO...", 17: "...OWWWWsWWwO..."}
SIDE_GIRL = {4: "..OHHHHHHHRRHO..", 5: ".OHHHHHHHHHHHHO.", 10: ".OhhHSSSSSSKSSO.",
             11: ".OHhHSSSSSSMSO..", 12: ".OHhOSSSSSSOO...", 13: ".OHHOAWWWTWO....",
             14: "..OHAAWWWWWWO...",
             18: "...OPPPPPPPPO...", 19: "...OPPPPPPPpO..."}

def legs_front(frame, girl):
    up = 'S' if girl else 'P'
    mid = 'W' if girl else 'P'
    rows = [list("." * 16) for _ in range(4)]
    for (x0, lifted) in ((4, frame == 1), (9, frame == 3)):
        seq = [up, 'B', 'O'] if lifted else [up, mid, 'B', 'O']
        for j, c in enumerate(seq):
            if c == 'O':
                for k in range(4):
                    rows[j][x0 + k] = 'O'
            else:
                rows[j][x0] = 'O'; rows[j][x0 + 3] = 'O'
                rows[j][x0 + 1] = c; rows[j][x0 + 2] = c if c != up or girl else ('P' if not girl else c)
    if not girl:
        for j in range(4):
            for x0 in (4, 9):
                if rows[j][x0 + 2] == 'P' and j < 2:
                    rows[j][x0 + 2] = 'p'
    return ["".join(r) for r in rows]

def legs_side(frame, girl):
    up = 'S' if girl else 'P'
    mid = 'W' if girl else 'P'
    if frame in (0, 2):
        return [".....O" + up * 4 + "O.....", ".....O" + mid * 4 + "O.....",
                ".....OBBBBBO....", ".....OOOOOOO...."]
    if frame == 1:
        return ["....O" + up * 2 + "O.O" + up * 2 + "O...", "...O" + mid * 2 + "O...O" + mid * 2 + "O..",
                "...OBBO...OBBBO.", "...OOOO...OOOOO."]
    return ["....O" + up * 2 + "OO" + up * 2 + "O....", "....O" + mid * 2 + "OO" + mid * 2 + "O....",
            "....OBBOOBBBO...", "....OOOOOOOOO..."]

def build_char(cfg):
    girl = cfg.get('girl', False)
    nobag = cfg.get('nobag', False)
    skin, skin_s = cfg['skin']
    hair, hair_s = cfg['hair']
    bag = P[cfg.get('bag', 'blue')]
    ribbon = cfg.get('ribbon')
    shirt = cfg.get('shirt', ('#f4f6fb', '#c9cfe0'))
    tie = cfg.get('tie', '#2c3a7a')
    pants = cfg.get('pants', ('#2c3a7a', '#1f2a5c'))
    pal = {
        'O': OUTLINE, 'E': OUTLINE, 'H': hair, 'h': hair_s,
        'L': mix(hexc(hair), 1.35) if cfg.get('hijab') else mix(hexc(hair), 1.28),
        'R': P[ribbon][2] if ribbon else hair, 'S': skin, 's': skin_s,
        'K': '#f2a0a0', 'M': '#a0453d', 'W': shirt[0], 'w': shirt[1], 'T': tie,
        'P': pants[0], 'p': pants[1], 'B': '#4a3a35', 'A': bag[2], 'a': bag[1],
    }
    if not ribbon:
        pal['R'] = hair
    if cfg.get('hijab'):
        pal['h'] = hair_s
    # mata dengan kilau
    def make(base, over, legs):
        rows = list(base)
        for k, v in over.items():
            rows[k] = v
        rows = rows[:20] + legs
        s = Spr(16, 24)
        for y, row in enumerate(rows):
            assert len(row) == 16, (cfg['name'], y, row, len(row))
            for x, ch in enumerate(row):
                if ch != '.':
                    s.set(x, y, pal[ch])
        return s

    sheet = Image.new('RGBA', (64, 96), (0, 0, 0, 0))
    for f in range(4):
        # bawah (depan)
        over = dict(FRONT_GIRL) if girl else {}
        spr = make(FRONT, over, legs_front(f, girl))
        spr.set(5, 8, '#ffffff'); spr.set(10, 8, '#ffffff')
        if girl:
            spr.set(5, 8, '#ffffff'); spr.set(10, 8, '#ffffff')
        sheet.alpha_composite(spr.im, (f * 16, 0))
        # kanan
        over = {}
        if nobag:
            over.update(SIDE_NOBAG)
        if girl:
            over.update(SIDE_GIRL)
            if nobag:
                over[13] = ".OHHOWWWWTWO...."; over[14] = "..OHWWWWWWWWO..."
        sr = make(SIDE, over, legs_side(f, girl))
        sr.set(12, 8, '#ffffff')
        # arah kiri = cermin
        sheet.alpha_composite(sr.im.transpose(Image.FLIP_LEFT_RIGHT), (f * 16, 24))
        sheet.alpha_composite(sr.im, (f * 16, 48))
        # atas (belakang)
        over = {}
        if nobag:
            over.update(BACK_NOBAG)
        if girl:
            over.update(BACK_GIRL)
            if nobag:
                over[13] = "..OHHHHHHHHHhO.."
        spr = make(BACK, over, legs_front(f, girl))
        sheet.alpha_composite(spr.im, (f * 16, 72))
    return sheet

SKINS = [('#f7d2b0', '#e0a984'), ('#eebf95', '#d29a6c'), ('#d9a273', '#b67d52'), ('#a8724a', '#875535')]
HAIRS = {'black': ('#3a3142', '#251e2d'), 'darkbrown': ('#5a3a2e', '#3e271f'),
         'brown': ('#8a5a3c', '#663f2a'), 'hijab': ('#f4f6fb', '#c9cfe0'),
         'hijab_blue': ('#9fc7ef', '#6f9fd1'), 'gray': ('#9aa0ad', '#70778a')}
CHARS = [
    dict(name='siswa_putra_1', skin=SKINS[0], hair=HAIRS['black'], bag='blue'),
    dict(name='siswa_putra_2', skin=SKINS[2], hair=HAIRS['black'], bag='red'),
    dict(name='siswa_putra_3', skin=SKINS[1], hair=HAIRS['brown'], bag='green'),
    dict(name='siswa_putra_4', skin=SKINS[3], hair=HAIRS['darkbrown'], bag='orange'),
    dict(name='siswa_putri_1', skin=SKINS[1], hair=HAIRS['darkbrown'], bag='purple', girl=True, ribbon='pink'),
    dict(name='siswa_putri_2', skin=SKINS[0], hair=HAIRS['black'], bag='yellow', girl=True, ribbon='red'),
    dict(name='siswa_putri_hijab_1', skin=SKINS[2], hair=HAIRS['hijab'], bag='pink', girl=True, hijab=True),
    dict(name='siswa_putri_hijab_2', skin=SKINS[3], hair=HAIRS['hijab_blue'], bag='teal', girl=True, hijab=True),
    dict(name='guru_pria', skin=SKINS[1], hair=HAIRS['gray'], nobag=True,
         shirt=('#b5703f', '#8a4f2c'), tie='#e3b45e', pants=('#3d3f4f', '#2b2d3a')),
    dict(name='guru_wanita', skin=SKINS[1], hair=HAIRS['hijab_blue'], nobag=True, girl=True, hijab=True,
         shirt=('#3f9e8c', '#2c7466'), tie='#f2c94c', pants=('#3d3f4f', '#2b2d3a')),
]

def char_shadow():
    s = Image.new('RGBA', (16, 6), (0, 0, 0, 0))
    p = s.load()
    for y in range(6):
        for x in range(16):
            nx, ny = (x + 0.5 - 8) / 6.5, (y + 0.5 - 3) / 2.6
            if nx * nx + ny * ny <= 1:
                p[x, y] = (24, 30, 40, 90)
    return s

# =========================================================
#  IKON UI & EMOTE (16x16)
# =========================================================
def icon_base():
    return Image.new('RGBA', (16, 16), (0, 0, 0, 0))

def finish_icon(img):
    s = Spr(16, 16); s.im = img; s.px = img.load()
    outline(s, OUTLINE)
    return s.im

def shade_fill(img, ramp):
    p = img.load()
    for y in range(16):
        for x in range(16):
            if p[x, y][3] and p[x, y][:3] == (255, 0, 255):
                v = -0.6 * (x - 8) / 8 - 0.8 * (y - 8) / 8
                p[x, y] = hexc(ramp_pick(ramp, v, x, y, th=(-0.6, -0.05, 0.6)))
    return img

MAG = (255, 0, 255, 255)

def ic_star():
    return prop_star(0, 16)

def ic_heart():
    im = icon_base(); p = im.load()
    for y in range(16):
        for x in range(16):
            X = (x + 0.5 - 8) / 6.4; Y = -(y + 0.5 - 8.3) / 6.4
            if (X * X + Y * Y - 1) ** 3 - X * X * Y ** 3 <= 0:
                p[x, y] = MAG
    shade_fill(im, [P['red'][1], P['red'][2], P['red'][2], P['red'][3]])
    p[5, 5] = hexc(P['white'][3])
    return finish_icon(im)

def ic_check():
    im = icon_base(); d = ImageDraw.Draw(im)
    d.ellipse((1, 1, 14, 14), fill=hexc(P['green'][2]))
    d.line([(4, 8), (7, 11), (12, 4)], fill=hexc(P['white'][3]), width=2)
    return finish_icon(im)

def ic_cross():
    im = icon_base(); d = ImageDraw.Draw(im)
    d.ellipse((1, 1, 14, 14), fill=hexc(P['red'][2]))
    d.line([(5, 5), (10, 10)], fill=hexc(P['white'][3]), width=2)
    d.line([(10, 5), (5, 10)], fill=hexc(P['white'][3]), width=2)
    return finish_icon(im)

def ic_lock():
    im = icon_base(); d = ImageDraw.Draw(im)
    d.arc((4, 1, 11, 10), 180, 360, fill=hexc(P['metal'][2]), width=2)
    d.line([(4, 5), (4, 7)], fill=hexc(P['metal'][2]), width=2)
    d.line([(10, 5), (10, 7)], fill=hexc(P['metal'][2]), width=2)
    d.rectangle((2, 7, 13, 14), fill=hexc(P['yellow'][2]))
    d.rectangle((2, 7, 13, 8), fill=hexc(P['yellow'][3]))
    d.rectangle((7, 10, 8, 12), fill=hexc(P['yellow'][0]))
    return finish_icon(im)

def ic_sound(on=True):
    im = icon_base(); d = ImageDraw.Draw(im)
    d.polygon([(1, 6), (4, 6), (8, 2), (8, 13), (4, 9), (1, 9)], fill=hexc(P['white'][2]))
    if on:
        d.arc((6, 4, 12, 11), 300, 60, fill=hexc(P['white'][2]), width=1)
        d.arc((6, 1, 15, 14), 300, 60, fill=hexc(P['white'][2]), width=1)
    else:
        d.line([(10, 5), (14, 10)], fill=hexc(P['red'][2]), width=2)
        d.line([(14, 5), (10, 10)], fill=hexc(P['red'][2]), width=2)
    return finish_icon(im)

def ic_fullscreen():
    im = icon_base(); d = ImageDraw.Draw(im); c = hexc(P['white'][2])
    for (a, b, cc) in [((2, 2), (6, 2), (2, 6)), ((13, 2), (9, 2), (13, 6)), ((2, 13), (6, 13), (2, 9)), ((13, 13), (9, 13), (13, 9))]:
        d.line([b, a, cc], fill=c, width=2)
    return finish_icon(im)

def ic_exit():
    im = icon_base(); d = ImageDraw.Draw(im)
    d.rectangle((2, 1, 9, 14), fill=hexc(P['wood'][3]))
    d.rectangle((3, 2, 8, 13), fill=hexc(P['wood'][2]))
    d.point((7, 8), fill=hexc(P['yellow'][2]))
    d.line([(9, 8), (14, 8)], fill=hexc(P['red'][2]), width=2)
    d.polygon([(12, 5), (15, 8), (12, 11)], fill=hexc(P['red'][2]))
    return finish_icon(im)

def ic_trophy():
    im = icon_base(); d = ImageDraw.Draw(im)
    d.arc((0, 2, 5, 8), 90, 270, fill=MAG, width=1)
    d.arc((10, 2, 15, 8), 270, 90, fill=MAG, width=1)
    d.polygon([(3, 1), (12, 1), (12, 6), (10, 9), (5, 9), (3, 6)], fill=MAG)
    d.rectangle((7, 9, 8, 11), fill=MAG)
    d.rectangle((4, 12, 11, 14), fill=hexc(P['wood'][2]))
    shade_fill(im, [P['yellow'][1], P['yellow'][2], P['yellow'][2], P['yellow'][3]])
    return finish_icon(im)

def ic_bulb():
    im = icon_base(); d = ImageDraw.Draw(im)
    d.ellipse((3, 0, 12, 9), fill=MAG)
    d.rectangle((5, 8, 10, 10), fill=MAG)
    shade_fill(im, [P['yellow'][1], P['yellow'][2], P['yellow'][3], P['white'][3]])
    d.rectangle((5, 11, 10, 13), fill=hexc(P['metal'][2]))
    d.line([(5, 12), (10, 12)], fill=hexc(P['metal'][1]))
    d.rectangle((6, 14, 9, 14), fill=hexc(P['metal'][1]))
    return finish_icon(im)

def text_icon(art, color, bg):
    im = icon_base(); d = ImageDraw.Draw(im)
    d.ellipse((1, 1, 14, 14), fill=hexc(P[bg][2]))
    d.arc((2, 2, 13, 13), 200, 290, fill=hexc(P[bg][3]))
    s = Spr(16, 16); s.im = im; s.px = im.load()
    h = len(art); w = len(art[0])
    stamp(s, art, 8 - w // 2, 8 - h // 2, color)
    return finish_icon(s.im)

Q_ART = [".###.", "#...#", "...#.", "..#..", "..#..", ".....", "..#.."]
EX_ART = ["#", "#", "#", "#", ".", "#"]

def ic_smile():
    im = icon_base(); d = ImageDraw.Draw(im)
    d.ellipse((1, 1, 14, 14), fill=MAG)
    shade_fill(im, [P['yellow'][1], P['yellow'][2], P['yellow'][2], P['yellow'][3]])
    d.rectangle((5, 5, 5, 7), fill=hexc(OUTLINE)); d.rectangle((10, 5, 10, 7), fill=hexc(OUTLINE))
    d.line([(4, 9), (5, 11), (10, 11), (11, 9)], fill=hexc(OUTLINE))
    d.point((3, 9), fill=hexc('#f2a0a0')); d.point((12, 9), fill=hexc('#f2a0a0'))
    return finish_icon(im)

def ic_party():
    im = icon_base(); d = ImageDraw.Draw(im)
    d.polygon([(1, 14), (5, 3), (12, 10)], fill=MAG)
    shade_fill(im, [P['purple'][1], P['purple'][2], P['purple'][2], P['purple'][3]])
    d.line([(3, 9), (8, 12)], fill=hexc(P['yellow'][2])); d.line([(4, 6), (10, 10)], fill=hexc(P['yellow'][2]))
    for (x, y, c) in [(9, 1, 'red'), (13, 3, 'blue'), (14, 7, 'green'), (11, 0, 'yellow'), (8, 4, 'pink')]:
        d.point((x, y), fill=hexc(P[c][2]))
    return finish_icon(im)

def ic_clock():
    im = icon_base(); d = ImageDraw.Draw(im)
    d.ellipse((1, 1, 14, 14), fill=hexc(P['white'][2]))
    d.arc((1, 1, 14, 14), 0, 360, fill=hexc(P['blue'][2]))
    d.line([(8, 4), (8, 8), (11, 8)], fill=hexc(OUTLINE))
    return finish_icon(im)

def ic_user():
    im = icon_base(); d = ImageDraw.Draw(im)
    d.ellipse((5, 1, 10, 6), fill=hexc(P['white'][2]))
    d.pieslice((2, 8, 13, 19), 180, 360, fill=hexc(P['blue'][2]))
    return finish_icon(im)

def ic_drop():
    im = icon_base(); d = ImageDraw.Draw(im)
    d.polygon([(8, 1), (12, 8), (4, 8)], fill=MAG)
    d.ellipse((4, 5, 12, 13), fill=MAG)
    shade_fill(im, [P['water'][1], P['water'][2], P['water'][3], P['water'][4]])
    return finish_icon(im)

def ic_coin():
    im = icon_base(); d = ImageDraw.Draw(im)
    d.ellipse((2, 1, 13, 14), fill=MAG)
    shade_fill(im, [P['yellow'][1], P['yellow'][2], P['yellow'][2], P['yellow'][3]])
    d.rectangle((7, 4, 8, 11), fill=hexc(P['yellow'][1]))
    return finish_icon(im)

def emote(icon):
    im = Image.new('RGBA', (22, 24), (0, 0, 0, 0))
    d = ImageDraw.Draw(im)
    d.rounded_rectangle((1, 1, 20, 19), radius=5, fill=hexc('#ffffff'))
    d.polygon([(8, 19), (13, 19), (10, 22)], fill=hexc('#ffffff'))
    s = Spr(22, 24); s.im = im; s.px = im.load()
    outline(s, OUTLINE)
    small = icon
    s.im.alpha_composite(small, (3, 2))
    return s.im

# =========================================================
#  BUILD
# =========================================================
def main():
    import shutil
    if os.path.exists(OUT):
        shutil.rmtree(OUT)

    # tiles
    for i in range(4):
        save(tile_grass(10 + i), f'tiles/rumput_{i + 1}.png')
    save(tile_grass(31, flowers=True), 'tiles/rumput_bunga.png')
    save(tile_grass(32, tall=True), 'tiles/rumput_tinggi.png')
    save(tile_plaza(), 'tiles/paving_batu.png')
    save(tile_sand(5), 'tiles/pasir.png')
    for f in range(2):
        save(tile_water(f), f'tiles/air_{f + 1}.png', {'anim': 'air', 'frame': f})
    kinds = ['nw', 'n', 'ne', 'w', 'c', 'e', 'sw', 's', 'se', 'inw', 'ine', 'isw', 'ise']
    for k in kinds:
        save(path_tile(k, P['dirt']), f'tiles/jalan_tanah/{k}.png')
    save(track_straight(True), 'tiles/lintasan/lurus_horizontal.png')
    save(track_straight(False), 'tiles/lintasan/lurus_vertikal.png')
    for k in ('nw', 'ne', 'sw', 'se'):
        save(track_corner(k), f'tiles/lintasan/belokan_pusat_{k}.png')
    save(track_finish(), 'tiles/lintasan/garis_finish.png')

    # props
    save(prop_tree_big(P['leaf']), 'props/pohon_besar.png')
    save(prop_tree_big(P['leaf2']), 'props/pohon_besar_musim_gugur.png')
    save(prop_tree_round(), 'props/pohon_bulat.png')
    save(prop_pine(), 'props/pohon_cemara.png')
    save(prop_bush(), 'props/semak.png')
    save(prop_bush(True), 'props/semak_bunga.png')
    save(prop_flowers(), 'props/petak_bunga.png')
    save(prop_rock(), 'props/batu_kecil.png')
    save(prop_rock(True), 'props/batu_besar.png')
    save(prop_stump(), 'props/tunggul.png')
    save(prop_bench(), 'props/bangku_horizontal.png')
    save(prop_bench(True), 'props/bangku_vertikal.png')
    save(prop_lamp(), 'props/lampu_taman.png')
    save(prop_lamp(True), 'props/lampu_taman_nyala.png')
    save(prop_trash(), 'props/tempat_sampah.png')
    save(prop_fence(), 'props/pagar_horizontal.png')
    save(prop_fence(True), 'props/pagar_vertikal.png')
    save(prop_sign(), 'props/papan_kayu.png')
    save(prop_swing(), 'props/ayunan.png')
    save(prop_slide(), 'props/perosotan.png')
    for f in range(2):
        save(prop_fountain(f), f'props/air_mancur_{f + 1}.png', {'anim': 'air_mancur', 'frame': f})
    save(prop_pond(), 'props/kolam.png')
    save(prop_picnic(), 'props/meja_piknik.png')
    for f in range(2):
        save(prop_flag(f), f'props/bendera_{f + 1}.png', {'anim': 'bendera', 'frame': f})
    for st in STATE:
        save(prop_quiz_post(st), f'pos_kuis/pos_{st}.png')
        save(prop_quiz_marker(st), f'pos_kuis/penanda_lantai_{st}.png')
    for f in range(4):
        save(prop_star(f), f'item/bintang_{f + 1}.png', {'anim': 'bintang', 'frame': f})

    # karakter
    for c in CHARS:
        save(build_char(c), f'karakter/{c["name"]}.png',
             {'frame': [16, 24], 'rows': ['bawah', 'kiri', 'kanan', 'atas'], 'cols': 4})
    save(char_shadow(), 'karakter/bayangan.png')

    # ikon & emote
    icons = {
        'bintang': ic_star(), 'hati': ic_heart(), 'benar': ic_check(), 'salah': ic_cross(),
        'gembok': ic_lock(), 'suara_on': ic_sound(True), 'suara_off': ic_sound(False),
        'layar_penuh': ic_fullscreen(), 'keluar': ic_exit(), 'piala': ic_trophy(),
        'ide': ic_bulb(), 'tanya': text_icon(Q_ART, P['white'][3], 'blue'),
        'seru': text_icon(EX_ART, P['white'][3], 'orange'), 'senyum': ic_smile(),
        'pesta': ic_party(), 'jam': ic_clock(), 'pemain': ic_user(), 'keringat': ic_drop(),
        'koin': ic_coin(),
    }
    for k, v in icons.items():
        save(v, f'ui/ikon_{k}.png')
    for k in ['senyum', 'ide', 'bintang', 'pesta', 'hati', 'tanya', 'seru', 'keringat']:
        save(emote(icons[k]), f'emote/emote_{k}.png')

    with open(os.path.join(OUT, 'manifest.json'), 'w') as f:
        json.dump({'tile': 16, 'scale_folder': f'{SCALE}x', 'files': manifest}, f, indent=1)
    print('files:', len(manifest))

if __name__ == '__main__':
    main()
