#!/usr/bin/env python3
"""Generator aset Kuis Layar Bersama (Individu) & Turnamen Tim (Kelompok).

Jalankan:  python3 generate_preview_assets.py <folder_output> [individu|kelompok|semua]
Butuh   :  pip install pillow
Hasil   :
  sprites/layar_bersama_sprites.png   sprite sheet 8x4 @64px (bentuk jawaban, medali, lambang tim, ikon)
  sprites/layar_bersama_sprites.json  peta nama -> posisi frame
  preview_kuis_individu.png / preview_kuis_kelompok.png   gambar pratinjau 1366x768
Semua digambar 4x lalu diperkecil agar tepi halus.
"""
import json
import math
import os
import sys

from PIL import Image, ImageDraw, ImageFilter, ImageFont

OUT = os.path.abspath(sys.argv[1]) if len(sys.argv) > 1 else os.getcwd()
WHICH = sys.argv[2] if len(sys.argv) > 2 else "semua"
os.makedirs(os.path.join(OUT, "sprites"), exist_ok=True)

FONT_B = "/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf"
FONT_R = "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf"


def font(sz, bold=True):
    for p in (FONT_B if bold else FONT_R, "C:/Windows/Fonts/arialbd.ttf", "/System/Library/Fonts/Supplemental/Arial Bold.ttf"):
        if os.path.exists(p):
            return ImageFont.truetype(p, int(sz))
    return ImageFont.load_default()


# ------------------------------------------------------------------ palet
RED = ((239, 68, 68), (153, 27, 27), (252, 165, 165))
BLUE = ((59, 130, 246), (30, 64, 175), (147, 197, 253))
AMBER = ((245, 158, 11), (146, 64, 14), (253, 224, 71))
GREEN = ((34, 197, 94), (21, 94, 48), (134, 239, 172))
GOLD = ((250, 204, 21), (161, 98, 7), (254, 249, 195))
SILVER = ((203, 213, 225), (100, 116, 139), (248, 250, 252))
BRONZE = ((217, 138, 74), (120, 53, 15), (253, 186, 116))
STEEL = ((100, 116, 139), (30, 41, 59), (203, 213, 225))
BG0, BG1 = (6, 10, 24), (18, 30, 62)
PANEL = (28, 38, 62)


def rgba(c, a=255):
    return (c[0], c[1], c[2], a)


def lerp(a, b, t):
    return tuple(int(a[i] + (b[i] - a[i]) * t) for i in range(3))


def vgrad(w, h, top, bot):
    g = Image.new("RGB", (1, h))
    for y in range(h):
        g.putpixel((0, y), lerp(top, bot, y / max(1, h - 1)))
    return g.resize((w, h)).convert("RGBA")


def rrect_img(w, h, r, top, bot, border=None, bw=0):
    """Persegi membulat dengan gradien vertikal (+ garis tepi)."""
    base = vgrad(w, h, top, bot)
    mask = Image.new("L", (w, h), 0)
    ImageDraw.Draw(mask).rounded_rectangle([0, 0, w - 1, h - 1], radius=r, fill=255)
    base.putalpha(mask)
    if border and bw:
        ImageDraw.Draw(base).rounded_rectangle([0, 0, w - 1, h - 1], radius=r, outline=rgba(border), width=bw)
    return base


def shadow(canvas, box, r, blur=18, off=(0, 8), alpha=120):
    if canvas.size == (CELL * SS, CELL * SS):
        return                      # sprite memakai with_shadow() yang mengikuti bentuk
    x0, y0, x1, y1 = box
    pad = blur * 3
    sh = Image.new("RGBA", (x1 - x0 + pad * 2, y1 - y0 + pad * 2), (0, 0, 0, 0))
    ImageDraw.Draw(sh).rounded_rectangle([pad, pad, pad + x1 - x0, pad + y1 - y0], radius=r, fill=(0, 0, 0, alpha))
    sh = sh.filter(ImageFilter.GaussianBlur(blur))
    canvas.alpha_composite(sh, (x0 - pad + off[0], y0 - pad + off[1]))


# ------------------------------------------------------------ SPRITE SHEET
CELL = 64
SS = 4
NAMES = [
    # baris 0: bentuk pilihan jawaban (tombol A-D layar proyektor)
    "jawab_a_segitiga", "jawab_b_belah_ketupat", "jawab_c_lingkaran", "jawab_d_persegi",
    "jawab_benar", "jawab_salah", "buzzer", "stopwatch",
    # baris 1: medali peringkat
    "medali_1", "medali_2", "medali_3", "medali_4",
    "mahkota", "piala", "bintang", "petir",
    # baris 2: lambang tim
    "tim_garuda_merah", "tim_rajawali_biru", "tim_cendrawasih_kuning", "tim_komodo_hijau",
    "tim_garuda_merah_dim", "tim_rajawali_biru_dim", "tim_cendrawasih_kuning_dim", "tim_komodo_hijau_dim",
    # baris 3: lencana status
    "lencana_juara", "lencana_streak", "lencana_cepat", "lencana_tim",
    "api", "jam_pasir", "kunci", "centang_emas",
]


def sprite_canvas():
    return Image.new("RGBA", (CELL * SS, CELL * SS), (0, 0, 0, 0))


def P(v):
    return int(round(v * SS))


