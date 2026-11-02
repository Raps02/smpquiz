    /* ============ Karakter siswa (SVG, viewBox 0 0 100 120) ============
       Urutan lapisan: rambut/hijab belakang -> badan & kerah -> leher -> telinga -> wajah
       -> mata/alis/hidung/mulut -> rambut depan -> kacamata. Hijab selalu di BELAKANG wajah. */
    const SKIN_TONES = ['#ffdcc2', '#f6c9a0', '#e8b384', '#d19a6a', '#b9784a'];
    const HAIR_TONES = ['#2b1608', '#1c1917', '#3b2314', '#0f0f10'];

    function shadeHex(hex, amt) {
      const n = parseInt(hex.slice(1), 16);
      const c = (v) => Math.max(0, Math.min(255, Math.round(v + (amt < 0 ? v * amt : (255 - v) * amt))));
      return '#' + [(n >> 16) & 255, (n >> 8) & 255, n & 255].map((v) => c(v).toString(16).padStart(2, '0')).join('');
    }

    function studentAvatarSVG(style, color, opts) {
      opts = opts || {};
      const skin = opts.skin || SKIN_TONES[0];
      const skinSh = shadeHex(skin, -0.14);
      const hair = opts.hair || HAIR_TONES[0];
      const hairHi = shadeHex(hair, 0.35);
      const tie = color || '#ef4444';
      const tieDk = shadeHex(tie, -0.3);
      const mouthId = opts.mouthId ? ` id="${opts.mouthId}"` : '';
      const hijab = style === 'girl_hijab';
      const ex = hijab ? [42, 58] : [38, 62];

      // 1) Lapisan belakang kepala
      let back = '';
      if (style === 'girl_pigtails') {
        back = `
          <circle cx="15" cy="38" r="13.5" fill="${hair}"/>
          <circle cx="85" cy="38" r="13.5" fill="${hair}"/>
          <path d="M9 33 Q13 26 20 27" stroke="${hairHi}" stroke-width="2" stroke-linecap="round" fill="none" opacity=".55"/>
          <path d="M80 27 Q87 26 91 33" stroke="${hairHi}" stroke-width="2" stroke-linecap="round" fill="none" opacity=".55"/>`;
      }

      // 2) Badan: bahu, kerah, dasi (hijab: kain menjuntai)
      let body = `
        <path d="M5 120 C5 99 17 90 34 85 L50 92 L66 85 C83 90 95 99 95 120 Z" fill="#ffffff"/>
        <path d="M66 85 C83 90 95 99 95 120 L76 120 C76 104 73 94 66 85 Z" fill="#e2e8f0"/>
        <path d="M5 120 C5 99 17 90 34 85" stroke="#cbd5e1" stroke-width="1.2" fill="none"/>`;
      if (!hijab) {
        body += `
        <polygon points="34,85 50,96 38,104 27,92" fill="#f8fafc" stroke="#cbd5e1" stroke-width="1.2" stroke-linejoin="round"/>
        <polygon points="66,85 50,96 62,104 73,92" fill="#eef2f7" stroke="#cbd5e1" stroke-width="1.2" stroke-linejoin="round"/>
        <polygon points="46,94 54,94 53,100 47,100" fill="${tie}"/>
        <polygon points="47,100 53,100 56,117 50,121 44,117" fill="${tie}"/>
        <polygon points="50,100 53,100 56,117 50,121" fill="${tieDk}" opacity=".55"/>
        <rect x="69" y="106" width="11" height="9" rx="1.5" fill="#ffffff" stroke="#cbd5e1" stroke-width="1"/>
        <rect x="71" y="108.5" width="7" height="1.6" fill="#ef4444"/><rect x="71" y="111.5" width="7" height="1.6" fill="#94a3b8"/>`;
      } else {
        body += `
        <path d="M50 13 C27 13 17 33 18 52 C18 64 21 72 20 84 C19 95 27 105 39 109 L50 112 L61 109 C73 105 81 95 80 84 C79 72 82 64 82 52 C83 33 73 13 50 13 Z" fill="#059669"/>
        <path d="M62 14 C78 22 83 40 82 52 C82 64 79 72 80 84 C81 95 73 105 61 109 L50 112 C58 96 60 70 62 14 Z" fill="#047857" opacity=".55"/>
        <path d="M30 88 Q50 100 70 88" stroke="#047857" stroke-width="1.6" fill="none" opacity=".7"/>
        <path d="M28 98 Q50 108 72 98" stroke="#34d399" stroke-width="1.2" fill="none" opacity=".45"/>
        <circle cx="61" cy="94" r="3.2" fill="${tie}" stroke="#ffffff" stroke-width="1.2"/>`;
      }

      // 3) Leher + telinga (non-hijab)
      let neck = '';
      if (!hijab) {
        neck = `
        <rect x="43" y="68" width="14" height="22" rx="4" fill="${skin}"/>
        <path d="M43 76 Q50 84 57 76 L57 82 Q50 88 43 82 Z" fill="${skinSh}" opacity=".7"/>
        <circle cx="24.5" cy="52" r="5" fill="${skin}"/><circle cx="24.5" cy="52" r="2.2" fill="${skinSh}"/>
        <circle cx="75.5" cy="52" r="5" fill="${skin}"/><circle cx="75.5" cy="52" r="2.2" fill="${skinSh}"/>`;
      }

      // 4) Wajah
      const face = hijab
        ? `<ellipse cx="50" cy="49" rx="20.5" ry="24" fill="${skin}"/>
           <ellipse cx="50" cy="49" rx="20.5" ry="24" fill="none" stroke="#047857" stroke-width="2.6" opacity=".55"/>
           <path d="M30.5 36 Q50 24 69.5 36 L69.5 41 Q50 31 30.5 41 Z" fill="#059669"/>
           <path d="M30.5 36 Q50 24 69.5 36" stroke="#34d399" stroke-width="1.2" fill="none" opacity=".5"/>`
        : `<ellipse cx="50" cy="48" rx="25.5" ry="27.5" fill="${skin}"/>
           <path d="M30 66 Q50 80 70 66 Q66 76 50 77 Q34 76 30 66 Z" fill="${skinSh}" opacity=".35"/>`;

      // 5) Mata, alis, hidung, pipi, mulut
      const eyeY = hijab ? 50 : 50.5;
      const feat = `
        <circle cx="${ex[0] - 5}" cy="${eyeY + 9}" r="4.6" fill="#fb7185" opacity=".26"/>
        <circle cx="${ex[1] + 5}" cy="${eyeY + 9}" r="4.6" fill="#fb7185" opacity=".26"/>
        <ellipse cx="${ex[0]}" cy="${eyeY}" rx="5" ry="5.6" fill="#ffffff"/>
        <ellipse cx="${ex[1]}" cy="${eyeY}" rx="5" ry="5.6" fill="#ffffff"/>
        <circle cx="${ex[0] + 0.6}" cy="${eyeY + 0.8}" r="3.5" fill="#1f2937"/>
        <circle cx="${ex[1] + 0.6}" cy="${eyeY + 0.8}" r="3.5" fill="#1f2937"/>
        <circle cx="${ex[0] + 1.9}" cy="${eyeY - 0.7}" r="1.25" fill="#ffffff"/>
        <circle cx="${ex[1] + 1.9}" cy="${eyeY - 0.7}" r="1.25" fill="#ffffff"/>
        <path d="M${ex[0] - 5.5} ${eyeY - 8} Q${ex[0]} ${eyeY - 10.5} ${ex[0] + 5.5} ${eyeY - 8}" stroke="${hijab ? '#3b2314' : hair}" stroke-width="2.3" stroke-linecap="round" fill="none"/>
        <path d="M${ex[1] - 5.5} ${eyeY - 8} Q${ex[1]} ${eyeY - 10.5} ${ex[1] + 5.5} ${eyeY - 8}" stroke="${hijab ? '#3b2314' : hair}" stroke-width="2.3" stroke-linecap="round" fill="none"/>
        <path d="M50 ${eyeY + 6} Q52.6 ${eyeY + 10} 49.2 ${eyeY + 10.6}" stroke="${shadeHex(skin, -0.28)}" stroke-width="1.6" stroke-linecap="round" fill="none"/>
        <path${mouthId} d="${hijab ? 'M45 64 Q50 69 55 64' : 'M43 64.5 Q50 70.5 57 64.5'}" stroke="#9a3412" stroke-width="2.5" stroke-linecap="round" fill="none"/>`;

      // 6) Rambut depan + aksesori
      let front = '';
      if (style === 'boy_glasses') {
        front = `
          <path d="M24 47 C19 17 37 9 52 10 C70 10 83 22 77 47 C74 35 66 29 56 27.5 C44 30 32 31 24 47 Z" fill="${hair}"/>
          <path d="M34 20 Q47 14.5 62 18" stroke="${hairHi}" stroke-width="2.2" stroke-linecap="round" fill="none" opacity=".55"/>
          <rect x="28.5" y="43.5" width="19" height="14.5" rx="5" fill="#bae6fd" fill-opacity=".22" stroke="#1e293b" stroke-width="2.3"/>
          <rect x="52.5" y="43.5" width="19" height="14.5" rx="5" fill="#bae6fd" fill-opacity=".22" stroke="#1e293b" stroke-width="2.3"/>
          <path d="M47.5 49 Q50 47 52.5 49" stroke="#1e293b" stroke-width="2.2" fill="none"/>
          <path d="M28.5 48 L24 47 M71.5 48 L76 47" stroke="#1e293b" stroke-width="2" stroke-linecap="round"/>
          <path d="M31 46 L36 46" stroke="#ffffff" stroke-width="1.6" stroke-linecap="round" opacity=".7"/>`;
      } else if (style === 'boy_short') {
        front = `
          <path d="M24 47 C18 14 82 14 76 47 C72 37 64 31 50 31 C36 31 28 37 24 47 Z" fill="${hair}"/>
          <path d="M34 28 Q48 22.5 64 28" stroke="${hairHi}" stroke-width="2.2" stroke-linecap="round" fill="none" opacity=".55"/>`;
      } else if (style === 'boy_headband') {
        front = `
          <path d="M24 44 C19 14 81 14 76 44 C72 35 64 31 50 31 C36 31 28 35 24 44 Z" fill="${hair}"/>
          <path d="M24 37 Q50 27 76 37 L76 45 Q50 35 24 45 Z" fill="${tie}" stroke="${tieDk}" stroke-width="1.3" stroke-linejoin="round"/>
          <path d="M28 36 Q50 28 72 36" stroke="#ffffff" stroke-width="1.4" fill="none" opacity=".45"/>`;
      } else if (style === 'girl_pigtails') {
        front = `
          <circle cx="21" cy="46" r="4.8" fill="${tie}" stroke="${tieDk}" stroke-width="1.2"/>
          <circle cx="79" cy="46" r="4.8" fill="${tie}" stroke="${tieDk}" stroke-width="1.2"/>
          <path d="M24 48 C19 13 81 13 76 48 C71 36 63 30 50 31 C37 30 29 36 24 48 Z" fill="${hair}"/>
          <path d="M34 27 Q48 21.5 64 27" stroke="${hairHi}" stroke-width="2.2" stroke-linecap="round" fill="none" opacity=".55"/>
          <path d="M42 31 Q50 38 58 31" stroke="${hair}" stroke-width="5" stroke-linecap="round" fill="none"/>`;
      }
      return back + body + neck + face + feat + front;
    }
