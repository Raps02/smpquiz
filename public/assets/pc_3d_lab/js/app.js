/* ============================================================
 * PC 3D LAB: Jelajahi (putar, pecah, info) & Susun Ulang (drag, kuis)
 * ============================================================ */

const $ = (id) => document.getElementById(id);
const clamp = (v, a, b) => Math.max(a, Math.min(b, v));
const ease = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
const IDS = Object.keys(LAYOUT);

function shuffle(arr) {
    const a = [...arr];
    for (let i = a.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [a[i], a[j]] = [a[j], a[i]];
    }
    return a;
}
const fmtTime = (s) => `${String(Math.floor(s / 60)).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}`;

/* ============================================================
 * SOAL DARI GURU (QuizMaster)
 * - Soal pilihan ganda yang ditandai komponen muncul saat komponen itu terpasang.
 * - Komponen tanpa soal guru: soal bawaan game (latihan, tidak dinilai).
 * - Soal "klik komponen 3D" ditanyakan di tahap Uji Identifikasi setelah PC dirakit.
 * - Soal tanpa penanda / sisa soal ditanyakan setelah PC dirakit, agar semua soal terjawab.
 * ============================================================ */
const CFG = window.PC_LAB_CONFIG || { mode: 'demo', questions: [] };
const IS_PLAYER = CFG.mode === 'player';
const KEY_NAMES = {
    mobo: 'Motherboard', cpu: 'CPU (Prosesor)', cooler: 'CPU Cooler', ram: 'RAM', m2: 'SSD M.2',
    gpu: 'VGA / Kartu Grafis', psu: 'PSU (Power Supply)', fan: 'Kipas Casing', panel: 'Panel Samping', post: 'POST'
};

function teacherBank() {
    return (Array.isArray(CFG.questions) ? CFG.questions : []).map((q, idx) => {
        const opts = Array.isArray(q.pilihan) && q.pilihan.length
            ? q.pilihan.map((p) => (p && typeof p === 'object') ? String(p.teks ?? '') : String(p ?? ''))
            : (Array.isArray(q.options) ? q.options.map((o) => String(o ?? '')) : []);
        return {
            teacher: true,
            idx,
            q: String(q.pertanyaan ?? q.question ?? ''),
            o: opts,
            a: Number.isInteger(Number(q.jawaban)) ? Number(q.jawaban) : 0,
            e: String(q.pembahasan ?? q.explanation ?? ''),
            img: q.gambar || q.image || null,
            key: q.komponen || '',
            click: Boolean(q.jawab_klik)
        };
    }).filter((q) => q.q && q.o.length >= 2);
}

function submitTeacherAnswer(idx, optionIndex) {
    if (!IS_PLAYER || !CFG.submitUrl) return;
    const send = (attempt) => fetch(CFG.submitUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CFG.csrf || '' },
        credentials: 'same-origin',
        // Format API QuizMaster: task_id "q_{nomor soal}" + pilihan; nilai dihitung server.
        body: JSON.stringify({ task_id: `q_${idx}`, option_index: optionIndex, answer_index: optionIndex })
    }).then((r) => { if (!r.ok && r.status >= 500 && attempt < 2) setTimeout(() => send(attempt + 1), 1500); })
      .catch(() => { if (attempt < 2) setTimeout(() => send(attempt + 1), 1500); });
    send(0);
}

class App {
    constructor() {
        this.canvas = $('scene');
        this.R = new Renderer(this.canvas);
        const m = buildModels(this.R);
        this.caseNode = m.caseNode;
        this.rotors = m.rotors;

        this.parts = {};
        IDS.forEach((id) => {
            const L = LAYOUT[id];
            const node = m.P[id];
            node.p = [...L.home];
            this.parts[id] = {
                id, node, L,
                homeP: [...L.home], homeQ: Q.ident(),
                expP: V3.add(L.home, L.off), expQ: Q.euler(...L.erot),
                tween: null, installed: true
            };
        });

        // kamera orbit
        this.cam = { theta: 0.95, phi: 1.2, radius: 11, zoom: 1, vTheta: 0, vPhi: 0, target: [0, 0.2, 0] };
        this.autoRotate = true;
        this.explode = 0;
        this.explodeTarget = 0;
        this.mode = 'explore';
        this.selected = null;
        this.ghosts = [];
        this.pointers = new Map();
        this.time = 0;
        this.lastT = performance.now();

        this.buildLabels();
        this.bindUI();
        this.bindPointer();
        // Murid langsung masuk mode Susun (kuis); pratinjau guru mulai dari Jelajahi.
        this.setMode(IS_PLAYER ? 'build' : 'explore');
        requestAnimationFrame((t) => this.loop(t));
    }

