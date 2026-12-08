/**
 * Semua grafik Chart.js (dipindah dari updateStatusChart, updateGenderChart,
 * updateAgeChart, updateEducationChart, updateQuestionChart).
 *
 * Perbedaan dari versi lama: saat data kosong, kanvas tidak dihapus dari DOM,
 * cukup ditutup pesan "Belum ada data". Jadi grafik bisa tampil lagi tanpa
 * memuat ulang halaman.
 */
(function (global) {
    'use strict';

    const instances = {};

    function render(id, config, kosong, pesanKosong) {
        const canvas = document.getElementById(id);
        if (!canvas) return;
        const box = canvas.parentElement;

        if (instances[id]) {
            instances[id].destroy();
            delete instances[id];
        }

        let msg = box.querySelector('.no-data-message');
        if (kosong) {
            if (!msg) {
                msg = document.createElement('div');
                msg.className = 'no-data-message';
                box.appendChild(msg);
            }
            msg.textContent = pesanKosong || 'Belum ada data survey';
            canvas.classList.add('invisible');
            return;
        }
        if (msg) msg.remove();
        canvas.classList.remove('invisible');
        instances[id] = new Chart(canvas.getContext('2d'), config);
    }

    const legendBawah = { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } };

    global.Charts = {
        status(s) {
            const data = [s.menunggu, s.diterima, s.selesai];
            render('statusChart', {
                type: 'doughnut',
                data: {
                    labels: ['Menunggu', 'Diterima', 'Selesai'],
                    datasets: [{ data, backgroundColor: ['#f59e0b', '#3b82f6', '#10b981'], borderWidth: 0 }]
                },
                options: legendBawah
            }, data.every(n => n === 0), 'Belum ada data tamu');
        },

        gender(g) {
            render('genderChart', {
                type: 'pie',
                data: {
                    labels: ['Laki-laki', 'Perempuan'],
                    datasets: [{ data: [g.L, g.P], backgroundColor: ['#3b82f6', '#ec4899'] }]
                },
                options: legendBawah
            }, g.L + g.P === 0);
        },

        umur(u) {
            const values = Object.values(u);
            render('ageChart', {
                type: 'bar',
                data: {
                    labels: Object.keys(u),
                    datasets: [{ label: 'Jumlah Responden', data: values, backgroundColor: '#8b5cf6' }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 } } }
                }
            }, values.every(n => n === 0));
        },

        pendidikan(p) {
            const labels = Object.keys(p);
            render('educationChart', {
                type: 'doughnut',
                data: {
                    labels,
                    datasets: [{
                        data: Object.values(p),
                        backgroundColor: ['#ef4444', '#f59e0b', '#10b981', '#3b82f6', '#8b5cf6', '#ec4899', '#6b7280', '#14b8a6', '#0ea5e9']
                    }]
                },
                options: legendBawah
            }, labels.length === 0);
        },

        pertanyaan(list) {
            render('questionChart', {
                type: 'radar',
                data: {
                    labels: list.map(q => 'Q' + q.nomor),
                    datasets: [{
                        label: 'Rata-rata Skor',
                        data: list.map(q => q.rata),
                        backgroundColor: 'rgba(59, 130, 246, 0.2)',
                        borderColor: '#3b82f6',
                        pointBackgroundColor: '#3b82f6'
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: {
                        tooltip: {
                            callbacks: {
                                title: items => {
                                    const q = list[items[0].dataIndex];
                                    return 'Q' + q.nomor + '. ' + q.teks;
                                }
                            }
                        }
                    },
                    scales: { r: { beginAtZero: true, max: 4, ticks: { stepSize: 1 } } }
                }
            }, list.every(q => !q.n));
        }
    };
})(window);
