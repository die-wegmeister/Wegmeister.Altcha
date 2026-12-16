/**
 * Loads the ALTCHA widget, its styles, translations and worker.
 *
 * The "external" build of the widget is used, because it works with a strict
 * Content Security Policy: no inline styles and no workers from blob: URLs.
 */
import "./Vendor/altcha/i18n/cs.js";
import "./Vendor/altcha/i18n/de.js";

const vendorUrl = (file) => new URL(`./Vendor/altcha/${file}`, import.meta.url);

// The translations have already created the global $altcha object
globalThis.$altcha.algorithms.set(
  "PBKDF2/SHA-256",
  () => new Worker(vendorUrl("pbkdf2.js")),
);

// Do not listen to mouse, touch and scroll events, they are only needed by ALTCHA Sentinel
globalThis.$altcha.defaults.set({ humanInteractionSignature: false });

const stylesheet = document.createElement("link");
stylesheet.rel = "stylesheet";
stylesheet.href = vendorUrl("altcha.css").href;
// Insert it first, so the styles of the website can override it
document.head.prepend(stylesheet);

import("./Vendor/altcha/altcha.min.js");
