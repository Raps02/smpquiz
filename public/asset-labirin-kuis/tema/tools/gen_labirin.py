"""Asset pixel art untuk game Labirin Kuis (grid 16px)."""
import os, math, random, json, shutil
from PIL import Image, ImageDraw
import gen_assets as ga
from gen_assets import Spr, P, OUTLINE, hexc, mix, blob, finish, ramp_pick, stamp, prop_star, ic_bulb
import gen_tema as gt

OUT = '/home/claude/labirin-kuis/assets'
LEAF_OUT = '#173126'

# ---------------- PAGAR TANAMAN (autotile 16 varian) ----------------
def wrap(d):
    return ((d + 8) % 16) - 8

def leaf_tex(seed):
    rnd = random.Random(seed)
    tex = [[1] * 16 for _ in range(16)]
    for _ in range(16):
        cx, cy, r = rnd.uniform(0, 16), rnd.uniform(0, 16), rnd.uniform(1.8, 3.3)
        for y in range(16):
            for x in range(16):
                dx, dy = wrap(x + 0.5 - cx), wrap(y + 0.5 - cy)
                d = math.hypot(dx, dy) / r
                if d <= 1:
                    v = -0.7 * dx / r - 0.7 * dy / r
                    tex[y][x] = 3 if v > 0.35 else (2 if v > -0.25 else 1)
    return tex

TEX = leaf_tex(7)

