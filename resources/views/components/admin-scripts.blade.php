<script>
    window.appRadiusMaksimal = {{ (int) (\App\Models\PengaturanKantor::getPengaturan()->radius_absensi_meter ?? 50) }};

    // Tab Switcher Dinamis
    function switchAdminTab(targetSectionId) {
        // Karena sekarang kita pakai route terpisah, script ini mungkin tidak lagi digunakan untuk memindah section,
        // Tapi kita biarkan logic chart render dll untuk kompatibilitas jika dipanggil.
        if (targetSectionId === 'sec-kinerja') {
            setTimeout(renderAdminCharts, 60);
        }
        if (targetSectionId === 'sec-kegiatan') {
            setTimeout(renderKegiatanCharts, 60);
        }
    }

    // Inisialisasi Chart.js untuk Admin
    let adminRadarInstance = null;
    let adminTrenInstance = null;

    function renderAdminCharts() {
        if (typeof Chart === 'undefined') return;

        // Grafik IKP admin diinisialisasi langsung dari data real controller pada indeks-kinerja.
        if (!window.chartData && !window.adminRadarInstance && !window.adminTrenInstance) {
            return;
        }
    }

    // Helper skala sumbu Y dinamis untuk grafik kuantitatif (jumlah laporan / volume)
    function computeDynamicQuantitativeScale(values) {
        const numericValues = (Array.isArray(values) ? values : [])
            .map(v => Number(v))
            .filter(v => Number.isFinite(v) && v >= 0);

        const maxVal = numericValues.length > 0 ? Math.max(...numericValues) : 0;

        if (maxVal === 0) {
            return { max: 5, stepSize: 1 };
        }
        if (maxVal === 1) {
            return { max: 2, stepSize: 1 };
        }
        if (maxVal <= 8) {
            return { max: maxVal + 1, stepSize: 1 };
        }
        if (maxVal <= 16) {
            const step = 2;
            return { max: Math.ceil((maxVal + 1) / step) * step, stepSize: step };
        }
        if (maxVal <= 40) {
            const step = 5;
            return { max: Math.ceil((maxVal + 1) / step) * step, stepSize: step };
        }

        const rawStep = Math.max(10, Math.ceil((maxVal * 1.15) / 6));
        const magnitude = Math.pow(10, Math.floor(Math.log10(rawStep)));
        const niceStep = Math.ceil(rawStep / magnitude) * magnitude;
        const max = Math.ceil((maxVal + niceStep * 0.25) / niceStep) * niceStep;

        return {
            max: Math.max(max, maxVal + 1),
            stepSize: niceStep
        };
    }
    window.computeDynamicQuantitativeScale = computeDynamicQuantitativeScale;

    function buildQuantitativeYAxisOptions(values) {
        const scale = computeDynamicQuantitativeScale(values);
        return {
            beginAtZero: true,
            min: 0,
            max: scale.max,
            suggestedMax: scale.max,
            grid: { color: '#F1F5F9' },
            ticks: {
                stepSize: scale.stepSize,
                precision: 0,
                font: { size: 10 }
            }
        };
    }

    // Inisialisasi Chart.js untuk Laporan Kegiatan
    let kegiatanBidangInstance = null;
    let kegiatanTrenInstance = null;

    function updateKegiatanCharts(bidangPayload, trenPayload, badges) {
        if (badges) {
            const bidangBadgeEl = document.getElementById('bidangChartBadge');
            const trenBadgeEl = document.getElementById('trenChartBadge');
            if (bidangBadgeEl && badges.bidangLabel) {
                bidangBadgeEl.textContent = badges.bidangLabel;
            }
            if (trenBadgeEl && badges.trenLabel) {
                trenBadgeEl.textContent = badges.trenLabel;
            }
        }

        if (kegiatanBidangInstance && bidangPayload) {
            const bLabels = Array.isArray(bidangPayload.labels) ? bidangPayload.labels : [];
            const bMasuk = Array.isArray(bidangPayload.masuk) ? bidangPayload.masuk : [];
            const bVerif = Array.isArray(bidangPayload.terverifikasi) ? bidangPayload.terverifikasi : [];
            const bScale = computeDynamicQuantitativeScale([...bMasuk, ...bVerif]);

            kegiatanBidangInstance.data.labels = bLabels;
            kegiatanBidangInstance.data.datasets[0].data = bMasuk;
            kegiatanBidangInstance.data.datasets[1].data = bVerif;
            kegiatanBidangInstance.options.scales.y.max = bScale.max;
            kegiatanBidangInstance.options.scales.y.suggestedMax = bScale.max;
            kegiatanBidangInstance.options.scales.y.ticks.stepSize = bScale.stepSize;
            kegiatanBidangInstance.update('none');
        }

        if (kegiatanTrenInstance && trenPayload) {
            const tLabels = Array.isArray(trenPayload.labels) ? trenPayload.labels : [];
            const tData = Array.isArray(trenPayload.data) ? trenPayload.data : [];
            const tScale = computeDynamicQuantitativeScale(tData);

            kegiatanTrenInstance.data.labels = tLabels;
            kegiatanTrenInstance.data.datasets[0].data = tData;
            kegiatanTrenInstance.options.scales.y.max = tScale.max;
            kegiatanTrenInstance.options.scales.y.suggestedMax = tScale.max;
            kegiatanTrenInstance.options.scales.y.ticks.stepSize = tScale.stepSize;
            kegiatanTrenInstance.update('none');
        }
    }
    window.updateKegiatanCharts = updateKegiatanCharts;

    function renderKegiatanCharts() {
        if (typeof Chart === 'undefined' || !window.chartDataKegiatan) return;

        // 1. Bar Chart: Laporan Per Bidang
        const ctxBidang = document.getElementById('chartLaporanBidang');
        if (ctxBidang) {
            if (kegiatanBidangInstance) kegiatanBidangInstance.destroy();

            const dataLabels = Array.isArray(window.chartDataKegiatan.bidangLabels) && window.chartDataKegiatan.bidangLabels.length > 0
                ? window.chartDataKegiatan.bidangLabels
                : ['Perindustrian', 'Perdagangan', 'Sekretariat', 'Perlindungan Konsumen'];
            const dataMasuk = Array.isArray(window.chartDataKegiatan.bidangMasuk) ? window.chartDataKegiatan.bidangMasuk : [];
            const dataTerverifikasi = Array.isArray(window.chartDataKegiatan.bidangTerverifikasi) ? window.chartDataKegiatan.bidangTerverifikasi : [];

            kegiatanBidangInstance = new Chart(ctxBidang.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: dataLabels,
                    datasets: [
                        {
                            label: 'Laporan Masuk',
                            data: dataMasuk,
                            backgroundColor: '#2962FF',
                            borderRadius: 6,
                            barPercentage: 0.55
                        },
                        {
                            label: 'Terverifikasi',
                            data: dataTerverifikasi,
                            backgroundColor: '#10B981',
                            borderRadius: 6,
                            barPercentage: 0.55
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { font: { size: 11, weight: 'bold' }, boxWidth: 12, padding: 14 }
                        }
                    },
                    scales: {
                        y: buildQuantitativeYAxisOptions([...dataMasuk, ...dataTerverifikasi]),
                        x: {
                            grid: { display: false },
                            ticks: { font: { size: 10, weight: '600' } }
                        }
                    }
                }
            });
        }

        // 2. Line Chart: Tren Pengumpulan Harian
        const ctxTren = document.getElementById('chartLaporanTren');
        if (ctxTren) {
            if (kegiatanTrenInstance) kegiatanTrenInstance.destroy();

            const trenLabels = Array.isArray(window.chartDataKegiatan.trenLabels) ? window.chartDataKegiatan.trenLabels : [];
            const trenData = Array.isArray(window.chartDataKegiatan.trenData) ? window.chartDataKegiatan.trenData : [];

            kegiatanTrenInstance = new Chart(ctxTren.getContext('2d'), {
                type: 'line',
                data: {
                    labels: trenLabels,
                    datasets: [{
                        label: 'Volume Laporan',
                        data: trenData,
                        borderColor: '#2962FF',
                        backgroundColor: 'rgba(41, 98, 255, 0.12)',
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.35,
                        pointBackgroundColor: '#2962FF',
                        pointBorderColor: '#FFFFFF',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: buildQuantitativeYAxisOptions(trenData),
                        x: {
                            grid: { display: false },
                            ticks: { font: { size: 10 } }
                        }
                    }
                }
            });
        }
    }

    // Panggil render chart segera saat DOM siap
    document.addEventListener('DOMContentLoaded', () => {
        renderAdminCharts();
        renderKegiatanCharts();
        if (window.__pendingKegiatanChartSync) {
            window.__pendingKegiatanChartSync();
        }
    });

    // Fungsi Buka & Tutup Modal
    function openModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.remove('hidden');
    }

    function closeModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.add('hidden');
    }

    function openTambahPegawaiModal() {
        openModal('modalTambahPegawai');
    }

    window.openDetailPegawaiModal = function (nama, id, nip, jabatan, bidang, email, status, noHp, alamat) {
        const setSafe = (elemId, text) => {
            const el = document.getElementById(elemId);
            if (el) el.textContent = (text !== undefined && text !== null && text !== '') ? text : '-';
        };
        setSafe('detailNama', nama);
        setSafe('detailId', nip || id);
        setSafe('detailNip', nip || id);
        setSafe('detailJabatan', jabatan);
        setSafe('detailBidang', bidang);
        setSafe('detailEmail', email);
        setSafe('detailStatus', status || 'Aktif');
        setSafe('detailNoHp', noHp);
        setSafe('detailAlamat', alamat);
        setSafe('detailIndeks', status);

        const statusEl = document.getElementById('detailStatus');
        if (statusEl) {
            if (status === 'Cuti') {
                statusEl.className = 'font-bold text-sip-warning-text';
            } else {
                statusEl.className = 'font-bold text-sip-success-text';
            }
        }

        const avatarEl = document.getElementById('detailAvatar');
        if (avatarEl) {
            if (nama && typeof nama === 'string') {
                const parts = nama.trim().split(/\s+/).filter(Boolean);
                const initials = parts.slice(0, 2).map(n => n[0]).join('').toUpperCase();
                avatarEl.textContent = initials || 'PG';
            } else {
                avatarEl.textContent = 'PG';
            }
        }
        openModal('modalDetailPegawai');
    };

    function openBuktiFotoModal(nama, jam, jarak, status, fotoUrl) {
        const radiusMax = window.appRadiusMaksimal || 50;
        document.getElementById('fotoModalNama').textContent = nama;
        document.getElementById('fotoModalJam').textContent = jam;
        document.getElementById('fotoModalJarak').textContent = `${jarak} (Maks ${radiusMax}m)`;
        document.getElementById('fotoModalStatus').textContent = status;
        document.getElementById('fotoModalImage').src = fotoUrl;
        openModal('modalBuktiFoto');
    }

    function openFotoLaporanDariTombol(btn) {
        openFotoLaporanModal(
            btn.getAttribute('data-nama') || '-',
            btn.getAttribute('data-judul') || '-',
            btn.getAttribute('data-url') || ''
        );
    }

    function konfirmasiHapusKegiatan(btn) {
        const form = btn ? btn.closest('form') : null;
        if (!form) return;
        const namaPegawai = btn.getAttribute('data-nama') || '';
        const judulKegiatan = btn.getAttribute('data-kegiatan') || '';
        const detailInfo = judulKegiatan
            ? `Laporan "${judulKegiatan}"${namaPegawai ? ` milik ${namaPegawai}` : ''} beserta lampirannya akan dihapus permanen dari sistem.`
            : 'Laporan kegiatan beserta lampirannya akan dihapus permanen dari sistem.';
        Swal.fire({
            icon: 'warning',
            title: 'Hapus Laporan Kegiatan?',
            text: detailInfo,
            showCancelButton: true,
            confirmButtonColor: '#DC2626',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
        }).then((res) => {
            if (res.isConfirmed) {
                form.submit();
            }
        });
    }

    function openFotoLaporanModal(nama, kegiatan, fotoUrl) {
        document.getElementById('fotoLaporanModalNama').textContent = nama;
        document.getElementById('fotoLaporanModalKegiatan').textContent = kegiatan;
        
        const isPdf = fotoUrl && fotoUrl.toLowerCase().split('?')[0].endsWith('.pdf');
        const imgContainer = document.getElementById('fotoLaporanModalImageContainer');
        const pdfContainer = document.getElementById('fotoLaporanModalPdfContainer');
        const pdfLink = document.getElementById('fotoLaporanModalPdfLink');
        const imgEl = document.getElementById('fotoLaporanModalImage');

        if (isPdf) {
            if (imgContainer) imgContainer.classList.add('hidden');
            if (pdfContainer) pdfContainer.classList.remove('hidden');
            if (pdfLink) pdfLink.href = fotoUrl;
            if (imgEl) imgEl.src = '';
        } else {
            if (imgContainer) imgContainer.classList.remove('hidden');
            if (pdfContainer) pdfContainer.classList.add('hidden');
            if (imgEl) imgEl.src = fotoUrl;
        }

        openModal('modalFotoLaporan');
    }

    // Pengelolaan lampiran pengajuan terintegrasi dengan penyimpanan berkas sistem
    let activePreviewLampiran = null;
    let currentReviewLampiranData = null;

    function openPreviewLampiranModal(data) {
        if (!data) return;
        activePreviewLampiran = data;

        const titleEl = document.getElementById('lampiranModalTitle');
        const badgeEl = document.getElementById('lampiranModalBadge');
        if (titleEl && data.jenis) titleEl.textContent = `Preview ${data.jenis}`;
        if (badgeEl) {
            badgeEl.textContent = data.badge || 'Resmi Terverifikasi';
        }

        const setEl = (elId, val) => {
            const el = document.getElementById(elId);
            if (el) el.textContent = val || '-';
        };
        setEl('lampiranDocJudul', data.judulDokumen || '');
        setEl('lampiranDocNomor', data.nomorSurat ? `Nomor: ${data.nomorSurat}` : '-');
        setEl('lampiranDocDasar', data.dasar || '-');
        setEl('lampiranDocPernyataan', data.pernyataan || 'MEMBERIKAN DISPENSASI KEPADA:');
        setEl('lampiranDocNama', data.pegawai || '-');
        setEl('lampiranDocNip', data.nip || '-');
        setEl('lampiranDocPangkat', data.pangkat || '-');
        setEl('lampiranDocJabatan', data.jabatan || '-');
        setEl('lampiranDocBidang', data.bidang || '-');
        setEl('lampiranDocWaktu', data.tanggal || '-');
        setEl('lampiranDocAlasan', data.alasan || '-');
        setEl('lampiranDocKetentuan', data.ketentuan || '-');
        setEl('lampiranDocTanggalPengesahan', data.tanggalPengesahan || '-');
        setEl('lampiranDocJabatanTtd', data.jabatanPenandatangan || '');
        setEl('lampiranDocNamaTtd', data.penandatangan || '');
        setEl('lampiranDocNipTtd', data.nipPenandatangan ? `NIP. ${data.nipPenandatangan}` : '');

        openModal('modalPreviewLampiranDokumen');
    }

    function unduhLampiranDokumen() {
        window.print();
    }

    function cetakLampiranDokumen() {
        window.print();
    }

    function openPreviewSPModal(nama, tingkat, alasan, tanggal) {
        document.getElementById('spModalNama').textContent = nama;
        document.getElementById('spModalTingkat').textContent = `Surat Peringatan (${tingkat})`;
        document.getElementById('spModalAlasan').textContent = alasan;
        document.getElementById('spModalTanggal').textContent = tanggal;
        openModal('modalPreviewSP');
    }

    // Pengelolaan password pegawai menggunakan alur reset token aman dari Data Pegawai

    document.addEventListener('DOMContentLoaded', () => {
        // Sidebar Mobile Toggle
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const openBtn = document.getElementById('openSidebarBtn');
        const closeBtn = document.getElementById('closeSidebarBtn');

        if (openBtn) openBtn.addEventListener('click', () => {
            sidebar.classList.remove('-translate-x-full');
            overlay.classList.remove('hidden');
        });

        if (closeBtn) closeBtn.addEventListener('click', () => {
            sidebar.classList.add('-translate-x-full');
            overlay.classList.add('hidden');
        });

        if (overlay) overlay.addEventListener('click', () => {
            sidebar.classList.add('-translate-x-full');
            overlay.classList.add('hidden');
        });

        // Live Clock Updates (Zona Waktu WITA)
        function updateClock() {
            const now = new Date();
            const witaTime = new Date(now.toLocaleString('en-US', { timeZone: 'Asia/Makassar' }));
            const hours = String(witaTime.getHours()).padStart(2, '0');
            const minutes = String(witaTime.getMinutes()).padStart(2, '0');
            const seconds = String(witaTime.getSeconds()).padStart(2, '0');
            const timeString = `${hours}:${minutes}:${seconds}`;

            const clockEl = document.getElementById('liveClock');
            if (clockEl) clockEl.textContent = timeString;

            const timeEl = document.getElementById('liveTime');
            if (timeEl) timeEl.textContent = `${timeString} WITA`;

            const dateStr = now.toLocaleDateString('id-ID', { timeZone: 'Asia/Makassar', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            const dateEl = document.getElementById('liveDate');
            if (dateEl) dateEl.textContent = dateStr;

            const heroDateUpper = document.getElementById('heroDateUpper');
            if (heroDateUpper) heroDateUpper.textContent = dateStr.toUpperCase();
        }

        setInterval(updateClock, 1000);
        updateClock();

        // Search filter pada tabel data pegawai
        const searchPegawai = document.getElementById('searchPegawaiInput');
        if (searchPegawai) {
            searchPegawai.addEventListener('keyup', function () {
                const val = this.value.toLowerCase();
                const rows = document.querySelectorAll('#tabelPegawaiBody tr');
                rows.forEach(r => {
                    const text = r.textContent.toLowerCase();
                    r.style.display = text.includes(val) ? '' : 'none';
                });
            });
        }

        // Filter Data Monitoring Absensi (Sesuai Screenshot Referensi)
        const filterAbsensiNama = document.getElementById('filterAbsensiNama');
        const filterAbsensiBidang = document.getElementById('filterAbsensiBidang');
        const filterAbsensiTanggal = document.getElementById('filterAbsensiTanggal');
        const filterAbsensiBulan = document.getElementById('filterAbsensiBulan');
        const filterAbsensiTahun = document.getElementById('filterAbsensiTahun');
        const filterAbsensiStatus = document.getElementById('filterAbsensiStatus');
        const filterActiveLabel = document.getElementById('filterActiveLabel');
        const totalAbsensiFiltered = document.getElementById('totalAbsensiFiltered');

        function applyAbsensiFilter() {
            const qNama = (filterAbsensiNama ? filterAbsensiNama.value.trim().toLowerCase() : '');
            const qBidang = (filterAbsensiBidang ? filterAbsensiBidang.value.toLowerCase() : 'semua bidang');
            const qTanggal = (filterAbsensiTanggal ? filterAbsensiTanggal.value : '');
            const qBulan = (filterAbsensiBulan ? filterAbsensiBulan.value : 'Semua Bulan');
            const qTahun = (filterAbsensiTahun ? filterAbsensiTahun.value : 'Semua Tahun');
            const qStatus = (filterAbsensiStatus ? filterAbsensiStatus.value.toLowerCase() : 'semua status');
            
            const rows = document.querySelectorAll('#tabelAbsensiBody tr.data-row');
            const mobileCards = document.querySelectorAll('#mobileAbsensiList .absensi-mobile-card');
            let countVisible = 0;

            const matchesAbsensi = (el) => {
                const nama = (el.getAttribute('data-nama') || '').toLowerCase();
                const bidang = (el.getAttribute('data-bidang') || '').toLowerCase();
                const status = (el.getAttribute('data-status') || '').toLowerCase();
                const statusMasuk = (el.getAttribute('data-status-masuk') || '').toLowerCase();
                const tanggal = el.getAttribute('data-tanggal') || '';
                const bulan = el.getAttribute('data-bulan') || '';
                const tahun = el.getAttribute('data-tahun') || '';

                const matchNama = !qNama || nama.includes(qNama);
                const matchBidang = (qBidang === 'semua bidang') || bidang.includes(qBidang);
                const matchTanggal = !qTanggal || (tanggal === qTanggal);
                const matchBulan = qTanggal ? true : ((qBulan === 'Semua Bulan') || (bulan === qBulan));
                const matchTahun = qTanggal ? true : ((qTahun === 'Semua Tahun') || (tahun === qTahun));

                let matchStatus = false;
                if (qStatus === 'semua status') {
                    matchStatus = true;
                } else if (qStatus === 'tepat waktu') {
                    matchStatus = statusMasuk.includes('tepat waktu') || (status === 'hadir' && !statusMasuk.includes('terlambat'));
                } else if (qStatus === 'terlambat') {
                    matchStatus = status.includes('terlambat') || statusMasuk.includes('terlambat');
                } else if (qStatus === 'wfh') {
                    matchStatus = status === 'wfh' || statusMasuk.includes('wfh');
                } else if (qStatus === 'libur') {
                    matchStatus = status === 'libur';
                } else if (qStatus === 'alpha') {
                    matchStatus = status.includes('alpha') || statusMasuk.includes('alpha') || status === 'belum hadir';
                } else if (['izin', 'cuti', 'sakit', 'dinas luar'].includes(qStatus)) {
                    matchStatus = status.includes(qStatus);
                } else {
                    matchStatus = status.includes(qStatus) || statusMasuk.includes(qStatus);
                }

                return matchNama && matchBidang && matchTanggal && matchBulan && matchTahun && matchStatus;
            };

            rows.forEach(r => {
                if (matchesAbsensi(r)) {
                    r.style.display = '';
                    countVisible++;
                } else {
                    r.style.display = 'none';
                }
            });

            mobileCards.forEach(card => {
                card.style.display = matchesAbsensi(card) ? '' : 'none';
            });

            const emptyRow = document.getElementById('emptyAbsensiRow');
            if (emptyRow) {
                emptyRow.style.display = (countVisible === 0) ? '' : 'none';
            }
            const emptyMobile = document.getElementById('emptyAbsensiMobile');
            if (emptyMobile) {
                emptyMobile.style.display = (countVisible === 0) ? '' : 'none';
            }

            if (totalAbsensiFiltered) {
                totalAbsensiFiltered.textContent = `Menampilkan ${countVisible} catatan presensi`;
            }

            if (filterActiveLabel) {
                const parts = [];
                if (qNama) parts.push(`nama "${qNama}"`);
                if (qBidang !== 'semua bidang') parts.push(`bidang ${filterAbsensiBidang.value}`);
                if (qTanggal) parts.push(`tgl ${qTanggal}`);
                else if (qBulan !== 'Semua Bulan' || qTahun !== 'Semua Tahun') parts.push(`periode ${qBulan} ${qTahun}`);
                if (qStatus !== 'semua status') parts.push(`status ${filterAbsensiStatus.value}`);
                
                filterActiveLabel.textContent = parts.length ? `Filter aktif: ${parts.join(' • ')}` : 'Filter aktif: semua data';
            }
        }

        if (filterAbsensiNama) filterAbsensiNama.addEventListener('input', applyAbsensiFilter);
        if (filterAbsensiBidang) filterAbsensiBidang.addEventListener('change', applyAbsensiFilter);
        if (filterAbsensiStatus) filterAbsensiStatus.addEventListener('change', applyAbsensiFilter);
        
        if (filterAbsensiTanggal) filterAbsensiTanggal.addEventListener('change', function() {
            if (this.value) {
                const [y, m, d] = this.value.split('-');
                if (filterAbsensiBulan) filterAbsensiBulan.value = m;
                if (filterAbsensiTahun) filterAbsensiTahun.value = y;
            }
            applyAbsensiFilter();
        });
        
        if (filterAbsensiBulan) filterAbsensiBulan.addEventListener('change', function() {
            if (filterAbsensiTanggal) filterAbsensiTanggal.value = '';
            applyAbsensiFilter();
        });
        
        if (filterAbsensiTahun) filterAbsensiTahun.addEventListener('change', function() {
            if (filterAbsensiTanggal) filterAbsensiTanggal.value = '';
            applyAbsensiFilter();
        });

        window.resetFilterAbsensi = function () {
            if (filterAbsensiNama) filterAbsensiNama.value = '';
            if (filterAbsensiBidang) filterAbsensiBidang.value = 'Semua Bidang';
            if (filterAbsensiStatus) filterAbsensiStatus.value = 'Semua Status';
            if (filterAbsensiTanggal) filterAbsensiTanggal.value = '';
            if (filterAbsensiBulan) filterAbsensiBulan.value = 'Semua Bulan';
            if (filterAbsensiTahun) filterAbsensiTahun.value = 'Semua Tahun';
            applyAbsensiFilter();
        };

        // Filter Data Laporan Kegiatan
        const filterKegiatanSearch = document.getElementById('filterKegiatanSearch');
        const filterKegiatanBidang = document.getElementById('filterKegiatanBidang');
        const filterKegiatanTanggal = document.getElementById('filterKegiatanTanggal');
        const filterKegiatanBulan = document.getElementById('filterKegiatanBulan');
        const filterKegiatanTahun = document.getElementById('filterKegiatanTahun');
        const filterKegiatanStatus = document.getElementById('filterKegiatanStatus');
        const filterKegiatanActiveLabel = document.getElementById('filterKegiatanActiveLabel');
        const totalKegiatanFiltered = document.getElementById('totalKegiatanFiltered');
        const initialKegiatanYear = filterKegiatanTahun ? filterKegiatanTahun.value : 'Semua Tahun';

        function formatShortDateLabel(isoDate) {
            if (!isoDate || !isoDate.includes('-')) return isoDate || '';
            const monthsShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
            const parts = isoDate.split('-');
            const monthIdx = Math.max(0, Math.min(11, parseInt(parts[1], 10) - 1));
            const dayNum = parseInt(parts[2], 10);
            return `${dayNum} ${monthsShort[monthIdx] || parts[1]}`;
        }

        function buildTrailingDateWindow(endIsoDate, daysCount) {
            const keys = [];
            const labels = [];
            const [y, m, d] = endIsoDate.split('-').map(n => parseInt(n, 10));
            const anchor = new Date(Date.UTC(y, m - 1, d));
            for (let offset = daysCount - 1; offset >= 0; offset--) {
                const dt = new Date(anchor.getTime() - offset * 86400000);
                const iso = dt.toISOString().slice(0, 10);
                keys.push(iso);
                labels.push(formatShortDateLabel(iso));
            }
            return { keys, labels };
        }

        function syncKegiatanChartsWithFilter(allRows) {
            if (!window.chartDataKegiatan || typeof window.updateKegiatanCharts !== 'function') return;

            const qSearch = (filterKegiatanSearch ? filterKegiatanSearch.value.trim().toLowerCase() : '');
            const isSelectBidang = filterKegiatanBidang && filterKegiatanBidang.tagName === 'SELECT';
            const qBidang = (filterKegiatanBidang ? filterKegiatanBidang.value.toLowerCase() : 'semua bidang');
            const isBidangFiltered = isSelectBidang && qBidang !== 'semua bidang';
            const qTanggal = (filterKegiatanTanggal ? filterKegiatanTanggal.value : '');
            const qBulan = (filterKegiatanBulan ? filterKegiatanBulan.value : 'Semua Bulan');
            const qTahun = (filterKegiatanTahun ? filterKegiatanTahun.value : 'Semua Tahun');
            const qStatus = (filterKegiatanStatus ? filterKegiatanStatus.value.toLowerCase() : 'semua status');

            const isUserFiltered = Boolean(
                qSearch ||
                isBidangFiltered ||
                qTanggal ||
                qBulan !== 'Semua Bulan' ||
                qStatus !== 'semua status' ||
                (qTahun !== initialKegiatanYear)
            );

            const applySync = () => {
                if (!isUserFiltered) {
                    window.updateKegiatanCharts(
                        {
                            labels: window.chartDataKegiatan.bidangLabels || [],
                            masuk: window.chartDataKegiatan.bidangMasuk || [],
                            terverifikasi: window.chartDataKegiatan.bidangTerverifikasi || []
                        },
                        {
                            labels: window.chartDataKegiatan.trenLabels || [],
                            data: window.chartDataKegiatan.trenData || []
                        },
                        {
                            bidangLabel: window.chartDataKegiatan.initialPeriodLabel || 'Periode Aktif',
                            trenLabel: 'Live 7 Hari'
                        }
                    );
                    return;
                }

                const matchesNonDate = (r) => {
                    const nama = (r.getAttribute('data-nama') || '').toLowerCase();
                    const bidang = (r.getAttribute('data-bidang') || '').toLowerCase();
                    const kegiatan = (r.getAttribute('data-kegiatan') || '').toLowerCase();
                    const status = (r.getAttribute('data-status') || '').toLowerCase();
                    return (!qSearch || nama.includes(qSearch) || kegiatan.includes(qSearch)) &&
                        ((qBidang === 'semua bidang') || bidang.includes(qBidang)) &&
                        ((qStatus === 'semua status') || status.includes(qStatus));
                };

                const visibleRows = allRows.filter(r => r.style.display !== 'none');

                const bLabels = Array.isArray(window.chartDataKegiatan.bidangLabels) && window.chartDataKegiatan.bidangLabels.length > 0
                    ? window.chartDataKegiatan.bidangLabels
                    : ['Perindustrian', 'Perdagangan', 'Sekretariat', 'Perlindungan Konsumen'];
                const masukMap = {};
                const verifMap = {};
                bLabels.forEach(lbl => {
                    masukMap[lbl] = 0;
                    verifMap[lbl] = 0;
                });

                visibleRows.forEach(r => {
                    const rawBidang = (r.getAttribute('data-bidang') || '').trim();
                    const targetKey = bLabels.find(lbl => lbl.toLowerCase() === rawBidang.toLowerCase())
                        || bLabels.find(lbl => rawBidang.toLowerCase().includes(lbl.toLowerCase()));
                    if (!targetKey) return;
                    masukMap[targetKey]++;
                    const st = (r.getAttribute('data-status') || '').toLowerCase();
                    if (st.includes('disetujui') || st.includes('terverifikasi')) {
                        verifMap[targetKey]++;
                    }
                });

                const bidangMasuk = bLabels.map(lbl => masukMap[lbl] || 0);
                const bidangTerverifikasi = bLabels.map(lbl => verifMap[lbl] || 0);

                const monthsShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
                let trenLabels = [];
                let trenData = [];
                let trenBadge = 'Live 7 Hari';
                let bidangBadge = window.chartDataKegiatan.initialPeriodLabel || 'Periode Aktif';

                if (qTanggal) {
                    const win = buildTrailingDateWindow(qTanggal, 7);
                    const countsByDay = {};
                    win.keys.forEach(k => { countsByDay[k] = 0; });
                    allRows.filter(matchesNonDate).forEach(r => {
                        const tgl = r.getAttribute('data-tanggal') || '';
                        if (Object.prototype.hasOwnProperty.call(countsByDay, tgl)) {
                            countsByDay[tgl]++;
                        }
                    });
                    trenLabels = win.labels;
                    trenData = win.keys.map(k => countsByDay[k] || 0);
                    trenBadge = 'Rentang 7 Hari';
                    bidangBadge = formatShortDateLabel(qTanggal);
                } else if (qBulan !== 'Semua Bulan') {
                    const yrStr = qTahun !== 'Semua Tahun' ? qTahun : initialKegiatanYear;
                    const yrNum = parseInt(yrStr, 10) || new Date().getFullYear();
                    const mNum = Math.max(1, Math.min(12, parseInt(qBulan, 10) || 1));
                    const daysInMonth = new Date(yrNum, mNum, 0).getDate();
                    const dayCounts = new Array(daysInMonth).fill(0);

                    visibleRows.forEach(r => {
                        const tgl = r.getAttribute('data-tanggal') || '';
                        const dayPart = parseInt((tgl.split('-')[2] || ''), 10);
                        if (dayPart >= 1 && dayPart <= daysInMonth) {
                            dayCounts[dayPart - 1]++;
                        }
                    });
                    trenLabels = Array.from({ length: daysInMonth }, (_, idx) => String(idx + 1).padStart(2, '0'));
                    trenData = dayCounts;
                    const shortMonth = monthsShort[mNum - 1] || qBulan;
                    const periodShort = qTahun !== 'Semua Tahun' ? `${shortMonth} ${yrStr}` : shortMonth;
                    trenBadge = `Harian ${periodShort}`;
                    bidangBadge = periodShort;
                } else if (qTahun !== initialKegiatanYear) {
                    const monthCounts = new Array(12).fill(0);
                    visibleRows.forEach(r => {
                        const mVal = parseInt(r.getAttribute('data-bulan') || '', 10);
                        if (mVal >= 1 && mVal <= 12) {
                            monthCounts[mVal - 1]++;
                        }
                    });
                    trenLabels = monthsShort;
                    trenData = monthCounts;
                    const yrLabel = qTahun === 'Semua Tahun' ? 'Semua Tahun' : `Tahun ${qTahun}`;
                    trenBadge = `Bulanan ${yrLabel}`;
                    bidangBadge = yrLabel;
                } else {
                    const keys = Array.isArray(window.chartDataKegiatan.trenDateKeys) ? window.chartDataKegiatan.trenDateKeys : [];
                    const countsByKey = {};
                    keys.forEach(k => { countsByKey[k] = 0; });
                    allRows.filter(matchesNonDate).forEach(r => {
                        const tgl = r.getAttribute('data-tanggal') || '';
                        if (Object.prototype.hasOwnProperty.call(countsByKey, tgl)) {
                            countsByKey[tgl]++;
                        }
                    });
                    trenLabels = window.chartDataKegiatan.trenLabels || [];
                    trenData = keys.length > 0 ? keys.map(k => countsByKey[k] || 0) : (window.chartDataKegiatan.trenData || []);
                    trenBadge = 'Live 7 Hari';
                    if (isBidangFiltered) {
                        bidangBadge = filterKegiatanBidang.value;
                    }
                }

                window.updateKegiatanCharts(
                    {
                        labels: bLabels,
                        masuk: bidangMasuk,
                        terverifikasi: bidangTerverifikasi
                    },
                    {
                        labels: trenLabels,
                        data: trenData
                    },
                    {
                        bidangLabel: bidangBadge,
                        trenLabel: trenBadge
                    }
                );
            };

            window.__pendingKegiatanChartSync = applySync;
            applySync();
        }

        function applyKegiatanFilter() {
            const qSearch = (filterKegiatanSearch ? filterKegiatanSearch.value.trim().toLowerCase() : '');
            const qBidang = (filterKegiatanBidang ? filterKegiatanBidang.value.toLowerCase() : 'semua bidang');
            const qTanggal = (filterKegiatanTanggal ? filterKegiatanTanggal.value : '');
            const qBulan = (filterKegiatanBulan ? filterKegiatanBulan.value : 'Semua Bulan');
            const qTahun = (filterKegiatanTahun ? filterKegiatanTahun.value : 'Semua Tahun');
            const qStatus = (filterKegiatanStatus ? filterKegiatanStatus.value.toLowerCase() : 'semua status');

            const rows = document.querySelectorAll('#tabelKegiatanBody tr.kegiatan-data-row');
            const mobileCards = document.querySelectorAll('#mobileKegiatanList .kegiatan-mobile-card');
            let countVisible = 0;

            const matchesKegiatan = (el) => {
                const nama = (el.getAttribute('data-nama') || '').toLowerCase();
                const bidang = (el.getAttribute('data-bidang') || '').toLowerCase();
                const kegiatan = (el.getAttribute('data-kegiatan') || '').toLowerCase();
                const tanggal = el.getAttribute('data-tanggal') || '';
                const bulan = el.getAttribute('data-bulan') || '';
                const tahun = el.getAttribute('data-tahun') || '';
                const status = (el.getAttribute('data-status') || '').toLowerCase();

                const matchSearch = !qSearch || nama.includes(qSearch) || kegiatan.includes(qSearch);
                const matchBidang = (qBidang === 'semua bidang') || bidang.includes(qBidang);
                const matchTanggal = !qTanggal || (tanggal === qTanggal);
                const matchBulan = qTanggal ? true : ((qBulan === 'Semua Bulan') || (bulan === qBulan));
                const matchTahun = qTanggal ? true : ((qTahun === 'Semua Tahun') || (tahun === qTahun));
                const matchStatus = (qStatus === 'semua status') || status.includes(qStatus);

                return matchSearch && matchBidang && matchTanggal && matchBulan && matchTahun && matchStatus;
            };

            rows.forEach(r => {
                if (matchesKegiatan(r)) {
                    r.style.display = '';
                    countVisible++;
                } else {
                    r.style.display = 'none';
                }
            });

            mobileCards.forEach(card => {
                card.style.display = matchesKegiatan(card) ? '' : 'none';
            });

            const emptyRow = document.getElementById('emptyKegiatanRow');
            if (emptyRow) {
                emptyRow.style.display = (countVisible === 0) ? '' : 'none';
            }
            const emptyMobile = document.getElementById('emptyKegiatanMobile');
            if (emptyMobile) {
                emptyMobile.style.display = (countVisible === 0) ? '' : 'none';
            }

            if (totalKegiatanFiltered) {
                totalKegiatanFiltered.textContent = `Menampilkan ${countVisible} laporan`;
            }

            if (filterKegiatanActiveLabel) {
                const parts = [];
                if (qSearch) parts.push(`cari "${qSearch}"`);
                if (qBidang !== 'semua bidang') parts.push(`bidang ${filterKegiatanBidang.value}`);
                if (qTanggal) parts.push(`tgl ${qTanggal}`);
                else {
                    if (qBulan !== 'Semua Bulan' || qTahun !== 'Semua Tahun') {
                        const bNama = filterKegiatanBulan.options[filterKegiatanBulan.selectedIndex].text;
                        parts.push(`periode ${bNama} ${qTahun !== 'Semua Tahun' ? qTahun : ''}`);
                    }
                }
                if (qStatus !== 'semua status') parts.push(`status ${filterKegiatanStatus.value}`);

                if (parts.length === 0) {
                    filterKegiatanActiveLabel.textContent = 'Filter aktif: semua data (tanpa filter)';
                } else {
                    filterKegiatanActiveLabel.textContent = `Filter aktif: ${parts.join(' • ')}`;
                }
            }

            syncKegiatanChartsWithFilter(Array.from(rows));

            // Sinkronkan URL tombol Export Data dengan filter aktif
            const exportBtn = document.getElementById('btnExportKegiatanFiltered');
            if (exportBtn) {
                const baseUrl = exportBtn.getAttribute('data-base-url') || exportBtn.href.split('?')[0];
                try {
                    const urlObj = new URL(baseUrl, window.location.origin);
                    if (filterKegiatanBidang && qBidang !== 'semua bidang') {
                        urlObj.searchParams.set('bidang_kegiatan', filterKegiatanBidang.value);
                    } else {
                        urlObj.searchParams.delete('bidang_kegiatan');
                    }
                    if (qSearch) urlObj.searchParams.set('search_kegiatan', qSearch);
                    else urlObj.searchParams.delete('search_kegiatan');

                    if (filterKegiatanStatus && qStatus !== 'semua status') {
                        urlObj.searchParams.set('status_kegiatan', qStatus === 'disetujui' ? 'disetujui' : (qStatus === 'ditolak' ? 'ditolak' : 'menunggu'));
                    } else {
                        urlObj.searchParams.delete('status_kegiatan');
                    }

                    if (qTanggal) {
                        urlObj.searchParams.set('periode_kegiatan', 'rentang');
                        urlObj.searchParams.set('start_date_kegiatan', qTanggal);
                        urlObj.searchParams.set('end_date_kegiatan', qTanggal);
                    } else if (qBulan !== 'Semua Bulan') {
                        const yr = qTahun !== 'Semua Tahun' ? qTahun : new Date().getFullYear().toString();
                        urlObj.searchParams.set('periode_kegiatan', 'bulanan');
                        urlObj.searchParams.set('month_kegiatan', `${yr}-${qBulan}`);
                    } else if (qTahun !== 'Semua Tahun') {
                        urlObj.searchParams.set('periode_kegiatan', 'tahunan');
                        urlObj.searchParams.set('year_kegiatan', qTahun);
                    }
                    // Halaman Monitoring Laporan Kegiatan menampilkan seluruh data terfilter (tanpa pagination),
                    // sehingga tombol Export Data harus mengekspor seluruh hasil filter (per_page_kegiatan=all).
                    urlObj.searchParams.set('per_page_kegiatan', 'all');
                    exportBtn.href = urlObj.toString();
                } catch (e) {}
            }
        }
        window.applyKegiatanFilter = applyKegiatanFilter;

        if (document.getElementById('tabelAbsensiBody')) {
            applyAbsensiFilter();
        }
        if (document.getElementById('tabelKegiatanBody')) {
            applyKegiatanFilter();
        }

        if (filterKegiatanSearch) filterKegiatanSearch.addEventListener('input', applyKegiatanFilter);
        if (filterKegiatanBidang) filterKegiatanBidang.addEventListener('change', applyKegiatanFilter);
        if (filterKegiatanStatus) filterKegiatanStatus.addEventListener('change', applyKegiatanFilter);
        
        if (filterKegiatanTanggal) filterKegiatanTanggal.addEventListener('change', function() {
            if (this.value) {
                const [y, m, d] = this.value.split('-');
                if (filterKegiatanBulan) filterKegiatanBulan.value = m;
                if (filterKegiatanTahun) filterKegiatanTahun.value = y;
            }
            applyKegiatanFilter();
        });
        
        if (filterKegiatanBulan) filterKegiatanBulan.addEventListener('change', function() {
            if (filterKegiatanTanggal) filterKegiatanTanggal.value = '';
            applyKegiatanFilter();
        });
        
        if (filterKegiatanTahun) filterKegiatanTahun.addEventListener('change', function() {
            if (filterKegiatanTanggal) filterKegiatanTanggal.value = '';
            applyKegiatanFilter();
        });

        window.resetFilterKegiatan = function () {
            if (filterKegiatanSearch) filterKegiatanSearch.value = '';
            if (filterKegiatanBidang && filterKegiatanBidang.tagName === 'SELECT') filterKegiatanBidang.value = 'Semua Bidang';
            if (filterKegiatanTanggal) filterKegiatanTanggal.value = '';
            if (filterKegiatanBulan) filterKegiatanBulan.value = 'Semua Bulan';
            if (filterKegiatanTahun) filterKegiatanTahun.value = initialKegiatanYear || new Date().getFullYear().toString();
            if (filterKegiatanStatus) filterKegiatanStatus.value = 'Semua Status';
            applyKegiatanFilter();
        };

        window.openReviewKegiatanModal = function (btn) {
            const id = btn.getAttribute('data-id');
            const nama = btn.getAttribute('data-nama');
            const judul = btn.getAttribute('data-kegiatan');
            const tanggal = btn.getAttribute('data-tanggal');
            const uraian = btn.getAttribute('data-uraian');
            const foto = btn.getAttribute('data-foto');
            const suratTugas = btn.getAttribute('data-surat-tugas');
            let prod = btn.getAttribute('data-prod');
            const kual = btn.getAttribute('data-kual');

            document.getElementById('formReviewKegiatan').action = `{{ url('admin/laporan-kegiatan') }}/${id}/verifikasi`;
            document.getElementById('modalReviewNama').textContent = nama;
            document.getElementById('modalReviewKegiatan').textContent = judul;
            document.getElementById('modalReviewTanggal').textContent = tanggal;
            document.getElementById('modalReviewUraian').textContent = uraian;
            
            const fotoContainer = document.getElementById('modalReviewFotoContainer');
            if (foto && foto !== '') {
                document.getElementById('modalReviewFoto').src = (foto.startsWith('http') || foto.startsWith('/')) ? foto : `{{ url('media') }}/${foto}`;
                fotoContainer.classList.remove('hidden');
            } else {
                fotoContainer.classList.add('hidden');
            }

            const suratContainer = document.getElementById('modalReviewSuratContainer');
            if (suratContainer) {
                if (suratTugas && suratTugas !== '') {
                    const fullSuratUrl = (suratTugas.startsWith('http') || suratTugas.startsWith('/')) ? suratTugas : `{{ url('media') }}/${suratTugas}`;
                    const isPdf = fullSuratUrl.toLowerCase().split('?')[0].endsWith('.pdf');
                    const imgContainer = document.getElementById('modalReviewSuratImageContainer');
                    const pdfContainer = document.getElementById('modalReviewSuratPdfContainer');
                    const pdfLink = document.getElementById('modalReviewSuratPdfLink');
                    const imgEl = document.getElementById('modalReviewSurat');

                    if (isPdf) {
                        if (imgContainer) imgContainer.classList.add('hidden');
                        if (pdfContainer) pdfContainer.classList.remove('hidden');
                        if (pdfLink) pdfLink.href = fullSuratUrl;
                        if (imgEl) imgEl.src = '';
                    } else {
                        if (imgContainer) imgContainer.classList.remove('hidden');
                        if (pdfContainer) pdfContainer.classList.add('hidden');
                        if (imgEl) imgEl.src = fullSuratUrl;
                    }
                    suratContainer.classList.remove('hidden');
                } else {
                    suratContainer.classList.add('hidden');
                }
            }

            const inputKualEl = document.getElementById('inputKualitas');
            if (inputKualEl) {
                inputKualEl.value = kual || '';
            }
            if (typeof updateKategoriGrade === 'function') {
                updateKategoriGrade(kual || '');
            }
            const catatanEl = document.getElementById('inputCatatanKualitas');
            if (catatanEl) {
                catatanEl.value = btn.getAttribute('data-catatan') || '';
            }
            
            openModal('modalReviewKegiatanModalId');

            const modalReviewEl = document.getElementById('modalReviewKegiatanModalId');
            if (modalReviewEl) {
                modalReviewEl.scrollTop = 0;
                const innerPanel = modalReviewEl.querySelector('.overflow-y-auto') || modalReviewEl.firstElementChild;
                if (innerPanel) innerPanel.scrollTop = 0;
            }
        };
    });
</script>
