# Kebijakan Keamanan

## Versi yang didukung

| Versi | Didukung |
|---|:-:|
| 1.x (`main`) | ✓ |
| Versi HTML lama (`APLIKASI_SIWANITA.html`, `localStorage`) | ✗ |

## Melaporkan kerentanan

**Jangan laporkan kerentanan keamanan lewat Issue publik.**

Gunakan tombol **Report a vulnerability** di tab
[Security](https://github.com/Syamsuddin/siwanita/security/advisories/new) repositori ini. Laporan
tersebut bersifat privat dan hanya terlihat oleh pengelola.

Sertakan bila memungkinkan:

- jenis kerentanan dan dampaknya (mis. akses data tamu, eskalasi peran, XSS);
- langkah untuk mereproduksi, termasuk request/endpoint yang terlibat;
- versi atau commit yang diuji.

Mohon **tidak** menguji terhadap instalasi produksi milik instansi atau mengakses data pribadi tamu.
Gunakan instalasi lokal (lihat README, bagian *Mulai cepat*).

Kami berupaya menanggapi laporan dalam 5 hari kerja dan memberi kabar perkembangan sampai perbaikan
dirilis.

## Ringkasan pengamanan

Daftar lengkap ada di [README › Keamanan](README.md#keamanan). Intinya:

- hak akses per peran diperiksa di server untuk setiap endpoint;
- token CSRF untuk semua request yang mengubah data;
- prepared statement PDO untuk semua query;
- escape output di PHP dan JavaScript; CSP hanya `'self'`, tanpa skrip inline dan tanpa CDN;
- pembatasan percobaan login per username+IP dan per IP; waktu respons login tidak membocorkan
  keberadaan username;
- sesi diputus saat akun dinonaktifkan atau password diganti/direset;
- jejak audit untuk aksi penting.
