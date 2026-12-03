<script>
    let currentPresensiType = 'masuk';
    let currentPhotoBase64 = null;
    let currentLat = null;
    let currentLng = null;

    function calculateDistance(lat1, lon1, lat2, lon2) {
        const R = 6371e3;
        const p1 = lat1 * Math.PI/180;
        const p2 = lat2 * Math.PI/180;
        const deltaP = p2 - p1;
        const deltaLon = lon2 - lon1;
        const deltaLambda = (deltaLon) * Math.PI/180;
        const a = Math.sin(deltaP/2) * Math.sin(deltaP/2) +
                  Math.cos(p1) * Math.cos(p2) *
                  Math.sin(deltaLambda/2) * Math.sin(deltaLambda/2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
        return Math.round(R * c);
    }

    // 1. Fungsi Pop Up Presensi Kehadiran (Live Web Camera & Hybrid Fallback)
    let liveStream = null;
    let currentCameraFacing = 'user'; // 'user' (depan) atau 'environment' (belakang)

    function openPresensiModal(type) {
        currentPresensiType = type || 'masuk';
        const modal = document.getElementById('modalPresensiKehadiran');
        const title = document.getElementById('modalPresensiTitle');

        if (title) {
            title.textContent = currentPresensiType === 'pulang'
                ? 'Presensi Kehadiran Absen Pulang'
                : 'Presensi Kehadiran Absen Datang';
        }

        if (modal) {
            modal.classList.remove('hidden');
            syncLocation(); // Auto-sync GPS
            retakeLiveSnapshot(); // Reset snapshot and start live camera
        }
    }

    function closePresensiModal() {
        stopLiveCamera();
        const modal = document.getElementById('modalPresensiKehadiran');
        if (modal) modal.classList.add('hidden');
    }

    let cameraInitTimeout = null;

    async function startLiveCamera() {
        const video = document.getElementById('videoPresensiLive');
        if (!video) return;

        stopLiveCamera();

        const statusText = document.getElementById('fotoStatusText');

        // 1. Cek Protokol Keamanan (WebRTC wajib HTTPS di hosting)
        if (typeof window.isSecureContext !== 'undefined' && !window.isSecureContext && window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1') {
            showCameraFallbackNotice('Kamera live membutuhkan HTTPS (SSL). Silakan klik "Gunakan Kamera Bawaan / Galeri" di bawah.');
            return;
        }

        // 2. Cek Dukungan Browser
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            console.warn('getUserMedia tidak didukung di browser ini.');
            showCameraFallbackNotice('Browser tidak mendukung live stream. Gunakan tombol kamera bawaan di bawah.');
            return;
        }

        // Beri petunjuk jika browser sedang menunggu izin pengguna
        if (statusText) {
            statusText.textContent = 'Menyiapkan kamera live... (Izinkan akses kamera di browser jika diminta)';
            statusText.className = 'text-[11px] font-semibold text-emerald-600';
        }

        cameraInitTimeout = setTimeout(() => {
            if (statusText && statusText.textContent.includes('Menyiapkan')) {
                showCameraFallbackNotice('Menunggu izin kamera... Klik ikon gembok/kamera di browser atau gunakan kamera bawaan.');
            }
        }, 3500);

        try {
            // Coba dengan resolusi ideal & facingMode
            let constraints = {
                video: {
                    facingMode: currentCameraFacing,
                    width: { ideal: 1280 },
                    height: { ideal: 720 }
                },
                audio: false
            };

            try {
                liveStream = await navigator.mediaDevices.getUserMedia(constraints);
            } catch (constraintErr) {
                console.warn('Gagal dengan constraint ideal, mencoba constraint fallback standar...', constraintErr);
                // Fallback sederhana jika kamera perangkat tidak mendukung resolusi di atas
                liveStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: currentCameraFacing },
                    audio: false
                });
            }

            clearTimeout(cameraInitTimeout);

            video.srcObject = liveStream;
            await video.play();

            if (currentCameraFacing === 'user') {
                video.classList.add('-scale-x-100');
            } else {
                video.classList.remove('-scale-x-100');
            }

            if (statusText) {
                statusText.textContent = 'Kamera aktif (Siap jepret wajah)';
                statusText.className = 'text-[11px] font-semibold text-emerald-600';
            }
        } catch (err) {
            clearTimeout(cameraInitTimeout);
            console.warn('Camera access error:', err);
            if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
                showCameraFallbackNotice('Akses kamera ditolak browser. Izinkan kamera di pengaturan browser atau gunakan tombol di bawah.');
            } else if (err.name === 'NotFoundError' || err.name === 'DevicesNotFoundError') {
                showCameraFallbackNotice('Kamera tidak ditemukan pada perangkat Anda. Gunakan tombol kamera bawaan di bawah.');
            } else if (err.name === 'NotReadableError' || err.name === 'TrackStartError') {
                showCameraFallbackNotice('Kamera sedang digunakan aplikasi lain (Zoom/Meet/dll). Tutup aplikasi tersebut atau gunakan tombol di bawah.');
            } else {
                showCameraFallbackNotice('Kendala kamera live. Silakan gunakan tombol "Kamera Bawaan / Galeri" di bawah.');
            }
        }
    }

    function stopLiveCamera() {
        if (cameraInitTimeout) {
            clearTimeout(cameraInitTimeout);
            cameraInitTimeout = null;
        }
        if (liveStream) {
            liveStream.getTracks().forEach(track => track.stop());
            liveStream = null;
        }
        const video = document.getElementById('videoPresensiLive');
        if (video) video.srcObject = null;
    }

    function switchLiveCamera() {
        currentCameraFacing = currentCameraFacing === 'user' ? 'environment' : 'user';
        startLiveCamera();
    }

    function showCameraFallbackNotice(msg) {
        const statusText = document.getElementById('fotoStatusText');
        if (statusText) {
            statusText.textContent = msg;
            statusText.className = 'text-[11px] font-semibold text-amber-600';
        }
    }

    function captureLiveSnapshot() {
        const video = document.getElementById('videoPresensiLive');
        if (!video || !video.videoWidth) {
            Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Kamera belum siap. Silakan tunggu 1 detik atau gunakan kamera bawaan.', confirmButtonColor: '#2962FF' });
            return;
        }

        const canvas = document.createElement('canvas');
        const MAX_WIDTH = 800;
        let width = video.videoWidth;
        let height = video.videoHeight;

        if (width > MAX_WIDTH) {
            height = Math.round(height * (MAX_WIDTH / width));
            width = MAX_WIDTH;
        }

        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');

        // Unmirror if front camera so photo and text look natural
        if (currentCameraFacing === 'user') {
            ctx.translate(width, 0);
            ctx.scale(-1, 1);
            ctx.drawImage(video, 0, 0, width, height);
            ctx.setTransform(1, 0, 0, 1, 0, 0);
        } else {
            ctx.drawImage(video, 0, 0, width, height);
        }

        // Apply watermark GPS & Time
        drawWatermarkOnCanvas(ctx, canvas.width, canvas.height);

        const compressedBase64 = canvas.toDataURL('image/jpeg', 0.7);
        currentPhotoBase64 = compressedBase64;

        // Show snapshot preview
        const previewImg = document.getElementById('snapshotPreviewImg');
        const previewContainer = document.getElementById('snapshotPreviewContainer');
        const btnCapture = document.getElementById('btnCaptureLive');
        const btnRetake = document.getElementById('btnRetakeLive');
        const statusText = document.getElementById('fotoStatusText');

        if (previewImg) previewImg.src = compressedBase64;
        if (previewContainer) previewContainer.classList.remove('hidden');
        if (btnCapture) btnCapture.classList.add('hidden');
        if (btnRetake) btnRetake.classList.remove('hidden');

        if (statusText) {
            statusText.textContent = 'Foto wajah tersimpan ✓';
            statusText.className = 'text-[11px] font-bold text-sip-success-text';
        }

        stopLiveCamera();
    }

    function retakeLiveSnapshot() {
        currentPhotoBase64 = null;
        const previewContainer = document.getElementById('snapshotPreviewContainer');
        const previewImg = document.getElementById('snapshotPreviewImg');
        const btnCapture = document.getElementById('btnCaptureLive');
        const btnRetake = document.getElementById('btnRetakeLive');

        if (previewContainer) previewContainer.classList.add('hidden');
        if (previewImg) previewImg.src = '';
        if (btnCapture) btnCapture.classList.remove('hidden');
        if (btnRetake) btnRetake.classList.add('hidden');

        startLiveCamera();
    }

    function drawWatermarkOnCanvas(ctx, canvasWidth, canvasHeight) {
        var now = new Date();
        var tglStr = now.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' });
        var jamStr = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + " WITA";
        var coordsStr = (currentLat && currentLng) ? currentLat.toFixed(6) + ", " + currentLng.toFixed(6) : "GPS Menyesuaikan...";

        var fontSize = Math.max(13, Math.floor(canvasWidth * 0.030));
        var lineHeight = fontSize * 1.35;

        var textLines = [
          "📍 Link: https://maps.google.com/",
          "📌 Loc: ?q=" + coordsStr,
          "📅 Waktu: " + tglStr + " " + jamStr
        ];

        var boxPadding = fontSize * 0.8;
        var boxHeight = (textLines.length * lineHeight) + (boxPadding * 2);

        // Kotak latar belakang transparan
        ctx.fillStyle = "rgba(23, 37, 84, 0.92)";
        ctx.fillRect(0, canvasHeight - boxHeight, canvasWidth, boxHeight);

        var accentWidth = Math.max(6, canvasWidth * 0.012);
        ctx.fillStyle = "#38bdf8";
        ctx.fillRect(0, canvasHeight - boxHeight, accentWidth, boxHeight);

        ctx.font = "bold " + fontSize + "px Inter, sans-serif";
        var paddingLeft = accentWidth + (canvasWidth * 0.025);

        for (var i = 0; i < textLines.length; i++) {
          var yPos = canvasHeight - boxHeight + boxPadding + (i * lineHeight) + fontSize * 0.8;
          var color = (i === 2) ? "#FFFFFF" : "#38bdf8";

          ctx.strokeStyle = '#000000';
          ctx.lineWidth = Math.max(2, fontSize * 0.12);
          ctx.strokeText(textLines[i], paddingLeft, yPos);

          ctx.fillStyle = color;
          ctx.fillText(textLines[i], paddingLeft, yPos);
        }
    }

    // Fallback file handler (Kamera Bawaan / Galeri) menggunakan URL.createObjectURL aman memori
    function handleFotoPresensi(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];

        stopLiveCamera();

        const statusText = document.getElementById('fotoStatusText');
        if (statusText) {
            statusText.textContent = 'Memproses foto...';
            statusText.className = 'text-[11px] font-semibold text-sky-600 animate-pulse';
        }

        const objectUrl = URL.createObjectURL(file);
        const img = new Image();
        img.onload = function() {
            const MAX_WIDTH = 800;
            const MAX_HEIGHT = 800;
            let width = img.width;
            let height = img.height;

            if (width > height) {
                if (width > MAX_WIDTH) {
                    height = Math.round(height * (MAX_WIDTH / width));
                    width = MAX_WIDTH;
                }
            } else {
                if (height > MAX_HEIGHT) {
                    width = Math.round(width * (MAX_HEIGHT / height));
                    height = MAX_HEIGHT;
                }
            }

            const canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(img, 0, 0, width, height);

            drawWatermarkOnCanvas(ctx, canvas.width, canvas.height);

            const compressedBase64 = canvas.toDataURL('image/jpeg', 0.7);
            currentPhotoBase64 = compressedBase64;

            const previewImg = document.getElementById('snapshotPreviewImg');
            const previewContainer = document.getElementById('snapshotPreviewContainer');
            const btnCapture = document.getElementById('btnCaptureLive');
            const btnRetake = document.getElementById('btnRetakeLive');

            if (previewImg) previewImg.src = compressedBase64;
            if (previewContainer) previewContainer.classList.remove('hidden');
            if (btnCapture) btnCapture.classList.add('hidden');
            if (btnRetake) btnRetake.classList.remove('hidden');

            if (statusText) {
                statusText.textContent = 'Foto tersimpan (OK ✓)';
                statusText.className = 'text-[11px] font-bold text-sip-success-text';
            }

            URL.revokeObjectURL(objectUrl);
        };
        img.onerror = function() {
            URL.revokeObjectURL(objectUrl);
            Swal.fire({ icon: 'error', title: 'Error', text: 'Gagal memuat foto. Format file mungkin tidak didukung.', confirmButtonColor: '#2962FF' });
        };
        img.src = objectUrl;
    }

    function syncLocation() {
        const syncIcon = document.getElementById('syncIcon');
        if (syncIcon) syncIcon.classList.add('animate-spin');
        
        if (navigator.geolocation) {
            const optionsHigh = { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 };
            const optionsLow = { enableHighAccuracy: false, timeout: 20000, maximumAge: 60000 };

            function success(position) {
                currentLat = position.coords.latitude;
                currentLng = position.coords.longitude;
                if (syncIcon) syncIcon.classList.remove('animate-spin');
                
                @php
                    $officeSettings = \App\Models\PengaturanKantor::getPengaturan();
                    $coords = explode(',', $officeSettings->titik_koordinat ?? '0.5573330,123.0562500');
                    $officeLat = trim($coords[0] ?? '0.5573330');
                    $officeLng = trim($coords[1] ?? '123.0562500');
                    $radiusMaksimal = $officeSettings->radius_absensi_meter ?? 50;
                @endphp
                const officeLat = {{ (float)$officeLat }};
                const officeLng = {{ (float)$officeLng }};
                const maxRadius = {{ (int)$radiusMaksimal }};
                
                const distance = calculateDistance(currentLat, currentLng, officeLat, officeLng);
                
                const koordText = document.getElementById('modalKoordinatText');
                if (koordText) {
                    koordText.innerHTML = `<span>Lat: ${currentLat.toFixed(5)} &bull; Long: ${currentLng.toFixed(5)}</span>`;
                }
                
                const banner = document.getElementById('modalRadiusBanner');
                const title = document.getElementById('modalRadiusTitle');
                const subtitle = document.getElementById('modalRadiusSubtitle');
                const badge = document.getElementById('modalRadiusBadge');
                const iconBox = document.getElementById('modalRadiusIconBox');
                
                if (banner && title && subtitle && badge && iconBox) {
                    badge.classList.remove('hidden');
                    if (distance <= maxRadius) {
                        banner.className = 'rounded-sip-12 border border-sip-success-border bg-sip-success-soft/80 p-3.5 flex flex-wrap sm:flex-nowrap items-center justify-between gap-2';
                        iconBox.className = 'w-8 h-8 rounded-full bg-emerald-100 text-sip-success-text flex items-center justify-center shrink-0';
                        title.textContent = `Radius Lokasi Valid (${distance} meter)`;
                        title.className = 'text-xs sm:text-sm font-bold text-sip-success-text';
                        subtitle.textContent = `Posisi terdeteksi di area Kantor (Radius aman < ${maxRadius}m)`;
                        subtitle.className = 'text-[11px] text-emerald-700';
                        badge.className = 'bg-emerald-600 text-white text-xs font-black px-3 py-1 rounded-full shadow-sip-sm tracking-wider shrink-0';
                        badge.textContent = 'VALID';
                    } else {
                        banner.className = 'rounded-sip-12 border border-sip-danger-border bg-sip-danger-soft/80 p-3.5 flex flex-wrap sm:flex-nowrap items-center justify-between gap-2';
                        iconBox.className = 'w-8 h-8 rounded-full bg-red-100 text-sip-danger-text flex items-center justify-center shrink-0';
                        title.textContent = `Di Luar Radius Kantor (${distance} meter)`;
                        title.className = 'text-xs sm:text-sm font-bold text-sip-danger-text';
                        subtitle.textContent = `Maksimal ${maxRadius} meter dari titik koordinat kantor!`;
                        subtitle.className = 'text-[11px] text-red-700';
                        badge.className = 'bg-red-600 text-white text-xs font-black px-3 py-1 rounded-full shadow-sip-sm tracking-wider shrink-0';
                        badge.textContent = 'TOLAK';
                    }
                }
                
                // Koordinat diperbarui di banner GPS (tidak perlu redraw manual terpisah)
            }

            function errorHigh(err) {
                console.warn('High accuracy failed, trying low accuracy...', err);
                navigator.geolocation.getCurrentPosition(success, errorLow, optionsLow);
            }

            function errorLow(err) {
                if (syncIcon) syncIcon.classList.remove('animate-spin');
                let errMsg = 'Gagal mendapatkan lokasi GPS. Pastikan izin lokasi aktif.';
                if (err.code === 1) {
                    errMsg = 'Akses GPS ditolak (Permission Denied). Jika Anda menggunakan HP, pastikan mengetik URL menggunakan HTTPS (Ngrok) atau izinkan akses lokasi di pengaturan browser.';
                } else if (err.code === 2) {
                    errMsg = 'Posisi tidak tersedia (Position Unavailable). Coba aktifkan ulang GPS HP Anda.';
                } else if (err.code === 3) {
                    errMsg = 'Waktu pencarian lokasi habis (Timeout). Coba cari area yang sedikit lebih terbuka.';
                }
                Swal.fire({ icon: 'error', title: 'Gagal!', text: errMsg + ' [Code: ' + err.code + ' - ' + err.message + ']', confirmButtonColor: '#2962FF' });
            }

            navigator.geolocation.getCurrentPosition(success, errorHigh, optionsHigh);
        } else {
            if (syncIcon) syncIcon.classList.remove('animate-spin');
            Swal.fire({ icon: 'error', title: 'Error', text: 'Browser Anda tidak mendukung deteksi Geolocation.', confirmButtonColor: '#2962FF' });
        }
    }

    function konfirmasiPresensi() {
        if (!currentPhotoBase64) {
            Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Harap ambil/unggah foto wajah Anda terlebih dahulu!', confirmButtonColor: '#2962FF' });
            return;
        }
        if (!currentLat || !currentLng) {
            Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Lokasi GPS belum disinkronkan. Tekan tombol "Sinkronkan GPS Sekarang".', confirmButtonColor: '#2962FF' });
            return;
        }

        const type = currentPresensiType === 'pulang' ? 'pulang' : 'masuk';
        const token = '{{ csrf_token() }}';

        Swal.fire({
            title: 'Merekam Presensi...',
            text: 'Sedang memvalidasi titik koordinat GPS dan foto presensi Anda...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        const jenisKehadiran = 'reguler';

        fetch('{{ route("pegawai.absensi.record") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                type: type,
                latitude: currentLat,
                longitude: currentLng,
                photo: currentPhotoBase64,
                jenis_kehadiran: jenisKehadiran
            })
        })
        .then(async res => {
            const data = await res.json().catch(() => null);
            if (res.ok && data && data.success) {
                Swal.fire({
                    title: 'Berhasil!',
                    text: data.message || 'Presensi berhasil dicatat!',
                    icon: 'success',
                    confirmButtonColor: '#2962FF',
                    confirmButtonText: 'Tutup'
                }).then(() => {
                    closePresensiModal();
                    window.location.reload();
                });
            } else {
                const errorMsg = (data && data.message) ? data.message : 'Gagal merekam presensi. Pastikan Anda berada dalam radius kantor dan jam kerja.';
                Swal.fire({ icon: 'error', title: 'Gagal!', text: errorMsg, confirmButtonColor: '#2962FF' });
            }
        })
        .catch(err => {
            console.error(err);
            Swal.fire({ icon: 'error', title: 'Error!', text: 'Terjadi kendala jaringan saat memproses presensi. Silakan periksa koneksi internet Anda.', confirmButtonColor: '#2962FF' });
        });
    }

    // Helper kompresi gambar client-side (Zero-Crash Pre-Scaling hemat RAM via URL.createObjectURL)
    function compressImageFile(file, maxWidth, maxHeight, quality, callback) {
        if (!file || !file.type.startsWith('image/')) {
            callback(file, null);
            return;
        }

        const objectUrl = URL.createObjectURL(file);
        const img = new Image();
        img.onload = function() {
            let width = img.width;
            let height = img.height;
            if (width > height) {
                if (width > maxWidth) {
                    height = Math.round(height * (maxWidth / width));
                    width = maxWidth;
                }
            } else {
                if (height > maxHeight) {
                    width = Math.round(width * (maxHeight / height));
                    height = maxHeight;
                }
            }
            const canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(img, 0, 0, width, height);

            canvas.toBlob(function(blob) {
                URL.revokeObjectURL(objectUrl);
                if (blob) {
                    const newName = file.name.replace(/\.[^/.]+$/, "") + ".jpg";
                    const compressed = new File([blob], newName, { type: 'image/jpeg', lastModified: Date.now() });
                    callback(compressed, canvas.toDataURL('image/jpeg', 0.5));
                } else {
                    callback(file, null);
                }
            }, 'image/jpeg', quality);
        };
        img.onerror = function() {
            URL.revokeObjectURL(objectUrl);
            callback(file, null);
        };
        img.src = objectUrl;
    }

    // 2. Fungsi Pop Up Pelaporan Kegiatan
    function openKegiatanModal() {
        const modal = document.getElementById('modalPelaporanKegiatan');
        if (modal) modal.classList.remove('hidden');
    }

    function closeKegiatanModal() {
        const modal = document.getElementById('modalPelaporanKegiatan');
        if (modal) modal.classList.add('hidden');
    }

    function handleFotoKegiatanUploaded(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            const status = document.getElementById('fotoKegiatanStatus');
            const thumb = document.getElementById('fotoKegiatanThumb');
            if (status) {
                status.textContent = 'Mengompresi foto...';
                status.className = 'text-[11px] font-semibold text-sky-600 animate-pulse';
            }

            compressImageFile(file, 1280, 1280, 0.75, function(compressedFile, dataUrl) {
                try {
                    const dt = new DataTransfer();
                    dt.items.add(compressedFile);
                    input.files = dt.files;
                } catch(e) {
                    console.warn('DataTransfer not available', e);
                }
                if (status) {
                    const sizeKb = Math.round(compressedFile.size / 1024);
                    status.textContent = `${compressedFile.name} (${sizeKb} KB) ✓ Siap`;
                    status.className = 'text-[11px] font-semibold text-emerald-600';
                }
                if (thumb && dataUrl) {
                    thumb.innerHTML = `<img src="${dataUrl}" class="w-full h-full object-cover rounded-xl" />`;
                }
            });
        }
    }

    function handleSuratTugasUploaded(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            const status = document.getElementById('suratTugasStatus');
            const thumb = document.getElementById('suratTugasThumb');
            const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');

            if (isPdf) {
                if (status) {
                    const sizeKb = Math.round(file.size / 1024);
                    status.textContent = `${file.name} (${sizeKb} KB) ✓ PDF Siap`;
                    status.className = 'text-[11px] font-semibold text-emerald-600 truncate max-w-[160px]';
                }
                if (thumb) {
                    thumb.innerHTML = `
                        <div class="w-full h-full bg-red-100 text-red-600 flex flex-col items-center justify-center p-1 rounded-xl">
                            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z" clip-rule="evenodd"/></svg>
                            <span class="text-[9px] font-bold mt-0.5">PDF</span>
                        </div>
                    `;
                }
                return;
            }

            if (status) {
                status.textContent = 'Mengompresi berkas...';
                status.className = 'text-[11px] font-semibold text-sky-600 animate-pulse';
            }

            compressImageFile(file, 1280, 1280, 0.75, function(compressedFile, dataUrl) {
                try {
                    const dt = new DataTransfer();
                    dt.items.add(compressedFile);
                    input.files = dt.files;
                } catch(e) {
                    console.warn('DataTransfer not available', e);
                }
                if (status) {
                    const sizeKb = Math.round(compressedFile.size / 1024);
                    status.textContent = `${compressedFile.name} (${sizeKb} KB) ✓ Siap`;
                    status.className = 'text-[11px] font-semibold text-emerald-600';
                }
                if (thumb && dataUrl) {
                    thumb.innerHTML = `<img src="${dataUrl}" class="w-full h-full object-cover rounded-xl" />`;
                }
            });
        }
    }

    function toggleTugasLapangan(isChecked) {
        const fieldJam = document.getElementById('fieldJamMulaiTugas');
        const fotoBadge = document.getElementById('fotoRequiredBadge');
        const suratBadge = document.getElementById('suratRequiredBadge');
        const uploadFoto = document.getElementById('uploadFotoKegiatan');
        const uploadSurat = document.getElementById('uploadSuratTugas');

        if (isChecked) {
            if (fieldJam) fieldJam.classList.remove('hidden');
            if (fotoBadge) fotoBadge.innerHTML = '<span class="text-red-500 font-bold">* Wajib Foto di Lokasi</span>';
            if (suratBadge) suratBadge.innerHTML = '<span class="text-red-500 font-bold">* Wajib Surat Tugas</span>';
            if (uploadFoto) uploadFoto.setAttribute('required', 'required');
            if (uploadSurat) uploadSurat.setAttribute('required', 'required');
        } else {
            if (fieldJam) fieldJam.classList.add('hidden');
            if (fotoBadge) fotoBadge.innerHTML = '<span class="text-gray-400 font-normal">(Opsional)</span>';
            if (suratBadge) suratBadge.innerHTML = '<span class="text-gray-400 font-normal">(Opsional)</span>';
            if (uploadFoto) uploadFoto.removeAttribute('required');
            if (uploadSurat) uploadSurat.removeAttribute('required');
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const formKegiatan = document.getElementById('formModalKegiatan');
        if (formKegiatan) {
            formKegiatan.addEventListener('submit', function() {
                const btn = formKegiatan.querySelector('button[type="submit"]');
                if (btn) {
                    btn.disabled = true;
                    btn.innerHTML = `<span class="inline-flex items-center"><svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline-block" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg> Mengirim Laporan...</span>`;
                }
            });
        }
    });

    // Submit form laporan kegiatan langsung ke backend Laravel (tanpa mock baris tabel)

    // 4. Inisialisasi Chart.js Kinerja dengan Perlindungan Destroy
    let chartRadarInstance = null;
    let chartTrenInstance = null;

    function renderKinerjaCharts() {
        if (typeof Chart === 'undefined') return;

        // Radar Chart Kinerja 3 Indikator
        const ctxRadar = document.getElementById('chartRadarKinerja');
        if (ctxRadar) {
            if (chartRadarInstance) {
                chartRadarInstance.destroy();
            }
            chartRadarInstance = new Chart(ctxRadar.getContext('2d'), {
                type: 'radar',
                data: {
                    labels: {!! json_encode($chartRadarLabels ?? ['Kehadiran (60%)', 'Produktivitas (25%)', 'Kualitas (15%)']) !!},
                    datasets: [{
                        label: 'Capaian Anda',
                        data: {!! json_encode($chartRadarData ?? [0, 0, 0]) !!},
                        backgroundColor: 'rgba(41, 98, 255, 0.2)',
                        borderColor: '#2962FF',
                        borderWidth: 2.5,
                        pointBackgroundColor: '#2962FF',
                        pointBorderColor: '#FFFFFF',
                        pointHoverBackgroundColor: '#FFFFFF',
                        pointHoverBorderColor: '#2962FF',
                        pointRadius: 4
                    }, {
                        label: 'Standar Minimal SKPD',
                        data: [80, 80, 80],
                        backgroundColor: 'rgba(220, 38, 38, 0.05)',
                        borderColor: '#DC2626',
                        borderWidth: 1.5,
                        borderDash: [4, 4],
                        pointRadius: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        r: {
                            min: 0,
                            max: 100,
                            ticks: { stepSize: 20, font: { size: 10 } },
                            pointLabels: { font: { size: 11, weight: 'bold' } }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { font: { size: 11 }, boxWidth: 12 }
                        }
                    }
                }
            });
        }

        // Line Chart Tren Kinerja 6 Bulan
        const ctxTren = document.getElementById('chartTrenKinerja');
        if (ctxTren) {
            if (chartTrenInstance) {
                chartTrenInstance.destroy();
            }
            chartTrenInstance = new Chart(ctxTren.getContext('2d'), {
                type: 'line',
                data: {
                    labels: {!! json_encode($chartTrendLabels ?? ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun']) !!},
                    datasets: [{
                        label: 'Indeks Kinerja',
                        data: {!! json_encode($chartTrendData ?? [0, 0, 0, 0, 0, 0]) !!},
                        borderColor: '#2962FF',
                        backgroundColor: 'rgba(41, 98, 255, 0.10)',
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.35,
                        pointBackgroundColor: '#2962FF',
                        pointBorderColor: '#FFFFFF',
                        pointBorderWidth: 2,
                        pointRadius: 5,
                        pointHoverRadius: 7
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return ' Nilai Kinerja: ' + context.parsed.y + ' / 100';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            min: 0,
                            max: 100,
                            grid: { color: '#F1F5F9' },
                            ticks: { stepSize: 20, font: { size: 11 } }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { font: { size: 11 } }
                        }
                    }
                }
            });
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        // Sidebar mobile toggle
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

        // Render/resize charts jika elemen canvas Kinerja ditemukan
        if (document.getElementById('chartRadarKinerja')) {
            setTimeout(renderKinerjaCharts, 60);
        }

        // Live Clock WITA (Sinkronkan juga jam modal presensi)
        function updateClock() {
            const now = new Date();
            const witaTime = new Date(now.toLocaleString('en-US', { timeZone: 'Asia/Makassar' }));
            const hours = String(witaTime.getHours()).padStart(2, '0');
            const minutes = String(witaTime.getMinutes()).padStart(2, '0');
            const seconds = String(witaTime.getSeconds()).padStart(2, '0');
            const timeString = `${hours}:${minutes}:${seconds}`;

            const clockEl = document.getElementById('liveClock');
            if (clockEl) clockEl.textContent = timeString;

            const modalClock = document.getElementById('modalLiveClock');
            if (modalClock) modalClock.textContent = `${timeString} WITA`;
        }
        setInterval(updateClock, 1000);
        updateClock();

        // Search filter pada tabel kegiatan
        const searchKegiatan = document.getElementById('searchKegiatanInput');
        if (searchKegiatan) {
            searchKegiatan.addEventListener('keyup', function () {
                const val = this.value.toLowerCase();
                const rows = document.querySelectorAll('#tabelKegiatanBody tr');
                rows.forEach(r => {
                    const text = r.textContent.toLowerCase();
                    r.style.display = text.includes(val) ? '' : 'none';
                });
            });
        }
    });

    // Helper Modal Universal
    function openModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.remove('hidden');
    }

    function closeModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.add('hidden');
    }

    function openBuktiFotoModal(jam, jarak, status, fotoUrl) {
        document.getElementById('fotoModalJam').textContent = jam;
        document.getElementById('fotoModalJarak').textContent = jarak;
        document.getElementById('fotoModalStatus').textContent = status;
        document.getElementById('fotoModalImage').src = fotoUrl;
        document.getElementById('modalBuktiFoto').classList.remove('hidden');
    }

    function openFotoLaporanModal(kegiatan, fotoUrl) {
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

        document.getElementById('modalFotoLaporan').classList.remove('hidden');
    }

    function unduhLampiranDokumen() {
        window.print();
    }

    function cetakLampiranDokumen() {
        window.print();
    }
</script>