    /* ================= LOOP ================= */

    loop(t) {
        const dt = Math.min(0.12, (t - this.lastT) / 1000);
        this.lastT = t;
        this.time += dt;
        this.update(dt);
        this.render();
        requestAnimationFrame((tt) => this.loop(tt));
    }

    update(dt) {
        // putaran kipas
        const fast = this.mode === 'done' ? 3 : 1;
        const spinning = this.mode !== 'build';
        this.rotors.forEach((r) => { if (spinning) r.spinAngle += dt * r.spin * fast; });

        // explode halus
        if (this.mode === 'explore') {
            this.explode += (this.explodeTarget - this.explode) * Math.min(1, dt * 3.2);
            if (Math.abs(this.explodeTarget - this.explode) < 0.001) this.explode = this.explodeTarget;
        }

        // pose komponen
        IDS.forEach((id) => {
            const p = this.parts[id];
            if (p.tween) {
                const tw = p.tween;
                tw.t = Math.min(1, tw.t + dt / tw.dur);
                const k = ease(tw.t);
                p.node.p = V3.lerp(tw.p0, tw.p1, k);
                p.node.q = Q.slerp(tw.q0, tw.q1, k);
                if (tw.t >= 1) { p.tween = null; if (tw.done) tw.done(); }
            } else if (this.mode === 'explore') {
                const S = 0.65;
                const e = ease(clamp(this.explode * (1 + S) - S * p.L.rank, 0, 1));
                p.node.p = V3.lerp(p.homeP, p.expP, e);
                p.node.q = Q.slerp(p.homeQ, p.expQ, e);
            }
        });

        // kamera
        const c = this.cam;
        if (!this.rotating) {
            c.theta += c.vTheta;
            c.phi = clamp(c.phi + c.vPhi, 0.25, 2.2);
            c.vTheta *= 0.93;
            c.vPhi *= 0.9;
            if (this.autoRotate && this.mode === 'explore' && Math.abs(c.vTheta) < 0.0005) c.theta += dt * 0.18;
        }
        // kamera otomatis membingkai casing + semua komponen
        const pts = [[-1.25, -2.5, -2.35], [1.3, 2.5, 2.35]];
        IDS.forEach((id) => pts.push(this.parts[id].node.p));
        const mn = [0, 1, 2].map((i) => Math.min(...pts.map((p) => p[i])) - 0.5);
        const mx = [0, 1, 2].map((i) => Math.max(...pts.map((p) => p[i])) + 0.5);
        const center = V3.scale(V3.add(mn, mx), 0.5);
        const rad = V3.len(V3.sub(mx, mn)) / 2;
        // Uji Identifikasi: model digeser ke atas agar tidak tertutup panel soal di bawah.
        if (this.mode === 'identify') center[1] -= rad * 0.32;
        const vf = this.fov || 0.66;
        const aspect = this.canvas.clientWidth / Math.max(1, this.canvas.clientHeight);
        const hf = 2 * Math.atan(Math.tan(vf / 2) * aspect);
        const fit = (rad / Math.sin(Math.min(vf, hf) / 2)) * 0.82;
        if (!this.dragging) {   // kamera dibekukan saat komponen diseret
            c.target = V3.lerp(c.target, center, Math.min(1, dt * 3));
            c.radius += (fit * c.zoom - c.radius) * Math.min(1, dt * 3);
        }
    }

    render() {
        const R = this.R, c = this.cam;
        R.resize();
        const eye = [
            c.target[0] + c.radius * Math.sin(c.phi) * Math.sin(c.theta),
            c.target[1] + c.radius * Math.cos(c.phi),
            c.target[2] + c.radius * Math.sin(c.phi) * Math.cos(c.theta)
        ];
        const narrow = this.canvas.clientWidth < this.canvas.clientHeight;
        this.fov = narrow ? 0.95 : 0.66;
        R.setCamera(eye, c.target, this.fov);

        const list = [];
        R.collect(this.caseNode, null, null, list);
        IDS.forEach((id) => {
            const before = list.length;
            R.collect(this.parts[id].node, null, id, list);
            if (this.selected === id) {
                const pulse = 0.55 + 0.45 * Math.sin(this.time * 6);
                for (let i = before; i < list.length; i++) list[i].hi = pulse;
            }
        });
        this.ghosts.forEach((g) => {
            const p = this.parts[g];
            const n = new Node(); n.kids = p.node.kids; n.p = p.homeP; n.q = p.homeQ;
            R.collect(n, null, null, list, MAT.ghost);
        });
        this.items = list;
        R.draw(list);
        this.updateLabels();
    }

