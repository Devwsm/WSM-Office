/**
 * attendance.js
 * ---------------------------------------------------------------------
 * Fase 4 — logic widget absen di employee/home.blade.php:
 * 1. Ambil geolocation browser (dipakai buat "Test Lokasi" & absen beneran).
 * 2. Render mini map (Leaflet + OpenStreetMap, tanpa API key) dengan
 *    marker kantor, marker posisi user, dan lingkaran radius toleransi
 *    — biar user SADAR sebelum absen kalau dia jauh dari kantor.
 * 3. Opsional ambil foto selfie langsung dari kamera depan (bukan upload
 *    galeri — pakai `capture="user"` di <input type="file">), dikompres
 *    lewat <canvas> di browser (nggak nambah dependency PHP buat resize
 *    gambar di server, sesuai batasan hosting cPanel tanpa terminal).
 * 4. Jarak & radius yang dihitung di sini CUMA buat UX (kasih tau user
 *    lebih awal) — validasi & hitung ulang jarak yang beneran dipakai
 *    tetap di server (lihat App\Support\Geo & AttendanceController),
 *    karena koordinat dari browser bisa dimanipulasi.
 * ---------------------------------------------------------------------
 */
import Alpine from "alpinejs";
import L from "leaflet";
import "leaflet/dist/leaflet.css";

function haversineMeters(lat1, lng1, lat2, lng2) {
    const R = 6371000;
    const toRad = (d) => (d * Math.PI) / 180;
    const dLat = toRad(lat2 - lat1);
    const dLng = toRad(lng2 - lng1);
    const a =
        Math.sin(dLat / 2) ** 2 +
        Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
    return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
}

/** Kompres file gambar jadi JPEG base64 data URL, max lebar/tinggi `maxSize`. */
function compressImage(file, maxSize = 720, quality = 0.75) {
    return new Promise((resolve, reject) => {
        if (!file) {
            resolve(null);
            return;
        }
        const reader = new FileReader();
        reader.onerror = () => reject(new Error("Gagal membaca file foto."));
        reader.onload = () => {
            const img = new Image();
            img.onerror = () => reject(new Error("Gagal memuat foto."));
            img.onload = () => {
                let { width, height } = img;
                if (width > height && width > maxSize) {
                    height = Math.round((height * maxSize) / width);
                    width = maxSize;
                } else if (height > maxSize) {
                    width = Math.round((width * maxSize) / height);
                    height = maxSize;
                }
                const canvas = document.createElement("canvas");
                canvas.width = width;
                canvas.height = height;
                const ctx = canvas.getContext("2d");
                ctx.drawImage(img, 0, 0, width, height);
                resolve(canvas.toDataURL("image/jpeg", quality));
            };
            img.src = reader.result;
        };
        reader.readAsDataURL(file);
    });
}

/** Jam sekarang di zona Asia/Jakarta: { hour, minute, second, stamp "HH:MM:SS" }. */
function wibParts() {
    const parts = new Intl.DateTimeFormat("en-GB", {
        timeZone: "Asia/Jakarta",
        hour: "2-digit",
        minute: "2-digit",
        second: "2-digit",
        hourCycle: "h23",
    }).formatToParts(new Date());
    const get = (k) => Number(parts.find((p) => p.type === k)?.value ?? 0);
    const hour = get("hour");
    const minute = get("minute");
    const second = get("second");
    const pad = (n) => String(n).padStart(2, "0");
    return {
        hour,
        minute,
        second,
        stamp: `${pad(hour)}:${pad(minute)}:${pad(second)}`,
    };
}

/**
 * workingHoursToday — fix (2026-09-15) buat kartu "Working Hours Today"
 * di employee/home.blade.php yang sebelumnya statis (dihitung sekali di
 * server, gak jalan lagi selama user "Sedang Bekerja" sampai halaman
 * di-refresh manual). Sekarang nge-tick tiap detik pakai Date.now() di
 * browser kalau ada sesi yang masih terbuka (`openClockInAt`), ditambah
 * `baseMinutes` (total menit dari sesi lain yang UDAH checkout hari itu
 * — fixed, dihitung sekali di server, gak perlu ikut nge-tick). Kalau
 * gak ada sesi terbuka (`openClockInAt` null — belum absen atau semua
 * sesi hari ini udah checkout), gak ada interval yang jalan sama
 * sekali, angkanya cuma nampilin `baseMinutes` apa adanya.
 */
