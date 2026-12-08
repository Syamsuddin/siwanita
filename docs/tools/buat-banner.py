"""Generator banner SIWANITA (SVG).

Pemakaian (dari root proyek):
  python3 docs/tools/buat-banner.py public/assets/img/logo.jpg docs
Menghasilkan docs/banner.svg (README) dan docs/social-preview.svg; versi PNG social preview
dirender dengan Chrome headless: --screenshot --window-size=1280,640.
"""
import base64, math, sys

logo = base64.b64encode(open(sys.argv[1], 'rb').read()).decode()
out = sys.argv[2]
FONT = "'Segoe UI', 'Helvetica Neue', Helvetica, Arial, sans-serif"


def chip(x, y, teks):
    w = int(len(teks.replace('&amp;', '&')) * 9.6 + 34)
    return (f'<rect x="{x}" y="{y}" width="{w}" height="38" rx="19" fill="#ffffff" fill-opacity="0.08" '
            f'stroke="#c7d2fe" stroke-opacity="0.45"/>'
            f'<text x="{x + w / 2}" y="{y + 25}" text-anchor="middle" font-size="17" fill="#e0e7ff" '
            f'font-weight="600">{teks}</text>'), w


def gauge(cx, cy, r, nilai):
    """Busur setengah lingkaran 25..100 dengan 4 segmen kategori IKM."""
    seg = [(25, 64.99, '#ef4444'), (65, 76.60, '#f59e0b'), (76.61, 88.30, '#10b981'), (88.31, 100, '#059669')]
    ang = lambda v: math.pi * (1 - (v - 25) / 75)
    pt = lambda a, rr: (cx + rr * math.cos(a), cy - rr * math.sin(a))
    s = ''
    for a0, a1, warna in seg:
        x0, y0 = pt(ang(a0), r)
        x1, y1 = pt(ang(a1), r)
        s += (f'<path d="M{x0:.1f},{y0:.1f} A{r},{r} 0 0 1 {x1:.1f},{y1:.1f}" fill="none" stroke="{warna}" '
              f'stroke-width="16" stroke-linecap="butt"/>')
    nx, ny = pt(ang(nilai), r - 26)
    s += f'<line x1="{cx}" y1="{cy}" x2="{nx:.1f}" y2="{ny:.1f}" stroke="#ffffff" stroke-width="5" stroke-linecap="round"/>'
    s += f'<circle cx="{cx}" cy="{cy}" r="9" fill="#ffffff"/>'
    return s


