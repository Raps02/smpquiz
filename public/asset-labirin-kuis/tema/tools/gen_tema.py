"""Paket asset tema tambahan: Pantai Tropis & Lingkungan Sekolah (grid 16px)."""
import os, math, random, json, shutil
from PIL import Image, ImageDraw
import gen_assets as ga
from gen_assets import (Spr, P, OUTLINE, hexc, mix, blob, outline, finish, ramp_pick, stamp,
                        STATE, QMARK, CHECK, LOCK, build_char, SKINS, HAIRS, char_shadow,
                        prop_quiz_marker, edge_noise)

P['sea'] = ['#0f5e78', '#168aa0', '#22b3bf', '#6fe0dc', '#d6fff8']
P['deep'] = ['#0b3f5c', '#0f5e78', '#168aa0', '#4fc3c8', '#bff5f0']
P['palm'] = ['#1f5c3a', '#2f8a4c', '#4cb862', '#8fd16a', '#c6ec8a']
P['bamboo'] = ['#6e5a24', '#9c8236', '#c9ad52', '#e8d184']
P['straw'] = ['#7a5a26', '#a8803a', '#d1a955', '#ecd08a']
P['brick'] = ['#6b2a22', '#9c3e2e', '#c4593d', '#e07d58']
P['cream'] = ['#b8a684', '#d9c9a3', '#efe3c4', '#fbf4e1']
P['concrete'] = ['#5d6577', '#7b8497', '#9aa3b5', '#c3cad6']
P['board'] = ['#1d3b2c', '#26503a', '#2f6347', '#4a7f5f']

def tile(seed=0):
    return Spr(16, 16), random.Random(seed)

def speckle(s, rnd, base, dark, light, n_dark=10, n_light=8):
    s.rect(0, 0, s.w - 1, s.h - 1, base)
    for _ in range(n_dark):
        s.set(rnd.randrange(s.w), rnd.randrange(s.h), dark)
    for _ in range(n_light):
        s.set(rnd.randrange(s.w), rnd.randrange(s.h), light)

def edge_mask(kind, x, y, seed, B=3):
    """mask autotile umum: n/s/e/w, nw..se (sudut luar), inw..ise (sudut dalam), c (penuh)"""
    if kind == 'c':
        return True
    if kind.startswith('i'):
        cx = 0 if 'w' in kind else 16
        cy = 0 if 'n' in kind else 16
        return math.hypot(x + 0.5 - cx, y + 0.5 - cy) > B + 1 + edge_noise(x + y, seed) * 0.6
    top, bot, lef, rig = 'n' in kind, 's' in kind, 'w' in kind, 'e' in kind
    if top and y < B + edge_noise(x, seed): return False
    if bot and y > 15 - B - edge_noise(x + 5, seed): return False
    if lef and x < B + edge_noise(y + 3, seed): return False
    if rig and x > 15 - B - edge_noise(y + 9, seed): return False
    if (top or bot) and (lef or rig):
        ccx = 16 if lef else 0
        ccy = 16 if top else 0
        if math.hypot(x + 0.5 - ccx, y + 0.5 - ccy) > 16 - B - 0.5 + edge_noise(x + y, seed) * 0.5:
            return False
    return True

KINDS = ['nw', 'n', 'ne', 'w', 'c', 'e', 'sw', 's', 'se', 'inw', 'ine', 'isw', 'ise']

# =========================================================
#  TEMA PANTAI
# =========================================================
def t_sand(seed, shells=False, prints=False, wet=False):
    s, rnd = tile(seed)
    sd = P['sand']
    if wet:
        speckle(s, rnd, sd[1], mix(hexc(sd[1]), 0.85), sd[2], 12, 6)
    else:
        speckle(s, rnd, sd[2], sd[1], sd[3], 14, 10)
    if shells:
        for (x, y, c) in [(4, 5, 'white'), (11, 11, 'pink')]:
            s.set(x, y, P[c][3]); s.set(x + 1, y, P[c][2]); s.set(x, y + 1, P[c][2]); s.set(x + 1, y + 1, P[c][1])
    if prints:
        for (x, y) in [(3, 2), (8, 6), (4, 10), (9, 14)]:
            for dx, dy in ((0, 0), (1, 0), (0, 1), (1, 1), (0, 2)):
                s.set(x + dx, y + dy, sd[1])
    return s.im

def t_sea(frame, deep=False):
    s, rnd = tile(21)
    w = P['deep' if deep else 'sea']
    s.rect(0, 0, 15, 15, w[2])
    for _ in range(14):
        s.set(rnd.randrange(16), rnd.randrange(16), w[1])
    for (x, y) in [(1, 3), (8, 7), (3, 12), (11, 14), (13, 2)]:
        x = (x + frame * 2) % 16
        s.set(x, y, w[3]); s.set((x + 1) % 16, y - 1, w[4]); s.set((x + 2) % 16, y - 1, w[3]); s.set((x + 3) % 16, y, w[3])
    return s.im

def t_shore(kind, frame):
    """laut dengan buih di tepinya (transparan di luar) -> taruh di atas pasir"""
    s = Spr(16, 16)
    rnd = random.Random(40 + frame)
    w = P['sea']
    seed = 2 + frame * 5
    for y in range(16):
        for x in range(16):
            if edge_mask(kind, x, y, seed):
                s.set(x, y, w[2] if rnd.random() > 0.08 else w[1])
    src = s.im.copy(); sp = src.load()
    for y in range(16):
        for x in range(16):
            if not sp[x, y][3]:
                continue
            d = 9
            for r in (1, 2):
                for dx, dy in ((0, -r), (-r, 0), (r, 0), (0, r)):
                    xx, yy = x + dx, y + dy
                    if 0 <= xx < 16 and 0 <= yy < 16 and not sp[xx, yy][3]:
                        d = min(d, r)
            if d == 1:
                s.set(x, y, P['white'][3] if rnd.random() < 0.8 else w[4])
            elif d == 2:
                s.set(x, y, w[3])
    return s.im

def t_planks(vertical=False):
    s, rnd = tile(8)
    wd = P['wood']
    for i in range(16):
        for j in range(16):
            a, b = (i, j) if not vertical else (j, i)  # a sepanjang papan, b melintang
            row = b // 4
            lb = b % 4
            if lb == 3:
                c = wd[0]
            elif lb == 0:
                c = wd[4]
            else:
                c = wd[3] if (a + row * 5) % 16 != 0 else wd[1]
            if rnd.random() < 0.05 and lb in (1, 2):
                c = wd[2]
            x, y = (a, b) if not vertical else (b, a)
            s.set(x, y, c)
    for row in range(4):
        a = (row * 5 + 2) % 16
        for (aa, bb) in ((a, row * 4 + 1), (a, row * 4 + 2)):
            x, y = (aa, bb) if not vertical else (bb, aa)
            s.set(x, y, P['metal'][1])
    return s.im

