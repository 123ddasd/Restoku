/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    "./*.php", // Semua file .php di root proyek (misal: dashboard.php, login.php)
    "./admin/**/*.php", // Semua file .php di folder admin dan subfoldernya
    "./pelayan/**/*.php", // Semua file .php di folder pelayan dan subfoldernya
    "./chef/**/*.php", // Semua file .php di folder chef dan subfoldernya
    "./kasir/**/*.php", // Semua file .php di folder kasir dan subfoldernya
    "./customer/**/*.php", // Semua file .php di folder customer dan subfoldernya
    // Jika ada file HTML, JavaScript, atau folder lain yang berisi class Tailwind:
    // "./assets/js/**/*.js",
    // "./*.html",
  ],
  theme: {
    extend: {
          colors: {
        'putih-pucat': '#F0F2F1',
        'coklat-khusus': '#C9A986',
        'orange-krim': '#F3C093',
        'hijau-herbal': '#678B3F',
        'merah-cabai': '#C5342C',
        'abu-khusus': '#8A8A8A',
      }
    },
  },
  plugins: [],
}