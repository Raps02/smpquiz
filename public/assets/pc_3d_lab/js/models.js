/* ============================================================
 * MODEL 3D: casing & komponen PC (dibangun dari box + silinder)
 * Satuan: 1 unit ≈ 10 cm. Sumbu: +x = sisi kaca, +y = atas, +z = depan.
 * ============================================================ */

function hex(h) { return [((h >> 16) & 255) / 255, ((h >> 8) & 255) / 255, (h & 255) / 255]; }
function mat(h, o = {}) { return { c: hex(h), e: o.e ? hex(o.e) : null, a: o.a ?? 1, m: o.m || 0 }; }

const MAT = {
    caseDark: mat(0x1b1f27, { m: 0.3 }),
    caseMid: mat(0x262b35, { m: 0.3 }),
    black: mat(0x111317),
    plastic: mat(0x23272f),
    pcb: mat(0x1d4434),
    pcbDark: mat(0x10241b),
    silver: mat(0xb8c0ca, { m: 0.85 }),
    alu: mat(0x9aa3ad, { m: 0.7 }),
    grey: mat(0x4b5361, { m: 0.5 }),
    gold: mat(0xd4a73a, { m: 0.9 }),
    copper: mat(0xc47a45, { m: 0.9 }),
    white: mat(0xe5e7eb),
    sticker: mat(0xc9ced6),
    green: mat(0x14532d),
    yellow: mat(0xe8b923),
    led: mat(0x00b8e6, { e: 0x00b8e6 }),
    ledPurple: mat(0x9d4dff, { e: 0x7a2cff }),
    glass: mat(0x9cc8ff, { a: 0.14, m: 1 }),
    shadow: mat(0x000000, { a: 0.35 }),
    ghost: { c: hex(0x22c55e), e: hex(0x0b4d24), a: 0.32, m: 0 }
};