    /* ================= LABEL ================= */

    buildLabels() {
        this.labels = {};
        IDS.forEach((id) => {
            const el = document.createElement('div');
            el.className = 'lbl';
            el.innerHTML = `<i></i><span>${INFO[id].name}</span>`;
            // label ikut bisa diketuk / diseret seperti komponennya
            el.addEventListener('pointerdown', (e) => { e.preventDefault(); this.onDown(e, id); });
            $('labels').appendChild(el);
            this.labels[id] = el;
        });
    }

    updateLabels() {
        IDS.forEach((id) => {
            const p = this.parts[id], el = this.labels[id];
            let show;
            if (this.mode === 'explore') show = this.explode > 0.55;
            else if (this.mode === 'build') show = !p.installed;
            else show = false;
            const s = show && this.R.project(p.node.p);
            if (!s) { el.style.opacity = 0; el.style.pointerEvents = 'none'; return; }
            el.style.opacity = this.mode === 'explore' ? clamp((this.explode - 0.55) * 3, 0, 1) : 1;
            el.style.pointerEvents = 'auto';
            el.style.transform = `translate(${s.x}px, ${s.y}px)`;
            // komponen yang lebih dekat ke kamera, labelnya di atas
            el.style.zIndex = String(1000 - Math.round(V3.len(V3.sub(p.node.p, this.R.eye)) * 20));
            el.classList.toggle('active', this.selected === id);
        });
    }

    /* ================= INPUT ================= */

    bindPointer() {
        const cv = this.canvas;
        cv.addEventListener('pointerdown', (e) => this.onDown(e));
        cv.addEventListener('pointermove', (e) => this.onMove(e));
        cv.addEventListener('pointerup', (e) => this.onUp(e));
        cv.addEventListener('pointercancel', (e) => this.onUp(e));
        cv.addEventListener('wheel', (e) => {
            e.preventDefault();
            this.zoomBy(Math.exp(e.deltaY * 0.0012));
        }, { passive: false });
    }

    zoomBy(f) {
        const c = this.cam;
        c.zoom = clamp(c.zoom * f, 0.35, 2.2);
    }

    localXY(e) {
        const r = this.canvas.getBoundingClientRect();
        return [e.clientX - r.left, e.clientY - r.top];
    }

    pickAt(x, y) {
        if (!this.items) return null;
        const hits = this.R.pick(this.R.ray(x, y), this.items);
        if (!hits.length) return null;
        // kaca tidak menghalangi komponen di belakangnya
        if (hits[0].tag === 'panel') {
            const behind = hits.find((h) => h.tag !== 'panel');
            if (behind && (this.mode !== 'explore' || this.explode < 0.3) && this.parts.panel.installed) return behind.tag;
        }
        return hits[0].tag;
    }

    onDown(e, forcedHit) {
        if (this.busy) return;
        this.canvas.setPointerCapture(e.pointerId);
        const [x, y] = this.localXY(e);
        this.pointers.set(e.pointerId, { x, y });
        if (this.pointers.size === 2) {
            const [a, b] = [...this.pointers.values()];
            this.pinch = Math.hypot(a.x - b.x, a.y - b.y);
            this.rotating = false;
            this.cancelDrag();
            return;
        }
        this.down = { x, y, lx: x, ly: y, moved: false, hit: forcedHit || this.pickAt(x, y) };
        this.cam.vTheta = 0; this.cam.vPhi = 0;
    }

