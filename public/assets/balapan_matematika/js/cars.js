// 8 desain mobil kartun (SVG, tanpa file gambar). Menghadap ke kanan.
// carSVG(index) → string SVG. Roda punya class "wheel" agar bisa berputar saat mobil maju.
const CAR_SHAPES = {
  sport: {
    body: 'M6,46 Q6,34 26,31 L46,29 Q58,15 76,15 L88,17 Q100,28 112,32 Q118,35 116,47 Z',
    win: 'M52,30 Q61,20 73,20 L84,21 Q90,26 93,31 Z',
    stripe: 'M14,40 L108,38',
    wheels: [[30, 48, 10], [94, 48, 10]],
    light: [111, 38],
  },
  monster: {
    body: 'M8,36 L20,23 L44,21 L52,8 L84,8 L94,21 L112,24 L114,40 L8,42 Z',
    win: 'M56,12 L81,12 L88,21 L52,21 Z',
    stripe: 'M14,33 L110,33',
    wheels: [[30, 45, 15], [92, 45, 15]],
    light: [110, 29],
  },
  van: {
    body: 'M8,24 Q8,10 22,10 L82,10 Q94,10 102,24 L112,30 Q116,44 110,47 L12,47 Q6,47 8,24 Z',
    win: 'M84,14 Q92,15 98,27 L84,27 Z M20,15 L44,15 L44,27 L20,27 Z M50,15 L76,15 L76,27 L50,27 Z',
    stripe: 'M10,36 L112,36',
    wheels: [[30, 48, 10], [92, 48, 10]],
    light: [111, 37],
  },
  bubble: {
    body: 'M8,47 Q6,34 22,32 Q32,9 60,9 Q88,9 98,32 Q114,34 112,47 Z',
    win: 'M38,30 Q46,15 60,15 Q76,15 83,30 Z',
    stripe: 'M12,40 L108,40',
    wheels: [[30, 48, 10], [90, 48, 10]],
    light: [109, 39],
  },
};

const CAR_DESIGNS = [
  { shape: 'monster', body: '#7ccc2e', dark: '#4d8f12', accent: '#ff9f1c' },
  { shape: 'van', body: '#9b5de5', dark: '#6a32b3', accent: '#ffd23f' },
  { shape: 'bubble', body: '#ff5d73', dark: '#c22e47', accent: '#3a86ff' },
  { shape: 'sport', body: '#3a86ff', dark: '#1d4fb8', accent: '#ffffff' },
  { shape: 'sport', body: '#ff9f1c', dark: '#c46a00', accent: '#2b2d42' },
  { shape: 'monster', body: '#2b2d42', dark: '#14151f', accent: '#f72585' },
  { shape: 'bubble', body: '#ffd23f', dark: '#c99a00', accent: '#ef476f' },
  { shape: 'van', body: '#06d6a0', dark: '#03966f', accent: '#ffffff' },
];

function carSVG(index, number) {
  const d = CAR_DESIGNS[((index % CAR_DESIGNS.length) + CAR_DESIGNS.length) % CAR_DESIGNS.length];
  const s = CAR_SHAPES[d.shape];
  const wheels = s.wheels.map(([x, y, r]) => `
    <g class="wheel" style="transform-origin:${x}px ${y}px">
      <circle cx="${x}" cy="${y}" r="${r}" fill="#22252f"/>
      <circle cx="${x}" cy="${y}" r="${r * 0.55}" fill="#d9dde6"/>
      <circle cx="${x}" cy="${y}" r="${r * 0.2}" fill="#8a90a0"/>
      <rect x="${x - 1}" y="${y - r * 0.55}" width="2" height="${r * 1.1}" fill="#8a90a0"/>
    </g>`).join('');
  return `<svg class="car-svg" viewBox="0 0 120 64" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <ellipse cx="62" cy="60" rx="52" ry="3.5" fill="rgba(0,0,0,.22)"/>
    <path d="${s.body}" fill="${d.body}" stroke="${d.dark}" stroke-width="3" stroke-linejoin="round"/>
    <path d="${s.stripe}" stroke="${d.accent}" stroke-width="4" stroke-linecap="round" opacity=".9"/>
    <path d="${s.win}" fill="#bfe9ff" stroke="${d.dark}" stroke-width="2" stroke-linejoin="round"/>
    <circle cx="${s.light[0]}" cy="${s.light[1]}" r="3" fill="#fff6a8" stroke="${d.dark}" stroke-width="1.5"/>
    ${number !== undefined ? `<circle cx="62" cy="38" r="7" fill="#fff" stroke="${d.dark}" stroke-width="1.5"/>
    <text x="62" y="41.5" font-size="9" font-weight="800" text-anchor="middle" fill="${d.dark}" font-family="sans-serif">${number}</text>` : ''}
    ${wheels}
  </svg>`;
}

function carColor(index) {
  return CAR_DESIGNS[index % CAR_DESIGNS.length].body;
}