# ---------- props pantai ----------
def p_palm(lean=1):
    s = Spr(40, 56)
    rnd = random.Random(3)
    bx, by, tx, ty = 18, 50, 18 + 5 * lean, 16
    wd = P['wood']
    pts = []
    for i in range(40):
        t = i / 39
        x = bx + (tx - bx) * t + math.sin(t * math.pi) * 3 * lean
        y = by + (ty - by) * t
        pts.append((x, y))
        width = 2.6 - t * 0.6
        ring = int(t * 14) % 2
        for k in range(-3, 4):
            if abs(k) <= width:
                c = wd[3] if k < -0.5 else (wd[1] if k > 1 else wd[2])
                if ring:
                    c = mix(hexc(c), 0.85)
                s.set(x + k, y, c)
    # kelapa
    for (dx, dy) in [(-2, 3), (2, 3), (0, 5)]:
        blob(s, tx + dx, ty + dy, 2, 2, [P['wood'][0], P['wood'][1], P['wood'][2], P['wood'][3]])
    L = P['palm']
    fronds = [(-160, 13, 6), (-120, 12, 4), (-60, 12, 4), (-20, 13, 6), (200, 9, 5), (-20 - 150, 9, 2), (40, 10, 7), (140, 10, 7)]
    for ang, length, droop in fronds:
        a = math.radians(ang)
        prev = None
        for i in range(30):
            t = i / 29
            x = tx + math.cos(a) * length * t
            y = ty - 1 + math.sin(a) * length * t * 0.6 + droop * t * t
            c = L[3] if t < 0.4 else L[2]
            s.set(x, y, c); s.set(x, y + 1, L[1])
            if i % 3 == 0 and 0.15 < t < 0.95:
                for side in (-1, 1):
                    lx = x - math.sin(a) * side * 2
                    ly = y + 2 + abs(math.cos(a)) * 0.5
                    s.set(lx, ly, L[2]); s.set((lx + x) / 2, (ly + y) / 2 + 0.5, L[2])
    s.set(tx, ty - 1, L[4]); s.set(tx - 1, ty - 1, L[3])
    return finish(s, shadow=(bx + 1, by + 1, 7, 2.5))

def p_umbrella(c1='red'):
    s = Spr(34, 36)
    m = P['metal']
    s.vline(16, 10, 31, m[2]); s.vline(17, 10, 31, m[1])
    A = P[c1]; W = P['white']
    for y in range(2, 15):
        for x in range(1, 33):
            nx = (x + 0.5 - 17) / 16; ny = (y + 0.5 - 13) / 11
            if nx * nx + ny * ny <= 1 and y <= 13 - (1 if (x % 6 in (0, 5)) and y == 13 else 0):
                ang = math.atan2(ny, nx)
                seg = int((ang + math.pi) / (math.pi / 6)) % 2
                ramp = A if seg else W
                v = -0.5 * nx - 0.9 * ny
                s.set(x, y, ramp_pick([ramp[1], ramp[2], ramp[2], ramp[3]], v, x, y, th=(-0.2, 0.2, 0.75)))
    # tepi bergerigi
    for x in range(2, 32):
        if x % 6 in (2, 3):
            s.set(x, 14, s.get(x, 13))
    s.set(16, 1, m[2]); s.set(17, 1, m[2])
    img = finish(s)
    sh = ga.ground_shadow(34, 36, 19, 31, 14, 4)
    sh.alpha_composite(img)
    return sh