Alpine.data("workingHoursToday", (config) => ({
    baseMinutes: config.baseMinutes || 0,
    openClockInAt: config.openClockInAt
        ? new Date(config.openClockInAt).getTime()
        : null,
    liveMinutes: 0,
    _timer: null,

    init() {
        if (!this.openClockInAt) return;

        this.tick();
        this._timer = setInterval(() => this.tick(), 1000);

        // Alpine nge-dispatch event ini ke elemen pas komponennya
        // di-teardown (mis. navigasi SPA-like/x-if) — jaga-jaga biar
        // interval-nya ke-clear, walau di halaman Home ini elemennya
        // biasanya hidup selama halaman terbuka.
        this.$el.addEventListener("alpine:destroy", () => {
            if (this._timer) clearInterval(this._timer);
        });
    },

    tick() {
        this.liveMinutes = Math.max(
            0,
            (Date.now() - this.openClockInAt) / 60000,
        );
    },

    get hoursLabel() {
        return ((this.baseMinutes + this.liveMinutes) / 60).toFixed(1);
    },
}));

/**
 * liveClock — padanan jam berjalan di `.clock-card` prototype
 * (`#liveClock`, di-tick tiap detik lewat setInterval). Cuma tampilan
 * jam saat ini (bukan working-hours counter — itu `workingHoursToday`
 * di atas), jadi gak butuh config apa pun dari server.
 */
Alpine.data("liveClock", () => ({
    time: "--:--:--",
    _timer: null,

    init() {
        this.tick();
        this._timer = setInterval(() => this.tick(), 1000);
        this.$el.addEventListener("alpine:destroy", () => {
            if (this._timer) clearInterval(this._timer);
        });
    },

    tick() {
        // Jam Jakarta (WIB), format HH:MM:SS dengan titik dua — bukan jam
        // perangkat, supaya sama dengan jam yang dipakai server untuk absen.
        this.time = wibParts().stamp;
    },
}));

/**
 * moodMascot — maskot di kartu absen (padanan "Workday mascot" demo Candy
 * Bento V3.1). Ada 5 mood yang berganti menurut jam WIB: <12 kerja, 12-13
 * makan, 13-15 riset, 15-17 deadline, >=17 pulang (sama dengan
 * User::mascotMoodAt()). Tiap mood memakai gambar buatan sendiri kalau ada
 * (`url`, diatur di Profile -> Maskot Attendance), kalau tidak, satu bingkai
 * dari sprite bawaan (public/aset/wos-mood.webp, 2048 px) lewat CSS
 * background-position (lihat .mood-figure di app.css).
 *
 * Config dari Blade (employee/_mascot.blade.php):
 *   sprite  URL sprite bawaan (asset())
 *   moods   [{ key, label, x, w, url|null }] urut sesuai sprite (User::mascotConfig())
 */
const MOOD_FALLBACK = [
    { key: "kerja", label: "Fokus kerja", x: 0, w: 434, url: null },
    { key: "makan", label: "Lunch break", x: 434, w: 394, url: null },
    { key: "riset", label: "Riset & kerja", x: 828, w: 400, url: null },
    { key: "deadline", label: "Deadline mode", x: 1228, w: 412, url: null },
    { key: "pulang", label: "Siap pulang", x: 1640, w: 408, url: null },
];

Alpine.data("moodMascot", (config = {}) => ({
    sprite: config.sprite || "",
    moods: config.moods && config.moods.length ? config.moods : MOOD_FALLBACK,
    index: 0,
    caption: "Fokus kerja",
    alt: "Maskot W.O.S",
    customUrl: null,
    figureStyle: "",
    _timer: null,

    init() {
        this.refresh();
        this._timer = setInterval(() => this.refresh(), 30000);
        this.$el.addEventListener("alpine:destroy", () => {
            if (this._timer) clearInterval(this._timer);
        });
    },

    refresh() {
        const { hour, minute } = wibParts();
        const t = hour * 60 + minute;
        const i = t < 720 ? 0 : t < 780 ? 1 : t < 900 ? 2 : t < 1020 ? 3 : 4;
        const m = this.moods[i];
        this.index = i;
        this.customUrl = m.url || null;
        this.alt = `Maskot W.O.S: ${m.label}`;
        this.caption =
            hour < 9 ? "Siap bekerja" : hour >= 18 ? "Selesai kerja" : m.label;
        // URL sprite dari Blade (asset()), bukan path CSS: saat `npm run dev`
        // CSS disajikan dari server Vite, jadi path absolut "/aset/..." 404.
        this.figureStyle =
            (this.sprite ? `--mood-url:url('${this.sprite}');` : "") +
            `--frame-ratio:${m.w}/545;--frame-size:${(2048 / m.w) * 100}%;` +
            `--frame-x:${(m.x / (2048 - m.w)) * 100}%`;
    },
}));