def hl_clip(im, layer):
    """Gabungkan lapisan kilau, dipotong oleh bentuk sprite (alpha tidak menimpa piksel)."""
    from PIL import ImageChops
    layer.putalpha(ImageChops.multiply(layer.split()[3], im.split()[3]))
    im.alpha_composite(layer)


def hl_pie(im, box, a0, a1, color):
    layer = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(layer).pieslice(box, a0, a1, fill=color)
    hl_clip(im, layer)


def hl_poly(im, pts, color):
    layer = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(layer).polygon([(P(x), P(y)) for x, y in pts], fill=color)
    hl_clip(im, layer)


def with_shadow(im, off=(0, 2), blur=1.6, alpha=140):
    a = im.split()[3].point(lambda v: int(v * alpha / 255))
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
    sh.putalpha(a)
    sh = sh.filter(ImageFilter.GaussianBlur(P(blur)))
    out = Image.new("RGBA", im.size, (0, 0, 0, 0))
    out.alpha_composite(sh, (P(off[0]), P(off[1])))
    out.alpha_composite(im)
    return out


def poly(d, pts, fill, outline=None, w=0):
    d.polygon([(P(x), P(y)) for x, y in pts], fill=fill, outline=outline, width=P(w) if w else 0)


def tile_base(pal, glyph):
    """Tombol berbingkai dengan kilau; glyph(d) menggambar simbol putih di tengah."""
    im = sprite_canvas()
    shadow(im, (P(6), P(6), P(58), P(58)), P(12), blur=P(2), off=(0, P(2)), alpha=110)
    tile = rrect_img(P(52), P(52), P(12), pal[0], lerp(pal[0], pal[1], 0.85), border=pal[2], bw=P(2))
    d = ImageDraw.Draw(tile)
    gl = Image.new("RGBA", tile.size, (0, 0, 0, 0))
    ImageDraw.Draw(gl).rounded_rectangle([P(3), P(3), P(49), P(24)], radius=P(9), fill=(255, 255, 255, 46))
    tile.alpha_composite(gl)
    im.alpha_composite(tile, (P(6), P(5)))
    d = ImageDraw.Draw(im)
    glyph(d)
    return im


def g_triangle(d):
    poly(d, [(32, 17), (47, 44), (17, 44)], (255, 255, 255, 255))


def g_diamond(d):
    poly(d, [(32, 15), (48, 31), (32, 47), (16, 31)], (255, 255, 255, 255))


def g_circle(d):
    d.ellipse([P(17), P(16), P(47), P(46)], fill=(255, 255, 255, 255))


def g_square(d):
    d.rounded_rectangle([P(18), P(17), P(46), P(45)], radius=P(3), fill=(255, 255, 255, 255))


def g_check(d):
    d.line([(P(18), P(32)), (P(28), P(42)), (P(47), P(20))], fill=(255, 255, 255, 255), width=P(6), joint="curve")


def g_cross(d):
    d.line([(P(20), P(18)), (P(44), P(42))], fill=(255, 255, 255, 255), width=P(6))
    d.line([(P(44), P(18)), (P(20), P(42))], fill=(255, 255, 255, 255), width=P(6))


def g_buzzer(d):
    d.ellipse([P(16), P(30), P(48), P(46)], fill=(255, 255, 255, 255))
    d.pieslice([P(19), P(14), P(45), P(46)], 180, 360, fill=(255, 255, 255, 255))
    d.rectangle([P(30), P(11), P(34), P(16)], fill=(255, 255, 255, 255))
    d.rounded_rectangle([P(14), P(44), P(50), P(49)], radius=P(2), fill=(255, 255, 255, 255))


def g_stopwatch(d):
    d.ellipse([P(16), P(20), P(48), P(52)], outline=(255, 255, 255, 255), width=P(4))
    d.rectangle([P(29), P(12), P(35), P(18)], fill=(255, 255, 255, 255))
    d.line([(P(32), P(36)), (P(32), P(26))], fill=(255, 255, 255, 255), width=P(3))
    d.line([(P(32), P(36)), (P(40), P(40))], fill=(255, 255, 255, 255), width=P(3))


def star_pts(cx, cy, ro, ri, n=5, rot=-math.pi / 2):
    pts = []
    for i in range(n * 2):
        a = rot + i * math.pi / n
        r = ro if i % 2 == 0 else ri
        pts.append((cx + r * math.cos(a), cy + r * math.sin(a)))
    return pts


def medal(pal, num):
    im = sprite_canvas()
    d = ImageDraw.Draw(im)
    # pita
    poly(d, [(20, 4), (32, 4), (38, 26), (26, 26)], rgba(lerp(pal[0], (200, 40, 40), 0.55)))
    poly(d, [(32, 4), (44, 4), (38, 26), (26, 26)], rgba(lerp(pal[0], (40, 70, 200), 0.55)))
    shadow(im, (P(12), P(22), P(52), P(60)), P(20), blur=P(2), off=(0, P(2)), alpha=110)
    d = ImageDraw.Draw(im)
    d.ellipse([P(10), P(20), P(54), P(62)], fill=rgba(pal[1]))
    d.ellipse([P(12), P(21), P(52), P(60)], fill=rgba(pal[0]))
    d.ellipse([P(17), P(26), P(47), P(55)], fill=rgba(lerp(pal[0], pal[1], 0.25)), outline=rgba(pal[2]), width=P(1.5))
    hl_pie(im, [P(14), P(23), P(50), P(50)], 190, 280, (255, 255, 255, 80))
    d = ImageDraw.Draw(im)
    d.text((P(32), P(40.5)), str(num), font=font(P(22)), fill=rgba(lerp(pal[1], (0, 0, 0), 0.25)), anchor="mm")
    return im


