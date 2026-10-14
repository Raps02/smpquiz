<script>
/**
 * 🧱 DATA DEFAULT & SAFE LOADER DINDING (THE SKELD)
 */
// 1. Data cadangan bawaan permanen (tidak akan bisa terhapus/ter-reset)
const DEFAULT_SKELD_WALLS = [
  {
    "x": 861,
    "y": 209,
    "width": 583,
    "height": 157,
    "name": "Dinding Baru #1"
  },
  {
    "x": 862,
    "y": 437,
    "width": 335,
    "height": 101,
    "name": "Dinding Baru #2"
  },
  {
    "x": 861,
    "y": 533,
    "width": 252,
    "height": 122,
    "name": "Dinding Baru #3"
  },
  {
    "x": 771,
    "y": 574,
    "width": 114,
    "height": 222,
    "name": "Dinding Baru #4"
  },
  {
    "x": 606,
    "y": 190,
    "width": 275,
    "height": 82,
    "name": "Dinding Baru #5"
  },
  {
    "x": 482,
    "y": 322,
    "width": 306,
    "height": 179,
    "name": "Dinding Baru #6"
  },
  {
    "x": 466,
    "y": 157,
    "width": 136,
    "height": 220,
    "name": "Dinding Baru #7"
  },
  {
    "x": 463,
    "y": 371,
    "width": 87,
    "height": 321,
    "name": "Dinding Baru #8"
  },
  {
    "x": 547,
    "y": 576,
    "width": 135,
    "height": 224,
    "name": "Dinding Baru #9"
  },
  {
    "x": 269,
    "y": 581,
    "width": 52,
    "height": 457,
    "name": "Dinding Baru #10"
  },
  {
    "x": 262,
    "y": 509,
    "width": 327,
    "height": 124,
    "name": "Dinding Baru #11"
  },
  {
    "x": 312,
    "y": 680,
    "width": 101,
    "height": 222,
    "name": "Dinding Baru #12"
  },
  {
    "x": 245,
    "y": 1036,
    "width": 317,
    "height": 377,
    "name": "Dinding Baru #13"
  },
  {
    "x": 461,
    "y": 963,
    "width": 215,
    "height": 145,
    "name": "Dinding Baru #14"
  },
  {
    "x": 564,
    "y": 868,
    "width": 109,
    "height": 136,
    "name": "Dinding Baru #15"
  },
  {
    "x": 775,
    "y": 875,
    "width": 118,
    "height": 238,
    "name": "Dinding Baru #16"
  },
  {
    "x": 556,
    "y": 1146,
    "width": 235,
    "height": 185,
    "name": "Dinding Baru #17"
  },
  {
    "x": 486,
    "y": 1371,
    "width": 514,
    "height": 202,
    "name": "Dinding Baru #18"
  },
  {
    "x": 858,
    "y": 1108,
    "width": 316,
    "height": 117,
    "name": "Dinding Baru #19"
  },
  {
    "x": 866,
    "y": 1299,
    "width": 131,
    "height": 117,
    "name": "Dinding Baru #20"
  },
  {
    "x": 1061,
    "y": 789,
    "width": 113,
    "height": 616,
    "name": "Dinding Baru #21"
  },
  {
    "x": 1059,
    "y": 640,
    "width": 53,
    "height": 272,
    "name": "Dinding Baru #22"
  },
  {
    "x": 865,
    "y": 959,
    "width": 260,
    "height": 155,
    "name": "Dinding Baru #23"
  },
  {
    "x": 991,
    "y": 1491,
    "width": 526,
    "height": 180,
    "name": "Dinding Baru #24"
  },
  {
    "x": 1158,
    "y": 856,
    "width": 627,
    "height": 145,
    "name": "Dinding Baru #25"
  },
  {
    "x": 1512,
    "y": 1000,
    "width": 158,
    "height": 113,
    "name": "Dinding Baru #26"
  },
  {
    "x": 1431,
    "y": 1114,
    "width": 187,
    "height": 82,
    "name": "Dinding Baru #27"
  },
  {
    "x": 1159,
    "y": 1076,
    "width": 195,
    "height": 96,
    "name": "Dinding Baru #28"
  },
  {
    "x": 1437,
    "y": 1020,
    "width": 78,
    "height": 95,
    "name": "Dinding Baru #29"
  },
  {
    "x": 1262,
    "y": 1298,
    "width": 263,
    "height": 123,
    "name": "Dinding Baru #30"
  },
  {
    "x": 1424,
    "y": 1177,
    "width": 103,
    "height": 152,
    "name": "Dinding Baru #31"
  },
  {
    "x": 1375,
    "y": 1256,
    "width": 59,
    "height": 57,
    "name": "Dinding Baru #32"
  },
  {
    "x": 1511,
    "y": 758,
    "width": 262,
    "height": 318,
    "name": "Dinding Baru #33"
  },
  {
    "x": 1654,
    "y": 1182,
    "width": 181,
    "height": 271,
    "name": "Dinding Baru #34"
  },
  {
    "x": 1503,
    "y": 1555,
    "width": 130,
    "height": 184,
    "name": "Dinding Baru #35"
  },
  {
    "x": 1617,
    "y": 1624,
    "width": 797,
    "height": 165,
    "name": "Dinding Baru #36"
  },
  {
    "x": 1923,
    "y": 1333,
    "width": 238,
    "height": 113,
    "name": "Dinding Baru #37"
  },
  {
    "x": 1920,
    "y": 1340,
    "width": 81,
    "height": 314,
    "name": "Dinding Baru #38"
  },
  {
    "x": 2258,
    "y": 1335,
    "width": 85,
    "height": 368,
    "name": "Dinding Baru #39"
  },
  {
    "x": 2328,
    "y": 1323,
    "width": 129,
    "height": 94,
    "name": "Dinding Baru #40"
  },
  {
    "x": 2551,
    "y": 1176,
    "width": 103,
    "height": 283,
    "name": "Dinding Baru #41"
  },
  {
    "x": 1924,
    "y": 1147,
    "width": 528,
    "height": 111,
    "name": "Dinding Baru #42"
  },
  {
    "x": 2390,
    "y": 741,
    "width": 233,
    "height": 134,
    "name": "Dinding Baru #43"
  },
  {
    "x": 2330,
    "y": 820,
    "width": 123,
    "height": 398,
    "name": "Dinding Baru #44"
  },
  {
    "x": 2551,
    "y": 946,
    "width": 202,
    "height": 210,
    "name": "Dinding Baru #45"
  },
  {
    "x": 1867,
    "y": 988,
    "width": 136,
    "height": 83,
    "name": "Dinding Baru #46"
  },
  {
    "x": 1933,
    "y": 1065,
    "width": 66,
    "height": 95,
    "name": "Dinding Baru #47"
  },
  {
    "x": 1862,
    "y": 776,
    "width": 576,
    "height": 147,
    "name": "Dinding Baru #48"
  },
  {
    "x": 3044,
    "y": 625,
    "width": 140,
    "height": 307,
    "name": "Dinding Baru #49"
  },
  {
    "x": 2712,
    "y": 827,
    "width": 196,
    "height": 208,
    "name": "Dinding Baru #50"
  },
  {
    "x": 2890,
    "y": 917,
    "width": 293,
    "height": 130,
    "name": "Dinding Baru #51"
  },
  {
    "x": 2803,
    "y": 558,
    "width": 381,
    "height": 105,
    "name": "Dinding Baru #52"
  },
  {
    "x": 2555,
    "y": 534,
    "width": 270,
    "height": 132,
    "name": "Dinding Baru #53"
  },
  {
    "x": 2714,
    "y": 641,
    "width": 201,
    "height": 114,
    "name": "Dinding Baru #54"
  },
  {
    "x": 2202,
    "y": 435,
    "width": 260,
    "height": 234,
    "name": "Dinding Baru #55"
  },
  {
    "x": 2552,
    "y": 346,
    "width": 137,
    "height": 184,
    "name": "Dinding Baru #56"
  },
  {
    "x": 2603,
    "y": 241,
    "width": 88,
    "height": 111,
    "name": "Dinding Baru #57"
  },
  {
    "x": 2522,
    "y": 153,
    "width": 162,
    "height": 81,
    "name": "Dinding Baru #58"
  },
  {
    "x": 2557,
    "y": 211,
    "width": 122,
    "height": 70,
    "name": "Dinding Baru #59"
  },
  {
    "x": 2140,
    "y": 98,
    "width": 490,
    "height": 122,
    "name": "Dinding Baru #60"
  },
  {
    "x": 2187,
    "y": 118,
    "width": 229,
    "height": 239,
    "name": "Dinding Baru #61"
  },
  {
    "x": 1334,
    "y": -2,
    "width": 117,
    "height": 364,
    "name": "Dinding Baru #62"
  },
  {
    "x": 1384,
    "y": -2,
    "width": 734,
    "height": 71,
    "name": "Dinding Baru #63"
  },
  {
    "x": 1343,
    "y": 34,
    "width": 136,
    "height": 138,
    "name": "Dinding Baru #64"
  },
  {
    "x": 1468,
    "y": 15,
    "width": 76,
    "height": 95,
    "name": "Dinding Baru #65"
  },
  {
    "x": 2032,
    "y": -3,
    "width": 82,
    "height": 113,
    "name": "Dinding Baru #66"
  },
  {
    "x": 2078,
    "y": 25,
    "width": 167,
    "height": 159,
    "name": "Dinding Baru #67"
  },
  {
    "x": 2145,
    "y": 600,
    "width": 64,
    "height": 182,
    "name": "Dinding Baru #68"
  },
  {
    "x": 2103,
    "y": 649,
    "width": 45,
    "height": 167,
    "name": "Dinding Baru #69"
  },
  {
    "x": 2075,
    "y": 691,
    "width": 63,
    "height": 109,
    "name": "Dinding Baru #70"
  },
  {
    "x": 2027,
    "y": 710,
    "width": 104,
    "height": 88,
    "name": "Dinding Baru #71"
  },
  {
    "x": 1288,
    "y": 439,
    "width": 153,
    "height": 255,
    "name": "Dinding Baru #72"
  },
  {
    "x": 1399,
    "y": 663,
    "width": 142,
    "height": 134,
    "name": "Dinding Baru #73"
  },
  {
    "x": 1428,
    "y": 607,
    "width": 45,
    "height": 74,
    "name": "Dinding Baru #74"
  },
  {
    "x": 1519,
    "y": 712,
    "width": 54,
    "height": 80,
    "name": "Dinding Baru #75"
  },
  {
    "x": 1102,
    "y": 492,
    "width": 85,
    "height": 198,
    "name": "Dinding Baru #76"
  },
  {
    "x": 2329,
    "y": 1470,
    "width": 320,
    "height": 171,
    "name": "Dinding Baru #77"
  },
  {
    "x": 2518,
    "y": 1446,
    "width": 72,
    "height": 44,
    "name": "Dinding Baru #78"
  }
];

// 2. Proteksi Load: Cek apakah ada editan di browser, jika kosong/0 pakai default
function loadSafeWalls() {
    const saved = localStorage.getItem('SKELD_SAVED_WALLS');
    if (saved) {
        try {
            const parsed = JSON.parse(saved);
            // Hanya pakai data penyimpanan jika isinya valid dan tidak kosong
            if (Array.isArray(parsed) && parsed.length > 0) {
                return parsed;
            }
        } catch (e) {
            console.warn("Data custom walls rusak, kembali ke default.");
        }
    }
    return JSON.parse(JSON.stringify(DEFAULT_SKELD_WALLS));
}

// Inisialisasi variabel global
window.SKELD_WALLS = loadSafeWalls();

// 3. Fungsi reset manual jika suatu saat ingin kembali ke settingan awal
window.resetWallsToDefault = function() {
    localStorage.removeItem('SKELD_SAVED_WALLS');
    window.SKELD_WALLS = JSON.parse(JSON.stringify(DEFAULT_SKELD_WALLS));
    if (typeof walls !== 'undefined') {
        walls = window.SKELD_WALLS;
    }
    location.reload();
};
</script>