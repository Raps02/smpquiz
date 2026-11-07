/* ============================================================
 * MINI 3D ENGINE (WebGL murni, tanpa library)
 * - matematika vektor / matriks / quaternion
 * - geometri box & silinder
 * - scene graph sederhana (Node)
 * - renderer dengan pencahayaan, transparansi, dan picking (ray vs kotak)
 * ============================================================ */

const V3 = {
    add: (a, b) => [a[0] + b[0], a[1] + b[1], a[2] + b[2]],
    sub: (a, b) => [a[0] - b[0], a[1] - b[1], a[2] - b[2]],
    scale: (a, s) => [a[0] * s, a[1] * s, a[2] * s],
    dot: (a, b) => a[0] * b[0] + a[1] * b[1] + a[2] * b[2],
    cross: (a, b) => [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]],
    len: (a) => Math.hypot(a[0], a[1], a[2]),
    norm: (a) => { const l = Math.hypot(a[0], a[1], a[2]) || 1; return [a[0] / l, a[1] / l, a[2] / l]; },
    lerp: (a, b, t) => [a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t, a[2] + (b[2] - a[2]) * t]
};

const Q = {
    ident: () => [0, 0, 0, 1],
    axis(ax, ang) { const s = Math.sin(ang / 2); return [ax[0] * s, ax[1] * s, ax[2] * s, Math.cos(ang / 2)]; },
    mul(a, b) {
        const [ax, ay, az, aw] = a, [bx, by, bz, bw] = b;
        return [
            aw * bx + ax * bw + ay * bz - az * by,
            aw * by - ax * bz + ay * bw + az * bx,
            aw * bz + ax * by - ay * bx + az * bw,
            aw * bw - ax * bx - ay * by - az * bz
        ];
    },
    euler(x, y, z) { return Q.mul(Q.mul(Q.axis([0, 1, 0], y), Q.axis([1, 0, 0], x)), Q.axis([0, 0, 1], z)); },
    slerp(a, b, t) {
        let [bx, by, bz, bw] = b;
        let c = a[0] * bx + a[1] * by + a[2] * bz + a[3] * bw;
        if (c < 0) { c = -c; bx = -bx; by = -by; bz = -bz; bw = -bw; }
        let s0 = 1 - t, s1 = t;
        if (1 - c > 1e-5) {
            const om = Math.acos(c), so = Math.sin(om);
            s0 = Math.sin((1 - t) * om) / so;
            s1 = Math.sin(t * om) / so;
        }
        return [s0 * a[0] + s1 * bx, s0 * a[1] + s1 * by, s0 * a[2] + s1 * bz, s0 * a[3] + s1 * bw];
    },
    rotate(q, v) {
        const p = Q.mul(Q.mul(q, [v[0], v[1], v[2], 0]), [-q[0], -q[1], -q[2], q[3]]);
        return [p[0], p[1], p[2]];
    }
};

