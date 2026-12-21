/**
 * personalColors — form Profile -> Personal Colors (App Mode).
 *
 * Dipindah dari atribut x-data inline di profile.blade.php: komentar `//` dan
 * tanda kutip ganda di dalam atribut HTML membuat atribut terpotong (teks sisa
 * `this.apply(); }, }">` muncul di halaman dan semua kolom warna kosong).
 * Di file JS ini aman dari formatter Blade.
 *
 * Alur: pilih template (klik kartu) -> semua kolom warna terisi palet template itu
 * dan halaman langsung berubah (pratinjau) -> bebas diedit sedikit -> "Simpan Warna".
 * Konfigurasi dari Blade:
 *   colors     warna efektif user saat ini (key = nama field form)
 *   template   template terpilih
 *   presets    palet bawaan tiap template (User::THEME_PRESETS)
 *   templates  { key: { dark: bool } } — template gelap memasang class `tpl-dark`
 */
import Alpine from "alpinejs";

const HEX = /^#[0-9a-fA-F]{6}$/;

const CSS_VARS = {
    background: "--color-cream",
    primary: "--color-ink",
    success: "--color-brand-green",
    attention: "--color-brand-yellow",
    danger: "--color-brand-red",
    leave: "--color-brand-lime",
};

/** Teks yang terbaca di atas warna Primary (sama dengan User::onInkColor() di PHP). */
export function onInkColor(hex) {
    if (!HEX.test(hex || "")) return "#ffffff";
    const lin = (pair) => {
        const c = parseInt(pair, 16) / 255;
        return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
    };
    const lum =
        0.2126 * lin(hex.slice(1, 3)) +
        0.7152 * lin(hex.slice(3, 5)) +
        0.0722 * lin(hex.slice(5, 7));
    return lum > 0.4 ? "#0d1020" : "#ffffff";
}

Alpine.data("personalColors", (config = {}) => ({
    colors: config.colors || {},
    template: config.template || "klasik",
    presets: config.presets || {},
    templates: config.templates || {},

    init() {
        this.$watch("colors", () => this.apply());
    },

    valid(value) {
        return HEX.test(value || "");
    },

    onInk(hex) {
        return onInkColor(hex);
    },

    /** Terapkan warna ke <body> supaya seluruh halaman jadi pratinjau (belum disimpan). */
    apply() {
        const body = document.body;
        for (const [key, cssVar] of Object.entries(CSS_VARS)) {
            if (this.valid(this.colors[key])) {
                body.style.setProperty(cssVar, this.colors[key]);
            }
        }
        if (this.valid(this.colors.primary)) {
            body.style.setProperty(
                "--color-on-ink",
                onInkColor(this.colors.primary),
            );
        }
        if (this.valid(this.colors.text)) {
            body.style.color = this.colors.text;
        }
    },

    /** Klik kartu template = isi semua warna dengan palet template itu. */
    pick(key) {
        if (!this.presets[key]) return;

        this.template = key;
        this.colors = { ...this.presets[key] };

        const body = document.body;
        [...body.classList]
            .filter((name) => name.startsWith("tpl-"))
            .forEach((name) => body.classList.remove(name));
        body.classList.add("tpl-" + key);
        if (this.templates[key] && this.templates[key].dark) {
            body.classList.add("tpl-dark");
        }

        this.apply();
    },
}));
