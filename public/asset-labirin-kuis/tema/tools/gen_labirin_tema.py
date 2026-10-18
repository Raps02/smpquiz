"""Tema labirin tambahan: Kastil (dungeon), Es (salju), Gua Kristal.
Nama & ukuran file identik dengan asset labirin asli → drop-in replacement."""
import os, math, random, shutil
from PIL import Image
import gen_assets as ga
import gen_tema as gt
from gen_assets import Spr, P, OUTLINE, hexc, mix, blob, finish, ramp_pick, stamp

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..')

def H(n):  # hash deterministik 0..1
    s = math.sin(n * 127.1 + 311.7) * 43758.5453
    return s - math.floor(s)

# =====================================================================
#  DINDING AUTOTILE GENERIK
# =====================================================================
def wall(mask, th, variant=False):
    n, e, so, w = mask & 1, mask & 2, mask & 4, mask & 8
    s = Spr(16, 16)
    F = 0 if so else th['face_h']
    top_h = 16 - F
    rnd = random.Random(mask * 31 + (7 if variant else 0))
    for y in range(16):
        for x in range(16):
            if y < top_h:
                c = th['top'](x, y)
                if F and y == top_h - 1:
                    c = th['lip']
            else:
                c = th['face'](x, y - top_h, F)
                if y == 15:
                    c = th['out']
            s.set(x, y, c)
    O = th['out']
    if not n:
        for x in range(16):
            s.set(x, 0, O); s.set(x, 1, th['rim'])
    if not w:
        for y in range(16):
            s.set(0, y, O)
            if y < top_h and y > (0 if n else 1): s.set(1, y, th['rim'])
    if not e:
        for y in range(16):
            s.set(15, y, O)
            if y < top_h: s.set(14, y, th['shade'])
    T = (0, 0, 0, 0)
    corners = []
    if not n and not w: corners.append(((0, 0), (1, 0), (0, 1), (1, 1)))
    if not n and not e: corners.append(((15, 0), (14, 0), (15, 1), (14, 1)))
    if not so and not w: corners.append(((0, 15), (1, 15), (0, 14), (1, 14)))
    if not so and not e: corners.append(((15, 15), (14, 15), (15, 14), (14, 14)))
    for a, b, c, d in corners:
        for p in (a, b, c):
            s.px[p] = T
        s.set(*d, O)
    if variant:
        th['deco'](s, top_h, F, rnd, mask)
    return s.im

# ---------------- KASTIL ----------------
ST = ['#2b2d3d', '#3f4257', '#565a73', '#6f7491', '#8f95b0']
BR = ['#4a3b3a', '#6b5150', '#87645d', '#a37d70']

def k_top(x, y):
    bx, by = x // 8, y // 8
    lx, ly = x % 8, y % 8
    if lx == 7 or ly == 7: return ST[1]
    h = H(bx * 3 + by * 7)
    c = ST[2] if h < .55 else ST[3]
    if lx == 0 or ly == 0: c = ST[3] if c == ST[2] else ST[4]
    if H(x * 13 + y * 17) < .06: c = ST[1]
    return c