def hedge(mask, flowers=False):
    n, e, so, w = mask & 1, mask & 2, mask & 4, mask & 8
    L = P['leaf']
    s = Spr(16, 16)
    F = 0 if so else 5
    top_h = 16 - F
    rnd = random.Random(mask * 13 + (99 if flowers else 0))
    for y in range(16):
        for x in range(16):
            if y < top_h:
                c = L[TEX[y][x]]
                if TEX[y][x] == 3 and rnd.random() < 0.12:
                    c = L[4]
                if F and y == top_h - 1:
                    c = L[1] if TEX[y][x] < 3 else L[2]
            else:
                fy = y - top_h
                c = L[1] if (x + fy // 2) % 3 else L[0]
                if fy == 0:
                    c = L[0]
                elif fy == 1 and rnd.random() < 0.3:
                    c = L[2]
                if y == 15:
                    c = LEAF_OUT
            s.set(x, y, c)
    # sorotan tepi atas
    if not n:
        for x in range(16):
            s.set(x, 0, LEAF_OUT)
            if TEX[1][x] >= 2:
                s.set(x, 1, L[4] if TEX[1][x] == 3 else L[3])
    if not w:
        for y in range(16):
            s.set(0, y, LEAF_OUT)
            if y < top_h and TEX[y][1] >= 2:
                s.set(1, y, L[3])
    if not e:
        for y in range(16):
            s.set(15, y, LEAF_OUT)
            if y < top_h:
                s.set(14, y, L[1])
    # sudut membulat
    T = (0, 0, 0, 0)
    corners = []
    if not n and not w: corners.append(((0, 0), (1, 0), (0, 1), (1, 1)))
    if not n and not e: corners.append(((15, 0), (14, 0), (15, 1), (14, 1)))
    if not so and not w: corners.append(((0, 15), (1, 15), (0, 14), (1, 14)))
    if not so and not e: corners.append(((15, 15), (14, 15), (15, 14), (14, 14)))
    for a, b, c, d in corners:
        for p in (a, b, c):
            s.px[p] = T
        s.set(*d, LEAF_OUT)
    if flowers:
        cols = ['pink', 'white', 'yellow', 'purple']
        for k in range(3):
            x, y = rnd.randrange(3, 13), rnd.randrange(3, max(4, top_h - 2))
            cc = P[cols[(mask + k) % 4]]
            s.set(x, y, cc[2]); s.set(x + 1, y, cc[3]); s.set(x, y + 1, cc[1] if cols[(mask + k) % 4] != 'white' else cc[0])
    return s.im

# ---------------- LANTAI ----------------
def floor_gravel(seed, moss=False):
    s = Spr(16, 16)
    rnd = random.Random(seed)
    sd = ['#9c8466', '#b39a77', '#c7ae89', '#dcc6a0']
    s.rect(0, 0, 15, 15, sd[2])
    for _ in range(26):
        s.set(rnd.randrange(16), rnd.randrange(16), sd[1] if rnd.random() < 0.6 else sd[3])
    for _ in range(4):
        x, y = rnd.randrange(1, 14), rnd.randrange(1, 14)
        s.set(x, y, sd[3]); s.set(x + 1, y, sd[3]); s.set(x, y + 1, sd[0]); s.set(x + 1, y + 1, sd[1])
    if moss:
        g = P['grass']
        for _ in range(3):
            cx, cy = rnd.randrange(2, 14), rnd.randrange(2, 14)
            for _ in range(7):
                s.set(cx + rnd.randrange(-2, 3), cy + rnd.randrange(-1, 2), g[2] if rnd.random() < 0.6 else g[3])
    return s.im

def floor_start():
    s = Spr(16, 16)
    R = P['red']; Y = P['yellow']
    s.rect(0, 0, 15, 15, R[1])
    s.rect(1, 1, 14, 14, R[2])
    for i in range(16):
        s.set(i, 0, Y[2] if i % 2 else Y[1]); s.set(i, 15, Y[2] if i % 2 else Y[1])
        s.set(0, i, Y[2] if i % 2 else Y[1]); s.set(15, i, Y[2] if i % 2 else Y[1])
    s.rect(3, 3, 12, 12, R[1])
    stamp(s, ["..#..", ".###.", "#####", "..#..", "..#.."], 6, 5, Y[3])
    return s.im

def decor_flowers(c):
    s = Spr(8, 8)
    for (x, y) in [(2, 2), (5, 4), (2, 5)]:
        for dx, dy in ((1, 0), (-1, 0), (0, 1), (0, -1)):
            s.set(x + dx, y + dy, P[c][2])
        s.set(x, y, P['yellow'][3] if c != 'yellow' else P['orange'][2])
    return s.im

def decor_pebbles():
    s = Spr(8, 8)
    st = P['stone']
    for (x, y) in [(1, 2), (4, 4), (2, 6)]:
        s.set(x, y, st[3]); s.set(x + 1, y, st[2]); s.set(x, y + 1, st[1]); s.set(x + 1, y + 1, st[1])
    return s.im

def decor_leaves():
    s = Spr(8, 8)
    o = P['orange']; y_ = P['yellow']
    for (x, y, c) in [(1, 1, o[2]), (5, 2, y_[2]), (3, 5, o[1]), (6, 6, o[2])]:
        s.set(x, y, c); s.set(x + 1, y, c)
    return s.im

# ---------------- GERBANG KUIS ----------------
Q_SMALL = ["###", "..#", ".##", "...", ".#."]
CK_SMALL = ["....#", "...#.", "#.#..", ".#..."]

def gate_h(open_=False):
    s = Spr(16, 22)
    wd = P['wood']
    for x0 in (0, 13):
        s.rect(x0, 3, x0 + 2, 21, wd[2]); s.vline(x0, 3, 21, wd[3]); s.vline(x0 + 2, 3, 21, wd[1])
        s.rect(x0, 1, x0 + 2, 2, wd[4]); s.set(x0 + 1, 0, P['yellow'][2])
    if not open_:
        for px in (4, 7, 10):
            s.rect(px, 6, px + 1, 20, wd[3]); s.vline(px + 1, 6, 20, wd[2]); s.set(px, 5, wd[4])
        for ry in (8, 17):
            s.hline(3, 12, ry, wd[1]); s.hline(3, 12, ry + 1, wd[0])
        s.rect(4, 10, 11, 15, P['yellow'][2]); s.hline(4, 11, 10, P['yellow'][3]); s.hline(4, 11, 15, P['yellow'][1])
        stamp(s, Q_SMALL, 6, 10, OUTLINE)
    else:
        for x0 in (3, 11):
            s.rect(x0, 6, x0 + 1, 20, wd[1]); s.vline(x0 + (1 if x0 == 3 else 0), 6, 20, wd[0])
        s.rect(5, 3, 10, 7, P['green'][2]); s.hline(5, 10, 3, P['green'][3])
        stamp(s, CK_SMALL, 6, 3, P['white'][3])
    return finish(s, shadow=(8, 20, 8, 2))

def gate_v(open_=False):
    s = Spr(16, 22)
    wd = P['wood']
    for (y0, y1) in ((1, 7), (16, 21)):
        s.rect(6, y0, 9, y1, wd[2]); s.vline(6, y0, y1, wd[3]); s.vline(9, y0, y1, wd[1]); s.hline(6, 9, y0, wd[4])
    if not open_:
        s.rect(7, 7, 8, 16, wd[3]); s.vline(8, 7, 16, wd[1])
        for y in (9, 13):
            s.hline(6, 9, y, wd[0])
        s.rect(3, 9, 12, 15, P['yellow'][2]); s.hline(3, 12, 9, P['yellow'][3]); s.hline(3, 12, 15, P['yellow'][1])
        stamp(s, Q_SMALL, 6, 10, OUTLINE)
    else:
        s.rect(10, 3, 14, 7, P['green'][2])
        stamp(s, CK_SMALL, 10, 3, P['white'][3])
    return finish(s, shadow=(8, 20, 4, 2))

# ---------------- FINISH, LENTERA, ITEM ----------------
def finish_arch(frame):
    s = Spr(32, 42)
    st = P['stone']
    for x0 in (2, 24):
        for y in range(12, 40):
            for x in range(x0, x0 + 6):
                c = st[3] if x == x0 else (st[1] if x == x0 + 5 else st[2])
                if (y // 4 + (x0 > 10)) % 2 == 0 and y % 4 == 0:
                    c = st[1]
                s.set(x, y, c)
        s.rect(x0 - 1, 39, x0 + 6, 41, st[1]); s.hline(x0 - 1, x0 + 6, 39, st[2])
    for y in range(2, 14):
        for x in range(2, 30):
            nx = (x + 0.5 - 16) / 14
            ny = (y + 0.5 - 14) / 12
            d = nx * nx + ny * ny
            if 0.45 < d <= 1:
                v = -0.5 * nx - 0.9 * ny
                s.set(x, y, ramp_pick([st[1], st[2], st[3], st[4]], v, x, y))
    s.rect(14, 2, 17, 5, P['yellow'][2]); s.set(15, 3, P['yellow'][3])
    for y in range(13, 18):
        for x in range(8, 24):
            s.set(x, y, OUTLINE if ((x - 8) // 2 + (y - 13) // 2) % 2 else P['white'][3])
    img = finish(s)
    glow = Image.new('RGBA', img.size, (0, 0, 0, 0))
    gp = glow.load()
    for y in range(18, 40):
        for x in range(8, 24):
            a = int(40 + 90 * (y - 18) / 22)
            gp[x, y] = (255, 226, 120, a)
    glow.alpha_composite(img)
    sp = Spr(32, 42); sp.im = glow; sp.px = glow.load()
    spots = [(11, 22), (20, 27), (14, 33), (18, 20)] if frame == 0 else [(13, 25), (19, 22), (11, 31), (17, 35)]
    for (x, y) in spots:
        sp.set(x, y, P['white'][3])
        for dx, dy in ((1, 0), (-1, 0), (0, 1), (0, -1)):
            sp.set(x + dx, y + dy, P['yellow'][3])
    return sp.im

def lantern(frame):
    s = Spr(12, 30)
    m = P['metal']
    s.rect(5, 11, 6, 27, m[1]); s.vline(5, 11, 27, m[2])
    s.rect(3, 26, 8, 28, m[1]); s.hline(3, 8, 26, m[2])
    s.rect(2, 2, 9, 11, m[0])
    flame = P['yellow'][3] if frame == 0 else P['yellow'][2]
    s.rect(3, 4, 8, 9, P['orange'][2])
    s.rect(4, 5, 7, 8, flame)
    s.set(5, 4 if frame == 0 else 5, P['white'][3])
    s.hline(1, 10, 1, m[1]); s.hline(3, 8, 0, m[1])
    img = finish(s)
    glow = Image.new('RGBA', img.size, (0, 0, 0, 0))
    gp = glow.load()
    for y in range(30):
        for x in range(12):
            d = math.hypot(x + 0.5 - 6, y + 0.5 - 6.5)
            if d < 6:
                gp[x, y] = (255, 200, 110, 60)
    glow.alpha_composite(img)
    return glow

def hourglass():
    s = Spr(12, 16)
    wd = P['wood']; sd = P['sand']
    s.rect(1, 1, 10, 2, wd[2]); s.rect(1, 13, 10, 14, wd[2])
    for y in range(3, 13):
        half = abs(y - 7.5) / 4.5 * 3.5 + 0.6
        for x in range(12):
            if abs(x + 0.5 - 6) <= half:
                s.set(x, y, P['water'][4])
    for y in range(9, 13):
        half = abs(y - 7.5) / 4.5 * 3.5
        for x in range(12):
            if abs(x + 0.5 - 6) <= half - 0.4:
                s.set(x, y, sd[2])
    s.set(5, 7, sd[2]); s.set(5, 8, sd[2]); s.rect(4, 4, 7, 4, sd[2])
    return finish(s)

def sneaker():
    s = Spr(16, 12)
    R = P['red']
    for y in range(3, 9):
        for x in range(2, 14):
            if (y >= 6) or (x <= 8 and y >= 3):
                s.set(x, y, R[2] if y < 8 else R[1])
    s.rect(2, 9, 14, 9, P['white'][3]); s.rect(2, 10, 14, 10, P['white'][1])
    for x in (4, 6):
        s.set(x, 5, P['white'][3])
    s.set(13, 7, R[3]); s.vline(2, 3, 8, R[3])
    return finish(s)

def chest_fail():
    im = gt.p_chest(False).copy()
    p = im.load()
    for y in range(im.height):
        for x in range(im.width):
            r, g, b, a = p[x, y]
            if a > 120:
                l = int(0.3 * r + 0.59 * g + 0.11 * b)
                p[x, y] = (l, l, int(l * 1.05) if l * 1.05 < 255 else 255, a)
    return im

# ---------------- SIMPAN ----------------
def save(img, rel):
    path = os.path.join(OUT, rel)
    os.makedirs(os.path.dirname(path), exist_ok=True)
    img.save(path)

def main():
    if os.path.exists(OUT):
        shutil.rmtree(OUT)
    for m in range(16):
        save(hedge(m), f'tiles/pagar/pagar_{m}.png')
        save(hedge(m, True), f'tiles/pagar_bunga/pagar_{m}.png')
    for i in range(3):
        save(floor_gravel(30 + i), f'tiles/lantai_{i + 1}.png')
    save(floor_gravel(40, moss=True), 'tiles/lantai_lumut.png')
    save(floor_start(), 'tiles/lantai_start.png')
    for c in ('pink', 'white', 'yellow'):
        save(decor_flowers(c), f'dekor/bunga_{c}.png')
    save(decor_pebbles(), 'dekor/kerikil.png')
    save(decor_leaves(), 'dekor/daun.png')
    save(gate_h(False), 'objek/gerbang_h_tutup.png')
    save(gate_h(True), 'objek/gerbang_h_buka.png')
    save(gate_v(False), 'objek/gerbang_v_tutup.png')
    save(gate_v(True), 'objek/gerbang_v_buka.png')
    save(gt.p_chest(False), 'objek/peti_tutup.png')
    save(gt.p_chest(True), 'objek/peti_buka.png')
    save(chest_fail(), 'objek/peti_gagal.png')
    for f in range(2):
        save(finish_arch(f), f'objek/finish_{f + 1}.png')
        save(lantern(f), f'objek/lentera_{f + 1}.png')
    for f in range(4):
        save(prop_star(f), f'item/bintang_{f + 1}.png')
    save(hourglass(), 'item/jam_pasir.png')
    save(ic_bulb(), 'item/lampu_petunjuk.png')
    save(sneaker(), 'item/sepatu.png')
    # karakter & emote dari paket sebelumnya
    src_sets = [('/home/claude/zeep-assets/1x/karakter', [f for f in os.listdir('/home/claude/zeep-assets/1x/karakter') if f.startswith('siswa')]),
                ('/home/claude/tema-assets/tema_sekolah/1x/karakter', ['pramuka_putra.png', 'pramuka_putri_hijab.png', 'olahraga_putra.png', 'olahraga_putri.png']),
                ('/home/claude/tema-assets/tema_pantai/1x/karakter', ['santai_putra_1.png', 'santai_putri_1.png', 'santai_putra_2.png', 'santai_putri_hijab.png'])]
    os.makedirs(os.path.join(OUT, 'karakter'), exist_ok=True)
    chars = []
    for d, files in src_sets:
        for f in sorted(files):
            shutil.copy(os.path.join(d, f), os.path.join(OUT, 'karakter', f)); chars.append(f[:-4])
    shutil.copy('/home/claude/zeep-assets/1x/karakter/bayangan.png', os.path.join(OUT, 'karakter', 'bayangan.png'))
    os.makedirs(os.path.join(OUT, 'emote'), exist_ok=True)
    for f in os.listdir('/home/claude/zeep-assets/1x/emote'):
        shutil.copy(os.path.join('/home/claude/zeep-assets/1x/emote', f), os.path.join(OUT, 'emote', f))
    json.dump({'karakter': chars}, open(os.path.join(OUT, 'daftar.json'), 'w'), indent=1)
    print('chars', chars)

if __name__ == '__main__':
    main()