    onMove(e) {
        if (!this.pointers.has(e.pointerId)) return;
        const [x, y] = this.localXY(e);
        this.pointers.set(e.pointerId, { x, y });

        if (this.pointers.size === 2 && this.pinch) {
            const [a, b] = [...this.pointers.values()];
            const d = Math.hypot(a.x - b.x, a.y - b.y);
            this.zoomBy(this.pinch / d);
            this.pinch = d;
            return;
        }
        const d = this.down;
        if (!d) return;
        if (!d.moved && Math.hypot(x - d.x, y - d.y) > 6) {
            d.moved = true;
            const hp = d.hit && this.parts[d.hit];
            if (this.mode === 'build' && hp && !hp.installed && !(hp.tween && hp.tween.locked)) this.startDrag(d.hit, x, y);
            else { this.rotating = true; this.autoRotate = false; $('btn-auto').classList.remove('on'); }
        }
        if (this.dragging) this.moveDrag(x, y);
        else if (this.rotating) {
            const dx = x - d.lx, dy = y - d.ly;
            this.cam.theta -= dx * 0.008;
            this.cam.phi = clamp(this.cam.phi - dy * 0.006, 0.25, 2.2);
            this.cam.vTheta = -dx * 0.008;
            this.cam.vPhi = -dy * 0.006;
        }
        d.lx = x; d.ly = y;
    }

    onUp(e) {
        this.pointers.delete(e.pointerId);
        if (this.pointers.size < 2) this.pinch = null;
        const d = this.down;
        if (!d || this.pointers.size) return;
        this.down = null;
        if (this.dragging) this.endDrag();
        else if (!d.moved) this.tap(d.hit);
        this.rotating = false;
    }

    tap(id) {
        if (this.mode === 'identify') { if (id) this.answerIdentify(id); return; }
        if (!id) { this.select(null); return; }
        this.select(id);
        if (this.mode === 'build' && !this.parts[id].installed) {
            this.toast(`${INFO[id].name}: seret ke posisinya di dalam casing.`, 'info');
        }
    }

    /* ================= DRAG KOMPONEN (mode Susun) ================= */

    startDrag(id, x, y) {
        const p = this.parts[id];
        p.tween = null;
        const fwd = V3.norm(V3.sub(this.cam.target, this.R.eye));
        const ray = this.R.ray(x, y);
        const hit = this.rayPlane(ray, fwd, p.node.p);
        this.dragging = { id, n: fwd, off: hit ? V3.sub(p.node.p, hit) : [0, 0, 0] };
        this.select(id);
        sounds.pick();
    }

    rayPlane(ray, n, pt) {
        const den = V3.dot(n, ray.d);
        if (Math.abs(den) < 1e-6) return null;
        const t = V3.dot(V3.sub(pt, ray.o), n) / den;
        return t > 0 ? V3.add(ray.o, V3.scale(ray.d, t)) : null;
    }

    moveDrag(x, y) {
        const g = this.dragging, p = this.parts[g.id];
        const hit = this.rayPlane(this.R.ray(x, y), g.n, V3.sub(p.node.p, g.off));
        if (hit) p.node.p = V3.add(hit, g.off);
        // putar perlahan ke orientasi terpasang saat mendekat
        const s1 = this.R.project(p.node.p), s2 = this.R.project(p.homeP);
        if (s1 && s2) {
            const near = clamp(1 - Math.hypot(s1.x - s2.x, s1.y - s2.y) / 300, 0, 1);
            p.node.q = Q.slerp(p.dragQ || (p.dragQ = [...p.node.q]), p.homeQ, near);
        }
    }

    cancelDrag() {
        if (!this.dragging) return;
        const p = this.parts[this.dragging.id];
        this.dragging = null;
        p.dragQ = null;
        this.tweenTo(p, p.expP, p.expQ, 0.5);
    }

    endDrag() {
        const id = this.dragging.id, p = this.parts[id];
        this.dragging = null;
        const s1 = this.R.project(p.node.p), s2 = this.R.project(p.homeP);
        const dist = s1 && s2 ? Math.hypot(s1.x - s2.x, s1.y - s2.y) : 1e9;
        const near = dist < 75 || V3.len(V3.sub(p.node.p, p.homeP)) < 0.7;

        if (!near) {
            p.dragQ = null;
            // biarkan di tempat, tapi kembalikan orientasi melayang
            this.tweenTo(p, p.node.p, p.expQ, 0.35);
            return;
        }
        const missing = p.L.needs.filter((n) => !this.parts[n].installed);
        if (missing.length) {
            p.dragQ = null;
            const msg = id === 'panel'
                ? 'Panel samping dipasang PALING AKHIR, setelah semua komponen terpasang.'
                : (ORDER_MSG[`${id}:${missing[0]}`] || `Pasang ${INFO[missing[0]].name} terlebih dahulu.`);
            this.mistake(msg);
            this.tweenTo(p, p.expP, p.expQ, 0.6);
            return;
        }
        p.dragQ = null;
        this.tweenTo(p, p.homeP, p.homeQ, 0.35, () => this.installed(id));
        p.tween.locked = true;
    }

