/**
 * Menandai input tanggal/jam yang masih kosong dengan atribut data-empty,
 * supaya CSS bisa menampilkan teks "Pilih tanggal" di HP.
 */
const SELECTOR = 'input[type="date"], input[type="time"], input[type="month"]';

const mark = (el) =>
    el.toggleAttribute("data-empty", !el.value && !el.validity.badInput);
const markAll = () => document.querySelectorAll(SELECTOR).forEach(mark);

["input", "change", "focusout"].forEach((type) =>
    document.addEventListener(
        type,
        (e) => e.target.matches?.(SELECTOR) && mark(e.target),
    ),
);
// Nilai setelah form di-reset baru berubah sesudah event-nya selesai.
document.addEventListener("reset", () => setTimeout(markAll));
// "load" & "pageshow": nilai dari Alpine (x-model) dan tombol Back sudah terisi.
window.addEventListener("load", markAll);
window.addEventListener("pageshow", markAll);
