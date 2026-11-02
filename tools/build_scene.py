#!/usr/bin/env python3
"""Membuat SVG pemandangan sekolah (viewBox 1600x112, tidak melar: preserveAspectRatio slice)."""


def tree(x, s=1.0):
    def X(v):
        return round(x + (v - x) * s, 1)

    def Y(v):
        return round(112 - (112 - v) * s, 1)

    def R(v):
        return round(v * s, 1)
    parts = [
        f'<path d="M{X(x-7)} 112 L{X(x-4)} {Y(78)} Q{X(x)} {Y(72)} {X(x+4)} {Y(78)} L{X(x+7)} 112 Z" fill="#5c3818"/>',
        f'<path d="M{X(x+1)} 112 L{X(x+2)} {Y(76)} Q{X(x+4)} {Y(77)} {X(x+4)} {Y(78)} L{X(x+7)} 112 Z" fill="#3f2610"/>',
    ]
    dark = [(-27, 66, 21), (27, 64, 23), (0, 46, 29), (-8, 78, 20), (16, 79, 19), (-30, 82, 14), (32, 82, 14)]
    mid = [(-24, 62, 15), (24, 60, 17), (-2, 42, 21), (-10, 74, 13), (14, 74, 13)]
    light = [(-6, 34, 9), (-28, 56, 6), (18, 52, 7), (4, 64, 5), (-14, 70, 5)]
    for dx, y, r in dark:
        parts.append(f'<circle cx="{X(x+dx)}" cy="{Y(y)}" r="{R(r)}" fill="#14532d"/>')
    for dx, y, r in mid:
        parts.append(f'<circle cx="{X(x+dx)}" cy="{Y(y)}" r="{R(r)}" fill="#166534"/>')
    for dx, y, r in light:
        parts.append(f'<circle cx="{X(x+dx)}" cy="{Y(y)}" r="{R(r)}" fill="#4ade80" opacity=".42"/>')
    return "\n".join(parts)


def bush(x, w=44, h=16):
    return (f'<ellipse cx="{x}" cy="{112 - h/2 + 2}" rx="{w/2}" ry="{h/2 + 2}" fill="#15803d"/>'
            f'<ellipse cx="{x - w*0.2}" cy="{112 - h/2}" rx="{w*0.28}" ry="{h/2 - 1}" fill="#22c55e"/>'
            f'<circle cx="{x + w*0.18}" cy="{112 - h*0.65}" r="2.2" fill="#fde047"/>'
            f'<circle cx="{x - w*0.3}" cy="{112 - h*0.8}" r="1.8" fill="#fb7185"/>')