const M4 = {
    ident: () => new Float32Array([1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1]),
    mul(a, b) {
        const o = new Float32Array(16);
        for (let c = 0; c < 4; c++) for (let r = 0; r < 4; r++) {
            o[c * 4 + r] = a[r] * b[c * 4] + a[4 + r] * b[c * 4 + 1] + a[8 + r] * b[c * 4 + 2] + a[12 + r] * b[c * 4 + 3];
        }
        return o;
    },
    fromQT(q, t) {
        const [x, y, z, w] = q;
        return new Float32Array([
            1 - 2 * (y * y + z * z), 2 * (x * y + w * z), 2 * (x * z - w * y), 0,
            2 * (x * y - w * z), 1 - 2 * (x * x + z * z), 2 * (y * z + w * x), 0,
            2 * (x * z + w * y), 2 * (y * z - w * x), 1 - 2 * (x * x + y * y), 0,
            t[0], t[1], t[2], 1
        ]);
    },
    persp(fovy, aspect, n, f) {
        const t = 1 / Math.tan(fovy / 2), m = new Float32Array(16);
        m[0] = t / aspect; m[5] = t; m[10] = (f + n) / (n - f); m[11] = -1; m[14] = (2 * f * n) / (n - f);
        return m;
    },
    lookAt(eye, target, up) {
        const z = V3.norm(V3.sub(eye, target));
        const x = V3.norm(V3.cross(up, z));
        const y = V3.cross(z, x);
        return new Float32Array([
            x[0], y[0], z[0], 0, x[1], y[1], z[1], 0, x[2], y[2], z[2], 0,
            -V3.dot(x, eye), -V3.dot(y, eye), -V3.dot(z, eye), 1
        ]);
    },
    invert(a) {
        const o = new Float32Array(16);
        const [a00, a01, a02, a03, a10, a11, a12, a13, a20, a21, a22, a23, a30, a31, a32, a33] = a;
        const b00 = a00 * a11 - a01 * a10, b01 = a00 * a12 - a02 * a10, b02 = a00 * a13 - a03 * a10;
        const b03 = a01 * a12 - a02 * a11, b04 = a01 * a13 - a03 * a11, b05 = a02 * a13 - a03 * a12;
        const b06 = a20 * a31 - a21 * a30, b07 = a20 * a32 - a22 * a30, b08 = a20 * a33 - a23 * a30;
        const b09 = a21 * a32 - a22 * a31, b10 = a21 * a33 - a23 * a31, b11 = a22 * a33 - a23 * a32;
        let det = b00 * b11 - b01 * b10 + b02 * b09 + b03 * b08 - b04 * b07 + b05 * b06;
        if (!det) return M4.ident();
        det = 1 / det;
        o[0] = (a11 * b11 - a12 * b10 + a13 * b09) * det;
        o[1] = (a02 * b10 - a01 * b11 - a03 * b09) * det;
        o[2] = (a31 * b05 - a32 * b04 + a33 * b03) * det;
        o[3] = (a22 * b04 - a21 * b05 - a23 * b03) * det;
        o[4] = (a12 * b08 - a10 * b11 - a13 * b07) * det;
        o[5] = (a00 * b11 - a02 * b08 + a03 * b07) * det;
        o[6] = (a32 * b02 - a30 * b05 - a33 * b01) * det;
        o[7] = (a20 * b05 - a22 * b02 + a23 * b01) * det;
        o[8] = (a10 * b10 - a11 * b08 + a13 * b06) * det;
        o[9] = (a01 * b08 - a00 * b10 - a03 * b06) * det;
        o[10] = (a30 * b04 - a31 * b02 + a33 * b00) * det;
        o[11] = (a21 * b02 - a20 * b04 - a23 * b00) * det;
        o[12] = (a11 * b07 - a10 * b09 - a12 * b06) * det;
        o[13] = (a00 * b09 - a01 * b07 + a02 * b06) * det;
        o[14] = (a31 * b01 - a30 * b03 - a32 * b00) * det;
        o[15] = (a20 * b03 - a21 * b01 + a22 * b00) * det;
        return o;
    },
    point(m, p, w = 1) {
        const x = m[0] * p[0] + m[4] * p[1] + m[8] * p[2] + m[12] * w;
        const y = m[1] * p[0] + m[5] * p[1] + m[9] * p[2] + m[13] * w;
        const z = m[2] * p[0] + m[6] * p[1] + m[10] * p[2] + m[14] * w;
        const ww = m[3] * p[0] + m[7] * p[1] + m[11] * p[2] + m[15] * w;
        return [x, y, z, ww];
    }
};

/* ---------------- Scene graph ---------------- */
class Node {
    constructor(mesh = null) {
        this.p = [0, 0, 0];
        this.q = [0, 0, 0, 1];
        this.kids = [];
        this.mesh = mesh;      // { geo, mat }
        this.spin = 0;         // rad/detik, berputar pada sumbu Z lokal
        this.spinAngle = 0;
    }
    add(...n) { this.kids.push(...n); return this; }
    at(x, y, z) { this.p = [x, y, z]; return this; }
    rot(x, y, z) { this.q = Q.euler(x, y, z); return this; }
}

