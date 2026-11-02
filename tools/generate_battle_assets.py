#!/usr/bin/env python3
"""Generator aset animasi serangan Benteng Kuis (pixel-art, tanpa antialias).

Jalankan dari folder paket:  python3 tools/generate_battle_assets.py
Butuh: pip install pillow

Hasil:
  karakter/prajurit_{merah,biru}_{putra,putri}.png   seragam per tim (sheet 4x4 @16x24)
  efek/fx_{slash,hit,dust,smoke,boom}.png            strip animasi horizontal
  kelompok/markas_{merah,biru}_{rusak,parah,hancur}.png   3 tahap kerusakan benteng
  kelompok/bendera_{merah,biru}_2.png                frame kedua bendera (kibaran)
Semua disalin ke standalone/assets dan ke public/ versi Laravel.
"""
import colorsys
import math
import os
import random
import shutil

from PIL import Image, ImageDraw

ROOT = os.path.normpath(os.path.join(os.path.dirname(os.path.abspath(__file__)), ".."))
SA = os.path.join(ROOT, "standalone", "assets")
LP = os.path.join(ROOT, "laravel", "public")
LARAVEL = {
    "karakter": os.path.join(LP, "asset-labirin-kuis", "karakter"),
    "kelompok": os.path.join(LP, "asset-kelompok-games", "assets", "kelompok"),
    "efek": os.path.join(LP, "asset-kelompok-games", "assets", "efek"),
}
SRC_CHAR = os.path.join(SA, "karakter")
SRC_KEL = os.path.join(SA, "kelompok")


def save(img, group, name):
    """Simpan ke standalone dan ke public Laravel."""
    for base in (os.path.join(SA, group), LARAVEL[group]):
        os.makedirs(base, exist_ok=True)
        img.save(os.path.join(base, name))


# ------------------------------------------------------------ SERAGAM TIM
def recolor_shirt(im, hue_deg):
    out = im.copy()
    px = out.load()
    for y in range(out.height):
        for x in range(out.width):
            r, g, b, a = px[x, y]
            if a == 0:
                continue
            h, s, v = colorsys.rgb_to_hsv(r / 255, g / 255, b / 255)
            if 190 <= h * 360 <= 235 and s >= 0.4 and v >= 0.55:   # kemeja biru (celana navy gelap tetap)
                nr, ng, nb = colorsys.hsv_to_rgb(hue_deg / 360, min(1, s * 1.05), v)
                px[x, y] = (int(nr * 255), int(ng * 255), int(nb * 255), a)
    return out


def make_uniforms():
    for gender, src in (("putra", "olahraga_putra.png"), ("putri", "olahraga_putri.png")):
        base = Image.open(os.path.join(SRC_CHAR, src)).convert("RGBA")
        save(recolor_shirt(base, 3), "karakter", f"prajurit_merah_{gender}.png")
        save(base, "karakter", f"prajurit_biru_{gender}.png")


# ----------------------------------------------------------------- STRIP FX
def strip(n, fw, fh):
    return Image.new("RGBA", (n * fw, fh), (0, 0, 0, 0))


def with_alpha(img, mul):
    r, g, b, a = img.split()
    return Image.merge("RGBA", (r, g, b, a.point(lambda v: int(v * mul))))


def make_slash():
    n, fw = 4, 32
    sheet = strip(n, fw, fw)
    Rs, offs, alphas = [9, 12, 14, 15], [6, 5, 5, 4], [1, 1, 0.8, 0.4]
    for i in range(n):
        f = Image.new("RGBA", (fw, fw), (0, 0, 0, 0))
        px = f.load()
        cx, cy, R, off = 12, 16, Rs[i], offs[i]
        for y in range(fw):
            for x in range(fw):
                d1 = math.hypot(x - cx, y - cy)
                d2 = math.hypot(x - (cx - off), y - cy)
                if d1 <= R and d2 > R:
                    edge_out = R - d1
                    edge_in = d2 - R
                    if edge_in < 1.6:
                        px[x, y] = (255, 255, 255, 255)
                    elif edge_out < 1.6:
                        px[x, y] = (255, 170, 60, 255)
                    else:
                        px[x, y] = (255, 236, 150, 255)
        f = f.rotate(-28, resample=Image.NEAREST)
        sheet.paste(with_alpha(f, alphas[i]), (i * fw, 0))
    save(sheet, "efek", "fx_slash.png")