def k_face(x, fy, F):
    row = fy // 3
    off = 4 if row % 2 else 0
    if fy % 3 == 2: return BR[0]
    if (x + off) % 8 == 7: return BR[0]
    c = BR[2] if H((x + off) // 8 + row * 5) < .6 else BR[1]
    if fy % 3 == 0: c = BR[3] if c == BR[2] else BR[2]
    return c

def k_deco(s, top_h, F, rnd, mask):
    G = P['grass']
    for _ in range(4):
        x, y = rnd.randrange(2, 14), rnd.randrange(2, max(3, top_h - 1))
        s.set(x, y, G[1]); s.set(x + 1, y, G[2]); s.set(x, y + 1, G[1])
    if F:
        for x in (4, 5, 10):
            for k in range(rnd.randrange(2, F)):
                s.set(x, 16 - F + k, G[2] if k % 2 else G[1])

KASTIL = dict(face_h=6, top=k_top, face=k_face, lip=ST[0], out='#16161f', rim=ST[4], shade=ST[1], deco=k_deco)

# ---------------- ES ----------------
IC = ['#1d3d6b', '#2f63a3', '#4f93d6', '#8cc8f2', '#d4f1ff', '#ffffff']

def e_top(x, y):
    d = (x + y * 2) % 11
    c = IC[3] if d < 7 else IC[4]
    if (x - y) % 13 == 0: c = IC[5]
    bx, by = x // 8, (y + (4 if (x // 8) % 2 else 0)) // 8
    if x % 8 == 7: c = IC[2]
    if (y + (4 if (x // 8) % 2 else 0)) % 8 == 7: c = IC[2]
    return c

def e_face(x, fy, F):
    c = IC[2] if fy < 2 else IC[1]
    if (x * 3 + fy) % 7 == 0: c = IC[3]
    if x % 8 == 7: c = IC[0]
    return c

def e_deco(s, top_h, F, rnd, mask):
    W = '#ffffff'
    for x in range(1, 15):     # salju di atas balok
        if rnd.random() < .8: s.set(x, 2 + (1 if rnd.random() < .3 else 0), W)
        if rnd.random() < .5: s.set(x, 3, '#eef8ff')
    if F:
        for x in (3, 8, 12):     # es menggantung
            for k in range(rnd.randrange(2, 5)):
                if 16 - F + k < 15: s.set(x, 16 - F + k, IC[4] if k < 2 else IC[3])

ES = dict(face_h=6, top=e_top, face=e_face, lip=IC[1], out='#122544', rim=IC[5], shade=IC[2], deco=e_deco)

# ---------------- GUA KRISTAL ----------------
RK = ['#2b2030', '#55406a', '#6e5585', '#8a6fa3', '#ad93c4']
CR = ['#3b1f73', '#6b3fbf', '#a06cf0', '#d2b4ff', '#ffffff']
CY = ['#0f4c5c', '#1b8fa6', '#3fd0e0', '#a8f5ff', '#ffffff']
RTEX = None

def c_top(x, y):
    global RTEX
    if RTEX is None:
        from gen_labirin import leaf_tex
        RTEX = leaf_tex(23)
    return RK[TEXV(x, y)]

def TEXV(x, y):
    v = RTEX[y][x]
    return {1: 1, 2: 2, 3: 3}[v] if H(x * 7 + y * 11) > .08 else 4

def c_face(x, fy, F):
    c = RK[2] if fy % 3 else RK[1]
    if (x + fy * 5) % 9 == 0: c = RK[3]
    return c

def crystal(s, x, y, h, ramp):
    for k in range(h):
        s.set(x, y - k, ramp[2] if k < h - 1 else ramp[3])
        s.set(x + 1, y - k, ramp[1])
    s.set(x, y - h, ramp[4])

def c_deco(s, top_h, F, rnd, mask):
    ramp = CR if mask % 2 else CY
    for _ in range(2):
        x, y = rnd.randrange(3, 12), rnd.randrange(5, max(6, top_h - 1))
        crystal(s, x, y, rnd.randrange(3, 6), ramp)
        crystal(s, x + 2, y + 1, rnd.randrange(2, 4), ramp)

GUA = dict(face_h=5, top=c_top, face=c_face, lip=RK[0], out='#0d0a10', rim=RK[4], shade=RK[1], deco=c_deco)

# =====================================================================
#  LANTAI
# =====================================================================
def floor(theme, seed, alt=False):
    s = Spr(16, 16)
    rnd = random.Random(seed)
    if theme == 'kastil':
        C = ['#2c2830', '#37323d', '#423c49', '#524b5a']
        for y in range(16):
            for x in range(16):
                bx, by = (x + (4 if (y // 8) % 2 else 0)) // 8, y // 8
                lx, ly = (x + (4 if (y // 8) % 2 else 0)) % 8, y % 8
                c = C[1] if H(bx * 5 + by * 9 + seed) < .5 else C[2]
                if lx == 7 or ly == 7: c = C[0]
                elif lx == 0 or ly == 0: c = C[3] if c == C[2] else C[2]
                s.set(x, y, c)
        if alt:   # genangan air & lumut
            blob(s, 8, 9, 4.5, 3, ['#2a4a6b', '#355b80', '#3f6c96', '#6d9cc4'])
            for _ in range(5): s.set(rnd.randrange(16), rnd.randrange(16), P['grass'][1])
    elif theme == 'es':
        C = ['#b9d6ea', '#cfe5f3', '#e4f2fb', '#ffffff']
        s.rect(0, 0, 15, 15, C[2])
        for _ in range(22): s.set(rnd.randrange(16), rnd.randrange(16), C[1] if rnd.random() < .6 else C[3])
        for _ in range(2):
            x, y = rnd.randrange(2, 14), rnd.randrange(2, 14)
            s.set(x, y, '#ffffff'); s.set(x + 1, y + 1, '#a9cde6')
        if alt:   # lapisan es licin
            blob(s, 8, 8, 6, 4.5, [IC[2], IC[3], IC[3], IC[4]])
            for i in range(5): s.set(5 + i, 6 + (i % 2), '#ffffff')
    else:
        C = ['#120d15', '#19121d', '#211826', '#2c2133']
        s.rect(0, 0, 15, 15, C[1])
        for _ in range(26): s.set(rnd.randrange(16), rnd.randrange(16), C[0] if rnd.random() < .5 else C[2])
        for _ in range(3):
            x, y = rnd.randrange(1, 14), rnd.randrange(1, 14)
            s.set(x, y, C[3]); s.set(x + 1, y, C[2])
        if alt:   # jamur bercahaya
            for (x, y) in [(4, 6), (10, 10), (7, 12)]:
                s.set(x, y + 1, '#c9b8a6'); s.set(x - 1, y, CY[2]); s.set(x, y, CY[3]); s.set(x + 1, y, CY[2])
    return s.im

def floor_start(theme):
    s = Spr(16, 16)
    R = P['red'] if theme != 'es' else P['blue']
    Y = P['yellow'] if theme != 'gua' else ['#6b3fbf', '#a06cf0', '#d2b4ff', '#ffffff']
    s.rect(0, 0, 15, 15, R[1]); s.rect(1, 1, 14, 14, R[2])
    for i in range(16):
        c = Y[2] if i % 2 else Y[1]
        s.set(i, 0, c); s.set(i, 15, c); s.set(0, i, c); s.set(15, i, c)
    s.rect(3, 3, 12, 12, R[1])
    stamp(s, ["..#..", ".###.", "#####", "..#..", "..#.."], 6, 5, Y[3])
    return s.im

# =====================================================================
#  DEKOR 8x8 (nama file sama dengan tema taman)
# =====================================================================
def dek(theme, kind):
    s = Spr(8, 8)
    if theme == 'kastil':
        if kind == 'bunga_pink':     # jamur merah
            s.rect(2, 4, 3, 6, '#e9dcc9'); blob(s, 3, 3.5, 2.6, 1.8, P['red']); s.set(2, 3, '#ffffff')
        elif kind == 'bunga_white':  # sarang laba-laba
            for i in range(7): s.set(i, i, '#cfd3e0'); s.set(i, 3, '#aeb3c6')
            for i in range(4): s.set(3, i * 2, '#aeb3c6')
        elif kind == 'bunga_yellow': # lilin
            s.rect(3, 3, 4, 7, '#f1e6c8'); s.set(3, 2, '#7a5a26'); s.set(3, 1, P['yellow'][3]); s.set(4, 1, P['orange'][2]); s.set(3, 0, P['yellow'][2])
        elif kind == 'kerikil':
            for (x, y) in [(1, 2), (4, 4), (2, 6)]: s.set(x, y, ST[3]); s.set(x + 1, y, ST[2]); s.set(x, y + 1, ST[1])
        else:                        # retakan lantai
            for (x, y) in [(0, 2), (1, 3), (2, 3), (3, 4), (4, 4), (5, 5), (3, 5), (2, 6)]: s.set(x, y, ST[0])
    elif theme == 'es':
        if kind == 'bunga_pink':     # buah beri merah di ranting
            for i in range(6): s.set(1 + i, 5 - i // 2, '#6e4532')
            s.set(2, 3, P['red'][2]); s.set(5, 2, P['red'][2]); s.set(4, 4, P['red'][3])
        elif kind == 'bunga_white':  # kepingan salju
            for i in range(-2, 3): s.set(3 + i, 3, '#ffffff'); s.set(3, 3 + i, '#ffffff')
            for d in (-1, 1): s.set(3 + d, 3 + d, '#d4f1ff'); s.set(3 + d, 3 - d, '#d4f1ff')
        elif kind == 'bunga_yellow': # kristal es
            for k in range(4): s.set(3, 6 - k, IC[3]); s.set(4, 6 - k, IC[2])
            s.set(3, 2, '#ffffff'); s.set(1, 6, IC[3]); s.set(1, 5, IC[4])
        elif kind == 'kerikil':      # batu tertutup salju
            for (x, y) in [(1, 3), (4, 5)]: s.set(x, y + 1, ST[2]); s.set(x + 1, y + 1, ST[1]); s.set(x, y, '#ffffff'); s.set(x + 1, y, '#e4f2fb')
        else:                        # jejak kaki
            for (x, y) in [(1, 1), (4, 3), (1, 5)]: s.set(x, y, '#a9cde6'); s.set(x + 1, y, '#a9cde6'); s.set(x, y + 1, '#a9cde6')
    else:
        if kind == 'bunga_pink':     # kristal ungu kecil
            crystal(s, 3, 6, 4, CR); crystal(s, 5, 7, 2, CR)
        elif kind == 'bunga_white':  # jamur pucat bercahaya
            s.rect(3, 4, 3, 6, '#d8cfc4'); blob(s, 3.5, 3.5, 2.5, 1.6, [CY[1], CY[2], CY[3], CY[4]])
        elif kind == 'bunga_yellow': # kristal biru kecil
            crystal(s, 3, 6, 4, CY); crystal(s, 1, 7, 2, CY)
        elif kind == 'kerikil':
            for (x, y) in [(1, 2), (4, 4), (2, 6)]: s.set(x, y, RK[4]); s.set(x + 1, y, RK[3]); s.set(x, y + 1, RK[2])
        else:                        # kunang-kunang/debu cahaya
            for (x, y) in [(1, 1), (5, 2), (3, 5), (6, 6)]: s.set(x, y, '#fef08a')
    return s.im

# =====================================================================
#  OBJEK
# =====================================================================
Q_SMALL = ["###", "..#", ".##", "...", ".#."]
CK_SMALL = ["....#", "...#.", "#.#..", ".#..."]

def gate_h(theme, open_):
    s = Spr(16, 22)
    if theme == 'kastil':
        M = ['#2a2c38', '#4a4e60', '#767b91', '#a3a8bd']
        for x0 in (0, 13):
            s.rect(x0, 2, x0 + 2, 21, ST[2]); s.vline(x0, 2, 21, ST[3]); s.vline(x0 + 2, 2, 21, ST[1])
            for y in range(4, 21, 4): s.hline(x0, x0 + 2, y, ST[1])
            s.rect(x0, 1, x0 + 2, 2, ST[4])
        s.rect(3, 2, 12, 4, ST[1]); s.hline(3, 12, 2, ST[3])
        if not open_:
            for x in (4, 7, 10):
                s.vline(x, 5, 20, M[2]); s.vline(x + 1, 5, 20, M[1]); s.set(x, 21, M[3])
            for y in (9, 15): s.hline(3, 12, y, M[1])
            s.rect(4, 10, 11, 15, P['yellow'][2]); s.hline(4, 11, 10, P['yellow'][3]); s.hline(4, 11, 15, P['yellow'][1])
            stamp(s, Q_SMALL, 6, 10, OUTLINE)
        else:
            for x in (4, 7, 10): s.vline(x, 5, 6, M[2]); s.vline(x + 1, 5, 6, M[1])
            s.rect(5, 8, 10, 12, P['green'][2]); stamp(s, CK_SMALL, 6, 8, '#ffffff')
    elif theme == 'es':
        for x0 in (0, 13):
            s.rect(x0, 2, x0 + 2, 21, IC[3]); s.vline(x0, 2, 21, IC[4]); s.vline(x0 + 2, 2, 21, IC[2])
            s.rect(x0, 0, x0 + 2, 2, '#ffffff')
        if not open_:
            for x in range(3, 13):
                for y in range(5, 21):
                    if (x + y) % 5 != 0: s.set(x, y, IC[3] if (x * 3 + y) % 7 else IC[4])
            s.rect(4, 10, 11, 15, P['yellow'][2]); s.hline(4, 11, 10, P['yellow'][3]); s.hline(4, 11, 15, P['yellow'][1])
            stamp(s, Q_SMALL, 6, 10, OUTLINE)
        else:
            for (x, y) in [(3, 19), (4, 20), (11, 20), (12, 19), (6, 20), (9, 20)]: s.set(x, y, IC[3])
            s.rect(5, 6, 10, 10, P['green'][2]); stamp(s, CK_SMALL, 6, 6, '#ffffff')
    else:
        for x0 in (0, 13):
            s.rect(x0, 3, x0 + 2, 21, RK[2]); s.vline(x0, 3, 21, RK[3]); s.vline(x0 + 2, 3, 21, RK[1])
            crystal(s, x0, 3, 3, CR)
        if not open_:
            for x in (4, 6, 8, 10):
                for y in range(5, 21):
                    s.set(x, y, CR[2] if (y + x) % 4 else CR[3]); s.set(x + 1, y, (CR[1], CR[2])[(y // 2) % 2])
            s.rect(4, 10, 11, 15, CY[2]); s.hline(4, 11, 10, CY[3]); s.hline(4, 11, 15, CY[1])
            stamp(s, Q_SMALL, 6, 10, OUTLINE)
        else:
            for (x, y) in [(5, 20), (8, 19), (10, 20)]: s.set(x, y, CR[3])
            s.rect(5, 8, 10, 12, P['green'][2]); stamp(s, CK_SMALL, 6, 8, '#ffffff')
    img = finish(s, shadow=(8, 20, 8, 2))
    if theme == 'gua' and not open_:
        img = glow(img, 8, 12, 9, (170, 120, 255, 50))
    return img

def gate_v(theme, open_):
    s = Spr(16, 22)
    if theme == 'kastil':
        post, postL, postD = ST[2], ST[3], ST[1]
    elif theme == 'es':
        post, postL, postD = IC[3], IC[4], IC[2]
    else:
        post, postL, postD = RK[2], RK[3], RK[1]
    for (y0, y1) in ((1, 7), (16, 21)):
        s.rect(6, y0, 9, y1, post); s.vline(6, y0, y1, postL); s.vline(9, y0, y1, postD); s.hline(6, 9, y0, postL)
    if not open_:
        bar = {'kastil': ('#767b91', '#4a4e60'), 'es': (IC[3], IC[2]), 'gua': (CR[2], CR[1])}[theme]
        s.rect(7, 7, 8, 16, bar[0]); s.vline(8, 7, 16, bar[1])
        sign = CY if theme == 'gua' else P['yellow']
        s.rect(3, 9, 12, 15, sign[2]); s.hline(3, 12, 9, sign[3]); s.hline(3, 12, 15, sign[1])
        stamp(s, Q_SMALL, 6, 10, OUTLINE)
    else:
        s.rect(10, 3, 14, 7, P['green'][2]); stamp(s, CK_SMALL, 10, 3, '#ffffff')
    if theme == 'es':
        s.hline(6, 9, 0, '#ffffff'); s.hline(6, 9, 15, '#ffffff')
    if theme == 'gua':
        crystal(s, 6, 1, 2, CR)
    return finish(s, shadow=(8, 20, 4, 2))

def glow(img, cx, cy, r, rgba):
    g = Image.new('RGBA', img.size, (0, 0, 0, 0)); gp = g.load()
    for y in range(img.height):
        for x in range(img.width):
            d = math.hypot(x + .5 - cx, y + .5 - cy)
            if d < r: gp[x, y] = (rgba[0], rgba[1], rgba[2], int(rgba[3] * (1 - d / r) + 10))
    g.alpha_composite(img)
    return g

def chest(theme, state):
    im = gt.p_chest(state == 'buka').copy()
    p = im.load()
    def tint(r, g, b):
        if theme == 'kastil':   # kayu gelap + besi
            return (int(r * .75), int(g * .7), int(b * .75))
        if theme == 'es':       # kayu dengan salju (dibiru-kan)
            return (int(r * .8 + 20), int(g * .85 + 25), int(b * .9 + 60))
        return (int(r * .65 + 25), int(g * .55 + 10), int(b * .7 + 45))
    for y in range(im.height):
        for x in range(im.width):
            r, g, b, a = p[x, y]
            if a > 120:
                if state == 'gagal':
                    l = int(.3 * r + .59 * g + .11 * b); p[x, y] = (l, l, min(255, int(l * 1.05)), a)
                else:
                    p[x, y] = tuple(min(255, v) for v in tint(r, g, b)) + (a,)
    s = Spr(im.width, im.height); s.im = im; s.px = p
    if theme == 'es' and state != 'gagal':
        for x in range(4, 17): s.set(x, 4 if state == 'tutup' else 2, '#ffffff')
    if theme == 'gua' and state == 'buka':
        im = glow(im, 10, 7, 9, (160, 230, 255, 60))
    return im if theme == 'gua' and state == 'buka' else s.im

def finish_arch(theme, frame):
    s = Spr(32, 42)
    if theme == 'kastil':     # pintu kayu besar terbuka berisi cahaya
        for x0 in (2, 24):
            for y in range(10, 40):
                for x in range(x0, x0 + 6):
                    c = ST[3] if x == x0 else (ST[1] if x == x0 + 5 else ST[2])
                    if y % 5 == 0: c = ST[1]
                    s.set(x, y, c)
        for y in range(2, 14):
            for x in range(2, 30):
                nx, ny = (x + .5 - 16) / 14, (y + .5 - 14) / 12
                d = nx * nx + ny * ny
                if .45 < d <= 1: s.set(x, y, ST[2] if (int(math.atan2(ny, nx) * 6)) % 2 else ST[3])
        s.rect(13, 2, 18, 6, ST[4]); s.rect(14, 3, 17, 5, P['yellow'][2])
        for y in range(14, 40):
            s.set(8, y, P['wood'][1]); s.set(9, y, P['wood'][2]); s.set(23, y, P['wood'][1]); s.set(22, y, P['wood'][2])
        for k in range(4):   # anak tangga turun
            s.hline(10 + k, 21 - k, 34 + k * 2, ST[3]); s.hline(10 + k, 21 - k, 35 + k * 2, ST[1])
        light = (255, 214, 140)
    elif theme == 'es':       # gerbang es dengan bendera
        for x0 in (2, 24):
            for y in range(8, 40):
                for x in range(x0, x0 + 6):
                    s.set(x, y, IC[4] if x == x0 else (IC[2] if x == x0 + 5 else IC[3]))
            s.rect(x0, 6, x0 + 5, 8, '#ffffff')
        for y in range(2, 13):
            for x in range(2, 30):
                nx, ny = (x + .5 - 16) / 14, (y + .5 - 13) / 11
                d = nx * nx + ny * ny
                if .45 < d <= 1: s.set(x, y, IC[3] if (x // 4 + y // 4) % 2 else IC[4])
        s.vline(16, 0, 4, P['metal'][2]); s.rect(17, 0, 21, 2, P['red'][2])
        light = (200, 240, 255)
    else:                     # portal batu bercahaya
        for y in range(4, 40):
            for x in range(2, 30):
                nx, ny = (x + .5 - 16) / 13.5, (y + .5 - 22) / 17.5
                d = nx * nx + ny * ny
                if .62 < d <= 1: s.set(x, y, RK[2] if (x + y) % 5 else RK[3])
        for (x, y, h, r) in [(4, 14, 4, CR), (26, 18, 5, CY), (8, 6, 3, CY), (22, 7, 3, CR)]: crystal(s, x, y, h, r)
        light = (190, 140, 255)
    img = finish(s)
    g = Image.new('RGBA', img.size, (0, 0, 0, 0)); gp = g.load()
    for y in range(12, 40):
        for x in range(8, 24):
            if theme == 'gua':
                nx, ny = (x + .5 - 16) / 11, (y + .5 - 22) / 15
                if nx * nx + ny * ny > 1: continue
            a = int(50 + 100 * (y - 12) / 28) if theme != 'gua' else int(120 + 60 * math.sin(frame * 3 + y * .4))
            gp[x, y] = light + (min(255, a),)
    g.alpha_composite(img)
    sp = Spr(32, 42); sp.im = g; sp.px = g.load()
    spots = [(11, 22), (20, 27), (14, 33), (18, 18)] if frame == 0 else [(13, 25), (19, 21), (11, 31), (17, 35)]
    for (x, y) in spots:
        sp.set(x, y, '#ffffff')
        for dx, dy in ((1, 0), (-1, 0), (0, 1), (0, -1)): sp.set(x + dx, y + dy, '#%02x%02x%02x' % light)
    return sp.im

def lantern(theme, frame):
    s = Spr(12, 30)
    if theme == 'kastil':   # anglo/obor berdiri
        s.rect(5, 12, 6, 27, P['metal'][1]); s.vline(5, 12, 27, P['metal'][2])
        s.rect(3, 26, 8, 28, P['metal'][1])
        s.rect(2, 9, 9, 12, P['metal'][0]); s.hline(2, 9, 9, P['metal'][2])
        fl = [(5, 3), (6, 4), (4, 5), (7, 6)] if frame == 0 else [(6, 3), (5, 4), (7, 5), (4, 6)]
        for y in range(4, 9):
            for x in range(3, 9):
                if abs(x - 5.5) < (y - 2) * .6: s.set(x, y, P['orange'][2] if y > 6 else P['yellow'][2])
        for (x, y) in fl: s.set(x, y, P['yellow'][3])
        col = (255, 170, 80)
    elif theme == 'es':     # lampu jalan bersalju
        s.rect(5, 11, 6, 27, P['metal'][1]); s.vline(5, 11, 27, P['metal'][2]); s.rect(3, 26, 8, 28, P['metal'][1])
        s.rect(2, 3, 9, 11, P['metal'][0]); s.rect(3, 5, 8, 10, P['yellow'][3] if frame == 0 else P['yellow'][2])
        s.hline(1, 10, 2, '#ffffff'); s.hline(2, 9, 1, '#ffffff'); s.set(5, 0, '#ffffff')
        col = (255, 220, 150)
    else:                   # kristal bercahaya di tiang batu
        s.rect(4, 16, 7, 28, RK[2]); s.vline(4, 16, 28, RK[3]); s.vline(7, 16, 28, RK[1]); s.rect(2, 26, 9, 28, RK[1])
        for k, (x, h) in enumerate([(5, 10), (3, 6), (8, 7)]):
            for y in range(16 - h, 16):
                s.set(x, y, CY[2] if frame == 0 or k else CY[3]); s.set(x + 1, y, CY[1])
            s.set(x, 15 - h, '#ffffff')
        col = (120, 230, 255)
    img = finish(s)
    return glow(img, 6, 7, 6, col + (55,))

def save(img, theme, rel):
    p = os.path.join(ROOT, theme, rel)
    os.makedirs(os.path.dirname(p), exist_ok=True)
    img.save(p)

THEMES = {'kastil': KASTIL, 'es': ES, 'gua': GUA}

def main():
    for name, th in THEMES.items():
        if os.path.exists(os.path.join(ROOT, name)):
            shutil.rmtree(os.path.join(ROOT, name))   # hanya folder tema, bukan tools/
        for m in range(16):
            save(wall(m, th), name, f'tiles/pagar/pagar_{m}.png')
            save(wall(m, th, True), name, f'tiles/pagar_bunga/pagar_{m}.png')
        for i in range(3):
            save(floor(name, 30 + i), name, f'tiles/lantai_{i + 1}.png')
        save(floor(name, 40, True), name, 'tiles/lantai_lumut.png')
        save(floor_start(name), name, 'tiles/lantai_start.png')
        for k in ('bunga_pink', 'bunga_white', 'bunga_yellow', 'kerikil', 'daun'):
            save(dek(name, k), name, f'dekor/{k}.png')
        for o in (False, True):
            st = 'buka' if o else 'tutup'
            save(gate_h(name, o), name, f'objek/gerbang_h_{st}.png')
            save(gate_v(name, o), name, f'objek/gerbang_v_{st}.png')
        for st in ('tutup', 'buka', 'gagal'):
            save(chest(name, st), name, f'objek/peti_{st}.png')
        for f in range(2):
            save(finish_arch(name, f), name, f'objek/finish_{f + 1}.png')
            save(lantern(name, f), name, f'objek/lentera_{f + 1}.png')
    print('ok', sum(len(f) for _, _, f in os.walk(ROOT)))

if __name__ == '__main__':
    main()
