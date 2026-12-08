/**
 * SIWANITA - logika halaman (dipindah dari <script> APLIKASI_SIWANITA.html).
 *
 * Perubahan utama dari versi lama:
 * - Tidak ada lagi localStorage: semua data dibaca/ditulis lewat API (api.js).
 * - Tidak ada onclick inline: tombol memakai data-action / data-page.
 * - Semua teks dari database di-escape (esc) sebelum masuk innerHTML.
 * - Menu & tombol mengikuti peran (admin / operator / pimpinan); server
 *   tetap memeriksa ulang setiap permintaan.
 */
(function () {
    'use strict';

    const ROLE = document.body.dataset.role;
    const BISA_INPUT = ROLE === 'admin' || ROLE === 'operator';
    const IS_ADMIN = ROLE === 'admin';

    const state = {
        page: 'dashboard',
        master: null,        // {keperluan, tujuan, pertanyaan, ...} entri aktif
        tamuPage: 1,
        auditPage: 1,
        importFile: null,
        users: [],
        masterSemua: null,   // master termasuk nonaktif (halaman admin)
    };

    // =================================================================
    // Utilitas
    // =================================================================

    const $ = (sel, root = document) => root.querySelector(sel);
    const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

    /** Escape HTML: wajib untuk setiap data yang dimasukkan ke innerHTML. */
    function esc(v) {
        return String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    function showToast(message, type = 'info') {
        const bg = { success: 'success', warning: 'warning', danger: 'danger' }[type] || 'primary';
        const el = document.createElement('div');
        el.className = `toast align-items-center text-white bg-${bg} border-0`;
        el.setAttribute('role', 'alert');
        el.innerHTML = '<div class="d-flex"><div class="toast-body"></div>'
            + '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button></div>';
        el.querySelector('.toast-body').textContent = message;
        $('#toast-area').appendChild(el);
        el.addEventListener('hidden.bs.toast', () => el.remove());
        new bootstrap.Toast(el, { delay: 5000 }).show();
    }

    function showLoading() { $('.loading-spinner').style.display = 'block'; }
    function hideLoading() { $('.loading-spinner').style.display = 'none'; }

    /** 'YYYY-MM-DD HH:MM:SS' -> 'DD/MM/YYYY HH:MM' (tanpa konversi zona waktu) */
    function fmtTanggal(dt, denganJam = true) {
        if (!dt) return '-';
        const m = String(dt).match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/);
        if (!m) return String(dt);
        return `${m[3]}/${m[2]}/${m[1]}` + (denganJam && m[4] ? ` ${m[4]}:${m[5]}` : '');
    }

    function statusBadge(status) {
        return `<span class="badge status-${esc(status)}">${esc(status)}</span>`;
    }

    function modal(id, opsi) {
        const el = document.getElementById(id);
        if (opsi) {
            bootstrap.Modal.getInstance(el)?.dispose();
            return new bootstrap.Modal(el, opsi);
        }
        return bootstrap.Modal.getOrCreateInstance(el);
    }

    function formKeObjek(form) {
        const out = {};
        new FormData(form).forEach((v, k) => { out[k] = typeof v === 'string' ? v.trim() : v; });
        return out;
    }

    function bersihkanErrorForm(form) {
        $$('.is-invalid', form).forEach(el => el.classList.remove('is-invalid'));
    }

    /** Tampilkan error validasi dari server ({field: pesan}) di bawah input. */
    function tampilkanErrorForm(form, errors) {
        bersihkanErrorForm(form);
        let pertama = null;
        Object.entries(errors || {}).forEach(([field, pesan]) => {
            const input = form.elements[field];
            if (!input || !input.classList) return;
            input.classList.add('is-invalid');
            const fb = input.parentElement.querySelector('.invalid-feedback');
            if (fb) fb.textContent = pesan;
            pertama = pertama || input;
        });
        if (pertama) pertama.focus();
    }

    /** Jalankan aksi async; error API ditampilkan sebagai toast. */
    async function jalankan(fn, { form, loading = false } = {}) {
        if (loading) showLoading();
        try {
            return await fn();
        } catch (err) {
            if (form && err.errors) tampilkanErrorForm(form, err.errors);
            if (err.status !== 401) showToast(err.message || 'Terjadi kesalahan.', err.status === 422 ? 'warning' : 'danger');
            return undefined;
        } finally {
            if (loading) hideLoading();
        }
    }

    // =================================================================
    // Filter periode (Semua / Hari ini / Bulan ini / Triwulan / Tahun / Rentang)
    // =================================================================

    const ymd = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

    const Periode = {
        get(nama) {
            const bar = $(`[data-periode="${nama}"]`);
            if (!bar) return {};
            const preset = $('[data-role="preset"]', bar).value;
            const now = new Date();
            const y = now.getFullYear(), m = now.getMonth();
            switch (preset) {
                case 'hari': return { awal: ymd(now), akhir: ymd(now) };
                case 'bulan': return { awal: ymd(new Date(y, m, 1)), akhir: ymd(new Date(y, m + 1, 0)) };
                case 'triwulan': {
                    const q = Math.floor(m / 3) * 3;
                    return { awal: ymd(new Date(y, q, 1)), akhir: ymd(new Date(y, q + 3, 0)) };
                }
                case 'tahun': return { awal: `${y}-01-01`, akhir: `${y}-12-31` };
                case 'custom': return { awal: $('[data-role="awal"]', bar).value, akhir: $('[data-role="akhir"]', bar).value };
                default: return {};
            }
        },
        init(nama, onChange) {
            const bar = $(`[data-periode="${nama}"]`);
            if (!bar) return;
            const preset = $('[data-role="preset"]', bar);
            preset.addEventListener('change', () => {
                const custom = preset.value === 'custom';
                $$('[data-role="rentang"]', bar).forEach(el => el.classList.toggle('d-none', !custom));
                if (!custom) onChange();
            });
            $$('[data-role="awal"], [data-role="akhir"]', bar).forEach(el => el.addEventListener('change', () => {
                const p = Periode.get(nama);
                if (p.awal && p.akhir) onChange();
            }));
        }
    };

    // =================================================================
    // Navigasi halaman (hash: #dashboard, #data-tamu, ...)
    // =================================================================

    const loaders = {
        'dashboard': () => muatDashboard(),
        // force: ambil ulang supaya perubahan master oleh admin langsung terlihat
        'daftar-tamu': () => pastikanMaster(true),
        'data-tamu': () => muatTamu(state.tamuPage),
        'penilaian': () => muatPenilaian(),
        'pengguna': () => { muatUsers(); muatAudit(1); },
        'master': () => { muatMasterAdmin(); muatPengaturan(); },
    };

    function showPage(page) {
        if (!document.getElementById(page + '-page')) page = 'dashboard';
        $$('.page-content').forEach(p => p.classList.add('d-none'));
        $(`#${page}-page`).classList.remove('d-none');
        $$('.sidebar .nav-link[data-page]').forEach(a => a.classList.toggle('active', a.dataset.page === page));
        state.page = page;
        $('#sidebar').classList.remove('show');
        window.scrollTo({ top: 0 });
        if (document.body.dataset.wajibGanti !== '1') loaders[page]?.();
    }

    window.addEventListener('hashchange', () => showPage(location.hash.slice(1) || 'dashboard'));

    // =================================================================
    // Master data (keperluan, tujuan, pertanyaan)
    // =================================================================

    async function pastikanMaster(force = false) {
        if (state.master && !force) return state.master;
        const m = await jalankan(() => api.get('master'));
        if (!m) return null;
        state.master = m;

        const isiSelect = (sel, items, placeholder) => {
            const el = $(sel);
            if (!el) return;
            const nilai = el.value;
            el.innerHTML = `<option value="">${esc(placeholder)}</option>`
                + items.map(i => `<option value="${i.id}">${esc(i.nama)}</option>`).join('');
            el.value = nilai;
        };
        isiSelect('#f-keperluan', m.keperluan, 'Pilih Keperluan');
        isiSelect('#f-tujuan', m.tujuan, 'Pilih Tujuan');
        return m;
    }

    // =================================================================
    // Dashboard
    // =================================================================

    async function muatDashboard() {
        const d = await jalankan(() => api.get('statistik/dashboard', Periode.get('dashboard')));
        if (!d) return;
        $('#total-tamu').textContent = d.total;
        $('#tamu-menunggu').textContent = d.status.menunggu;
        $('#tamu-diterima').textContent = d.status.diterima;
        $('#tamu-selesai').textContent = d.status.selesai;
        Charts.status(d.status);

        const box = $('#recent-guests');
        if (!d.terbaru.length) {
            box.innerHTML = '<p class="text-muted">Belum ada data tamu</p>';
            return;
        }
        box.innerHTML = d.terbaru.map(g => `
            <div class="d-flex justify-content-between align-items-center mb-2 p-2 bg-light rounded">
                <div>
                    <strong>${esc(g.nama_lengkap)}</strong><br>
                    <small class="text-muted">${esc(g.instansi)} - ${esc(g.keperluan)} &middot; ${esc(fmtTanggal(g.tanggal))}</small>
                </div>
                ${statusBadge(g.status)}
            </div>`).join('');
    }

    // =================================================================
    // Daftar Tamu (form input)
    // =================================================================

    function initFormTamu() {
        const form = $('#guest-form');
        if (!form) return;
        const cek = $('#komitmen-anti-suap');
        cek.addEventListener('change', () => $('#commitment-banner').classList.toggle('is-checked', cek.checked));

        form.addEventListener('submit', async e => {
            e.preventDefault();
            bersihkanErrorForm(form);

            if (!cek.checked) {
                tampilkanErrorForm(form, { komitmen_anti_suap: 'Anda harus menyetujui komitmen anti-suap dan gratifikasi terlebih dahulu!' });
                showToast('Anda harus menyetujui komitmen anti-suap dan gratifikasi terlebih dahulu!', 'danger');
                return;
            }
            if (!form.checkValidity()) {
                const err = {};
                $$('input, select, textarea', form).forEach(el => {
                    if (!el.checkValidity()) err[el.name] = el.validationMessage;
                });
                tampilkanErrorForm(form, err);
                return;
            }

            const data = formKeObjek(form);
            data.komitmen_anti_suap = cek.checked;
            const res = await jalankan(() => api.post('tamu', data), { form, loading: true });
            if (!res) return;

            form.reset();
            $('#commitment-banner').classList.remove('is-checked');
            showToast(res.message, 'success');
        });
    }

    // =================================================================
    // Data Tamu (tabel, filter, status, detail)
    // =================================================================

    async function muatTamu(page = 1) {
        const f = $('#tamu-filter');
        const params = Object.assign({}, Periode.get('data-tamu'), {
            status: f.status.value,
            q: f.q.value.trim(),
            page,
        });
        const d = await jalankan(() => api.get('tamu', params));
        if (!d) return;
        state.tamuPage = d.page;

        const tbody = $('#guests-table');
        if (!d.items.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center">Belum ada data tamu</td></tr>';
        } else {
            const mulai = (d.page - 1) * d.per_page;
            tbody.innerHTML = d.items.map((g, i) => `
                <tr>
                    <td>${mulai + i + 1}</td>
                    <td class="text-nowrap"><small>${esc(fmtTanggal(g.tanggal))}</small></td>
                    <td>${esc(g.nama_lengkap)}</td>
                    <td>${esc(g.instansi)}</td>
                    <td>${esc(g.keperluan)}</td>
                    <td>${statusBadge(g.status)}</td>
                    <td><div class="btn-group" role="group">${tombolAksi(g)}</div></td>
                </tr>`).join('');
        }

        $('#guests-info').textContent = d.total ? `Menampilkan ${d.items.length} dari ${d.total} tamu` : '';
        renderPagination($('#guests-pagination'), d.page, d.pages);
    }

    function tombolAksi(g) {
        let html = '';
        if (BISA_INPUT && g.status === 'menunggu') {
            html += `<button class="btn btn-sm btn-success" data-aksi="status" data-status="diterima" data-id="${g.id}"><i class="bi bi-check-circle"></i> Terima</button>`;
        }
        if (BISA_INPUT && g.status === 'diterima') {
            html += `<button class="btn btn-sm btn-primary" data-aksi="status" data-status="selesai" data-id="${g.id}"><i class="bi bi-check2-all"></i> Selesai</button>`;
        }
        if (BISA_INPUT && g.status === 'selesai' && !g.sudah_survei) {
            html += `<button class="btn btn-sm btn-info" data-aksi="survei" data-id="${g.id}" data-nama="${esc(g.nama_lengkap)}"><i class="bi bi-clipboard-check"></i> Survey</button>`;
        }
        if (g.sudah_survei) {
            html += `<span class="btn btn-sm btn-light disabled" title="Nilai IKM responden">IKM ${esc(Number(g.nilai_ikm).toFixed(2))}</span>`;
        }
        html += `<button class="btn btn-sm btn-outline-secondary" data-aksi="detail" data-id="${g.id}" title="Detail"><i class="bi bi-eye"></i></button>`;
        return html;
    }

    function renderPagination(ul, page, pages) {
        if (pages <= 1) { ul.innerHTML = ''; return; }
        const item = (p, label, disabled, active) =>
            `<li class="page-item${disabled ? ' disabled' : ''}${active ? ' active' : ''}"><a class="page-link" data-hal="${p}">${label}</a></li>`;
        let html = item(page - 1, '&laquo;', page === 1, false);
        const dari = Math.max(1, page - 2), sampai = Math.min(pages, page + 2);
        if (dari > 1) html += item(1, '1', false, false) + (dari > 2 ? item(0, '&hellip;', true, false) : '');
        for (let p = dari; p <= sampai; p++) html += item(p, String(p), false, p === page);
        if (sampai < pages) html += (sampai < pages - 1 ? item(0, '&hellip;', true, false) : '') + item(pages, String(pages), false, false);
        html += item(page + 1, '&raquo;', page === pages, false);
        ul.innerHTML = html;
    }

    async function ubahStatus(id, status) {
        const res = await jalankan(() => api.patch(`tamu/${id}/status`, { status }));
        if (!res) return;
        showToast(res.message, 'success');
        muatTamu(state.tamuPage);
    }

    async function lihatDetail(id) {
        const t = await jalankan(() => api.get(`tamu/${id}`));
        if (!t) return;
        const baris = [
            ['Tanggal kunjungan', fmtTanggal(t.tanggal)],
            ['Nama lengkap', t.nama_lengkap],
            ['Instansi', t.instansi],
            ['Jabatan', t.jabatan],
            ['No HP', t.no_hp],
            ['Alamat', t.alamat],
            ['Jenis kelamin', t.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan'],
            ['Umur', t.umur],
            ['Pendidikan', t.pendidikan],
            ['Keperluan', t.keperluan],
            ['Yang dituju', t.tujuan],
            ['Keterangan', t.keterangan],
            ['Catatan', t.catatan],
            ['Status', t.status],
            ['Komitmen anti-suap', t.komitmen_anti_suap ? 'YA, ' + fmtTanggal(t.komitmen_at) : 'TIDAK'],
            ['Sumber data', t.sumber === 'import' ? 'Import CSV' : 'Form'],
            ['Dicatat oleh', t.dicatat_oleh],
            ['Nilai IKM', t.nilai_ikm !== null ? Number(t.nilai_ikm).toFixed(2) + ' (survei ' + fmtTanggal(t.survei_at) + ')' : 'Belum mengisi survei'],
            ['Kritik & saran', t.kritik_saran],
        ];
        $('#detail-body').innerHTML = baris.map(([k, v]) =>
            `<dt class="col-sm-4">${esc(k)}</dt><dd class="col-sm-8">${v === null || v === '' || v === undefined ? '-' : esc(v)}</dd>`).join('');
        modal('detailModal').show();
    }

    function initDataTamu() {
        $('#tamu-filter').addEventListener('submit', e => { e.preventDefault(); muatTamu(1); });
        $('#filter-status').addEventListener('change', () => muatTamu(1));
        Periode.init('data-tamu', () => muatTamu(1));

        $('#guests-pagination').addEventListener('click', e => {
            const a = e.target.closest('[data-hal]');
            if (!a || a.parentElement.classList.contains('disabled')) return;
            muatTamu(Number(a.dataset.hal));
        });

        $('#guests-table').addEventListener('click', e => {
            const b = e.target.closest('[data-aksi]');
            if (!b) return;
            const id = Number(b.dataset.id);
            if (b.dataset.aksi === 'status') ubahStatus(id, b.dataset.status);
            if (b.dataset.aksi === 'survei') bukaSurvei(id, b.dataset.nama);
            if (b.dataset.aksi === 'detail') lihatDetail(id);
        });
    }

    // =================================================================
    // Survei IKM
    // =================================================================

    const LABEL_SKALA = {
        setuju: ['Sangat tidak setuju', 'Tidak setuju', 'Setuju', 'Sangat setuju'],
        sesuai: ['Sangat tidak sesuai', 'Tidak sesuai', 'Sesuai', 'Sangat sesuai'],
    };

    async function bukaSurvei(tamuId, nama) {
        // Selalu ambil ulang: daftar pertanyaan aktif bisa sudah diubah admin
        // sejak halaman dibuka (tanpa ini server menolak dengan 422).
        const m = await pastikanMaster(true);
        if (!m) return;
        const form = $('#survey-form');
        form.reset();
        $('#survey-guest-id').value = tamuId;
        $('#survey-nama-tamu').textContent = nama || '-';
        $('#survey-questions').innerHTML = m.pertanyaan.map((q, i) => `
            <div class="survey-question" data-pid="${q.id}">
                <h6>${i + 1}. ${esc(q.teks)}</h6>
                ${LABEL_SKALA[q.skala].map((label, n) => `
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="p${q.id}" id="p${q.id}_${n + 1}" value="${n + 1}">
                        <label class="form-check-label" for="p${q.id}_${n + 1}">${esc(label)}</label>
                    </div>`).join('')}
            </div>`).join('');
        modal('surveyModal').show();
    }

    async function submitSurvei() {
        const form = $('#survey-form');
        const jawaban = {};
        let belum = null;
        state.master.pertanyaan.forEach(q => {
            const pilih = form.querySelector(`input[name="p${q.id}"]:checked`);
            if (pilih) jawaban[q.id] = Number(pilih.value);
            else belum = belum || q;
        });
        $$('.survey-question', form).forEach(el => el.classList.toggle('border-danger', !jawaban[el.dataset.pid]));
        if (belum) {
            showToast('Harap jawab semua pertanyaan!', 'warning');
            form.querySelector(`[data-pid="${belum.id}"]`).scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        const res = await jalankan(() => api.post('survei', {
            tamu_id: Number($('#survey-guest-id').value),
            jawaban,
            kritik_saran: $('#kritik-saran').value.trim(),
        }), { loading: true });
        if (!res) return;

        modal('surveyModal').hide();
        showToast(`${res.message} Nilai IKM responden: ${Number(res.data.nilai_ikm).toFixed(2)}`, 'success');
        muatTamu(state.tamuPage);
    }

    // =================================================================
    // Penilaian (IKM)
    // =================================================================

    async function muatPenilaian() {
        const d = await jalankan(() => api.get('statistik/ikm', Periode.get('penilaian')));
        if (!d) return;

        $('#ikm-value').textContent = d.responden ? d.nilai_ikm.toFixed(2) : '0';
        $('#total-responden').textContent = d.responden;
        const kat = $('#ikm-category');
        kat.textContent = d.kategori ? `${d.kategori.label} (${d.kategori.mutu})` : '-';
        kat.className = 'mb-0 ' + (d.kategori ? d.kategori.css : '');

        Charts.gender(d.gender);
        Charts.umur(d.umur);
        Charts.pendidikan(d.pendidikan);
        Charts.pertanyaan(d.per_pertanyaan);

        const box = $('#comments-section');
        if (!d.komentar.length) {
            box.innerHTML = '<div class="no-data-message">Belum ada kritik dan saran</div>';
            return;
        }
        box.innerHTML = d.komentar.map(c => `
            <div class="comment-box">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <strong>${esc(c.nama)}</strong>
                    <small class="text-muted">${esc(fmtTanggal(c.tanggal, false))}</small>
                </div>
                <p class="mb-0">${esc(c.kritik_saran)}</p>
            </div>`).join('');
    }

    // =================================================================
    // Import CSV
    // =================================================================

    function bukaImport() {
        state.importFile = null;
        $('#csv-file').value = '';
        ['#import-preview', '#import-errors', '#import-summary'].forEach(s => $(s).classList.add('d-none'));
        $('#import-btn').disabled = true;
        modal('importModal').show();
    }

    function kirimImport(mode) {
        const fd = new FormData();
        fd.append('file', state.importFile);
        return api.upload('import', fd, { mode });
    }

    async function previewImport(file) {
        state.importFile = file;
        $('#import-btn').disabled = true;
        ['#import-preview', '#import-errors', '#import-summary'].forEach(s => $(s).classList.add('d-none'));
        if (!file) return;

        const res = await jalankan(() => kirimImport('preview'), { loading: true });
        if (!res) return;
        const d = res.data;

        const ringkas = [
            `Format terdeteksi: <strong>${esc(d.format)}</strong>`,
            `Baris data: <strong>${d.total}</strong>, siap diimport: <strong>${d.valid}</strong> (dengan survei: ${d.dengan_survei})`,
        ];
        if (d.duplikat) ringkas.push(`Duplikat dilewati: <strong>${d.duplikat}</strong>`);
        if (d.tanpa_tanggal) ringkas.push(`Tanpa kolom tanggal: <strong>${d.tanpa_tanggal}</strong> baris (dicatat dengan tanggal hari ini; dianggap duplikat bila nama + No HP yang sama sudah pernah diimport)`);
        if (d.master_baru.keperluan.length) ringkas.push(`Keperluan baru (masuk master sebagai nonaktif): ${esc(d.master_baru.keperluan.join(', '))}`);
        if (d.master_baru.tujuan.length) ringkas.push(`Yang dituju baru (masuk master sebagai nonaktif): ${esc(d.master_baru.tujuan.join(', '))}`);
        $('#import-summary').innerHTML = ringkas.join('<br>');
        $('#import-summary').classList.remove('d-none');

        if (d.errors.length) {
            $('#error-list').innerHTML = d.errors.map(er => `<li>${esc(er)}</li>`).join('');
            $('#import-errors').classList.remove('d-none');
            return;
        }
        if (d.preview.length) {
            $('#preview-tbody').innerHTML = d.preview.map(r => `
                <tr>
                    <td>${esc(r.nama)}</td><td>${esc(r.instansi)}</td><td>${esc(r.no_hp)}</td>
                    <td>${esc(r.jenis_kelamin)}</td><td>${esc(r.umur)}</td><td>${esc(r.keperluan)}</td>
                    <td>${esc(r.status)}</td><td>${r.survei ? '<i class="bi bi-check-lg text-success"></i>' : '-'}</td>
                </tr>`).join('');
            $('#import-preview').classList.remove('d-none');
        }
        $('#import-btn').disabled = d.valid === 0;
    }

    async function simpanImport() {
        if (!state.importFile) {
            showToast('Tidak ada data untuk diimport', 'warning');
            return;
        }
        const res = await jalankan(() => kirimImport('simpan'), { loading: true });
        if (!res) return;
        modal('importModal').hide();
        showToast(res.message, 'success');
        state.master = null; // master mungkin bertambah
        loaders[state.page]?.();
    }

    // =================================================================
    // Export CSV & Cetak Laporan IKM
    // =================================================================

    function periodeHalamanAktif() {
        const nama = { 'dashboard': 'dashboard', 'data-tamu': 'data-tamu', 'penilaian': 'penilaian' }[state.page];
        return nama ? Periode.get(nama) : {};
    }

    function exportData() {
        const params = periodeHalamanAktif();
        if (state.page === 'data-tamu') params.status = $('#filter-status').value;
        const a = document.createElement('a');
        a.href = api.url('export', params);
        a.rel = 'noopener';
        document.body.appendChild(a);
        a.click();
        a.remove();
        showToast(params.awal ? `Export CSV periode ${params.awal} s/d ${params.akhir} sedang diunduh.` : 'Export CSV seluruh data sedang diunduh.', 'success');
    }

    async function cetakLaporanIKM() {
        const periode = Periode.get('penilaian');
        const d = await jalankan(() => api.get('statistik/ikm', periode), { loading: true });
        if (!d) return;
        if (!d.responden) {
            showToast('Belum ada data survey/IKM pada periode ini. Selesaikan survey tamu terlebih dahulu sebelum mencetak laporan.', 'warning');
            return;
        }

        // iframe tersembunyi agar cetak tetap berjalan walau pop-up diblokir
        $('#ikm-print-frame')?.remove();
        const iframe = document.createElement('iframe');
        iframe.id = 'ikm-print-frame';
        Object.assign(iframe.style, { position: 'fixed', right: '0', bottom: '0', width: '0', height: '0', border: '0', visibility: 'hidden' });
        const qs = new URLSearchParams(Object.assign({ cetak: '1' }, Object.fromEntries(Object.entries(periode).filter(([, v]) => v))));
        iframe.src = 'laporan.php?' + qs.toString();
        document.body.appendChild(iframe);
        showToast('Laporan IKM siap dicetak. Pilih "Save as PDF" pada dialog cetak untuk menyimpan.', 'info');
    }

    // =================================================================
    // Hapus semua data (admin)
    // =================================================================

    async function bukaHapusSemua() {
        const d = await jalankan(() => api.get('statistik/dashboard'));
        if (!d) return;
        const form = $('#hapus-form');
        form.reset();
        bersihkanErrorForm(form);
        $('#hapus-jumlah-tamu').textContent = d.total_semua;
        $('#hapus-jumlah-survey').textContent = d.survei_semua;
        modal('hapusDataModal').show();
    }

    function initHapusSemua() {
        const form = $('#hapus-form');
        if (!form) return;
        form.addEventListener('submit', async e => {
            e.preventDefault();
            const res = await jalankan(() => api.post('tamu/hapus-semua', formKeObjek(form)), { form, loading: true });
            if (!res) return;
            modal('hapusDataModal').hide();
            showToast(res.message, 'success');
            loaders[state.page]?.();
        });
    }

    // =================================================================
    // Ganti password & logout
    // =================================================================

    function bukaGantiPassword(wajib = false) {
        const form = $('#password-form');
        form.reset();
        bersihkanErrorForm(form);
        $('#password-wajib').classList.toggle('d-none', !wajib);
        $('#password-batal').classList.toggle('d-none', wajib);
        $('#password-logout').classList.toggle('d-none', !wajib);
        $('#passwordModal .btn-close').classList.toggle('d-none', wajib);
        modal('passwordModal', { backdrop: 'static', keyboard: !wajib }).show();
    }

    function initGantiPassword() {
        const form = $('#password-form');
        form.addEventListener('submit', async e => {
            e.preventDefault();
            const res = await jalankan(() => api.post('password', formKeObjek(form)), { form });
            if (!res) return;
            modal('passwordModal').hide();
            showToast(res.message, 'success');
            if (document.body.dataset.wajibGanti === '1') {
                document.body.dataset.wajibGanti = '0';
                loaders[state.page]?.();
            }
        });
        document.addEventListener('siwanita:wajib-ganti-password', () => {
            document.body.dataset.wajibGanti = '1';
            bukaGantiPassword(true);
        });
    }

    async function logout() {
        await jalankan(() => api.post('logout'));
        window.location.replace('login.php');
    }

    // =================================================================
    // Pengguna & log aktivitas (admin)
    // =================================================================

    async function muatUsers() {
        const rows = await jalankan(() => api.get('users'));
        if (!rows) return;
        state.users = rows;
        const me = Number(document.body.dataset.userId);
        $('#users-table').innerHTML = rows.map(u => `
            <tr class="${u.aktif ? '' : 'text-muted'}">
                <td>${esc(u.nama_lengkap)}${u.id === me ? ' <span class="badge bg-secondary">Anda</span>' : ''}</td>
                <td>${esc(u.username)}</td>
                <td>${esc(u.role_label)}</td>
                <td>${u.aktif ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>'}
                    ${u.wajib_ganti_password ? '<span class="badge bg-warning text-dark">Wajib ganti password</span>' : ''}</td>
                <td><small>${esc(fmtTanggal(u.last_login_at))}</small></td>
                <td><button class="btn btn-sm btn-outline-primary" data-user-edit="${u.id}"><i class="bi bi-pencil"></i> Ubah</button></td>
            </tr>`).join('');
    }

    function bukaUserModal(u) {
        const form = $('#user-form');
        form.reset();
        bersihkanErrorForm(form);
        form.elements.id.value = u ? u.id : '';
        form.nama_lengkap.value = u ? u.nama_lengkap : '';
        form.username.value = u ? u.username : '';
        form.username.readOnly = !!u;
        form.email.value = u ? (u.email || '') : '';
        form.role.value = u ? u.role : 'operator';
        form.aktif.checked = u ? u.aktif : true;
        $('#userModalLabel').textContent = u ? 'Ubah Akun' : 'Tambah Akun';
        $('#u-password-label').textContent = u ? 'Reset password (kosongkan bila tidak diubah)' : 'Password awal';
        modal('userModal').show();
    }

    function initUsers() {
        const form = $('#user-form');
        if (!form) return;
        $('#users-table').addEventListener('click', e => {
            const b = e.target.closest('[data-user-edit]');
            if (b) bukaUserModal(state.users.find(u => u.id === Number(b.dataset.userEdit)));
        });
        form.addEventListener('submit', async e => {
            e.preventDefault();
            const data = formKeObjek(form);
            data.aktif = form.aktif.checked;
            const id = data.id;
            delete data.id;
            if (id) delete data.username;
            const res = await jalankan(() => (id ? api.patch(`users/${id}`, data) : api.post('users', data)), { form });
            if (!res) return;
            modal('userModal').hide();
            showToast(res.message, 'success');
            muatUsers();
        });
    }

    async function muatAudit(page) {
        const d = await jalankan(() => api.get('audit', { page }));
        if (!d) return;
        state.auditPage = d.page;
        $('#audit-table').innerHTML = d.items.length ? d.items.map(a => `
            <tr>
                <td class="text-nowrap"><small>${esc(fmtTanggal(a.created_at))}</small></td>
                <td>${esc(a.username || '-')}</td>
                <td><code>${esc(a.aksi)}</code></td>
                <td class="audit-detail">${a.detail ? esc(JSON.stringify(a.detail)) : ''}</td>
                <td><small>${esc(a.ip || '')}</small></td>
            </tr>`).join('') : '<tr><td colspan="5" class="text-center text-muted">Belum ada aktivitas</td></tr>';
    }

    // =================================================================
    // Master data & pengaturan (admin)
    // =================================================================

    async function muatMasterAdmin() {
        const m = await jalankan(() => api.get('master', { semua: 1 }));
        if (!m) return;
        state.masterSemua = m;
        const badge = aktif => aktif ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>';
        const tombol = (jenis, i) => `
            <button class="btn btn-sm btn-outline-primary" data-master-edit="${jenis}" data-id="${i.id}" title="Ubah"><i class="bi bi-pencil"></i></button>
            <button class="btn btn-sm btn-outline-${i.aktif ? 'secondary' : 'success'}" data-master-toggle="${jenis}" data-id="${i.id}" data-aktif="${i.aktif ? 0 : 1}">${i.aktif ? 'Nonaktifkan' : 'Aktifkan'}</button>`;

        ['keperluan', 'tujuan'].forEach(jenis => {
            $(`#master-${jenis}`).innerHTML = m[jenis].map(i => `
                <tr class="${i.aktif ? '' : 'text-muted'}">
                    <td>${i.urutan}</td><td>${esc(i.nama)}</td><td>${badge(i.aktif)}</td>
                    <td class="text-nowrap text-end">${tombol(jenis, i)}</td>
                </tr>`).join('');
        });
        $('#master-pertanyaan').innerHTML = m.pertanyaan.map(q => `
            <tr class="${q.aktif ? '' : 'text-muted'}">
                <td>${q.nomor}</td><td>${esc(q.teks)}${q.jumlah_jawaban ? ` <small class="text-muted">(${Number(q.jumlah_jawaban)} jawaban)</small>` : ''}</td><td>${esc(q.skala)}</td><td>${badge(q.aktif)}</td>
                <td class="text-nowrap text-end">${tombol('pertanyaan', q)}</td>
            </tr>`).join('');
    }

    function bukaMasterModal(jenis, item) {
        const form = $('#master-form');
        form.reset();
        bersihkanErrorForm(form);
        form.jenis.value = jenis;
        form.elements.id.value = item ? item.id : '';
        $$('[data-untuk]', form).forEach(el => el.classList.toggle('d-none', !el.dataset.untuk.split(' ').includes(jenis)));
        if (jenis === 'pertanyaan') {
            const maks = Math.max(0, ...state.masterSemua.pertanyaan.map(q => q.nomor));
            form.nomor.value = item ? item.nomor : maks + 1;
            form.teks.value = item ? item.teks : '';
            form.skala.value = item ? item.skala : 'setuju';
            // Sudah dijawab responden: teks & skala dikunci (server juga menolak).
            const terkunci = !!(item && item.jumlah_jawaban > 0);
            form.teks.readOnly = terkunci;
            form.skala.disabled = terkunci;
            $('#m-terkunci').classList.toggle('d-none', !terkunci);
        } else {
            form.nama.value = item ? item.nama : '';
            form.urutan.value = item ? item.urutan : '';
        }
        form.aktif.checked = item ? item.aktif : true;
        const judul = { keperluan: 'Keperluan', tujuan: 'Yang Dituju', pertanyaan: 'Pertanyaan Survei' }[jenis];
        $('#masterModalLabel').textContent = (item ? 'Ubah ' : 'Tambah ') + judul;
        modal('masterModal').show();
    }

    function initMaster() {
        const form = $('#master-form');
        if (!form) return;

        $('#master-page').addEventListener('click', async e => {
            const edit = e.target.closest('[data-master-edit]');
            const toggle = e.target.closest('[data-master-toggle]');
            if (edit) {
                const jenis = edit.dataset.masterEdit;
                bukaMasterModal(jenis, state.masterSemua[jenis].find(i => i.id === Number(edit.dataset.id)));
            }
            if (toggle) {
                const res = await jalankan(() => api.patch(`master/${toggle.dataset.masterToggle}/${toggle.dataset.id}`, { aktif: toggle.dataset.aktif === '1' }));
                if (res) { showToast(res.message, 'success'); state.master = null; muatMasterAdmin(); }
            }
        });

        form.addEventListener('submit', async e => {
            e.preventDefault();
            const jenis = form.jenis.value;
            const id = form.elements.id.value;
            const data = jenis === 'pertanyaan'
                ? { nomor: form.nomor.value, teks: form.teks.value.trim(), skala: form.skala.value }
                : { nama: form.nama.value.trim(), urutan: form.urutan.value };
            data.aktif = form.aktif.checked;
            const res = await jalankan(() => (id ? api.patch(`master/${jenis}/${id}`, data) : api.post(`master/${jenis}`, data)), { form });
            if (!res) return;
            modal('masterModal').hide();
            showToast(res.message, 'success');
            state.master = null;
            muatMasterAdmin();
        });

        $('#pengaturan-form').addEventListener('submit', async e => {
            e.preventDefault();
            const f = e.target;
            const res = await jalankan(() => api.put('pengaturan', formKeObjek(f)), { form: f });
            if (res) showToast(res.message + ' Muat ulang halaman untuk melihat perubahan di header.', 'success');
        });
    }

    async function muatPengaturan() {
        const d = await jalankan(() => api.get('pengaturan'));
        if (!d) return;
        const f = $('#pengaturan-form');
        Object.entries(d.nilai).forEach(([k, v]) => { if (f.elements[k]) f.elements[k].value = v; });
    }

    // =================================================================
    // Aksi global (sidebar & tombol ber-data-action)
    // =================================================================

    const aksi = {
        'toggle-sidebar': () => $('#sidebar').classList.toggle('show'),
        'import': bukaImport,
        'import-simpan': simpanImport,
        'export': exportData,
        'cetak': cetakLaporanIKM,
        'hapus-semua': bukaHapusSemua,
        'ganti-password': () => bukaGantiPassword(false),
        'logout': logout,
        'survey-submit': submitSurvei,
        'user-baru': () => bukaUserModal(null),
        'audit-muat': () => muatAudit(1),
        'audit-prev': () => muatAudit(Math.max(1, state.auditPage - 1)),
        'audit-next': () => muatAudit(state.auditPage + 1),
        'master-baru': el => bukaMasterModal(el.dataset.jenis, null),
    };

    document.addEventListener('click', e => {
        const el = e.target.closest('[data-action]');
        if (!el || !aksi[el.dataset.action]) return;
        e.preventDefault();
        $('#sidebar').classList.remove('show');
        aksi[el.dataset.action](el);
    });

    // =================================================================
    // Inisialisasi
    // =================================================================

    document.addEventListener('DOMContentLoaded', () => {
        initFormTamu();
        initDataTamu();
        initHapusSemua();
        initGantiPassword();
        initUsers();
        initMaster();
        Periode.init('dashboard', muatDashboard);
        Periode.init('penilaian', muatPenilaian);
        $('#csv-file')?.addEventListener('change', e => previewImport(e.target.files[0]));

        showPage(location.hash.slice(1) || 'dashboard');

        if (document.body.dataset.wajibGanti === '1') bukaGantiPassword(true);
    });
})();
