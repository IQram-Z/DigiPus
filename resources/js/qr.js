import QRCode from "qrcode";

/* Pembuat QR yang dipakai halaman profil (kartu anggota & pembayaran denda).
   window.DigiPusQR(canvas, teks, opsi) -> Promise */
window.DigiPusQR = (canvas, text, opts = {}) => {
  const { keepSize, ...rest } = opts;
  return QRCode.toCanvas(canvas, text, {
    width: 320, margin: 1, errorCorrectionLevel: "M",
    color: { dark: "#191163", light: "#ffffff" }, ...rest,
  }).then(() => {
    if (!keepSize) { canvas.style.width = "100%"; canvas.style.height = "100%"; }
  });
};

document.querySelectorAll("canvas[data-code]").forEach((c) => window.DigiPusQR(c, c.dataset.code).catch(() => {}));