    tweenTo(p, pos, rot, dur, done) {
        p.tween = { p0: [...p.node.p], q0: [...p.node.q], p1: [...pos], q1: [...rot], t: 0, dur, done };
    }

    installed(id) {
        const p = this.parts[id];
        p.installed = true;
        sounds.place();
        this.addScore(10);
        this.select(null);
        this.updateBuildHud();
        this.toast(`✔ ${INFO[id].name} terpasang!`, 'good');
        const afterQuiz = () => {
            if (IDS.every((k) => this.parts[k].installed)) this.complete();
        };
        const key = p.L.quiz;
        const queue = this.plan.byKey[key] || [];
        if (queue.length) this.askItem(queue.shift(), afterQuiz);
        // Soal bawaan hanya bila guru tidak punya soal apa pun untuk komponen ini.
        else if (this.plan.teacherKeys.has(key)) afterQuiz();
        else this.askQuiz(key, afterQuiz);
    }

    /* ================= MODE ================= */

    setMode(mode) {
        this.mode = mode;
        this.select(null);
        this.ghosts = [];
        document.body.dataset.mode = mode;
        $('tab-explore').classList.toggle('on', mode === 'explore');
        $('tab-build').classList.toggle('on', mode === 'build' || mode === 'done');
        this.cam.zoom = 1;

        if (mode === 'explore') {
            clearInterval(this.timer);
            IDS.forEach((id) => {
                const p = this.parts[id];
                p.installed = true;
                const S = 0.65;
                const e = ease(clamp(this.explode * (1 + S) - S * p.L.rank, 0, 1));
                this.tweenTo(p, V3.lerp(p.homeP, p.expP, e), Q.slerp(p.homeQ, p.expQ, e), 0.6);
            });
            $('hint').textContent = 'Geser / swipe untuk memutar • Scroll / cubit untuk zoom • Ketuk komponen untuk melihat info';
        }

        if (mode === 'build') {
            this.score = 0; this.mistakes = 0; this.quizTotal = 0; this.quizCorrect = 0; this.elapsed = 0;
            this.asked = new Set();
            this.preparePlan();
            $('hud-score').textContent = '0';
            $('hud-mistakes').textContent = '0';
            $('hud-time').textContent = '00:00';
            IDS.forEach((id, i) => {
                const p = this.parts[id];
                p.installed = false;
                setTimeout(() => this.tweenTo(p, p.expP, p.expQ, 0.9), i * 40);
            });
            this.updateBuildHud();
            clearInterval(this.timer);
            this.timer = setInterval(() => {
                if (!this.busy && this.mode === 'build') { this.elapsed++; $('hud-time').textContent = fmtTime(this.elapsed); }
            }, 1000);
            $('hint').textContent = 'Seret setiap komponen ke posisinya di dalam casing. Urutan pemasangan berpengaruh!';
            this.toast('Mode Susun Ulang: mulai dari komponen paling dasar.', 'info');
        }
    }

    updateBuildHud() {
        const n = IDS.filter((id) => this.parts[id].installed).length;
        $('hud-progress').textContent = `${n}/${IDS.length}`;
        $('progress-bar').style.width = `${(n / IDS.length) * 100}%`;
    }

    complete() {
        this.mode = 'done';
        clearInterval(this.timer);
        sounds.beep();
        this.toast('BEEP! POST berhasil, PC menyala! 🎉', 'good');
        setTimeout(() => {
            const tail = [...this.plan.post];
            Object.values(this.plan.byKey).forEach((list) => tail.push(...list.splice(0)));
            tail.push(...this.plan.loose);
            const runTail = () => {
                const next = tail.shift();
                if (next) { this.askItem(next, runTail); return; }
                this.startIdentify(this.plan.click, () => this.showResult());
            };
            if (this.plan.post.length) runTail();
            else this.askQuiz('post', runTail);
        }, 1600);
    }