def crown():
    im = sprite_canvas()
    shadow(im, (P(8), P(18), P(56), P(52)), P(8), blur=P(2), off=(0, P(2)), alpha=110)
    d = ImageDraw.Draw(im)
    pts = [(9, 46), (9, 20), (21, 32), (32, 14), (43, 32), (55, 20), (55, 46)]
    poly(d, pts, rgba(GOLD[1]))
    pts2 = [(11, 44), (11, 25), (21, 35), (32, 18), (43, 35), (53, 25), (53, 44)]
    poly(d, pts2, rgba(GOLD[0]))
    d.rounded_rectangle([P(9), P(44), P(55), P(52)], radius=P(3), fill=rgba(GOLD[1]))
    d.rounded_rectangle([P(10), P(44), P(54), P(50)], radius=P(3), fill=rgba(GOLD[2]))
    for x, c in ((14, RED[0]), (32, BLUE[0]), (50, GREEN[0])):
        d.ellipse([P(x - 3), P(46.5 - 2), P(x + 3), P(46.5 + 3)], fill=rgba(c), outline=(255, 255, 255, 255), width=P(0.8))
    for x, y in ((9, 18), (32, 12), (55, 18)):
        d.ellipse([P(x - 3.5), P(y - 3.5), P(x + 3.5), P(y + 3.5)], fill=rgba(GOLD[2]), outline=rgba(GOLD[1]), width=P(1))
    return im


def trophy():
    im = sprite_canvas()
    shadow(im, (P(14), P(8), P(50), P(58)), P(8), blur=P(2), off=(0, P(2)), alpha=100)
    d = ImageDraw.Draw(im)
    d.arc([P(5), P(12), P(24), P(34)], 90, 270, fill=rgba(GOLD[1]), width=P(3.5))
    d.arc([P(40), P(12), P(59), P(34)], 270, 90, fill=rgba(GOLD[1]), width=P(3.5))
    poly(d, [(16, 9), (48, 9), (45, 33), (32, 42), (19, 33)], rgba(GOLD[1]))
    poly(d, [(18, 11), (46, 11), (43, 32), (32, 40), (21, 32)], rgba(GOLD[0]))
    hl_pie(im, [P(20), P(11), P(34), P(30)], 100, 200, (255, 255, 255, 90))
    d = ImageDraw.Draw(im)
    d.rectangle([P(29), P(40), P(35), P(50)], fill=rgba(GOLD[1]))
    d.rounded_rectangle([P(19), P(49), P(45), P(57)], radius=P(2.5), fill=rgba(GOLD[1]))
    d.rounded_rectangle([P(20), P(49), P(44), P(55)], radius=P(2.5), fill=rgba(GOLD[0]))
    poly(d, star_pts(32, 22, 7, 3, 5), rgba(GOLD[2]))
    return im


def star_sprite(pal=GOLD):
    im = sprite_canvas()
    shadow(im, (P(8), P(8), P(56), P(56)), P(10), blur=P(2), off=(0, P(2)), alpha=100)
    d = ImageDraw.Draw(im)
    poly(d, star_pts(32, 34, 26, 11, 5), rgba(pal[1]))
    poly(d, star_pts(32, 34, 23, 9.5, 5), rgba(pal[0]))
    hl_poly(im, star_pts(32, 31, 12, 5, 5), rgba(pal[2], 200))
    return im


def bolt():
    im = sprite_canvas()
    shadow(im, (P(14), P(6), P(50), P(58)), P(8), blur=P(2), off=(0, P(2)), alpha=100)
    d = ImageDraw.Draw(im)
    pts = [(36, 4), (14, 36), (28, 36), (22, 60), (50, 26), (35, 26)]
    poly(d, pts, rgba(AMBER[1]))
    poly(d, [(36, 8), (19, 34), (31, 34), (26, 54), (45, 28), (33, 28)], rgba(GOLD[0]))
    hl_poly(im, [(36, 8), (28, 22), (33, 22)], (255, 255, 255, 130))
    return im


def shield(pal, emblem, dim=False):
    im = sprite_canvas()
    shadow(im, (P(10), P(6), P(54), P(58)), P(12), blur=P(2), off=(0, P(2)), alpha=110)
    d = ImageDraw.Draw(im)
    outer = [(32, 4), (54, 11), (54, 33), (32, 59), (10, 33), (10, 11)]
    inner = [(32, 8), (50, 14), (50, 32), (32, 54), (14, 32), (14, 14)]
    poly(d, outer, rgba(lerp(pal[2], (255, 255, 255), 0.3)))
    shield_body = Image.new("RGBA", im.size, (0, 0, 0, 0))
    sd = ImageDraw.Draw(shield_body)
    poly(sd, inner, rgba(pal[0]))
    sd.polygon([(P(x), P(y)) for x, y in [(32, 8), (50, 14), (50, 32), (32, 54)]], fill=rgba(lerp(pal[0], pal[1], 0.55)))
    sd.polygon([(P(x), P(y)) for x, y in [(32, 8), (14, 14), (14, 28), (32, 20)]], fill=(255, 255, 255, 40))
    im.alpha_composite(shield_body)
    d = ImageDraw.Draw(im)
    emblem(d, pal)
    if dim:
        g = im.convert("LA").convert("RGBA")
        g.putalpha(im.split()[3].point(lambda v: int(v * 0.45)))
        return g
    return im


