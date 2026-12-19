/**
 * mini-calendar.js
 * ---------------------------------------------------------------------
 * Kalender mini cuti di kartu "Leave & Time Off" (Home App Mode),
 * padanan "Leave Calendar" demo Candy Bento. Murni tampilan: data hari
 * cuti (tanggal => { n, mine, names }) datang dari HomeController
 * (TeamLeaves::byDate) lewat Blade, jadi tidak ada request tambahan.
 * Navigasi bulan hanya di dalam jendela data (bulan ini sampai +2).
 * Ketuk tanggal bercuti -> Kalender Bersama di tanggal itu (popup harian).
 * ---------------------------------------------------------------------
 */
import Alpine from "alpinejs";

const pad = (n) => String(n).padStart(2, "0");

Alpine.data("leaveMiniCal", (config) => ({
    days: config.days || {},
    today: config.today,
    base: config.url,
    min: config.min,
    max: config.max,
    year: 0,
    month: 0,
    dow: ["S", "S", "R", "K", "J", "S", "M"],

    init() {
        const [y, m] = this.today.split("-").map(Number);
        this.year = y;
        this.month = m - 1;
    },

    get key() {
        return `${this.year}-${pad(this.month + 1)}`;
    },

    get label() {
        return new Date(this.year, this.month, 1).toLocaleDateString("id-ID", {
            month: "long",
            year: "numeric",
        });
    },

    get canPrev() {
        return this.key > this.min;
    },

    get canNext() {
        return this.key < this.max;
    },

    shift(step) {
        const d = new Date(this.year, this.month + step, 1);
        const key = `${d.getFullYear()}-${pad(d.getMonth() + 1)}`;
        if (key < this.min || key > this.max) return;
        this.year = d.getFullYear();
        this.month = d.getMonth();
    },

    /** Sel kalender: null = kosong (sebelum tanggal 1), selain itu satu hari. Senin di kolom pertama. */
    get cells() {
        const lead = (new Date(this.year, this.month, 1).getDay() + 6) % 7;
        const total = new Date(this.year, this.month + 1, 0).getDate();
        const cells = [];
        for (let i = 0; i < lead; i++) cells.push(null);
        for (let d = 1; d <= total; d++) {
            const date = `${this.key}-${pad(d)}`;
            const col = (lead + d - 1) % 7;
            cells.push({
                d,
                date,
                weekend: col >= 5,
                today: date === this.today,
                leave: this.days[date] || null,
            });
        }
        return cells;
    },

    href(c) {
        return c && c.leave
            ? `${this.base}?month=${this.key}#hari-${c.date}`
            : null;
    },

    classes(c) {
        if (!c) return "";
        return [
            c.weekend ? "is-weekend" : "",
            c.leave ? "is-leave" : "",
            c.leave && c.leave.mine ? "is-mine" : "",
            c.today ? "is-today" : "",
        ].join(" ");
    },
}));