def windows(x0, y, n, step, w=18, h=22):
    out = []
    for i in range(n):
        x = x0 + i * step
        out.append(f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="1.5" fill="#bae6fd" stroke="#64748b" stroke-width="1.5"/>')
        out.append(f'<path d="M{x + w/2} {y} V{y + h} M{x} {y + h/2} H{x + w}" stroke="#64748b" stroke-width="1"/>')
        out.append(f'<path d="M{x + 2} {y + 3} L{x + 7} {y + 3}" stroke="#ffffff" stroke-width="1.6" stroke-linecap="round" opacity=".8"/>')
        out.append(f'<rect x="{x - 2}" y="{y + h}" width="{w + 4}" height="3" fill="#cbd5e1"/>')
    return "\n".join(out)


def fence(x0, x1):
    out = [f'<path d="M{x0} 99 H{x1} M{x0} 107 H{x1}" stroke="#e2e8f0" stroke-width="2"/>']
    x = x0
    while x <= x1:
        out.append(f'<path d="M{x} 112 V92 L{x + 2.5} 89 L{x + 5} 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>')
        x += 11
    return "\n".join(out)


def scene_svg():
    s = []
    s.append('<svg class="w-full h-20 sm:h-24" viewBox="0 0 1600 112" preserveAspectRatio="xMidYMax slice" fill="none">')
    # bukit
    s.append('<path d="M0 112 L0 66 Q200 28 430 64 T840 58 Q1110 26 1320 60 T1600 52 L1600 112 Z" fill="#86efac" opacity=".55"/>')
    s.append('<path d="M0 112 L0 88 Q240 60 520 84 T1100 80 Q1380 60 1600 82 L1600 112 Z" fill="#4ade80" opacity=".8"/>')
    # pohon belakang
    s.append(tree(150, 1.0))
    s.append(tree(340, 0.72))
    s.append(tree(1440, 1.05))
    s.append(tree(1255, 0.7))
    # pagar
    s.append(fence(430, 556))
    s.append(fence(1044, 1170))
    # sayap kiri
    s.append('<rect x="556" y="60" width="146" height="52" fill="#f1f5f9" stroke="#94a3b8" stroke-width="1.5"/>')
    s.append('<rect x="556" y="60" width="146" height="5" fill="#e2e8f0"/>')
    s.append('<polygon points="548,62 566,44 692,44 708,62" fill="#b91c1c" stroke="#7f1d1d" stroke-width="1.5" stroke-linejoin="round"/>')
    s.append('<polygon points="560,60 570,49 688,49 698,60" fill="#dc2626" opacity=".55"/>')
    s.append(windows(570, 72, 4, 32))
    # sayap kanan
    s.append('<rect x="898" y="60" width="146" height="52" fill="#f1f5f9" stroke="#94a3b8" stroke-width="1.5"/>')
    s.append('<rect x="898" y="60" width="146" height="5" fill="#e2e8f0"/>')
    s.append('<polygon points="892,62 908,44 1034,44 1052,62" fill="#b91c1c" stroke="#7f1d1d" stroke-width="1.5" stroke-linejoin="round"/>')
    s.append('<polygon points="902,60 912,49 1030,49 1040,60" fill="#dc2626" opacity=".55"/>')
    s.append(windows(912, 72, 4, 32))
    # aula tengah
    s.append('<rect x="700" y="36" width="200" height="76" fill="#f8fafc" stroke="#94a3b8" stroke-width="1.8"/>')
    s.append('<rect x="862" y="36" width="38" height="76" fill="#e2e8f0" opacity=".7"/>')
    s.append('<polygon points="688,38 800,4 912,38" fill="#991b1b" stroke="#7f1d1d" stroke-width="2" stroke-linejoin="round"/>')
    s.append('<polygon points="702,37 800,11 898,37" fill="#dc2626"/>')
    s.append('<path d="M712 37 L800 14" stroke="#fecaca" stroke-width="1.5" opacity=".6"/>')
    s.append('<circle cx="800" cy="27" r="10.5" fill="#ffffff" stroke="#0f172a" stroke-width="2"/>')
    s.append('<path d="M800 27 V19.5 M800 27 L805.5 30" stroke="#0f172a" stroke-width="1.8" stroke-linecap="round"/><circle cx="800" cy="27" r="1.4" fill="#dc2626"/>')
    for cx in (718, 758, 842, 882):
        s.append(f'<rect x="{cx - 4}" y="44" width="8" height="68" fill="#e2e8f0" stroke="#cbd5e1" stroke-width="1"/>')
        s.append(f'<rect x="{cx - 6}" y="42" width="12" height="4" rx="1" fill="#cbd5e1"/>')
    s.append('<rect x="758" y="52" width="84" height="13" rx="2.5" fill="#166534" stroke="#fde047" stroke-width="1.4"/>')
    s.append('<text x="800" y="61.6" font-family="Segoe UI, Arial, sans-serif" font-size="7.4" font-weight="800" fill="#fef08a" text-anchor="middle" letter-spacing=".4">SMP ISLAM PARUNG</text>')
    s.append('<path d="M781 112 V84 Q781 70 800 70 Q819 70 819 84 V112 Z" fill="#7c2d12" stroke="#431407" stroke-width="1.5"/>')
    s.append('<path d="M800 70 V112" stroke="#431407" stroke-width="1.5"/>')
    s.append('<path d="M785 86 Q790 76 797 76 M803 76 Q810 76 815 86" stroke="#a8541f" stroke-width="1.4" fill="none" opacity=".8"/>')
    s.append('<circle cx="795" cy="94" r="1.6" fill="#fde047"/><circle cx="805" cy="94" r="1.6" fill="#fde047"/>')
    s.append('<rect x="770" y="104" width="60" height="4" fill="#e2e8f0" stroke="#cbd5e1" stroke-width=".8"/>')
    s.append('<rect x="763" y="108" width="74" height="4" fill="#f1f5f9" stroke="#cbd5e1" stroke-width=".8"/>')
    # tiang bendera + bendera merah putih berkibar
    s.append('<path d="M1088 112 V10" stroke="#cbd5e1" stroke-width="3.2"/><path d="M1088 112 V10" stroke="#f8fafc" stroke-width="1.2"/>')
    s.append('<circle cx="1088" cy="8" r="3.6" fill="#fde047" stroke="#ca8a04" stroke-width="1"/>')
    s.append('<path d="M1090 13 Q1104 8 1118 13 T1146 13 L1146 26 Q1132 31 1118 26 T1090 26 Z" fill="#dc2626"/>')
    s.append('<path d="M1090 26 Q1104 21 1118 26 T1146 26 L1146 39 Q1132 44 1118 39 T1090 39 Z" fill="#ffffff" stroke="#e2e8f0" stroke-width=".6"/>')
    # semak + jalan
    for bx, bw in ((492, 50), (548, 36), (1000, 40), (1070, 56), (600, 30), (996, 28)):
        s.append(bush(bx, bw))
    s.append('<path d="M786 112 L814 112 L826 112 L774 112 Z" fill="#e2e8f0"/>')
    s.append("</svg>")
    return "\n".join(s)


if __name__ == "__main__":
    print(scene_svg())