def em_wings(d, pal):                       # Garuda: sayap terbentang
    w = (255, 255, 255, 255)
    for sgn in (-1, 1):
        cx = 32
        pts = [(cx, 36), (cx + sgn * 6, 24), (cx + sgn * 17, 22), (cx + sgn * 14, 28), (cx + sgn * 18, 31),
               (cx + sgn * 13, 34), (cx + sgn * 15, 39), (cx + sgn * 8, 38)]
        poly(d, pts, w)
    poly(d, [(32, 22), (36, 36), (32, 44), (28, 36)], w)
    d.ellipse([P(29.5), P(19), P(34.5), P(25)], fill=(255, 255, 255, 255))


def em_chevrons(d, pal):                    # Elang: panah naik
    w = (255, 255, 255, 255)
    for dy in (0, 10):
        d.line([(P(20), P(33 + dy)), (P(32), P(21 + dy)), (P(44), P(33 + dy))], fill=w, width=P(5), joint="curve")


def em_plume(d, pal):                       # Cendrawasih: burung dengan ekor panjang melengkung
    w = (255, 255, 255, 255)
    d.ellipse([P(27), P(14), P(37), P(24)], fill=w)                         # kepala
    for dx in (-3, 0, 3):                                                   # jambul
        d.line([(P(32 + dx), P(15)), (P(32 + dx * 1.7), P(10))], fill=w, width=P(1.8))
    poly(d, [(37, 18), (42, 20), (37, 22)], w)                              # paruh
    d.ellipse([P(26), P(22), P(38), P(40)], fill=w)                         # badan
    for ex, ey, cx in ((17, 52, 24), (32, 55, 32), (47, 52, 40)):           # tiga bulu ekor
        d.line([(P(32), P(38)), (P(cx), P(46)), (P(ex), P(ey))], fill=w, width=P(2.6), joint="curve")
        d.ellipse([P(ex - 2.6), P(ey - 2.6), P(ex + 2.6), P(ey + 2.6)], fill=w)


def em_lizard(d, pal):                      # Komodo: kadal dilihat dari atas
    w = (255, 255, 255, 255)
    d.ellipse([P(24), P(24), P(40), P(44)], fill=w)                         # badan
    d.ellipse([P(27), P(14), P(37), P(26)], fill=w)                         # kepala
    poly(d, [(28, 43), (36, 43), (32, 56)], w)                              # ekor
    for (x0, y0, x1, y1) in ((26, 29, 17, 25), (38, 29, 47, 25), (26, 39, 17, 43), (38, 39, 47, 43)):
        d.line([(P(x0), P(y0)), (P(x1), P(y1))], fill=w, width=P(3.4), joint="curve")
    d.line([(P(32), P(26)), (P(32), P(42))], fill=rgba(pal[1], 150), width=P(1.6))


def badge(pal, sym):
    im = sprite_canvas()
    shadow(im, (P(8), P(8), P(56), P(56)), P(24), blur=P(2), off=(0, P(2)), alpha=100)
    d = ImageDraw.Draw(im)
    d.ellipse([P(7), P(6), P(57), P(56)], fill=rgba(pal[1]))
    d.ellipse([P(9), P(8), P(55), P(54)], fill=rgba(pal[0]))
    d.ellipse([P(13), P(12), P(51), P(50)], outline=rgba(pal[2]), width=P(1.5))
    hl_pie(im, [P(11), P(10), P(53), P(40)], 190, 350, (255, 255, 255, 55))
    d = ImageDraw.Draw(im)
    sym(d)
    return im


def s_trophy_mini(d):
    w = (255, 255, 255, 255)
    poly(d, [(22, 20), (42, 20), (40, 34), (32, 40), (24, 34)], w)
    d.rectangle([P(30), P(40), P(34), P(45)], fill=w)
    d.rounded_rectangle([P(24), P(44), P(40), P(48)], radius=P(1.5), fill=w)


def s_flame(d):
    w = (255, 255, 255, 255)
    poly(d, [(32, 15), (40, 26), (43, 35), (38, 45), (26, 45), (21, 35), (25, 27), (28, 31)], w)
    d.ellipse([P(28), P(34), P(36), P(44)], fill=rgba(AMBER[0]))


def s_bolt_mini(d):
    poly(d, [(35, 14), (23, 33), (31, 33), (28, 48), (41, 28), (33, 28)], (255, 255, 255, 255))


def s_people(d):
    w = (255, 255, 255, 255)
    for cx, r, y in ((24, 5, 25), (40, 5, 25), (32, 6, 23)):
        d.ellipse([P(cx - r), P(y - r), P(cx + r), P(y + r)], fill=w)
    d.pieslice([P(14), P(32), P(34), P(52)], 180, 360, fill=w)
    d.pieslice([P(30), P(32), P(50), P(52)], 180, 360, fill=w)
    d.pieslice([P(22), P(30), P(42), P(52)], 180, 360, fill=w)