def make_hit():
    n, fw = 5, 24
    sheet = strip(n, fw, fw)
    radii, alphas = [4, 7, 10, 11, 12], [1, 1, 1, 0.7, 0.35]
    cols = [(255, 255, 255), (255, 240, 160), (255, 200, 80), (255, 150, 50), (255, 110, 40)]
    for i in range(n):
        f = Image.new("RGBA", (fw, fw), (0, 0, 0, 0))
        d = ImageDraw.Draw(f)
        c = fw // 2
        if i <= 1:
            d.ellipse([c - 3 + i, c - 3 + i, c + 3 - i, c + 3 - i], fill=(255, 255, 255, 255))
        r = radii[i]
        for k in range(8):
            ang = k * math.pi / 4 + (0.2 if i % 2 else 0)
            r0 = r * 0.35
            d.line([c + r0 * math.cos(ang), c + r0 * math.sin(ang), c + r * math.cos(ang), c + r * math.sin(ang)],
                   fill=cols[i] + (255,), width=2 if i < 3 else 1)
        sheet.paste(with_alpha(f, alphas[i]), (i * fw, 0))
    save(sheet, "efek", "fx_hit.png")


def make_dust():
    n, fw = 4, 16
    sheet = strip(n, fw, fw)
    rs, alphas = [2, 3, 4, 4], [220, 180, 120, 60]
    for i in range(n):
        f = Image.new("RGBA", (fw, fw), (0, 0, 0, 0))
        d = ImageDraw.Draw(f)
        for (ox, oy) in ((-3, 0), (2, -1), (0, -3)):
            cx, cy, r = 8 + ox * (1 + i * 0.4), 11 + oy - i * 0.8, rs[i]
            d.ellipse([cx - r, cy - r, cx + r, cy + r], fill=(224, 210, 178, alphas[i]))
        sheet.paste(f, (i * fw, 0))
    save(sheet, "efek", "fx_dust.png")


def make_smoke():
    n, fw = 6, 24
    sheet = strip(n, fw, fw)
    rs, alphas = [3, 4, 5, 5, 6, 6], [210, 200, 175, 140, 100, 50]
    for i in range(n):
        f = Image.new("RGBA", (fw, fw), (0, 0, 0, 0))
        d = ImageDraw.Draw(f)
        cy = 19 - i * 2.8
        for (ox, k) in ((0, 1.0), (-3, 0.75), (3, 0.8)):
            r = rs[i] * k
            cx = 12 + ox + math.sin(i + ox) * 1.5
            d.ellipse([cx - r, cy - r, cx + r, cy + r], fill=(78, 78, 90, alphas[i]))
        d.ellipse([10, cy - 3, 14, cy - 1], fill=(130, 130, 145, alphas[i]))
        sheet.paste(f, (i * fw, 0))
    save(sheet, "efek", "fx_smoke.png")


def make_boom():
    n, fw = 6, 48
    sheet = strip(n, fw, fw)
    Rs = [6, 14, 20, 22, 22, 20]
    for i in range(n):
        rnd = random.Random(40 + i)
        f = Image.new("RGBA", (fw, fw), (0, 0, 0, 0))
        d = ImageDraw.Draw(f)
        c = fw // 2
        R = Rs[i]
        if i <= 3:
            layers = [((200, 50, 30), 1.0), ((255, 150, 40), 0.82), ((255, 225, 110), 0.55)]
            if i <= 2:
                layers.append(((255, 252, 220), 0.32))
            for col, k in layers:
                d.ellipse([c - R * k, c - R * k, c + R * k, c + R * k], fill=col + (255,))
                for _ in range(9):
                    a = rnd.random() * math.tau
                    rr = R * k * 0.82
                    br = rnd.randint(3, 7) * k
                    bx, by = c + rr * math.cos(a), c + rr * math.sin(a)
                    d.ellipse([bx - br, by - br, bx + br, by + br], fill=col + (255,))
        else:
            al = 170 if i == 4 else 90
            for _ in range(10):
                a = rnd.random() * math.tau
                rr = R * rnd.uniform(0.2, 0.8)
                br = rnd.randint(4, 8)
                bx, by = c + rr * math.cos(a), c - 3 + rr * math.sin(a) * 0.8
                d.ellipse([bx - br, by - br, bx + br, by + br], fill=(70, 62, 62, al))
        if i in (2, 3, 4):   # percikan api
            for _ in range(10):
                a = rnd.random() * math.tau
                rr = R + rnd.randint(1, 3)
                x, y = c + rr * math.cos(a), c + rr * math.sin(a)
                if 0 <= x < fw - 2 and 0 <= y < fw - 2:
                    d.rectangle([x, y, x + 1, y + 1], fill=(255, 220, 90, 255))
        sheet.paste(f, (i * fw, 0))
    save(sheet, "efek", "fx_boom.png")