def p_beach_chair(c='blue'):
    s = Spr(20, 28)
    wd = P['wood']; F = P[c]; W = P['white']
    for y in range(4, 16):
        for x in range(4, 16):
            stripe = ((x - 4) // 3) % 2
            s.set(x, y, (F if stripe else W)[2 if y < 12 else 1])
    s.hline(4, 15, 4, (F)[3])
    for y in range(16, 22):
        for x in range(3, 17):
            stripe = ((x - 3) // 3) % 2
            s.set(x, y, (F if stripe else W)[3 if y == 16 else 2])
    s.vline(3, 4, 25, wd[2]); s.vline(16, 4, 25, wd[1])
    s.hline(3, 16, 22, wd[1]); s.vline(4, 22, 25, wd[1]); s.vline(15, 22, 25, wd[0])
    return finish(s, shadow=(10, 24, 9, 2.5))

def p_towel(c='yellow'):
    s = Spr(18, 28)
    F = P[c]
    for y in range(3, 25):
        for x in range(3, 15):
            band = (y // 3) % 3
            col = F[2] if band == 0 else (P['white'][2] if band == 1 else F[1])
            s.set(x, y, col)
    for x in range(3, 15, 2):
        s.set(x, 2, F[3]); s.set(x, 25, F[3])
    return finish(s)

def p_castle():
    s = Spr(28, 24)
    sd = P['sand']
    s.rect(3, 12, 24, 20, sd[2]); s.hline(3, 24, 12, sd[3]); s.hline(3, 24, 20, sd[1]); s.vline(24, 12, 20, sd[1])
    for tx in (4, 18):
        s.rect(tx, 6, tx + 5, 14, sd[2]); s.vline(tx, 6, 14, sd[3]); s.vline(tx + 5, 6, 14, sd[1])
        for k in range(0, 6, 2):
            s.set(tx + k, 5, sd[3])
    s.rect(11, 2, 16, 12, sd[2]); s.vline(11, 2, 12, sd[3]); s.vline(16, 2, 12, sd[1])
    for k in range(0, 6, 2):
        s.set(11 + k, 1, sd[3])
    s.rect(12, 15, 15, 20, sd[0]); s.hline(12, 15, 15, sd[1])
    s.vline(13, -1, 1, P['metal'][2]); s.set(14, 0, P['red'][2]); s.set(15, 0, P['red'][2]); s.set(14, 1, P['red'][1])
    for (x, y) in [(7, 9), (21, 9), (13, 6)]:
        s.set(x, y, sd[0])
    s.set(6, 17, P['pink'][3]); s.set(20, 18, P['white'][3])
    return finish(s, shadow=(14, 21, 12, 2.5))

def p_ball():
    s = Spr(14, 14)
    cols = [P['red'][2], P['white'][3], P['blue'][2], P['yellow'][2]]
    for y in range(14):
        for x in range(14):
            nx, ny = (x + 0.5 - 7) / 5.5, (y + 0.5 - 7) / 5.5
            if nx * nx + ny * ny <= 1:
                seg = int((math.atan2(ny, nx) + math.pi) / (math.pi / 2)) % 4
                c = hexc(cols[seg])
                v = -0.6 * nx - 0.8 * ny
                s.set(x, y, mix(c, 0.78) if v < -0.45 else c)
    s.set(5, 4, P['white'][3]); s.set(7, 7, P['white'][3])
    return finish(s, shadow=(7, 12, 5, 1.5))

def p_starfish():
    s = Spr(14, 14)
    tmp = Image.new('RGBA', (14, 14), (0, 0, 0, 0))
    ImageDraw.Draw(tmp).polygon(ga.star_poly(6.5, 7, 6.2, 2.4), fill=hexc(P['orange'][2]))
    tp = tmp.load()
    for y in range(14):
        for x in range(14):
            if tp[x, y][3]:
                s.set(x, y, P['orange'][2] if (x + y) % 3 else P['orange'][3])
    s.set(6, 7, P['orange'][1])
    return finish(s)

def p_shell():
    s = Spr(12, 10)
    for y in range(1, 8):
        for x in range(1, 11):
            nx, ny = (x + 0.5 - 6) / 4.5, (y + 0.5 - 6) / 4.5
            if nx * nx + ny * ny <= 1 and y < 8:
                s.set(x, y, P['pink'][3] if (x % 2) else P['pink'][2])
    s.rect(5, 7, 6, 8, P['pink'][1])
    return finish(s)

def p_coral_rock():
    s = Spr(26, 18)
    st = P['stone']
    blob(s, 11, 10, 9, 6, [st[0], st[1], st[2], st[3]])
    blob(s, 18, 12, 5, 4, [st[0], st[1], st[2], st[2]])
    for (x, y) in [(7, 6), (8, 6), (9, 5), (13, 5), (14, 5), (16, 9)]:
        s.set(x, y, P['palm'][2])
    for (x, y) in [(10, 11), (14, 13), (6, 12)]:
        s.set(x, y, P['white'][2])
    return finish(s, shadow=(13, 15, 11, 2.5))

def p_boat():
    s = Spr(54, 28)
    rd = P['red']; wd = P['wood']; W = P['white']
    for y in range(4, 24):
        for x in range(2, 52):
            nx, ny = (x + 0.5 - 27) / 25, (y + 0.5 - 14) / 10
            pointy = abs(nx) ** 3
            if nx * nx + ny * ny + pointy * 0.5 <= 1:
                inner = (nx / 0.86) ** 2 + (ny / 0.62) ** 2 + pointy * 0.5 <= 1
                if inner:
                    c = wd[2] if (y % 3) else wd[1]
                    if y < 9: c = wd[1]
                else:
                    c = rd[1] if y > 16 else (W[3] if y < 8 else rd[2])
                s.set(x, y, c)
    s.rect(24, 8, 29, 20, wd[3]); s.hline(24, 29, 8, wd[4])
    s.rect(10, 11, 13, 17, wd[3])
    for (x, y) in [(4, 6), (5, 5)]:
        s.set(x, y, W[3])
    img = finish(s)
    sh = Image.new('RGBA', img.size, (0, 0, 0, 0))
    sp = sh.load()
    for y in range(28):
        for x in range(54):
            nx, ny = (x + 0.5 - 27) / 25, (y + 0.5 - 22) / 4.5
            if nx * nx + ny * ny <= 1:
                sp[x, y] = (12, 50, 70, 80)
    sh.alpha_composite(img)
    return sh

def p_lifebuoy():
    s = Spr(16, 16)
    for y in range(16):
        for x in range(16):
            nx, ny = (x + 0.5 - 8) / 6.5, (y + 0.5 - 8) / 6.5
            d = math.sqrt(nx * nx + ny * ny)
            if 0.5 <= d <= 1:
                seg = int((math.atan2(ny, nx) + math.pi) / (math.pi / 4)) % 2
                ramp = P['red'] if seg else P['white']
                v = -0.6 * nx - 0.8 * ny
                s.set(x, y, ramp[1] if v < -0.3 else (ramp[3] if v > 0.5 else ramp[2]))
    return finish(s)

def p_tower():
    s = Spr(38, 58)
    wd = P['wood']; rd = P['red']; W = P['white']
    for x in (8, 29):
        s.rect(x, 30, x + 1, 52, wd[2]); s.vline(x + 1, 30, 52, wd[1])
    for i in range(20):
        s.set(9 + i, 32 + i, wd[1]); s.set(29 - i, 32 + i, wd[1])
    s.rect(5, 27, 32, 30, wd[3]); s.hline(5, 32, 27, wd[4]); s.hline(5, 32, 30, wd[1])
    s.rect(8, 14, 29, 27, W[2]); s.vline(8, 14, 27, W[3]); s.vline(29, 14, 27, W[1])
    for y in range(14, 27, 3):
        s.hline(9, 28, y, W[1])
    s.rect(12, 17, 25, 22, P['sea'][3]); s.hline(12, 25, 17, P['sea'][4]); s.vline(18, 17, 22, W[3])
    for y in range(6, 15):
        half = (y - 6) / 8 * 13 + 4
        for x in range(int(18.5 - half), int(18.5 + half) + 1):
            s.set(x, y, rd[3] if y < 8 else (rd[1] if y == 14 else rd[2]))
    s.vline(18, 0, 6, P['metal'][2])
    for y in range(0, 4):
        for x in range(19, 25 - y):
            s.set(x, y, P['yellow'][2])
    for y in range(31, 53, 3):
        s.hline(16, 21, y, wd[3])
    s.vline(16, 30, 53, wd[2]); s.vline(21, 30, 53, wd[2])
    s.set(30, 22, rd[2]); s.set(31, 22, W[3]); s.set(30, 23, W[3]); s.set(31, 23, rd[2])
    return finish(s, shadow=(19, 53, 15, 3))

def p_surfboard(c='teal'):
    s = Spr(14, 36)
    F = P[c]
    for y in range(2, 32):
        for x in range(14):
            nx, ny = (x + 0.5 - 7) / 4.5, (y + 0.5 - 17) / 15
            if nx * nx + ny * ny <= 1:
                col = P['white'][3] if abs(x + 0.5 - 7) < 1 else (F[3] if nx < -0.3 else (F[1] if nx > 0.5 else F[2]))
                s.set(x, y, col)
    s.rect(3, 30, 10, 33, P['sand'][1])
    return finish(s, shadow=(7, 33, 6, 1.5))

def p_bucket():
    s = Spr(18, 16)
    B = P['blue']
    for y in range(6, 14):
        half = 4 - (y - 6) * 0.25
        for x in range(int(7 - half), int(7 + half) + 1):
            s.set(x, y, B[3] if x < 5 else (B[1] if x > 8 else B[2]))
    s.hline(3, 11, 5, B[1]); s.hline(4, 10, 5, B[0])
    for i in range(6):
        s.set(3 + i * 1.2, 4 - math.sin(i / 5 * math.pi) * 3, P['metal'][2])
    s.vline(14, 2, 10, P['wood'][2]); s.rect(13, 10, 15, 13, P['red'][2]); s.set(13, 13, P['red'][1])
    return finish(s, shadow=(9, 14, 7, 1.5))

def p_crab(frame):
    s = Spr(18, 14)
    R = P['red']
    blob(s, 9, 8, 5, 3.5, [R[1], R[2], R[2], R[3]])
    s.set(7, 4, OUTLINE); s.set(11, 4, OUTLINE); s.set(7, 5, R[2]); s.set(11, 5, R[2])
    up = frame == 0
    for side in (-1, 1):
        cx = 9 + side * 7
        cy = 5 if up else 7
        s.set(cx, cy, R[2]); s.set(cx + side, cy - 1, R[3]); s.set(cx, cy - 1, R[2]); s.set(cx - side, cy + 1, R[2])
        for k in range(3):
            s.set(9 + side * (4 + k), 11, R[1])
    return finish(s, shadow=(9, 12, 6, 1.5))

def p_campfire(frame):
    s = Spr(20, 22)
    wd = P['wood']
    for i in range(12):
        s.set(4 + i, 17 - i // 4, wd[2]); s.set(4 + i, 18 - i // 4, wd[1])
        s.set(15 - i, 17 - i // 4, wd[3]); s.set(15 - i, 18 - i // 4, wd[1])
    shape = [(9.5, 15, 5, 7), (8, 11, 3, 4), (11.5, 10, 2.5, 5)] if frame == 0 else [(9.5, 15, 5, 7), (11, 11, 3, 4), (8, 9, 2.5, 5)]
    for (cx, cy, rx, ry) in shape:
        for y in range(22):
            for x in range(20):
                nx, ny = (x + 0.5 - cx) / rx, (y + 0.5 - cy) / ry
                if nx * nx + ny * ny * (0.6 if ny < 0 else 1.6) <= 1:
                    d = nx * nx + ny * ny
                    s.set(x, y, P['yellow'][3] if d < 0.25 else (P['yellow'][2] if d < 0.55 else P['orange'][2]))
    for (x, y) in ([(5, 4), (14, 2)] if frame == 0 else [(13, 5), (6, 1)]):
        s.set(x, y, P['orange'][3])
    for (x, y) in [(3, 19), (16, 19), (6, 20), (13, 20)]:
        blob(s, x, y, 1.6, 1.2, [P['stone'][1], P['stone'][2], P['stone'][3], P['stone'][3]])
    img = finish(s)
    glow = Image.new('RGBA', img.size, (0, 0, 0, 0))
    gp = glow.load()
    for y in range(22):
        for x in range(20):
            d = math.hypot(x + 0.5 - 10, (y + 0.5 - 14) * 1.3)
            if d < 10:
                gp[x, y] = (255, 170, 80, 45)
    glow.alpha_composite(img)
    return glow

def p_chest(opened=False):
    s = Spr(20, 18)
    wd = P['wood']; Y = P['yellow']
    s.rect(3, 9, 16, 15, wd[2]); s.hline(3, 16, 15, wd[1]); s.vline(16, 9, 15, wd[1])
    s.vline(5, 9, 15, Y[1]); s.vline(14, 9, 15, Y[1])
    if opened:
        s.rect(3, 2, 16, 6, wd[1]); s.hline(3, 16, 2, wd[2])
        for x in range(4, 16):
            s.set(x, 8, Y[3] if x % 2 else Y[2]); s.set(x, 7, Y[2] if x % 3 else Y[3])
        s.set(8, 6, P['red'][2]); s.set(12, 6, P['blue'][3])
    else:
        s.rect(3, 5, 16, 8, wd[3]); s.hline(3, 16, 5, wd[4]); s.hline(3, 16, 8, wd[1])
        s.vline(5, 5, 8, Y[2]); s.vline(14, 5, 8, Y[2])
    s.rect(9, 8, 10, 10, Y[2]); s.set(9, 9, OUTLINE)
    return finish(s, shadow=(10, 16, 8, 2))

def p_kiosk():
    s = Spr(54, 54)
    bm = P['bamboo']; st = P['straw']; wd = P['wood']
    for x in (8, 44):
        s.rect(x, 18, x + 2, 48, bm[2]); s.vline(x, 18, 48, bm[3]); s.vline(x + 2, 18, 48, bm[1])
        for y in range(22, 48, 7):
            s.hline(x, x + 2, y, bm[0])
    s.rect(6, 32, 47, 46, wd[2])
    for y in range(32, 47, 3):
        s.hline(6, 47, y, wd[1])
    s.rect(4, 30, 49, 32, wd[4]); s.hline(4, 49, 33, wd[0])
    for (x, y) in [(12, 27), (18, 27), (24, 28)]:
        blob(s, x, y, 3, 3, [P['palm'][1], P['palm'][2], P['palm'][3], P['palm'][3]])
        s.set(x, y - 3, P['white'][3])
    s.rect(32, 24, 44, 29, P['white'][2]); s.hline(32, 44, 24, P['white'][3])
    for y in range(3, 21):
        half = (y - 3) / 17 * 23 + 4
        for x in range(int(27 - half), int(27 + half) + 1):
            stripe = (y - 3) // 4
            c = st[3] if (x + stripe * 2) % 5 == 0 else (st[2] if stripe % 2 else st[1])
            if y == 20 and x % 3 == 0:
                c = None
            s.set(x, y, c)
    for x in range(4, 51, 3):
        s.set(x, 21, st[1])
    return finish(s, shadow=(27, 49, 24, 4))

def p_quiz_beach(state):
    s = Spr(36, 54)
    c = P[STATE[state]]; bm = P['bamboo']; st = P['straw']; sd = P['sand']
    blob(s, 18, 48, 13, 3.5, [sd[1], sd[1], sd[2], sd[3]])
    for x in (6, 28):
        s.rect(x, 8, x + 1, 48, bm[2]); s.vline(x, 8, 48, bm[3])
        for y in range(12, 48, 6):
            s.hline(x, x + 1, y, bm[0])
    # atap daun
    for y in range(1, 11):
        half = (y - 1) / 9 * 15 + 3
        for x in range(int(18 - half), int(18 + half) + 1):
            col = st[3] if (x + y) % 4 == 0 else (st[2] if y < 8 else st[1])
            s.set(x, y, col)
    for x in range(3, 34, 2):
        s.set(x, 11, st[1])
    # papan kayu apung (driftwood)
    s.rect(4, 14, 31, 36, P['wood'][3])
    for y in range(14, 37, 4):
        s.hline(4, 31, y, P['wood'][4] if y == 14 else P['wood'][2])
    # lingkaran status
    for y in range(16, 33):
        for x in range(9, 27):
            nx, ny = (x + 0.5 - 18) / 8.5, (y + 0.5 - 24) / 8
            d = nx * nx + ny * ny
            if d <= 1:
                s.set(x, y, c[1] if d > 0.72 else P['white'][3 if ny < -0.2 else 2])
    if state == 'done':
        stamp(s, CHECK, 14, 21, P['green'][1])
    elif state == 'locked':
        stamp(s, LOCK, 15, 20, P['gray'][1])
    else:
        stamp(s, QMARK, 15, 20, c[1] if state == 'idle' else P['orange'][1])
    # papan angka & kerang hias
    s.rect(11, 38, 24, 44, P['white'][2]); s.hline(11, 24, 38, P['white'][3]); s.hline(11, 24, 44, P['white'][1])
    for (x, y) in [(5, 15), (29, 15)]:
        s.set(x, y, P['pink'][3]); s.set(x + 1, y, P['pink'][2]); s.set(x, y + 1, P['pink'][2])
    if state == 'active':
        for (x, y) in [(2, 18), (33, 20), (1, 32), (34, 34)]:
            s.set(x, y, P['yellow'][3])
            for dx, dy in ((1, 0), (-1, 0), (0, 1), (0, -1)):
                s.set(x + dx, y + dy, P['yellow'][2])
    return finish(s)

# =========================================================
#  TEMA SEKOLAH
# =========================================================
def t_ceramic():
    s, rnd = tile(1)
    for y in range(16):
        for x in range(16):
            c = P['white'][2]
            if x == 15 or y == 15:
                c = P['gray'][3]
            elif x == 0 or y == 0:
                c = P['white'][3]
            elif x + y in (9, 10, 11):
                c = P['white'][3]
            s.set(x, y, c)
    return s.im

def t_wood_floor():
    s, rnd = tile(6)
    wd = P['wood']
    for y in range(16):
        for x in range(16):
            row = y // 4
            ly = y % 4
            seam = (x + row * 7) % 16 == 0
            c = wd[1] if ly == 3 or seam else (wd[3] if ly == 0 else wd[2])
            if rnd.random() < 0.05 and ly in (1, 2):
                c = wd[3]
            s.set(x, y, c)
    return s.im

def t_court(line=None):
    s, rnd = tile(12)
    cc = P['concrete']
    speckle(s, rnd, cc[2], cc[1], cc[3], 12, 8)
    W = P['white'][3]
    if line == 'h':
        s.rect(0, 7, 15, 8, W)
    elif line == 'v':
        s.rect(7, 0, 8, 15, W)
    elif line in ('corner', 'nw'):
        s.rect(7, 7, 15, 8, W); s.rect(7, 7, 8, 15, W)
    elif line == 'ne':
        s.rect(0, 7, 8, 8, W); s.rect(7, 7, 8, 15, W)
    elif line == 'sw':
        s.rect(7, 7, 15, 8, W); s.rect(7, 0, 8, 8, W)
    elif line == 'se':
        s.rect(0, 7, 8, 8, W); s.rect(7, 0, 8, 8, W)
    elif line == 'cross':
        s.rect(0, 7, 15, 8, W); s.rect(7, 0, 8, 15, W)
    return s.im

def t_conblock():
    s, rnd = tile(14)
    b = ['#8f5a49', '#a86b57', '#bd7f68', '#d39c84']
    s.rect(0, 0, 15, 15, '#c9bdb3')
    bricks = [(0, 0, 7, 3), (8, 0, 15, 3), (-4, 4, 3, 7), (4, 4, 11, 7), (12, 4, 19, 7),
              (0, 8, 7, 11), (8, 8, 15, 11), (-4, 12, 3, 15), (4, 12, 11, 15), (12, 12, 19, 15)]
    for (x0, y0, x1, y1) in bricks:
        shade = b[2] if rnd.random() < 0.65 else (b[1] if rnd.random() < 0.6 else b[3])
        for y in range(y0, y1):
            for x in range(x0, x1):
                c = shade
                if y == y0 and x != x0:
                    c = b[3]
                if x == x0:
                    continue
                s.set(x % 16, y, c)
    return s.im

def t_roof():
    s, rnd = tile(2)
    br = P['brick']
    o = [br[0], br[1], br[2], br[3]]
    for y in range(16):
        for x in range(16):
            row = y // 4
            ly = y % 4
            off = (row % 2) * 4
            cx = (x + off) % 8
            c = o[2]
            if ly == 3:
                c = br[0]
            elif ly == 0:
                c = o[3]
            if cx == 7:
                c = br[1]
            elif cx == 0 and ly < 3:
                c = o[3]
            s.set(x, y, c)
    return s.im

def t_wall(kind='plain'):
    s = Spr(16, 32)
    cr = P['cream']; g = P['green']
    rnd = random.Random(5)
    for y in range(32):
        for x in range(16):
            c = cr[2]
            if rnd.random() < 0.05:
                c = cr[1]
            if y >= 25:
                c = g[1] if y > 25 else g[2]
            if y == 31:
                c = g[0]
            s.set(x, y, c)
    s.hline(0, 15, 0, cr[3]); s.hline(0, 15, 1, cr[1])
    if kind == 'window':
        W = P['white']
        s.rect(2, 6, 13, 21, W[2]); s.hline(2, 13, 6, W[3]); s.hline(2, 13, 21, W[0])
        s.rect(3, 7, 12, 20, P['sea'][3])
        s.vline(7, 7, 20, W[2]); s.vline(8, 7, 20, W[1]); s.hline(3, 12, 13, W[2])
        for (x, y) in [(4, 9), (5, 8), (10, 15), (11, 14)]:
            s.set(x, y, P['sea'][4])
        for x in range(3, 13, 3):
            s.vline(x, 7, 20, P['metal'][1] if x not in (7, 8) else None)
        s.hline(1, 14, 22, cr[1]); s.hline(1, 14, 23, cr[0])
    elif kind == 'door':
        wd = P['wood']
        s.rect(2, 5, 13, 31, wd[0])
        s.rect(3, 6, 12, 31, wd[2])
        s.rect(4, 8, 11, 15, wd[3]); s.rect(4, 18, 11, 28, wd[3])
        s.hline(4, 11, 8, wd[4]); s.hline(4, 11, 18, wd[4])
        s.set(11, 20, P['yellow'][2]); s.set(11, 21, P['yellow'][1])
        s.rect(5, 2, 10, 4, P['white'][2]); s.hline(5, 10, 4, P['white'][0])
    return s.im

# ---------- props sekolah ----------
def p_flagpole(frame):
    s = Spr(24, 74)
    m = P['metal']; cc = P['concrete']
    s.vline(11, 2, 64, m[3]); s.vline(12, 2, 64, m[2]); s.vline(13, 2, 64, m[1])
    blob(s, 12, 2, 1.8, 1.8, [P['yellow'][1], P['yellow'][2], P['yellow'][3], P['white'][3]])
    s.rect(4, 64, 20, 67, cc[2]); s.hline(4, 20, 64, cc[3]); s.vline(20, 64, 67, cc[1])
    s.rect(2, 68, 22, 71, cc[1]); s.hline(2, 22, 68, cc[2]); s.vline(22, 68, 71, cc[0])
    for y in range(5, 15):
        off_y = y - 5
        for x in range(14, 24):
            wave = int(round(math.sin((x - 14) * 0.7 + frame * 2.2) * 1.0))
            yy = y + (wave if x > 15 else 0)
            col = P['red'][2] if off_y < 5 else P['white'][3]
            if off_y == 0 or off_y == 5:
                col = P['red'][3] if off_y == 0 else P['white'][3]
            if x == 23:
                col = P['red'][1] if off_y < 5 else P['white'][1]
            s.set(x, yy, col)
    s.vline(13, 15, 60, P['white'][1])
    return finish(s, shadow=(12, 70, 11, 2))

def p_chalkboard():
    s = Spr(52, 40)
    wd = P['wood']; B = P['board']
    for x in (8, 42):
        s.rect(x, 26, x + 1, 37, wd[2]); s.vline(x + 1, 26, 37, wd[1])
    s.rect(2, 2, 49, 27, wd[2]); s.hline(2, 49, 2, wd[3]); s.hline(2, 49, 27, wd[1])
    s.rect(4, 4, 47, 25, B[1])
    rnd = random.Random(9)
    for _ in range(40):
        s.set(rnd.randrange(4, 48), rnd.randrange(4, 26), B[2])
    W = P['white'][2]
    s.hline(7, 20, 8, W); s.hline(7, 14, 11, W); s.hline(16, 25, 11, W)
    s.hline(7, 18, 14, W); s.hline(7, 12, 17, W)
    for i in range(5):
        s.set(33 + i, 18 - i * 2, W); s.set(38 + i, 10 + i * 2, W)
    s.hline(33, 43, 19, W)
    s.rect(14, 28, 38, 29, wd[3]); s.set(18, 27, P['white'][3]); s.set(19, 27, P['white'][3]); s.set(26, 27, P['yellow'][3])
    return finish(s, shadow=(26, 37, 21, 2.5))

def p_desk():
    s = Spr(28, 34)
    wd = P['wood']; m = P['metal']
    # kursi (di belakang meja)
    s.rect(7, 2, 20, 9, wd[3]); s.hline(7, 20, 2, wd[4]); s.hline(7, 20, 9, wd[1])
    s.vline(8, 9, 14, m[1]); s.vline(19, 9, 14, m[1])
    # meja
    s.rect(2, 13, 25, 22, wd[3]); s.hline(2, 25, 13, wd[4]); s.hline(2, 25, 21, wd[2])
    s.rect(2, 23, 25, 25, wd[1]); s.hline(2, 25, 22, wd[2])
    s.vline(3, 26, 31, m[1]); s.vline(24, 26, 31, m[0]); s.vline(4, 26, 30, m[2])
    s.rect(6, 15, 12, 19, P['white'][3]); s.vline(9, 15, 19, P['gray'][2])
    s.hline(15, 21, 17, P['yellow'][2]); s.set(22, 17, P['pink'][2])
    return finish(s, shadow=(14, 31, 12, 2.5))

def p_bookshelf():
    s = Spr(34, 44)
    wd = P['wood']
    s.rect(2, 2, 31, 40, wd[1]); s.rect(4, 4, 29, 38, wd[0])
    rnd = random.Random(4)
    cols = ['red', 'blue', 'green', 'yellow', 'purple', 'teal', 'orange', 'pink']
    for sy in (4, 16, 28):
        x = 4
        while x < 29:
            w = rnd.choice([2, 2, 3])
            h = rnd.randrange(7, 11)
            c = P[rnd.choice(cols)]
            if x + w > 29:
                break
            s.rect(x, sy + 10 - h, x + w - 1, sy + 9, c[2]); s.vline(x, sy + 10 - h, sy + 9, c[3])
            s.set(x + w - 1, sy + 11 - h, c[1])
            x += w + (1 if rnd.random() < 0.2 else 0)
        s.hline(3, 30, sy + 10, wd[3]); s.hline(3, 30, sy + 11, wd[2])
    s.vline(2, 2, 40, wd[3]); s.hline(2, 31, 2, wd[3])
    return finish(s, shadow=(17, 40, 15, 2.5))

def p_plant():
    s = Spr(18, 28)
    br = P['brick']; L = P['leaf']
    for y in range(17, 25):
        half = 5 - (y - 17) * 0.3
        for x in range(int(9 - half), int(9 + half) + 1):
            s.set(x, y, br[3] if x < 7 else (br[1] if x > 11 else br[2]))
    s.hline(3, 15, 16, br[3]); s.hline(3, 15, 17, br[1])
    for (cx, cy, rx, ry) in [(9, 10, 5, 6), (5, 12, 3, 3), (13, 12, 3, 3), (9, 5, 3, 3)]:
        blob(s, cx, cy, rx, ry, [L[1], L[2], L[3], L[4]])
    return finish(s, shadow=(9, 25, 6, 2))

def p_hoop():
    s = Spr(36, 60)
    m = P['metal']
    s.rect(16, 18, 18, 54, m[2]); s.vline(16, 18, 54, m[3]); s.vline(18, 18, 54, m[1])
    s.rect(12, 52, 22, 55, m[1])
    s.rect(4, 2, 31, 19, P['white'][3]); s.hline(4, 31, 19, P['white'][1]); s.vline(31, 2, 19, P['white'][1])
    s.rect(12, 8, 23, 15, P['red'][2]); s.rect(13, 9, 22, 14, P['white'][3])
    s.hline(11, 24, 17, P['orange'][2]); s.hline(12, 23, 18, P['orange'][1])
    for i in range(5):
        y = 19 + i
        for x in range(12 + i // 2, 24 - i // 2, 2):
            s.set(x + (i % 2), y, P['white'][2])
    return finish(s, shadow=(18, 55, 9, 2))

def p_bike():
    s = Spr(36, 24)
    m = P['metal']; R = P['red']
    img = s.im
    d = ImageDraw.Draw(img)
    for cx in (8, 27):
        d.ellipse((cx - 6, 10, cx + 6, 22), outline=hexc(m[0]), width=2)
        d.ellipse((cx - 1, 15, cx + 1, 17), fill=hexc(m[2]))
    d.line([(8, 16), (15, 8), (24, 8), (27, 16)], fill=hexc(R[2]), width=1)
    d.line([(15, 8), (17, 16), (8, 16)], fill=hexc(R[2]), width=1)
    d.line([(17, 16), (24, 8)], fill=hexc(R[1]), width=1)
    d.line([(14, 5), (16, 9)], fill=hexc(m[1]))
    d.rectangle((12, 4, 16, 5), fill=hexc(OUTLINE))
    d.line([(24, 8), (25, 4)], fill=hexc(m[1])); d.line([(23, 4), (27, 4)], fill=hexc(m[0]))
    s.px = img.load()
    return finish(s, shadow=(18, 22, 15, 2))

def p_mading():
    s = Spr(46, 40)
    wd = P['wood']; ck = P['dirt']
    for x in (7, 37):
        s.rect(x, 28, x + 1, 37, wd[1])
    s.rect(2, 2, 43, 29, wd[1]); s.rect(4, 4, 41, 27, ck[2])
    rnd = random.Random(11)
    for _ in range(40):
        s.set(rnd.randrange(4, 42), rnd.randrange(4, 28), ck[1])
    papers = [(6, 6, 15, 15, 'white'), (17, 5, 26, 12, 'yellow'), (28, 7, 39, 18, 'blue'),
              (8, 17, 18, 25, 'pink'), (20, 14, 27, 25, 'green'), (30, 20, 39, 26, 'white')]
    for (x0, y0, x1, y1, c) in papers:
        s.rect(x0, y0, x1, y1, P[c][3] if c != 'white' else P['white'][3])
        s.hline(x0, x1, y1, P[c][1] if c != 'white' else P['white'][0])
        for yy in range(y0 + 2, y1 - 1, 2):
            s.hline(x0 + 1, x1 - 2, yy, P[c][2] if c != 'white' else P['gray'][3])
        s.set((x0 + x1) // 2, y0, P['red'][2])
    s.rect(14, 0, 31, 3, P['blue'][2]); s.hline(16, 29, 1, P['white'][3])
    return finish(s, shadow=(23, 37, 19, 2))

def p_cart():
    s = Spr(54, 50)
    wd = P['wood']; R = P['red']
    for y in range(4, 14):
        for x in range(6, 48):
            stripe = (x // 4) % 2
            s.set(x, y, (R[2] if stripe else P['white'][3]) if y < 12 else (R[1] if stripe else P['white'][1]))
    for x in range(6, 48, 4):
        s.set(x + 1, 14, R[1]); s.set(x + 2, 14, R[1])
    for x in (8, 45):
        s.vline(x, 14, 26, P['metal'][2])
    s.rect(5, 26, 48, 39, P['teal'][2]); s.hline(5, 48, 26, P['teal'][3]); s.hline(5, 48, 39, P['teal'][0])
    s.rect(8, 21, 22, 26, P['white'][2]); s.rect(9, 22, 21, 25, P['sea'][4])
    for (x, c) in [(11, 'yellow'), (15, 'orange'), (19, 'pink')]:
        s.rect(x, 23, x + 1, 25, P[c][2])
    s.rect(27, 22, 34, 26, P['metal'][2]); s.hline(27, 34, 22, P['metal'][3])
    s.rect(14, 30, 39, 35, P['white'][3]); s.hline(14, 39, 35, P['white'][1])
    for cx in (13, 40):
        blob(s, cx, 42, 4.5, 4.5, [P['metal'][0], P['metal'][1], P['metal'][1], P['metal'][2]])
        s.set(cx, 42, P['metal'][3])
    s.hline(46, 52, 30, wd[2]); s.hline(46, 52, 31, wd[1])
    return finish(s, shadow=(27, 46, 24, 3))

def p_bins():
    s = Spr(48, 26)
    for i, (c, mark) in enumerate([('green', 'leaf'), ('yellow', 'box'), ('red', 'x')]):
        x0 = 3 + i * 15
        C = P[c]
        for y in range(7, 22):
            for x in range(x0, x0 + 12):
                s.set(x, y, C[3] if x < x0 + 2 else (C[1] if x > x0 + 9 else C[2]))
        s.hline(x0 - 1, x0 + 12, 5, C[1]); s.hline(x0 - 1, x0 + 12, 6, C[3])
        s.rect(x0 + 4, 3, x0 + 7, 4, C[1])
        s.rect(x0 + 3, 11, x0 + 8, 16, P['white'][3])
        mx = x0 + 5
        if mark == 'leaf':
            s.set(mx, 13, C[1]); s.set(mx + 1, 12, C[1]); s.set(mx + 1, 13, C[2]); s.set(mx, 14, C[1])
        elif mark == 'box':
            s.rect(mx - 1, 12, mx + 2, 15, C[1]); s.rect(mx, 13, mx + 1, 14, C[3])
        else:
            for k in range(4):
                s.set(mx - 1 + k, 12 + k, C[1]); s.set(mx + 2 - k, 12 + k, C[1])
    return finish(s, shadow=(24, 22, 22, 2))

def p_lockers():
    s = Spr(36, 40)
    B = P['blue']
    for i in range(3):
        x0 = 3 + i * 10
        s.rect(x0, 3, x0 + 9, 36, B[2]); s.vline(x0, 3, 36, B[3]); s.vline(x0 + 9, 3, 36, B[1])
        for y in (7, 9, 11):
            s.hline(x0 + 3, x0 + 6, y, B[0])
        s.rect(x0 + 7, 20, x0 + 7, 23, P['metal'][3])
        s.rect(x0 + 3, 14, x0 + 6, 16, P['white'][2])
    s.hline(3, 32, 3, B[3]); s.hline(3, 32, 36, B[0])
    return finish(s, shadow=(18, 37, 16, 2))

def p_ball2(kind):
    s = Spr(14, 14)
    for y in range(14):
        for x in range(14):
            nx, ny = (x + 0.5 - 7) / 5.5, (y + 0.5 - 7) / 5.5
            if nx * nx + ny * ny <= 1:
                v = -0.6 * nx - 0.8 * ny
                if kind == 'basket':
                    c = P['orange'][1] if v < -0.4 else (P['orange'][3] if v > 0.55 else P['orange'][2])
                    if x == 7 or y == 7 or abs(nx * nx * 2.2 - (ny + 0.0)) < 0.18:
                        c = OUTLINE
                else:
                    c = P['white'][1] if v < -0.4 else P['white'][3]
                    if (x, y) in [(6, 6), (7, 6), (6, 7), (7, 7), (3, 4), (10, 4), (4, 10), (10, 10)]:
                        c = OUTLINE
                s.set(x, y, c)
    return finish(s, shadow=(7, 12, 5, 1.5))

def p_quiz_school(state):
    s = Spr(36, 54)
    c = P[STATE[state]]; wd = P['wood']
    # kaki easel (tripod)
    for i in range(30):
        s.set(9 - i * 0.18, 22 + i, wd[2]); s.set(10 - i * 0.18, 22 + i, wd[1])
        s.set(26 + i * 0.18, 22 + i, wd[2]); s.set(27 + i * 0.18, 22 + i, wd[1])
    s.vline(18, 30, 49, wd[1])
    # papan tulis putih
    s.rect(3, 4, 32, 32, c[1]); s.rect(4, 5, 31, 31, c[2]); s.hline(4, 31, 5, c[3])
    s.rect(6, 7, 29, 29, P['white'][3]); s.hline(6, 29, 29, P['white'][1])
    for (x, y) in [(8, 9), (9, 9), (10, 9), (8, 26), (9, 26)]:
        s.set(x, y, P['white'][1])
    for y in range(10, 27):
        for x in range(10, 27):
            nx, ny = (x + 0.5 - 18) / 7.5, (y + 0.5 - 18) / 7.5
            d = nx * nx + ny * ny
            if 0.78 < d <= 1:
                s.set(x, y, c[2])
    if state == 'done':
        stamp(s, CHECK, 14, 15, P['green'][1])
    elif state == 'locked':
        stamp(s, LOCK, 15, 14, P['gray'][1])
    else:
        stamp(s, QMARK, 15, 14, c[1] if state == 'idle' else P['orange'][1])
    # baki spidol + papan angka
    s.rect(5, 33, 30, 34, P['gray'][2]); s.set(10, 32, P['red'][2]); s.set(11, 32, P['red'][2]); s.set(14, 32, P['blue'][2]); s.set(15, 32, P['blue'][2])
    s.rect(11, 37, 24, 43, P['white'][2]); s.hline(11, 24, 37, P['white'][3]); s.hline(11, 24, 43, P['white'][1])
    if state == 'active':
        for (x, y) in [(1, 6), (34, 8), (1, 24), (34, 26)]:
            s.set(x, y, P['yellow'][3])
            for dx, dy in ((1, 0), (-1, 0), (0, 1), (0, -1)):
                s.set(x + dx, y + dy, P['yellow'][2])
    return finish(s, shadow=(18, 50, 13, 2.5))

# =========================================================
#  KARAKTER TEMA
# =========================================================
BEACH_CHARS = [
    dict(name='santai_putra_1', skin=SKINS[1], hair=HAIRS['black'], nobag=True,
         shirt=('#ef8f3a', '#c96528'), tie='#ef8f3a', pants=('#3466a8', '#22406e')),
    dict(name='santai_putra_2', skin=SKINS[3], hair=HAIRS['black'], nobag=True,
         shirt=('#3fbfb0', '#2a8a86'), tie='#fff1a6', pants=('#e3c895', '#c9a473')),
    dict(name='santai_putri_1', skin=SKINS[0], hair=HAIRS['darkbrown'], nobag=True, girl=True, ribbon='yellow',
         shirt=('#ef86a8', '#c95283'), tie='#ffc2d4', pants=('#4f90d9', '#3466a8')),
    dict(name='santai_putri_hijab', skin=SKINS[2], hair=('#c9adf0', '#9d74d1'), nobag=True, girl=True, hijab=True,
         shirt=('#f2c94c', '#d9962b'), tie='#f2c94c', pants=('#7348a3', '#4c2f6e')),
]
SCHOOL_CHARS = [
    dict(name='pramuka_putra', skin=SKINS[1], hair=HAIRS['black'], nobag=True,
         shirt=('#c4a46a', '#9c7f48'), tie='#c0392b', pants=('#6e4532', '#4a2f27')),
    dict(name='pramuka_putri_hijab', skin=SKINS[2], hair=('#6e4532', '#4a2f27'), nobag=True, girl=True, hijab=True,
         shirt=('#c4a46a', '#9c7f48'), tie='#c0392b', pants=('#6e4532', '#4a2f27')),
    dict(name='olahraga_putra', skin=SKINS[3], hair=HAIRS['darkbrown'], nobag=True,
         shirt=('#4f90d9', '#3466a8'), tie='#f2c94c', pants=('#22406e', '#182e52')),
    dict(name='olahraga_putri', skin=SKINS[0], hair=HAIRS['black'], nobag=True, girl=True, ribbon='yellow',
         shirt=('#4f90d9', '#3466a8'), tie='#f2c94c', pants=('#22406e', '#182e52')),
]

# =========================================================
#  BUILD
# =========================================================
def build_theme(root, items):
    ga.OUT = root
    ga.manifest = {}
    for rel, img, meta in items:
        ga.save(img, rel, meta)
    with open(os.path.join(root, 'manifest.json'), 'w') as f:
        json.dump({'tile': 16, 'scale_folder': '3x', 'files': ga.manifest}, f, indent=1)
    return len(ga.manifest)

def char_items(chars):
    out = [(f'karakter/{c["name"]}.png', build_char(c),
            {'frame': [16, 24], 'rows': ['bawah', 'kiri', 'kanan', 'atas'], 'cols': 4}) for c in chars]
    out.append(('karakter/bayangan.png', char_shadow(), None))
    return out

def beach_items():
    it = []
    for i in range(3):
        it.append((f'tiles/pasir_{i + 1}.png', t_sand(50 + i), None))
    it.append(('tiles/pasir_kerang.png', t_sand(60, shells=True), None))
    it.append(('tiles/pasir_jejak_kaki.png', t_sand(61, prints=True), None))
    it.append(('tiles/pasir_basah.png', t_sand(62, wet=True), None))
    for f in range(2):
        it.append((f'tiles/laut_{f + 1}.png', t_sea(f), {'anim': 'laut', 'frame': f}))
        it.append((f'tiles/laut_dalam_{f + 1}.png', t_sea(f, True), {'anim': 'laut_dalam', 'frame': f}))
    for f in range(2):
        for k in KINDS:
            it.append((f'tiles/tepi_ombak/frame{f + 1}/{k}.png', t_shore(k, f), {'anim': 'ombak', 'frame': f}))
    it.append(('tiles/dermaga_vertikal.png', t_planks(False), None))
    it.append(('tiles/dermaga_horizontal.png', t_planks(True), None))
    props = [
        ('pohon_kelapa', p_palm(1)), ('pohon_kelapa_miring', p_palm(-1)),
        ('payung_pantai_merah', p_umbrella('red')), ('payung_pantai_biru', p_umbrella('blue')),
        ('kursi_pantai', p_beach_chair('blue')), ('kursi_pantai_oranye', p_beach_chair('orange')),
        ('handuk_kuning', p_towel('yellow')), ('handuk_pink', p_towel('pink')),
        ('istana_pasir', p_castle()), ('bola_pantai', p_ball()), ('bintang_laut', p_starfish()),
        ('kerang', p_shell()), ('batu_karang', p_coral_rock()), ('perahu', p_boat()),
        ('pelampung', p_lifebuoy()), ('menara_penjaga_pantai', p_tower()),
        ('papan_selancar', p_surfboard('teal')), ('papan_selancar_merah', p_surfboard('red')),
        ('ember_sekop', p_bucket()), ('peti_harta', p_chest()), ('peti_harta_terbuka', p_chest(True)),
        ('kios_es_kelapa', p_kiosk()),
    ]
    for n, im in props:
        it.append((f'props/{n}.png', im, None))
    for f in range(2):
        it.append((f'props/kepiting_{f + 1}.png', p_crab(f), {'anim': 'kepiting', 'frame': f}))
        it.append((f'props/api_unggun_{f + 1}.png', p_campfire(f), {'anim': 'api_unggun', 'frame': f}))
    for st in STATE:
        it.append((f'pos_kuis/pos_{st}.png', p_quiz_beach(st), None))
        it.append((f'pos_kuis/penanda_lantai_{st}.png', prop_quiz_marker(st), None))
    return it + char_items(BEACH_CHARS)

def school_items():
    it = [
        ('tiles/keramik.png', t_ceramic(), None), ('tiles/lantai_kayu.png', t_wood_floor(), None),
        ('tiles/lapangan.png', t_court(), None), ('tiles/lapangan_garis_h.png', t_court('h'), None),
        ('tiles/lapangan_garis_v.png', t_court('v'), None),
        ('tiles/lapangan_garis_sudut_nw.png', t_court('nw'), None), ('tiles/lapangan_garis_sudut_ne.png', t_court('ne'), None),
        ('tiles/lapangan_garis_sudut_sw.png', t_court('sw'), None), ('tiles/lapangan_garis_sudut_se.png', t_court('se'), None),
        ('tiles/lapangan_garis_silang.png', t_court('cross'), None), ('tiles/paving_conblock.png', t_conblock(), None),
        ('tiles/atap_genteng.png', t_roof(), None),
        ('tiles/dinding_kelas.png', t_wall('plain'), None), ('tiles/dinding_jendela.png', t_wall('window'), None),
        ('tiles/pintu_kelas.png', t_wall('door'), None),
    ]
    props = [
        ('papan_tulis', p_chalkboard()), ('meja_kursi_siswa', p_desk()), ('rak_buku', p_bookshelf()),
        ('pot_tanaman', p_plant()), ('ring_basket', p_hoop()), ('sepeda', p_bike()),
        ('mading', p_mading()), ('gerobak_kantin', p_cart()), ('tempat_sampah_3_jenis', p_bins()),
        ('loker', p_lockers()), ('bola_basket', p_ball2('basket')), ('bola_sepak', p_ball2('soccer')),
    ]
    for n, im in props:
        it.append((f'props/{n}.png', im, None))
    for f in range(2):
        it.append((f'props/tiang_bendera_{f + 1}.png', p_flagpole(f), {'anim': 'bendera', 'frame': f}))
    for st in STATE:
        it.append((f'pos_kuis/pos_{st}.png', p_quiz_school(st), None))
        it.append((f'pos_kuis/penanda_lantai_{st}.png', prop_quiz_marker(st), None))
    return it + char_items(SCHOOL_CHARS)

if __name__ == '__main__':
    base = '/home/claude/tema-assets'
    if os.path.exists(base):
        shutil.rmtree(base)
    n1 = build_theme(os.path.join(base, 'tema_pantai'), beach_items())
    n2 = build_theme(os.path.join(base, 'tema_sekolah'), school_items())
    print('pantai', n1, 'sekolah', n2)