function buildModels(R) {
    const B = (w, h, d, m) => new Node({ geo: R.box(w, h, d), mat: m });
    const C = (r, h, m, seg) => new Node({ geo: R.cyl(r, h, seg), mat: m });
    const G = () => new Node();
    const rotors = [];

    /* Kipas menghadap sumbu +Z lokal */
    function fan(size, depth, ledMat = MAT.led) {
        const g = G();
        const t = size * 0.07;
        g.add(
            B(size, t, depth, MAT.black).at(0, size / 2 - t / 2, 0),
            B(size, t, depth, MAT.black).at(0, -size / 2 + t / 2, 0),
            B(t, size, depth, MAT.black).at(size / 2 - t / 2, 0, 0),
            B(t, size, depth, MAT.black).at(-size / 2 + t / 2, 0, 0),
            C(size * 0.46, 0.01, MAT.pcbDark, 28).rot(Math.PI / 2, 0, 0).at(0, 0, -depth / 2 + 0.01)
        );
        for (let i = 0; i < 18; i++) {
            const a = (i / 18) * Math.PI * 2;
            g.add(B(size * 0.06, size * 0.06, 0.012, ledMat).at(Math.cos(a) * size * 0.45, Math.sin(a) * size * 0.45, depth / 2 - 0.01).rot(0, 0, a));
        }
        const rotor = G();
        rotor.spin = 4;
        rotor.add(C(size * 0.11, depth * 0.85, MAT.plastic, 20).rot(Math.PI / 2, 0, 0));
        for (let i = 0; i < 7; i++) {
            const a = (i / 7) * Math.PI * 2;
            const bl = B(size * 0.36, size * 0.13, 0.02, MAT.plastic);
            bl.p = [Math.cos(a) * size * 0.25, Math.sin(a) * size * 0.25, 0];
            bl.q = Q.mul(Q.axis([0, 0, 1], a), Q.axis([1, 0, 0], 0.45));
            rotor.add(bl);
        }
        rotors.push(rotor);
        g.add(rotor);
        return g;
    }

    /* ---------- CASING (statis) ---------- */
    const caseNode = G().add(
        C(3.6, 0.01, MAT.shadow, 40).at(0, -2.56, 0),
        B(0.05, 4.8, 4.6, MAT.caseDark).at(-1.2, 0, 0),
        B(2.4, 0.06, 4.6, MAT.caseDark).at(0, 2.4, 0),
        B(2.4, 0.06, 4.6, MAT.caseDark).at(0, -2.4, 0),
        B(2.4, 4.8, 0.08, MAT.caseMid).at(0, 0, 2.3),
        B(2.4, 4.8, 0.06, MAT.caseDark).at(0, 0, -2.3),
        B(0.06, 0.08, 4.6, MAT.grey).at(1.2, 2.36, 0),
        B(0.06, 0.08, 4.6, MAT.grey).at(1.2, -2.36, 0),
        B(0.06, 4.8, 0.08, MAT.grey).at(1.2, 0, 2.28),
        B(0.06, 4.8, 0.08, MAT.grey).at(1.2, 0, -2.28),
        B(2.3, 0.05, 4.5, MAT.caseMid).at(0, -1.38, 0),
        C(0.09, 0.04, MAT.led, 20).at(0.6, 2.44, 1.9),
        B(0.3, 0.12, 0.5, MAT.black).at(-0.9, -2.48, 1.7),
        B(0.3, 0.12, 0.5, MAT.black).at(-0.9, -2.48, -1.7),
        B(0.3, 0.12, 0.5, MAT.black).at(0.9, -2.48, 1.7),
        B(0.3, 0.12, 0.5, MAT.black).at(0.9, -2.48, -1.7)
    );
    for (let i = 0; i < 7; i++) caseNode.add(B(2.0, 0.05, 0.03, MAT.plastic).at(0, -1.8 + i * 0.6, 2.35));
    for (let i = 0; i < 6; i++) caseNode.add(B(0.6, 0.12, 0.05, MAT.grey).at(-0.4, -0.9 + i * 0.2, -2.34));
    caseNode.add(B(0.1, 4.6, 0.06, MAT.led).at(1.15, 0, 2.25));

    /* ---------- KOMPONEN ---------- */
    const P = {};

    // Panel kaca
    P.panel = G().add(B(0.03, 4.7, 4.5, MAT.glass));
    [[2.25, 2.15], [2.25, -2.15], [-2.25, 2.15], [-2.25, -2.15]].forEach(([y, z]) => {
        P.panel.add(C(0.08, 0.06, MAT.silver, 16).rot(0, 0, Math.PI / 2).at(0.04, y, z));
    });

    // Motherboard (pusat dunia: -1.12, 0.7, -0.75)
    P.mobo = G().add(
        B(0.05, 3.0, 2.8, MAT.pcb),
        B(0.03, 0.5, 0.5, MAT.plastic).at(0.04, 0.65, 0.2),
        B(0.02, 0.04, 0.5, MAT.silver).at(0.05, 0.94, 0.2),
        B(0.18, 0.25, 0.9, MAT.grey).at(0.12, 1.15, 0.2),
        B(0.18, 0.9, 0.25, MAT.grey).at(0.12, 0.65, -0.3),
        B(0.06, 1.45, 0.05, MAT.black).at(0.06, 0.65, 0.8),
        B(0.06, 1.45, 0.05, MAT.black).at(0.06, 0.65, 0.92),
        B(0.12, 0.6, 0.12, MAT.white).at(0.09, 0.6, 1.25),
        B(0.05, 0.06, 1.6, MAT.black).at(0.05, -0.65, -0.15),
        B(0.06, 0.08, 0.08, MAT.white).at(0.05, -0.65, 0.68),
        B(0.02, 0.24, 0.05, MAT.black).at(0.035, -0.65, 0.12),
        B(0.08, 0.55, 0.55, MAT.grey).at(0.07, -1.15, 0.55),
        B(0.085, 0.04, 0.5, MAT.ledPurple).at(0.07, -0.9, 0.55),
        B(0.35, 0.9, 0.12, MAT.alu).at(0.17, 0.9, -1.35),
        C(0.1, 0.03, MAT.silver, 20).rot(0, 0, Math.PI / 2).at(0.04, -1.0, -0.65)
    );
    for (let i = 0; i < 6; i++) P.mobo.add(B(0.01, 0.015, 1.1, MAT.pcbDark).at(0.03, -0.3 + i * 0.08, -0.9));

    // CPU
    P.cpu = G().add(
        B(0.02, 0.42, 0.42, MAT.green).at(-0.012, 0, 0),
        B(0.03, 0.34, 0.34, MAT.silver).at(0.012, 0, 0),
        B(0.033, 0.05, 0.05, MAT.gold).at(0.012, -0.17, -0.17)
    );

    // CPU Cooler tower
    P.cooler = G().add(B(0.08, 0.45, 0.45, MAT.copper).at(-0.48, 0, 0));
    [-0.15, -0.05, 0.05, 0.15].forEach((y) => P.cooler.add(C(0.028, 0.95, MAT.copper, 12).rot(0, 0, Math.PI / 2).at(0, y, 0)));
    for (let i = 0; i < 14; i++) P.cooler.add(B(0.015, 1.15, 0.5, MAT.alu).at(-0.38 + i * 0.062, 0, 0));
    P.cooler.add(B(0.05, 1.17, 0.52, MAT.black).at(0.47, 0, 0), B(0.052, 1.0, 0.04, MAT.led).at(0.47, 0, 0.24));
    P.cooler.add(fan(0.95, 0.12).at(0.03, 0, 0.32));

    // RAM
    const ram = () => G().add(
        B(0.3, 1.35, 0.04, mat(0x1f2937, { m: 0.5 })),
        B(0.04, 1.3, 0.045, MAT.led).at(0.17, 0, 0),
        B(0.03, 1.2, 0.035, MAT.gold).at(-0.165, 0, 0)
    );
    P.ram1 = ram();
    P.ram2 = ram();

    // SSD M.2
    P.m2 = G().add(
        B(0.02, 0.22, 0.8, MAT.black),
        B(0.012, 0.16, 0.2, mat(0x050607)).at(0.015, 0, -0.05),
        B(0.012, 0.16, 0.2, mat(0x050607)).at(0.015, 0, 0.18),
        B(0.012, 0.13, 0.12, MAT.plastic).at(0.015, 0, -0.26),
        B(0.022, 0.2, 0.05, MAT.gold).at(0, 0, -0.38),
        B(0.014, 0.14, 0.08, MAT.white).at(0.015, 0, 0.34)
    );

    // VGA
    P.gpu = G().add(
        B(1.24, 0.3, 2.7, mat(0x2a2f38, { m: 0.4 })).at(0, -0.05, 0),
        B(1.24, 0.04, 2.7, mat(0x3a414d, { m: 0.6 })).at(0, 0.2, 0),
        B(1.2, 0.06, 2.6, MAT.pcbDark).at(0, 0.13, 0),
        B(0.02, 0.08, 2.2, MAT.led).at(0.63, 0.05, 0),
        B(1.3, 0.5, 0.03, MAT.silver).at(-0.02, 0, -1.37),
        B(0.04, 0.05, 1.0, MAT.gold).at(-0.63, 0, -0.5),
        B(0.12, 0.14, 0.26, MAT.black).at(0.56, 0.24, 0.9)
    );
    [-0.85, 0, 0.85].forEach((z) => P.gpu.add(fan(0.78, 0.1).rot(Math.PI / 2, 0, 0).at(0, -0.24, z)));

    // PSU
    P.psu = G().add(
        B(1.5, 0.82, 1.7, mat(0x15181d, { m: 0.3 })),
        B(0.01, 0.5, 0.8, MAT.sticker).at(0.755, 0, 0.2),
        B(0.012, 0.18, 0.1, MAT.yellow).at(0.757, 0.08, -0.08),
        B(0.25, 0.25, 0.3, MAT.black).at(0.35, 0.25, 0.95),
        B(0.3, 0.22, 0.04, MAT.black).at(-0.2, 0.1, -0.86)
    );
    P.psu.add(fan(0.75, 0.06, MAT.ledPurple).rot(Math.PI / 2, 0, 0).at(0, -0.43, 0.1));

    // Kipas casing
    P.fanF1 = G().add(fan(1.2, 0.25));
    P.fanF2 = G().add(fan(1.2, 0.25));
    P.fanR = G().add(fan(1.0, 0.25, MAT.ledPurple));

    return { caseNode, P, rotors };
}