    showResult() {
        this.playerFinished = true;
        const acc = this.quizTotal ? Math.round((this.quizCorrect / this.quizTotal) * 100) : 0;
        let stars = 1;
        if (acc >= 60 && this.mistakes <= 4) stars = 2;
        if (acc >= 80 && this.mistakes <= 1) stars = 3;
        $('r-score').textContent = this.score;
        $('r-quiz').textContent = `${this.quizCorrect}/${this.quizTotal}`;
        $('r-mistakes').textContent = this.mistakes;
        $('r-time').textContent = fmtTime(this.elapsed);
        $('stars').textContent = '★'.repeat(stars) + '☆'.repeat(3 - stars);
        $('r-comment').textContent = [
            '',
            'PC berhasil dirakit! Pelajari lagi urutan pemasangan dan fungsi komponen supaya makin mahir.',
            'Bagus! Kamu sudah paham sebagian besar prosedur perakitan.',
            'Luar biasa! Rakitan rapi dan pengetahuan hardware-mu mantap. Teknisi sejati!'
        ][stars];
        this.busy = true;
        $('result-modal').classList.remove('hidden');
        if (IS_PLAYER) $('r-quiz').textContent = `${this.teacherCorrect}/${this.teacherTotal}`;
    }

    openEvaluation() {
        $('result-modal').classList.add('hidden');
        if (typeof window.showStudentEvaluationModal === 'function') {
            window.showStudentEvaluationModal({
                studentName: CFG.playerName || 'Murid',
                score: this.teacherCorrect * 100,
                totalQuestions: this.teacherTotal,
                correctCount: this.teacherCorrect,
                rank: 1,
                totalStudents: 1,
                answers: this.answers
            });
        }
    }

    /* ================= SELEKSI & INFO ================= */

    select(id) {
        this.selected = id;
        const card = $('info-card');
        if (!id) { card.classList.add('hidden'); return; }
        const inf = INFO[id];
        $('info-name').textContent = inf.name;
        $('info-desc').textContent = inf.desc;
        $('info-spec').textContent = inf.spec;
        $('info-tip').textContent = inf.tip;
        card.classList.remove('hidden');
        if (this.mode === 'explore') sounds.click();
    }

    /* ================= SKOR, PETUNJUK, KUIS ================= */

    addScore(n) {
        this.score = Math.max(0, (this.score || 0) + n);
        $('hud-score').textContent = this.score;
    }

    mistake(msg) {
        sounds.wrong();
        this.mistakes++;
        this.addScore(-20);
        $('hud-mistakes').textContent = this.mistakes;
        this.toast(`✘ ${msg}`, 'bad');
    }

    showHint() {
        if (this.mode !== 'build' || this.busy) return;
        const next = IDS.filter((id) => !this.parts[id].installed && this.parts[id].L.needs.every((n) => this.parts[n].installed));
        if (!next.length) return;
        this.addScore(-5);
        sounds.click();
        this.ghosts = next;
        next.forEach((id) => this.labels[id].classList.add('pulse'));
        this.toast(`Bisa dipasang sekarang: ${next.map((id) => INFO[id].name).join(', ')}. Posisinya ditandai hijau.`, 'info');
        clearTimeout(this.ghostTimer);
        this.ghostTimer = setTimeout(() => {
            this.ghosts = [];
            next.forEach((id) => this.labels[id].classList.remove('pulse'));
        }, 3500);
    }

    /** Rencana soal guru untuk satu putaran Susun Ulang. */
    preparePlan() {
        const bank = teacherBank();
        const plan = { byKey: {}, post: [], click: [], loose: [], teacherKeys: new Set() };
        bank.forEach((q) => {
            if (q.click && q.key && q.key !== 'post') plan.click.push(q);
            else if (q.key === 'post') plan.post.push(q);
            else if (q.key && KEY_NAMES[q.key]) {
                (plan.byKey[q.key] = plan.byKey[q.key] || []).push(q);
                plan.teacherKeys.add(q.key);
            }
            else plan.loose.push(q);
        });
        this.plan = plan;
        this.teacherTotal = bank.length;
        this.teacherCorrect = 0;
        this.answers = [];
    }

    /** Soal bawaan game (latihan, tidak dinilai guru). */
    askQuiz(key, after) {
        if (!QUIZ[key] || this.asked.has(key)) { if (after) after(); return; }
        this.asked.add(key);
        this.askItem({ ...QUIZ[key], teacher: false }, after);
    }