def banner(lebar, tinggi, nama):
    t = tinggi
    sosial = tinggi >= 600
    # Skala vertikal konten kiri
    y0 = 100 if not sosial else 205
    s = [f'<svg xmlns="http://www.w3.org/2000/svg" width="{lebar}" height="{t}" viewBox="0 0 {lebar} {t}" '
         f'font-family="{FONT}" role="img" aria-label="SIWANITA - Sistem Wawasan Informasi Tamu">',
         '<title>SIWANITA - Sistem Wawasan Informasi Tamu</title>',
         '<defs>'
         '<linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">'
         '<stop offset="0" stop-color="#0b1640"/><stop offset="0.55" stop-color="#1e3a8a"/><stop offset="1" stop-color="#1d4ed8"/>'
         '</linearGradient>'
         '<radialGradient id="glow" cx="0.85" cy="0.15" r="0.6">'
         '<stop offset="0" stop-color="#60a5fa" stop-opacity="0.35"/><stop offset="1" stop-color="#60a5fa" stop-opacity="0"/>'
         '</radialGradient>'
         '<pattern id="dot" width="26" height="26" patternUnits="userSpaceOnUse">'
         '<circle cx="2" cy="2" r="1.4" fill="#ffffff" fill-opacity="0.07"/></pattern>'
         '<clipPath id="lg"><circle cx="0" cy="0" r="1"/></clipPath>'
         '<linearGradient id="emas" x1="0" y1="0" x2="1" y2="0">'
         '<stop offset="0" stop-color="#f5d27a"/><stop offset="1" stop-color="#e3a93b"/></linearGradient>'
         '</defs>',
         f'<rect width="{lebar}" height="{t}" fill="url(#bg)"/>',
         f'<rect width="{lebar}" height="{t}" fill="url(#glow)"/>',
         f'<rect width="{lebar}" height="{t}" fill="url(#dot)"/>',
         f'<circle cx="{lebar - 120}" cy="{t + 60}" r="260" fill="none" stroke="#93c5fd" stroke-opacity="0.12" stroke-width="2"/>',
         f'<circle cx="{lebar - 120}" cy="{t + 60}" r="340" fill="none" stroke="#93c5fd" stroke-opacity="0.08" stroke-width="2"/>',
         f'<rect x="0" y="{t - 6}" width="{lebar}" height="6" fill="url(#emas)"/>']

    # Logo + nama instansi
    lx, ly, lr = 96, y0 - 18, 34
    s.append(f'<circle cx="{lx}" cy="{ly}" r="{lr + 4}" fill="#ffffff" fill-opacity="0.9"/>')
    s.append(f'<image href="data:image/jpeg;base64,{logo}" x="{lx - lr}" y="{ly - lr}" width="{lr * 2}" height="{lr * 2}" '
             f'clip-path="circle({lr}px at {lr}px {lr}px)" preserveAspectRatio="xMidYMid slice"/>')
    s.append(f'<text x="{lx + 54}" y="{ly - 4}" font-size="17" font-weight="700" letter-spacing="2.5" fill="url(#emas)">'
             'BKPSDM KABUPATEN HULU SUNGAI SELATAN</text>')
    s.append(f'<text x="{lx + 54}" y="{ly + 20}" font-size="15" fill="#c7d2fe" letter-spacing="0.5">'
             'Pemerintah Kabupaten Hulu Sungai Selatan · Kalimantan Selatan</text>')

    # Judul
    ty = y0 + (112 if sosial else 112)
    s.append(f'<text x="62" y="{ty}" font-size="{112 if sosial else 100}" font-weight="800" fill="#ffffff" letter-spacing="3">SIWANITA</text>')
    s.append(f'<text x="66" y="{ty + (50 if sosial else 46)}" font-size="{34 if sosial else 31}" font-weight="600" fill="#bfdbfe">Sistem Wawasan Informasi Tamu</text>')
    s.append(f'<text x="66" y="{ty + (98 if sosial else 86)}" font-size="{23 if sosial else 21}" fill="#ffffff" fill-opacity="0.85">'
             'Buku tamu digital · Survei IKM · Laporan siap cetak</text>')

    # Chip teknologi
    cx, cy = 66, ty + (140 if sosial else 112)
    for teks in ['PHP 8.1+', 'MySQL / MariaDB', 'Permenpan RB 14/2017', 'Anti-suap &amp; gratifikasi']:
        el, w = chip(cx, cy, teks)
        s.append(el)
        cx += w + 12

    # Kartu IKM di kanan
    kx, kw = lebar - 372, 300
    kh = 300 if sosial else 290
    ky = (y0 - 60 + (y0 + 112 + 150)) / 2 - kh / 2
    s.append(f'<rect x="{kx}" y="{ky}" width="{kw}" height="{kh}" rx="22" fill="#ffffff" fill-opacity="0.09" '
             f'stroke="#ffffff" stroke-opacity="0.22"/>')
    s.append(f'<text x="{kx + kw / 2}" y="{ky + 44}" text-anchor="middle" font-size="14" font-weight="700" fill="#c7d2fe" letter-spacing="1.4">INDEKS KEPUASAN MASYARAKAT</text>')
    g_cx, g_cy = kx + kw / 2, ky + 178
    s.append(gauge(g_cx, g_cy, 92, 88.6))
    s.append(f'<text x="{g_cx}" y="{g_cy + 52}" text-anchor="middle" font-size="40" font-weight="800" fill="#ffffff">88,60</text>')
    s.append(f'<text x="{g_cx}" y="{g_cy + 82}" text-anchor="middle" font-size="18" font-weight="700" fill="#6ee7b7">Sangat Baik (A)</text>')

    s.append('</svg>')
    open(f'{out}/{nama}', 'w').write(''.join(s))


banner(1280, 440, 'banner.svg')
banner(1280, 640, 'social-preview.svg')
print('ok')