/*
 * Data posisi & perilaku tiap komponen
 * home  : posisi terpasang (dunia)
 * off   : arah pecah (ditambahkan ke home)
 * erot  : rotasi saat pecah (euler)
 * rank  : urutan terlepas saat animasi pecah (0 = pertama)
 * needs : komponen yang wajib terpasang lebih dulu (mode Susun)
 * quiz  : kunci soal di QUIZ yang muncul saat komponen terpasang
 */
const LAYOUT = {
    panel:  { home: [1.22, 0, 0],          off: [3.2, 0.9, -2.9],   erot: [0, 0.6, 0.05],    rank: 0,    needs: ['mobo', 'cpu', 'cooler', 'ram1', 'ram2', 'm2', 'gpu', 'psu', 'fanF1', 'fanF2', 'fanR'], quiz: 'panel' },
    cooler: { home: [-0.52, 1.35, -0.55],  off: [2.5, 1.9, 1.3],    erot: [0.4, 0.5, 0.2],   rank: 0.12, needs: ['cpu'],                 quiz: 'cooler' },
    gpu:    { home: [-0.42, 0.05, -0.75],  off: [3.0, -0.9, 1.3],   erot: [0.25, -0.45, 0.2], rank: 0.22, needs: ['mobo', 'm2', 'psu'],  quiz: 'gpu' },
    cpu:    { home: [-1.045, 1.35, -0.55], off: [1.7, 3.5, 2.3],    erot: [0.6, 0.9, 0.3],   rank: 0.3,  needs: ['mobo'],                quiz: 'cpu' },
    ram1:   { home: [-0.91, 1.35, 0.05],   off: [2.0, 1.0, 2.4],    erot: [0.3, 0.6, 0.5],   rank: 0.36, needs: ['mobo'],                quiz: 'ram' },
    ram2:   { home: [-0.91, 1.35, 0.17],   off: [2.7, 0.5, 3.0],    erot: [0.2, 0.9, 0.4],   rank: 0.42, needs: ['mobo'],                quiz: 'ram' },
    m2:     { home: [-1.08, 0.05, -0.4],   off: [2.2, -0.5, 3.2],   erot: [0.3, 1.0, 0.6],   rank: 0.5,  needs: ['mobo'],                quiz: 'm2' },
    psu:    { home: [-0.3, -1.88, -1.3],   off: [2.5, -1.7, 2.6],   erot: [0.2, 0.6, 0.1],   rank: 0.55, needs: [],                      quiz: 'psu' },
    fanF1:  { home: [0, 1.15, 2.12],       off: [0.9, 0.9, 2.8],    erot: [0.3, 0.5, 0],     rank: 0.6,  needs: [],                      quiz: 'fan' },
    fanF2:  { home: [0, -0.15, 2.12],      off: [1.0, -0.9, 3.1],   erot: [-0.2, 0.6, 0],    rank: 0.65, needs: [],                      quiz: 'fan' },
    fanR:   { home: [-0.15, 1.55, -2.12],  off: [0.6, 1.8, -2.4],   erot: [0.2, -0.5, 0],    rank: 0.7,  needs: [],                      quiz: 'fan' },
    mobo:   { home: [-1.12, 0.7, -0.75],   off: [1.0, 3.4, -2.6],   erot: [0.1, 0.7, 0.1],   rank: 0.8,  needs: [],                      quiz: 'mobo' }
};

const ORDER_MSG = {
    'cooler:cpu': 'Pasang CPU dulu. Cooler menempel di atas CPU.',
    'cpu:mobo': 'Pasang motherboard dulu. CPU dipasang di socket motherboard.',
    'ram1:mobo': 'Pasang motherboard dulu. RAM masuk ke slot DIMM di motherboard.',
    'ram2:mobo': 'Pasang motherboard dulu. RAM masuk ke slot DIMM di motherboard.',
    'm2:mobo': 'Pasang motherboard dulu. SSD M.2 masuk ke slot di motherboard.',
    'gpu:mobo': 'Pasang motherboard dulu. VGA masuk ke slot PCIe di motherboard.',
    'gpu:m2': 'Pasang SSD M.2 dulu. Slotnya akan tertutup VGA.',
    'gpu:psu': 'Pasang PSU dulu supaya VGA bisa langsung diberi kabel daya.'
};