    /** Tampilkan satu soal pilihan ganda (soal guru: tidak diacak & dikirim ke server). */
    askItem(item, after) {
        this.quizTotal++;
        this.busy = true;

        $('quiz-tag').textContent = item.teacher ? 'KUIS DARI GURU' : 'LATIHAN';
        $('quiz-q').textContent = item.q;
        const img = $('quiz-img');
        if (img) {
            if (item.img) { img.src = item.img; img.classList.remove('hidden'); } else { img.removeAttribute('src'); img.classList.add('hidden'); }
        }
        $('quiz-feedback').className = 'hidden';
        $('quiz-next').classList.add('hidden');
        const correct = item.o[item.a];
        const box = $('quiz-options');
        box.textContent = '';
        let answered = false;
        // Soal guru tampil sesuai urutan A–D (indeks dikirim ke server); soal bawaan diacak.
        const order = item.teacher ? item.o.map((text, i) => ({ text, i })) : shuffle(item.o.map((text, i) => ({ text, i })));

        order.forEach(({ text, i: origIdx }, i) => {
            const b = document.createElement('button');
            b.className = 'opt';
            b.textContent = `${String.fromCharCode(65 + i)}. ${text}`;
            if (origIdx === item.a) b.dataset.correct = '1';
            b.onclick = () => {
                if (answered) return;
                answered = true;
                box.querySelectorAll('.opt').forEach((x) => { x.disabled = true; });
                const ok = origIdx === item.a;
                if (item.teacher) {
                    submitTeacherAnswer(item.idx, origIdx);
                    if (ok) this.teacherCorrect++;
                    this.answers.push({ question: item.q, selectedOption: text, correctKey: correct, isCorrect: ok, explanation: item.e });
                }
                this.showFeedback(ok, correct, item.e);
                if (ok) {
                    sounds.correct();
                    this.quizCorrect++;
                    this.addScore(100);
                    b.classList.add('correct');
                } else {
                    sounds.wrong();
                    b.classList.add('wrong');
                    const right = box.querySelector('[data-correct="1"]');
                    if (right) right.classList.add('correct');
                }
                $('quiz-next').classList.remove('hidden');
            };
            box.appendChild(b);
        });

        $('quiz-next').onclick = () => {
            sounds.click();
            $('quiz-modal').classList.add('hidden');
            this.busy = false;
            if (after) after();
        };
        $('quiz-modal').classList.remove('hidden');
    }

    showFeedback(ok, correctText, explanation, el = $('quiz-feedback')) {
        el.textContent = '';
        const head = document.createElement('b');
        head.textContent = ok ? '✔ Benar! +100' : '✘ Kurang tepat.';
        el.appendChild(head);
        if (!ok && correctText) el.appendChild(document.createTextNode(` Jawaban benar: ${correctText}`.replace(/\.\.$/, '.')));
        if (explanation) {
            el.appendChild(document.createElement('br'));
            el.appendChild(document.createTextNode(explanation));
        }
        el.className = ok ? 'good' : 'bad';
    }

    /* ================= UJI IDENTIFIKASI (jawab dengan klik komponen 3D) ================= */

    startIdentify(list, done) {
        if (!list.length) { done(); return; }
        this.mode = 'identify';
        document.body.dataset.mode = 'identify';
        this.select(null);
        IDS.forEach((id) => { const p = this.parts[id]; this.tweenTo(p, p.expP, p.expQ, 0.9); });
        this.cam.zoom = 1.25;
        this.identifyQueue = [...list];
        this.identifyTotal = list.length;
        this.identifyDone = done;
        $('hint').textContent = 'Putar model bila perlu, lalu ketuk komponen yang dimaksud soal.';
        this.toast('Uji Identifikasi: jawab dengan mengklik komponen 3D!', 'info');
        this.nextIdentify();
    }

    nextIdentify() {
        const panel = $('identify-panel');
        const item = this.identifyQueue.shift();
        this.select(null);
        if (!item) {
            panel.classList.add('hidden');
            this.currentIdentify = null;
            this.mode = 'done';
            document.body.dataset.mode = 'done';
            this.identifyDone();
            return;
        }
        this.currentIdentify = { item, answered: false };
        $('identify-count').textContent = `${this.identifyTotal - this.identifyQueue.length}/${this.identifyTotal}`;
        $('identify-q').textContent = item.q;
        const img = $('identify-img');
        if (item.img) { img.src = item.img; img.classList.remove('hidden'); } else { img.removeAttribute('src'); img.classList.add('hidden'); }
        $('identify-feedback').className = 'hidden';
        $('identify-next').classList.add('hidden');
        panel.classList.remove('hidden');
    }

