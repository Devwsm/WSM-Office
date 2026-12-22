/**
 * Entry JS utama. Alpine.js dipakai untuk interaksi ringan (sidebar
 * toggle, dsb) — mirip gaya versi native tapi lebih rapi.
 */
import Alpine from "alpinejs";
import "./alerts";
import "./attendance";
import "./date-fields";
import "./entry-popups";
import "./mini-calendar";
import "./org-chart";
import "./personal-colors";
import "./public-motion";
import "./scroll-lock";

window.Alpine = Alpine;
Alpine.start();
