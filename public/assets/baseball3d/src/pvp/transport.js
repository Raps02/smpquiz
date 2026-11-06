// Saluran realtime untuk mode PvP.
//  - 'echo'  : Laravel Echo + Reverb (presence channel bb3d.{kode}, pesan lewat whisper/client event)
//  - 'local' : BroadcastChannel antar-tab di satu browser (untuk demo dan pengujian tanpa server)
// Antarmuka: { me, members: Map, onMembers(cb), on(type, cb), send(type, data), leave() }

class Base {
  constructor(me) {
    this.me = me;
    this.members = new Map();
    this.memberCbs = [];
    this.handlers = new Map();
  }

  onMembers(cb) {
    this.memberCbs.push(cb);
    cb([...this.members.values()]);
  }

  emitMembers() {
    const list = [...this.members.values()];
    for (const cb of this.memberCbs) cb(list);
  }

  on(type, cb) {
    if (!this.handlers.has(type)) this.handlers.set(type, []);
    this.handlers.get(type).push(cb);
  }

  deliver(msg) {
    if (!msg || msg.from === this.me.id) return;
    for (const cb of this.handlers.get(msg.type) ?? []) cb(msg.data, msg.from);
  }
}

class EchoTransport extends Base {
  constructor(me, code, echo, channel) {
    super(me);
    this.name = channel || `bb3d.${code}`;
    this.echo = echo;
  }

  connect() {
    return new Promise((resolve, reject) => {
      let ready = false;
      const norm = (u) => ({ id: String(u.id), name: u.name ?? u.nickname ?? `Siswa ${u.id}`, role: u.role ?? null, team: Number(u.team) || 0 });
      this.ch = this.echo.join(this.name)
        .here((users) => {
          this.members = new Map(users.map((u) => [String(u.id), norm(u)]));
          this.emitMembers();
          if (!ready) {
            ready = true;
            resolve(this);
          }
        })
        .joining((u) => { this.members.set(String(u.id), norm(u)); this.emitMembers(); })
        .leaving((u) => { this.members.delete(String(u.id)); this.emitMembers(); })
        .error((err) => {
          if (!ready) reject(new Error(err?.status === 403 ? 'tidak diizinkan masuk room ini' : 'koneksi realtime gagal'));
        })
        .listenForWhisper('m', (msg) => this.deliver(msg));
    });
  }

  send(type, data) {
    this.ch.whisper('m', { type, from: this.me.id, data });
  }

  leave() {
    this.echo.leave(this.name);
  }
}

class LocalTransport extends Base {
  constructor(me, code) {
    super(me);
    this.bc = new BroadcastChannel(`bb3d-${code}`);
    this.seen = new Map();
  }

  connect() {
    this.members.set(this.me.id, this.me);
    this.bc.onmessage = (ev) => {
      const m = ev.data;
      if (m.sys) {
        if (m.member.id === this.me.id) return;
        if (m.sys === 'bye') {
          this.seen.delete(m.member.id);
          if (this.members.delete(m.member.id)) this.emitMembers();
          return;
        }
        const isNew = !this.members.has(m.member.id);
        this.members.set(m.member.id, m.member);
        this.seen.set(m.member.id, Date.now());
        if (m.sys === 'hello') this.bc.postMessage({ sys: 'here', member: this.me });
        if (isNew) this.emitMembers();
        return;
      }
      this.deliver(m);
    };
    this.bc.postMessage({ sys: 'hello', member: this.me });
    this.beat = setInterval(() => {
      this.bc.postMessage({ sys: 'beat', member: this.me });
      const now = Date.now();
      let changed = false;
      for (const [id, t] of this.seen) {
        if (now - t > 6000) {
          this.seen.delete(id);
          this.members.delete(id);
          changed = true;
        }
      }
      if (changed) this.emitMembers();
    }, 2000);
    this.unload = () => this.bc.postMessage({ sys: 'bye', member: this.me });
    window.addEventListener('pagehide', this.unload);
    return new Promise((resolve) => setTimeout(() => { this.emitMembers(); resolve(this); }, 300));
  }

  send(type, data) {
    this.bc.postMessage({ type, from: this.me.id, data });
  }

  leave() {
    this.unload();
    clearInterval(this.beat);
    window.removeEventListener('pagehide', this.unload);
    this.bc.close();
  }
}

export async function connectTransport({ kind = 'echo', code, me, channel }) {
  const who = { id: String(me.id), name: me.name, role: me.role ?? null };
  if (kind === 'local') return new LocalTransport(who, code).connect();
  if (!window.Echo) throw new Error('Laravel Echo belum dimuat di halaman ini (window.Echo tidak ada). Lihat README bagian Reverb.');
  return new EchoTransport(who, code, window.Echo, channel).connect();
}