/* ---------------- Renderer ---------------- */
class Renderer {
    constructor(canvas) {
        this.canvas = canvas;
        const gl = canvas.getContext('webgl', { antialias: true, alpha: true, premultipliedAlpha: false, preserveDrawingBuffer: true });
        if (!gl) throw new Error('WebGL tidak didukung browser ini.');
        this.gl = gl;
        this.geoCache = {};
        this.items = [];       // hasil traversal frame terakhir (untuk picking)
        this.initShader();
    }

    initShader() {
        const gl = this.gl;
        const vs = `
            attribute vec3 aPos; attribute vec3 aNor;
            uniform mat4 uVP; uniform mat4 uModel;
            varying vec3 vN; varying vec3 vW;
            void main() {
                vec4 w = uModel * vec4(aPos, 1.0);
                vW = w.xyz;
                vN = mat3(uModel) * aNor;
                gl_Position = uVP * w;
            }`;
        const fs = `
            precision mediump float;
            varying vec3 vN; varying vec3 vW;
            uniform vec3 uColor; uniform vec3 uEmi; uniform vec3 uCam;
            uniform float uAlpha; uniform float uMetal; uniform float uHi;
            void main() {
                vec3 N = normalize(vN);
                if (!gl_FrontFacing) N = -N;
                vec3 V = normalize(uCam - vW);
                vec3 L1 = normalize(vec3(0.55, 0.85, 0.65));
                vec3 L2 = normalize(vec3(-0.6, 0.25, -0.7));
                float d1 = max(dot(N, L1), 0.0);
                float d2 = max(dot(N, L2), 0.0) * 0.5;
                float hemi = 0.46 + 0.2 * N.y;
                vec3 H = normalize(L1 + V);
                float sp = pow(max(dot(N, H), 0.0), mix(18.0, 70.0, uMetal)) * mix(0.12, 0.85, uMetal);
                float rim = pow(1.0 - max(dot(N, V), 0.0), 3.0) * 0.35;
                vec3 col = uColor * (hemi + d1 * 0.85 + d2) + sp + rim * vec3(0.35, 0.7, 1.0) + uEmi;
                col += uHi * vec3(0.0, 0.42, 0.55);
                gl_FragColor = vec4(col, uAlpha);
            }`;
        const mk = (type, src) => {
            const s = gl.createShader(type);
            gl.shaderSource(s, src);
            gl.compileShader(s);
            if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) throw new Error(gl.getShaderInfoLog(s));
            return s;
        };
        const p = gl.createProgram();
        gl.attachShader(p, mk(gl.VERTEX_SHADER, vs));
        gl.attachShader(p, mk(gl.FRAGMENT_SHADER, fs));
        gl.linkProgram(p);
        gl.useProgram(p);
        this.prog = p;
        this.loc = {};
        ['aPos', 'aNor'].forEach((n) => { this.loc[n] = gl.getAttribLocation(p, n); });
        ['uVP', 'uModel', 'uColor', 'uEmi', 'uCam', 'uAlpha', 'uMetal', 'uHi'].forEach((n) => { this.loc[n] = gl.getUniformLocation(p, n); });
        gl.enableVertexAttribArray(this.loc.aPos);
        gl.enableVertexAttribArray(this.loc.aNor);
        gl.enable(gl.DEPTH_TEST);
        gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA);
    }

    upload(key, verts, idx, half) {
        const gl = this.gl;
        const vbo = gl.createBuffer();
        gl.bindBuffer(gl.ARRAY_BUFFER, vbo);
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(verts), gl.STATIC_DRAW);
        const ibo = gl.createBuffer();
        gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, ibo);
        gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, new Uint16Array(idx), gl.STATIC_DRAW);
        return (this.geoCache[key] = { vbo, ibo, count: idx.length, half });
    }

    box(w, h, d) {
        const key = `b${w},${h},${d}`;
        if (this.geoCache[key]) return this.geoCache[key];
        const x = w / 2, y = h / 2, z = d / 2;
        const faces = [
            [[1, 0, 0], [[x, -y, -z], [x, y, -z], [x, y, z], [x, -y, z]]],
            [[-1, 0, 0], [[-x, -y, z], [-x, y, z], [-x, y, -z], [-x, -y, -z]]],
            [[0, 1, 0], [[-x, y, -z], [-x, y, z], [x, y, z], [x, y, -z]]],
            [[0, -1, 0], [[-x, -y, z], [-x, -y, -z], [x, -y, -z], [x, -y, z]]],
            [[0, 0, 1], [[-x, -y, z], [x, -y, z], [x, y, z], [-x, y, z]]],
            [[0, 0, -1], [[x, -y, -z], [-x, -y, -z], [-x, y, -z], [x, y, -z]]]
        ];
        const v = [], idx = [];
        faces.forEach(([n, ps], f) => {
            ps.forEach((p) => v.push(...p, ...n));
            const b = f * 4;
            idx.push(b, b + 1, b + 2, b, b + 2, b + 3);
        });
        return this.upload(key, v, idx, [x, y, z]);
    }

    cyl(r, h, seg = 24) {
        const key = `c${r},${h},${seg}`;
        if (this.geoCache[key]) return this.geoCache[key];
        const v = [], idx = [], y = h / 2;
        for (let i = 0; i <= seg; i++) {
            const a = (i / seg) * Math.PI * 2, c = Math.cos(a), s = Math.sin(a);
            v.push(r * c, -y, r * s, c, 0, s, r * c, y, r * s, c, 0, s);
        }
        for (let i = 0; i < seg; i++) { const b = i * 2; idx.push(b, b + 1, b + 3, b, b + 3, b + 2); }
        [[y, 1], [-y, -1]].forEach(([yy, ny]) => {
            const center = v.length / 6;
            v.push(0, yy, 0, 0, ny, 0);
            for (let i = 0; i <= seg; i++) {
                const a = (i / seg) * Math.PI * 2;
                v.push(r * Math.cos(a), yy, r * Math.sin(a), 0, ny, 0);
            }
            for (let i = 0; i < seg; i++) idx.push(center, center + 1 + i, center + 2 + i);
        });
        return this.upload(key, v, idx, [r, y, r]);
    }

    resize() {
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        const w = this.canvas.clientWidth, h = this.canvas.clientHeight;
        if (this.canvas.width !== Math.round(w * dpr) || this.canvas.height !== Math.round(h * dpr)) {
            this.canvas.width = Math.round(w * dpr);
            this.canvas.height = Math.round(h * dpr);
        }
        this.gl.viewport(0, 0, this.canvas.width, this.canvas.height);
    }

    setCamera(eye, target, fov = 0.66) {
        const aspect = this.canvas.clientWidth / Math.max(1, this.canvas.clientHeight);
        this.eye = eye;
        this.view = M4.lookAt(eye, target, [0, 1, 0]);
        this.proj = M4.persp(fov, aspect, 0.1, 100);
        this.vp = M4.mul(this.proj, this.view);
        this.invVP = M4.invert(this.vp);
    }

    /* Kumpulkan semua mesh beserta matriks dunianya */
    collect(node, parentM, tag, out, override) {
        const local = M4.fromQT(node.spin ? Q.mul(node.q, Q.axis([0, 0, 1], node.spinAngle)) : node.q, node.p);
        const world = parentM ? M4.mul(parentM, local) : local;
        if (node.mesh) out.push({ mesh: node.mesh, world, tag, override });
        for (const k of node.kids) this.collect(k, world, tag, out, override);
    }

    draw(list) {
        const gl = this.gl, L = this.loc;
        gl.clearColor(0, 0, 0, 0);
        gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
        gl.uniformMatrix4fv(L.uVP, false, this.vp);
        gl.uniform3fv(L.uCam, this.eye);

        const opaque = [], trans = [];
        for (const it of list) {
            const m = it.override || it.mesh.mat;
            ((m.a ?? 1) < 1 ? trans : opaque).push(it);
        }
        const depth = (it) => { const p = M4.point(this.view, [it.world[12], it.world[13], it.world[14]]); return p[2]; };
        trans.sort((a, b) => depth(a) - depth(b));

        gl.enable(gl.CULL_FACE);
        gl.depthMask(true);
        gl.disable(gl.BLEND);
        opaque.forEach((it) => this.drawItem(it));

        gl.disable(gl.CULL_FACE);
        gl.depthMask(false);
        gl.enable(gl.BLEND);
        trans.forEach((it) => this.drawItem(it));
        gl.depthMask(true);
    }

    drawItem(it) {
        const gl = this.gl, L = this.loc, g = it.mesh.geo;
        const m = it.override || it.mesh.mat;
        gl.bindBuffer(gl.ARRAY_BUFFER, g.vbo);
        gl.vertexAttribPointer(L.aPos, 3, gl.FLOAT, false, 24, 0);
        gl.vertexAttribPointer(L.aNor, 3, gl.FLOAT, false, 24, 12);
        gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, g.ibo);
        gl.uniformMatrix4fv(L.uModel, false, it.world);
        gl.uniform3fv(L.uColor, m.c);
        gl.uniform3fv(L.uEmi, m.e || [0, 0, 0]);
        gl.uniform1f(L.uAlpha, m.a ?? 1);
        gl.uniform1f(L.uMetal, m.m || 0);
        gl.uniform1f(L.uHi, it.hi || 0);
        gl.drawElements(gl.TRIANGLES, g.count, gl.UNSIGNED_SHORT, 0);
    }

    /* Sinar dari posisi layar (piksel CSS) */
    ray(px, py) {
        const w = this.canvas.clientWidth, h = this.canvas.clientHeight;
        const nx = (px / w) * 2 - 1, ny = 1 - (py / h) * 2;
        const a = M4.point(this.invVP, [nx, ny, -1]), b = M4.point(this.invVP, [nx, ny, 1]);
        const o = [a[0] / a[3], a[1] / a[3], a[2] / a[3]];
        const f = [b[0] / b[3], b[1] / b[3], b[2] / b[3]];
        return { o, d: V3.norm(V3.sub(f, o)) };
    }

    /* Proyeksi titik dunia ke layar (piksel CSS) */
    project(p) {
        const c = M4.point(this.vp, p);
        if (c[3] <= 0) return null;
        return {
            x: ((c[0] / c[3]) * 0.5 + 0.5) * this.canvas.clientWidth,
            y: (1 - ((c[1] / c[3]) * 0.5 + 0.5)) * this.canvas.clientHeight
        };
    }

    /* Ray vs kotak lokal tiap mesh. Mengembalikan daftar hit urut jarak. */
    pick(ray, items) {
        const hits = [];
        for (const it of items) {
            if (!it.tag) continue;
            const inv = M4.invert(it.world);
            const o = M4.point(inv, ray.o, 1), d = M4.point(inv, ray.d, 0);
            const h = it.mesh.geo.half;
            let tmin = -Infinity, tmax = Infinity, ok = true;
            for (let i = 0; i < 3; i++) {
                if (Math.abs(d[i]) < 1e-9) {
                    if (o[i] < -h[i] || o[i] > h[i]) { ok = false; break; }
                } else {
                    let t1 = (-h[i] - o[i]) / d[i], t2 = (h[i] - o[i]) / d[i];
                    if (t1 > t2) [t1, t2] = [t2, t1];
                    tmin = Math.max(tmin, t1);
                    tmax = Math.min(tmax, t2);
                    if (tmin > tmax) { ok = false; break; }
                }
            }
            if (ok && tmax > 0) hits.push({ tag: it.tag, t: Math.max(tmin, 0) });
        }
        return hits.sort((a, b) => a.t - b.t);
    }
}