# ------------------------------------------------------------- BENTENG RUSAK
def burn(im, cx, cy, r, hole):
    px = im.load()
    for y in range(max(0, cy - r), min(im.height, cy + r + 1)):
        for x in range(max(0, cx - r), min(im.width, cx + r + 1)):
            if px[x, y][3] == 0:
                continue
            d = math.hypot(x - cx, y - cy)
            if d <= r:
                R, G, B, A = px[x, y]
                if hole and d <= r * 0.55:
                    px[x, y] = (34, 22, 24, 255)
                else:
                    px[x, y] = (int(R * 0.32), int(G * 0.28), int(B * 0.3), 255)


def tent_body_pixels(im):
    px = im.load()
    return [(x, y) for y in range(13, im.height - 3) for x in range(2, im.width - 2) if px[x, y][3] > 0]


def make_damaged(team):
    src = Image.open(os.path.join(SRC_KEL, f"markas_{team}.png")).convert("RGBA")
    body = tent_body_pixels(src)
    for name, nburn, holes in (("rusak", 5, 0), ("parah", 11, 4)):
        im = src.copy()
        rnd = random.Random(sum(map(ord, team + name)))
        for k in range(nburn):
            x, y = rnd.choice(body)
            burn(im, x, y, rnd.randint(2, 3), hole=(k < holes))
        if name == "parah":                     # bendera sobek: hapus kain bendera di puncak
            px = im.load()
            for y in range(0, 10):
                for x in range(16, im.width):
                    if px[x, y][3] > 0:
                        px[x, y] = (0, 0, 0, 0)
        save(im, "kelompok", f"markas_{team}_{name}.png")

    # hancur: tenda ambruk jadi tumpukan kain
    w, h = src.size
    im = Image.new("RGBA", (w, h), (0, 0, 0, 0))
    lower = src.crop((0, 24, w, h)).resize((w, 9), Image.NEAREST)
    im.paste(lower, (0, h - 9), lower)
    rnd = random.Random(5)
    d = ImageDraw.Draw(im)
    pole = (110, 114, 126, 255)
    d.line([6, h - 11, 25, h - 17], fill=pole, width=1)
    flag_col = (214, 80, 70, 255) if team == "merah" else (79, 144, 217, 255)
    d.rectangle([24, h - 20, 29, h - 17], fill=flag_col)
    for _ in range(9):
        x, y = rnd.randint(2, w - 3), rnd.randint(h - 12, h - 3)
        burn(im, x, y, 2, hole=False)
    for _ in range(10):                          # serpihan
        x, y = rnd.randint(0, w - 2), rnd.randint(h - 8, h - 2)
        d.rectangle([x, y, x + 1, y], fill=(66, 48, 44, 255))
    save(im, "kelompok", f"markas_{team}_hancur.png")


def copy_flag_frames():
    # frame kedua bendera dipakai untuk animasi kibaran
    src_dir = os.path.join(LARAVEL["kelompok"])
    for team in ("merah", "biru"):
        f = os.path.join(src_dir, f"bendera_{team}_2.png")
        if os.path.exists(f):
            shutil.copy(f, os.path.join(SA, "kelompok", f"bendera_{team}_2.png"))


if __name__ == "__main__":
    copy_flag_frames()
    make_uniforms()
    make_slash()
    make_hit()
    make_dust()
    make_smoke()
    make_boom()
    for t in ("merah", "biru"):
        make_damaged(t)
    print("Aset animasi selesai.")