def flame_sprite():
    im = sprite_canvas()
    shadow(im, (P(14), P(6), P(50), P(58)), P(10), blur=P(2), off=(0, P(2)), alpha=100)
    d = ImageDraw.Draw(im)
    pts = [(32, 4), (46, 22), (52, 38), (44, 56), (20, 56), (12, 38), (20, 24), (26, 32)]
    poly(d, pts, rgba((190, 40, 20)))
    poly(d, [(32, 10), (43, 25), (47, 38), (41, 52), (23, 52), (17, 38), (23, 27), (27, 34)], rgba((250, 120, 30)))
    poly(d, [(32, 28), (39, 40), (37, 50), (27, 50), (25, 40)], rgba((255, 225, 90)))
    return im


def hourglass():
    im = sprite_canvas()
    shadow(im, (P(14), P(6), P(50), P(58)), P(8), blur=P(2), off=(0, P(2)), alpha=100)
    d = ImageDraw.Draw(im)
    d.rounded_rectangle([P(13), P(6), P(51), P(12)], radius=P(2), fill=rgba(AMBER[1]))
    d.rounded_rectangle([P(13), P(52), P(51), P(58)], radius=P(2), fill=rgba(AMBER[1]))
    poly(d, [(16, 12), (48, 12), (36, 32), (48, 52), (16, 52), (28, 32)], (190, 215, 245, 255), rgba(SILVER[0]), 1.5)
    poly(d, [(20, 14), (44, 14), (34, 30), (30, 30)], rgba(GOLD[0]))
    poly(d, [(22, 50), (42, 50), (35, 40), (29, 40)], rgba(GOLD[0]))
    return im


def lock():
    im = sprite_canvas()
    shadow(im, (P(14), P(8), P(50), P(58)), P(8), blur=P(2), off=(0, P(2)), alpha=100)
    d = ImageDraw.Draw(im)
    d.arc([P(19), P(8), P(45), P(38)], 180, 360, fill=rgba(SILVER[0]), width=P(5))
    d.line([(P(19), P(23)), (P(19), P(32))], fill=rgba(SILVER[0]), width=P(5))
    d.line([(P(45), P(23)), (P(45), P(32))], fill=rgba(SILVER[0]), width=P(5))
    d.rounded_rectangle([P(13), P(30), P(51), P(57)], radius=P(6), fill=rgba(GOLD[1]))
    d.rounded_rectangle([P(14), P(31), P(50), P(54)], radius=P(6), fill=rgba(GOLD[0]))
    d.ellipse([P(28), P(37), P(36), P(45)], fill=rgba(GOLD[1]))
    d.rectangle([P(30.5), P(42), P(33.5), P(50)], fill=rgba(GOLD[1]))
    return im


def gold_check():
    im = sprite_canvas()
    shadow(im, (P(8), P(8), P(56), P(56)), P(24), blur=P(2), off=(0, P(2)), alpha=100)
    d = ImageDraw.Draw(im)
    d.ellipse([P(7), P(6), P(57), P(56)], fill=rgba(GOLD[1]))
    d.ellipse([P(9), P(8), P(55), P(54)], fill=rgba(GOLD[0]))
    d.line([(P(19), P(32)), (P(28), P(41)), (P(46), P(21))], fill=(255, 255, 255, 255), width=P(6), joint="curve")
    return im