Alpine.data("attendanceWidget", (config) => ({
    mode: config.defaultMode || "kantor",
    workContext: "",
    officeLat: config.officeLat,
    officeLng: config.officeLng,
    officeName: config.officeName,
    radiusMeters: config.radiusMeters,
    hasClockIn: config.hasClockIn,
    hasClockOut: config.hasClockOut,
    canAct: config.canAct !== false,

    photoDataUrl: null,
    photoLoading: false,

    geo: null,
    distance: null,
    withinRadius: null,
    geoLoading: false,
    geoError: null,

    // Popup absen (bottom-sheet): `step` 'form' (mode/catatan/geo/selfie) lalu
    // 'map' (peta). `mapIntent`: 'test' (cuma cek lokasi) | 'confirm' (konfirmasi absen).
    sheetOpen: false,
    step: "form",
    mapIntent: "confirm",
    modalPurpose: "clockIn", // 'clockIn' | 'clockOut'
    submitting: false,

    map: null,

    init() {
        this.modalPurpose = this.hasClockIn ? "clockOut" : "clockIn";
        // Tombol "+" di bottom nav: di Home membuka popup langsung (event),
        // di halaman lain mengarah ke Home?absen=1.
        window.__wosAttendanceReady = this.canAct;
        const onOpen = () => this.openSheet();
        window.addEventListener("open-attendance", onOpen);
        // Halaman dipulihkan dari cache tombol Back/Forward: keadaan popup lama
        // (terbuka, atau tombol kirim terkunci) ikut terbawa, jadi reset di sini.
        const onShow = (e) => {
            if (!e.persisted) return;
            this.submitting = false;
            this.closeSheet();
        };
        window.addEventListener("pageshow", onShow);
        this.$el.addEventListener("alpine:destroy", () => {
            window.removeEventListener("open-attendance", onOpen);
            window.removeEventListener("pageshow", onShow);
            window.__wosAttendanceReady = false;
        });
        const url = new URL(window.location.href);
        if (url.searchParams.get("absen") === "1") {
            url.searchParams.delete("absen");
            window.history.replaceState(
                null,
                "",
                url.pathname + url.search + url.hash,
            );
            this.openWhenReady();
        }
    },

    // Popup dari halaman lain (?absen=1): tunggu halaman selesai dimuat dan
    // digambar dulu, baru dibuka. Dibuka di tengah proses memuat membuat
    // popup/animasinya tersangkut.
    openWhenReady() {
        const go = () =>
            requestAnimationFrame(() =>
                requestAnimationFrame(() => this.openSheet()),
            );
        if (document.readyState === "complete") go();
        else window.addEventListener("load", go, { once: true });
    },

    openSheet() {
        if (!this.canAct) return;
        this.modalPurpose = this.hasClockIn ? "clockOut" : "clockIn";
        this.step = "form";
        this.sheetOpen = true;
    },

    closeSheet() {
        this.sheetOpen = false;
        this.step = "form";
        this.destroyMap();
    },

    destroyMap() {
        if (this.map) {
            this.map.remove();
            this.map = null;
        }
    },

    // Pintasan dari tombol di kartu: buka popup lalu langsung cek lokasi / ambil selfie.
    quickTest() {
        if (!this.canAct) return;
        this.openSheet();
        this.testLocation();
    },

    quickSelfie() {
        if (!this.canAct) return;
        this.openSheet();
        this.$nextTick(
            () => this.$refs.photoInput && this.$refs.photoInput.click(),
        );
    },

    backToForm() {
        this.step = "form";
        this.destroyMap();
    },

    async captureGeo() {
        this.geoLoading = true;
        this.geoError = null;

        if (!navigator.geolocation) {
            this.geoLoading = false;
            this.geoError = "Geolocation tidak didukung browser ini.";
            return false;
        }

        try {
            const position = await new Promise((resolve, reject) => {
                navigator.geolocation.getCurrentPosition(resolve, reject, {
                    enableHighAccuracy: true,
                    timeout: 12000,
                    maximumAge: 0,
                });
            });

            this.geo = {
                lat: position.coords.latitude,
                lng: position.coords.longitude,
                accuracy: position.coords.accuracy,
            };

            if (this.mode === "kantor") {
                this.distance = haversineMeters(
                    this.officeLat,
                    this.officeLng,
                    this.geo.lat,
                    this.geo.lng,
                );
                this.withinRadius = this.distance <= this.radiusMeters;
            } else {
                this.distance = null;
                this.withinRadius = null;
            }

            this.geoLoading = false;
            return true;
        } catch (err) {
            this.geoLoading = false;
            this.geoError =
                err.code === 1
                    ? "Izin lokasi ditolak. Aktifkan akses lokasi untuk browser ini dulu."
                    : err.code === 2
                      ? "Lokasi tidak tersedia. Coba lagi di tempat dengan sinyal GPS lebih baik."
                      : "Pengambilan lokasi timeout, coba lagi.";
            return false;
        }
    },

    async showMap(intent) {
        const ok = await this.captureGeo();
        if (!ok) {
            window.WsmAlert?.error(this.geoError, "Gagal ambil lokasi");
            return;
        }
        this.mapIntent = intent;
        this.step = "map";
        this.$nextTick(() => {
            this.renderMap();
            // Popup baru selesai animasi: pastikan ukuran peta dihitung ulang.
            setTimeout(() => this.map && this.map.invalidateSize(), 220);
        });
    },

    testLocation() {
        return this.showMap("test");
    },

    proceed() {
        return this.showMap("confirm");
    },

    renderMap() {
        if (!this.$refs.mapEl || !this.geo) return;
        if (this.map) {
            this.map.remove();
            this.map = null;
        }

        const userPoint = [this.geo.lat, this.geo.lng];
        const officePoint = [this.officeLat, this.officeLng];
        const showRadius =
            this.mode === "kantor" && this.officeLat && this.officeLng;

        const bounds = showRadius
            ? L.latLngBounds([userPoint, officePoint])
            : L.latLngBounds([userPoint]);

        this.map = L.map(this.$refs.mapEl, {
            zoomControl: false,
            attributionControl: false,
        });

        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
        }).addTo(this.map);

        L.circleMarker(userPoint, {
            radius: 9,
            color: "#111111",
            weight: 2,
            fillColor: this.withinRadius === false ? "#f16c61" : "#27c84d",
            fillOpacity: 1,
        })
            .addTo(this.map)
            .bindTooltip("Posisi kamu");

        if (showRadius) {
            L.circleMarker(officePoint, {
                radius: 7,
                color: "#111111",
                weight: 2,
                fillColor: "#3558f4",
                fillOpacity: 1,
            })
                .addTo(this.map)
                .bindTooltip(this.officeName || "Kantor");

            L.circle(officePoint, {
                radius: this.radiusMeters,
                color: "#3558f4",
                weight: 1,
                fillColor: "#3558f4",
                fillOpacity: 0.08,
            }).addTo(this.map);

            bounds.extend(
                L.circle(officePoint, {
                    radius: this.radiusMeters,
                }).getBounds(),
            );
        }

        this.map.fitBounds(bounds.pad(0.35));
    },

    async handlePhotoInput(event) {
        const file = event.target.files?.[0];
        if (!file) return;

        this.photoLoading = true;
        try {
            this.photoDataUrl = await compressImage(file);
        } catch (err) {
            window.WsmAlert?.error(err.message || "Gagal memproses foto.");
        } finally {
            this.photoLoading = false;
        }
    },

    removePhoto() {
        this.photoDataUrl = null;
        if (this.$refs.photoInput) this.$refs.photoInput.value = "";
    },

    confirmSubmit() {
        if (!this.geo) return;
        this.submitting = true;

        const formRef =
            this.modalPurpose === "clockIn"
                ? this.$refs.clockInForm
                : this.$refs.clockOutForm;

        formRef.querySelector('[name="lat"]').value = this.geo.lat;
        formRef.querySelector('[name="lng"]').value = this.geo.lng;
        formRef.querySelector('[name="accuracy"]').value = Math.round(
            this.geo.accuracy || 0,
        );
        formRef.querySelector('[name="photo"]').value = this.photoDataUrl || "";

        if (this.modalPurpose === "clockIn") {
            formRef.querySelector('[name="mode"]').value = this.mode;
            formRef.querySelector('[name="work_context"]').value =
                this.workContext;
        }

        formRef.requestSubmit ? formRef.requestSubmit() : formRef.submit();
    },
}));