    answerIdentify(partId) {
        const cur = this.currentIdentify;
        if (!cur || cur.answered) return;
        cur.answered = true;
        const item = cur.item;
        const ok = this.parts[partId].L.quiz === item.key;
        const target = IDS.find((id) => this.parts[id].L.quiz === item.key);
        // Pilihan yang dikirim: kunci bila tepat, selain itu pilihan salah pertama (dinilai server).
        const chosen = ok ? item.a : item.o.findIndex((_, i) => i !== item.a);
        submitTeacherAnswer(item.idx, chosen);
        if (ok) { this.teacherCorrect++; this.quizCorrect++; this.addScore(100); sounds.correct(); } else { sounds.wrong(); }
        this.answers.push({
            question: item.q,
            selectedOption: INFO[partId].name,
            correctKey: KEY_NAMES[item.key] || item.key,
            isCorrect: ok,
            explanation: item.e
        });
        this.showFeedback(ok, ok ? '' : `${KEY_NAMES[item.key] || item.key}. Yang kamu klik: ${INFO[partId].name}.`, item.e, $('identify-feedback'));
        if (target) this.selected = target;   // sorot jawaban yang benar
        $('identify-next').classList.remove('hidden');
    }

    toast(msg, kind = 'info') {
        const t = $('toast');
        t.textContent = msg;
        t.className = `show ${kind}`;
        clearTimeout(this.toastTimer);
        this.toastTimer = setTimeout(() => { t.className = ''; }, 4200);
    }

    /* ================= UI ================= */

    bindUI() {
        $('tab-explore').onclick = () => {
            if (this.busy) return;
            // Murid: Jelajahi baru terbuka setelah perakitan selesai, agar progres kuis tidak hilang.
            if (IS_PLAYER && !this.playerFinished && this.mode === 'build') { this.toast('Selesaikan perakitan dulu, lalu kamu bebas menjelajah.', 'info'); return; }
            sounds.click(); this.setMode('explore');
        };
        $('tab-build').onclick = () => {
            if (this.busy) return;
            // Murid tidak bisa mengulang perakitan setelah selesai (soal guru sudah terjawab).
            if (IS_PLAYER && this.playerFinished) { this.toast('Perakitan sudah selesai. Nilaimu sudah tersimpan.', 'info'); return; }
            sounds.click(); this.setMode('build');
        };

        const slider = $('explode-slider');
        slider.oninput = () => {
            this.explodeTarget = slider.value / 100;
            this.syncExplodeBtn();
        };
        $('btn-explode').onclick = () => {
            sounds.pick();
            this.explodeTarget = this.explodeTarget > 0.5 ? 0 : 1;
            slider.value = this.explodeTarget * 100;
            this.syncExplodeBtn();
        };
        $('btn-reset-cam').onclick = () => {
            sounds.click();
            Object.assign(this.cam, { theta: 0.95, phi: 1.2, vTheta: 0, vPhi: 0, zoom: 1 });
        };
        $('btn-auto').onclick = () => {
            this.autoRotate = !this.autoRotate;
            $('btn-auto').classList.toggle('on', this.autoRotate);
        };
        $('btn-hint').onclick = () => this.showHint();
        if (IS_PLAYER) $('btn-restart').classList.add('hidden');
        $('btn-restart').onclick = () => { sounds.click(); this.setMode('build'); };
        $('info-close').onclick = () => this.select(null);
        $('btn-sound').onclick = () => {
            sounds.enabled = !sounds.enabled;
            $('btn-sound').textContent = sounds.enabled ? '🔊' : '🔇';
        };
        $('identify-next').onclick = () => { sounds.click(); this.nextIdentify(); };
        if (IS_PLAYER) {
            // Murid: satu kali rakit (soal guru hanya dijawab sekali), lalu lihat nilai.
            $('r-again').textContent = 'LIHAT NILAI';
            $('r-again').onclick = () => { this.busy = false; this.openEvaluation(); };
        } else {
            $('r-again').onclick = () => { $('result-modal').classList.add('hidden'); this.busy = false; this.setMode('build'); };
        }
        $('r-explore').onclick = () => { $('result-modal').classList.add('hidden'); this.busy = false; this.setMode('explore'); };
    }

    syncExplodeBtn() {
        const on = this.explodeTarget > 0.5;
        $('btn-explode').innerHTML = on ? '🧩 Satukan' : '💥 Pecah Komponen';
        $('btn-explode').classList.toggle('on', on);
    }
}

window.addEventListener('DOMContentLoaded', () => {
    try {
        window.app = new App();
    } catch (err) {
        $('fallback').classList.remove('hidden');
        $('fallback').querySelector('p').textContent = `Tidak bisa menampilkan 3D: ${err.message}`;
    }
});