def build_sprites():
    sprites = {
        "jawab_a_segitiga": tile_base(RED, g_triangle),
        "jawab_b_belah_ketupat": tile_base(BLUE, g_diamond),
        "jawab_c_lingkaran": tile_base(AMBER, g_circle),
        "jawab_d_persegi": tile_base(GREEN, g_square),
        "jawab_benar": tile_base(GREEN, g_check),
        "jawab_salah": tile_base(RED, g_cross),
        "buzzer": tile_base(AMBER, g_buzzer),
        "stopwatch": tile_base(BLUE, g_stopwatch),
        "medali_1": medal(GOLD, 1), "medali_2": medal(SILVER, 2), "medali_3": medal(BRONZE, 3), "medali_4": medal(STEEL, 4),
        "mahkota": crown(), "piala": trophy(), "bintang": star_sprite(), "petir": bolt(),
        "tim_garuda_merah": shield(RED, em_wings),
        "tim_rajawali_biru": shield(BLUE, em_chevrons),
        "tim_cendrawasih_kuning": shield(AMBER, em_plume),
        "tim_komodo_hijau": shield(GREEN, em_lizard),
        "tim_garuda_merah_dim": shield(RED, em_wings, True),
        "tim_rajawali_biru_dim": shield(BLUE, em_chevrons, True),
        "tim_cendrawasih_kuning_dim": shield(AMBER, em_plume, True),
        "tim_komodo_hijau_dim": shield(GREEN, em_lizard, True),
        "lencana_juara": badge(GOLD, s_trophy_mini),
        "lencana_streak": badge(RED, s_flame),
        "lencana_cepat": badge(BLUE, s_bolt_mini),
        "lencana_tim": badge(GREEN, s_people),
        "api": flame_sprite(), "jam_pasir": hourglass(), "kunci": lock(), "centang_emas": gold_check(),
    }
    cols = 8
    rows = math.ceil(len(NAMES) / cols)
    sheet = Image.new("RGBA", (cols * CELL, rows * CELL), (0, 0, 0, 0))
    out = {}
    for i, n in enumerate(NAMES):
        im = with_shadow(sprites[n]).resize((CELL, CELL), Image.LANCZOS)
        x, y = (i % cols) * CELL, (i // cols) * CELL
        sheet.paste(im, (x, y))
        out[n] = im
    sheet.save(os.path.join(OUT, "sprites", "layar_bersama_sprites.png"))
    meta = {"image": "layar_bersama_sprites.png", "cellWidth": CELL, "cellHeight": CELL, "columns": cols, "rows": rows,
            "frames": [{"name": n, "x": (i % cols) * CELL, "y": (i // cols) * CELL} for i, n in enumerate(NAMES)]}
    with open(os.path.join(OUT, "sprites", "layar_bersama_sprites.json"), "w", encoding="utf-8") as f:
        json.dump(meta, f, indent=2, ensure_ascii=False)
    return out


# ------------------------------------------------------------- PREVIEW 1366x768
class AD:
    """Pembungkus ImageDraw: fill semi-transparan dicampur (alpha-composite), bukan menimpa piksel."""

    def __init__(self, c):
        self.c = c
        self.d = ImageDraw.Draw(c)

    def textlength(self, *a, **k):
        return self.d.textlength(*a, **k)

    def _call(self, name, args, kw):
        col = kw.get("fill")
        if isinstance(col, tuple) and len(col) == 4 and col[3] < 255:
            layer = Image.new("RGBA", self.c.size, (0, 0, 0, 0))
            getattr(ImageDraw.Draw(layer), name)(*args, **kw)
            self.c.alpha_composite(layer)
        else:
            getattr(self.d, name)(*args, **kw)

    def __getattr__(self, name):
        if name in ("rounded_rectangle", "line", "arc", "ellipse", "text", "rectangle", "polygon", "pieslice"):
            return lambda *a, **k: self._call(name, a, k)
        raise AttributeError(name)


W, H = 1366, 768
Z = 2   # supersampling kanvas preview


def z(v):
    return int(round(v * Z))


def stage_bg():
    bg = vgrad(W * Z, H * Z, BG1, BG0)
    glow = Image.new("RGBA", bg.size, (0, 0, 0, 0))
    gd = ImageDraw.Draw(glow)
    gd.ellipse([z(250), z(120), z(1116), z(760)], fill=(60, 110, 255, 60))
    glow = glow.filter(ImageFilter.GaussianBlur(z(90)))
    bg.alpha_composite(glow)
    d = AD(bg)
    for gx in range(0, W, 48):                       # kisi halus
        d.line([(z(gx), 0), (z(gx), z(H))], fill=(255, 255, 255, 7), width=1)
    for gy in range(0, H, 48):
        d.line([(0, z(gy)), (z(W), z(gy))], fill=(255, 255, 255, 7), width=1)
    return bg


def topbar(c, left, right_text, right_pal, title_color=(255, 255, 255)):
    d = AD(c)
    bar = vgrad(W * Z, z(72), (2, 4, 14), (10, 16, 38))
    c.alpha_composite(bar, (0, 0))
    d.line([(0, z(72)), (z(W), z(72))], fill=(80, 120, 255, 90), width=Z * 2)
    return d


def pill(c, x, y, w, h, text, pal, fsz=17, text_color=(255, 255, 255)):
    shadow(c, (z(x), z(y), z(x + w), z(y + h)), z(h / 2), blur=z(6), off=(0, z(3)), alpha=100)
    pl = rrect_img(z(w), z(h), z(h / 2), lerp(pal[0], (255, 255, 255), 0.12), pal[0], border=pal[2], bw=Z)
    c.alpha_composite(pl, (z(x), z(y)))
    AD(c).text((z(x + w / 2), z(y + h / 2)), text, font=font(z(fsz)), fill=rgba(text_color), anchor="mm")


def ring(c, cx, cy, r, value_frac, pal, big, label):
    """Lingkaran hitung dengan label DI BAWAH lingkaran (tidak lagi bertabrakan)."""
    shadow(c, (z(cx - r), z(cy - r), z(cx + r), z(cy + r)), z(r), blur=z(10), off=(0, z(5)), alpha=120)
    d = AD(c)
    d.ellipse([z(cx - r), z(cy - r), z(cx + r), z(cy + r)], fill=rgba(PANEL))
    d.ellipse([z(cx - r + 7), z(cy - r + 7), z(cx + r - 7), z(cy + r - 7)], fill=(14, 22, 44, 255))
    d.arc([z(cx - r + 3), z(cy - r + 3), z(cx + r - 3), z(cy + r - 3)], 0, 360, fill=(255, 255, 255, 28), width=z(8))
    d.arc([z(cx - r + 3), z(cy - r + 3), z(cx + r - 3), z(cy + r - 3)], -90, -90 + 360 * value_frac, fill=rgba(pal[2]), width=z(8))
    d.text((z(cx), z(cy - 2)), big, font=font(z(r * 0.64)), fill=rgba(pal[2]), anchor="mm")
    d.text((z(cx), z(cy + r + 24)), label, font=font(z(15)), fill=(160, 175, 205, 255), anchor="mm")


def sprite_to(c, spr, cx, cy, size):
    im = spr.resize((z(size), z(size)), Image.LANCZOS)
    c.alpha_composite(im, (z(cx - size / 2), z(cy - size / 2)))


def wrap(text, fnt, maxw, d):
    words, lines, cur = text.split(), [], ""
    for w_ in words:
        t = (cur + " " + w_).strip()
        if d.textlength(t, font=fnt) <= maxw:
            cur = t
        else:
            lines.append(cur); cur = w_
    lines.append(cur)
    return lines


def make_individu(sp):
    c = stage_bg()
    topbar(c, None, None, None)
    d = AD(c)
    pill(c, 36, 17, 250, 38, "SOAL 3 / 10  •  IPA SMP", STEEL, 16)
    # bilah progres soal
    d.rounded_rectangle([z(310), z(31), z(1010), z(41)], radius=z(5), fill=(255, 255, 255, 30))
    d.rounded_rectangle([z(310), z(31), z(310 + 700 * 0.3), z(41)], radius=z(5), fill=rgba(BLUE[0]))
    d.text((z(1030), z(36)), "30%", font=font(z(14)), fill=(160, 175, 205, 255), anchor="lm")
    pill(c, 1086, 15, 244, 42, "PIN  682 910", GREEN, 20)

    # kartu soal
    box = (z(180), z(104), z(1186), z(292))
    shadow(c, box, z(22), blur=z(18), off=(0, z(10)), alpha=150)
    card = rrect_img(box[2] - box[0], box[3] - box[1], z(22), (255, 255, 255), (232, 238, 250), border=(190, 205, 235), bw=Z)
    c.alpha_composite(card, (box[0], box[1]))
    d = AD(c)
    d.rounded_rectangle([z(180), z(104), z(194), z(292)], radius=z(7), fill=rgba(BLUE[0]))
    q = "Organel sel tumbuhan yang berfungsi sebagai tempat berlangsungnya proses fotosintesis menghasilkan glukosa dan oksigen adalah..."
    fq = font(z(31))
    y = 142
    for ln in wrap(q, fq, z(920), d):
        d.text((z(226), z(y)), ln, font=fq, fill=(15, 23, 42, 255), anchor="lm")
        y += 48

    ring(c, 100, 198, 48, 0.5, AMBER, "15", "DETIK")
    ring(c, 1266, 198, 48, 0.62, BLUE, "28", "JAWABAN")

    opts = [("A", "Kloroplas", RED, "jawab_a_segitiga", True), ("B", "Mitokondria", BLUE, "jawab_b_belah_ketupat", False),
            ("C", "Ribosom", AMBER, "jawab_c_lingkaran", False), ("D", "Vakuola Sentral", GREEN, "jawab_d_persegi", False)]
    pos = [(180, 332), (700, 332), (180, 528), (700, 528)]
    bw_, bh_ = 486, 176
    for (letter, label, pal, spr, correct), (x, y) in zip(opts, pos):
        b = (z(x), z(y), z(x + bw_), z(y + bh_))
        shadow(c, b, z(20), blur=z(14), off=(0, z(8)), alpha=140)
        btn = rrect_img(b[2] - b[0], b[3] - b[1], z(20), lerp(pal[0], (255, 255, 255), 0.10), lerp(pal[0], pal[1], 0.55), border=pal[2], bw=Z * 2)
        c.alpha_composite(btn, (b[0], b[1]))
        gl = Image.new("RGBA", btn.size, (0, 0, 0, 0))
        ImageDraw.Draw(gl).rounded_rectangle([z(6), z(6), z(bw_ - 6), z(62)], radius=z(16), fill=(255, 255, 255, 34))
        c.alpha_composite(gl, (b[0], b[1]))
        sprite_to(c, sp[spr], x + 66, y + bh_ / 2, 84)
        d = AD(c)
        d.line([(z(x + 124), z(y + 34)), (z(x + 124), z(y + bh_ - 34))], fill=(255, 255, 255, 70), width=Z * 2)
        d.text((z(x + 150), z(y + bh_ / 2 - 20)), f"PILIHAN {letter}", font=font(z(14)), fill=(255, 255, 255, 190), anchor="lm")
        d.text((z(x + 150), z(y + bh_ / 2 + 14)), label, font=font(z(34)), fill=(255, 255, 255, 255), anchor="lm")
    # footer
    foot = vgrad(W * Z, z(46), (8, 12, 30), (2, 4, 14))
    c.alpha_composite(foot, (0, z(H - 46)))
    d = AD(c)
    d.line([(0, z(H - 46)), (z(W), z(H - 46))], fill=(80, 120, 255, 70), width=Z * 2)
    d.text((z(W / 2), z(H - 23)), "Layar Proyektor Kuis Interaktif  •  Murid Menjawab via Gawai", font=font(z(15)), fill=(160, 175, 205, 255), anchor="mm")
    return c.resize((W, H), Image.LANCZOS).convert("RGB")


def make_kelompok(sp):
    c = stage_bg()
    topbar(c, None, None, None)
    d = AD(c)
    sprite_to(c, sp["piala"], 58, 36, 50)
    d.text((z(92), z(36)), "KLASEMEN SEMENTARA  •  TURNAMEN TIM KELAS", font=font(z(25)), fill=rgba(GOLD[0]), anchor="lm")
    pill(c, 1086, 15, 244, 42, "RONDE 3 DARI 5", STEEL, 18)

    rows = [("GARUDA", "MERAH", RED, "tim_garuda_merah", "medali_1", 14850, 28, 1.00),
            ("RAJAWALI", "BIRU", BLUE, "tim_rajawali_biru", "medali_2", 13420, 25, 0.90),
            ("CENDRAWASIH", "KUNING", AMBER, "tim_cendrawasih_kuning", "medali_3", 11900, 22, 0.80),
            ("KOMODO", "HIJAU", GREEN, "tim_komodo_hijau", "medali_4", 10250, 19, 0.69)]
    y0, rh, gap = 100, 132, 14
    for i, (nama, warna, pal, shield_n, medal_n, pts, benar, frac) in enumerate(rows):
        y = y0 + i * (rh + gap)
        b = (z(80), z(y), z(1286), z(y + rh))
        shadow(c, b, z(20), blur=z(16), off=(0, z(8)), alpha=140)
        card = rrect_img(b[2] - b[0], b[3] - b[1], z(20), (40, 54, 88), (24, 34, 62), border=lerp(pal[0], (255, 255, 255), 0.12), bw=Z * 2)
        c.alpha_composite(card, (b[0], b[1]))
        # pita warna tim di kiri
        ribbon = rrect_img(z(26), z(rh), z(20), pal[0], pal[1])
        rm = Image.new("L", ribbon.size, 0)
        ImageDraw.Draw(rm).rounded_rectangle([0, 0, z(60), z(rh) - 1], radius=z(20), fill=255)
        ribbon.putalpha(Image.composite(ribbon.split()[3], Image.new("L", ribbon.size, 0), rm))
        c.alpha_composite(ribbon, (z(80), z(y)))
        d = AD(c)
        # medali + lambang
        sprite_to(c, sp[medal_n], 150, y + rh / 2 + 2, 82)
        sprite_to(c, sp[shield_n], 252, y + rh / 2, 86)
        d.text((z(318), z(y + 38)), f"TIM {nama}", font=font(z(32)), fill=(255, 255, 255, 255), anchor="lm")
        d.text((z(318 + d.textlength(f'TIM {nama}', font=font(z(32))) / Z + 14), z(y + 40)), f"({warna})", font=font(z(18)), fill=rgba(pal[2]), anchor="lm")
        sub = f"{benar} jawaban benar  •  6 siswa aktif"
        d.text((z(318), z(y + 74)), sub, font=font(z(16), False), fill=(190, 203, 230, 255), anchor="lm")
        # bilah skor relatif
        bx0, bx1, by = 318, 880, y + 100
        d.rounded_rectangle([z(bx0), z(by), z(bx1), z(by + 12)], radius=z(6), fill=(255, 255, 255, 26))
        d.rounded_rectangle([z(bx0), z(by), z(bx0 + (bx1 - bx0) * frac), z(by + 12)], radius=z(6), fill=rgba(pal[0]))
        d.rounded_rectangle([z(bx0), z(by), z(bx0 + (bx1 - bx0) * frac), z(by + 5)], radius=z(3), fill=(255, 255, 255, 60))
        # kotak skor
        sx0, sy0, sx1, sy1 = 960, y + 26, 1250, y + rh - 26
        sc = rrect_img(z(sx1 - sx0), z(sy1 - sy0), z(14), (12, 18, 38), (8, 12, 28), border=lerp(pal[0], (0, 0, 0), 0.2), bw=Z * 2)
        c.alpha_composite(sc, (z(sx0), z(sy0)))
        d = AD(c)
        d.text((z(sx0 + 26), z((sy0 + sy1) / 2 + 1)), f"{pts:,}".replace(",", "."), font=font(z(40)), fill=rgba(GOLD[0]), anchor="lm")
        d.text((z(sx1 - 22), z((sy0 + sy1) / 2 + 8)), "POIN", font=font(z(16)), fill=(190, 203, 230, 255), anchor="rm")
        if i == 0:
            nm_w = d.textlength(f"TIM {nama}", font=font(z(32))) / Z
            wr_w = d.textlength(f"({warna})", font=font(z(18))) / Z
            sprite_to(c, sp["mahkota"], 318 + nm_w + 14 + wr_w + 40, y + 38, 44)
    foot = vgrad(W * Z, z(46), (8, 12, 30), (2, 4, 14))
    c.alpha_composite(foot, (0, z(H - 46)))
    d = AD(c)
    d.line([(0, z(H - 46)), (z(W), z(H - 46))], fill=(80, 120, 255, 70), width=Z * 2)
    d.text((z(W / 2), z(H - 23)), "Akumulasi Skor Kolektif Anggota Tim  •  Klasemen Live Proyektor", font=font(z(15)), fill=(160, 175, 205, 255), anchor="mm")
    return c.resize((W, H), Image.LANCZOS).convert("RGB")


if __name__ == "__main__":
    sp = build_sprites()
    if WHICH in ("individu", "semua"):
        make_individu(sp).save(os.path.join(OUT, "preview_kuis_individu.png"), optimize=True)
    if WHICH in ("kelompok", "semua"):
        make_kelompok(sp).save(os.path.join(OUT, "preview_kuis_kelompok.png"), optimize=True)
    print("selesai ->", OUT)
