<?php
include 'includes/db_connect.php';

$menus = [];
// Query untuk mengambil menu dari database
$sql_menus = "SELECT menu_id, name, description, price, status, category, image_url FROM menu WHERE status = 'ada' ORDER BY name ASC";
$result_menus = mysqli_query($conn, $sql_menus);

if ($result_menus && mysqli_num_rows($result_menus) > 0) {
    while ($row = mysqli_fetch_assoc($result_menus)) {
        $menus[] = $row;
    }
}
mysqli_close($conn); // Tutup koneksi setelah ambil data

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Soto Betawi UNIKOM - Kelezatan Tradisional</title>
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.css"/>
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick-theme.css"/>
    <link rel="stylesheet" href="assets/css/output.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="font-sans bg-gray-100 flex flex-col min-h-screen">
<header class="bg-white text-gray-800 p-4 shadow-md top-0 z-50">
    <nav class="container mx-auto flex justify-between items-center">
        <a href="index.php" class="text-2xl font-bold flex items-center">
            <span class="hidden sm:inline">RestoKu Soto Betawi</span>
            <span class="sm:hidden text-xl">Soto Betawi</span>
        </a>

        <div class="hidden md:flex items-center space-x-6 text-lg font-semibold">
            <a href="#beranda" class="hover:text-green-main transition duration-300">Beranda</a>
            <a href="#menu" class="hover:text-green-main transition duration-300">Menu</a>
            <a href="#program" class="hover:text-green-main transition duration-300">Program</a>
            <a href="#kontak" class="hover:text-green-main transition duration-300">Kontak</a>
            <a href="customer/booking.php" class="ml-4 px-6 py-2 bg-merah-cabai text-slate-800 rounded-full transform hover:scale-105 transition duration-300">Reservasi</a>
        </div>

        <div class="md:hidden">
            <button id="menu-btn" class="text-gray-800 focus:outline-none">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path>
                </svg>
            </button>
        </div>
    </nav>

    <div id="mobile-menu" class="hidden md:hidden mt-4">
        <a href="#beranda" class="block py-2 px-4 text-lg hover:bg-gray-200">Beranda</a>
        <a href="#menu" class="block py-2 px-4 text-lg hover:bg-gray-200">Menu</a>
        <a href="#program" class="block py-2 px-4 text-lg hover:bg-gray-200">Program</a>
        <a href="#kontak" class="block py-2 px-4 text-lg hover:bg-gray-200">Kontak</a>
        <a href="customer/booking.php" class="block py-2 px-4 text-lg text-coklat-khusus font-bold hover:bg-gray-200">Reservasi</a>
    </div>
</header>

    <main class="flex-1">
        <section id="beranda" class="hero-section">
            <div class="text-center bg-black bg-opacity-40 p-8 rounded-lg">
                <h1 class="text-6xl font-extrabold mb-4 animate-fade-in-down">Selamat Datang di <br>Restoran Soto Betawi UNIKOM</h1>
                <p class="text-2xl mt-2 animate-fade-in-up">Kelezatan <span class="text-merah-cabai">Tradisional</span>, Suasana <span class="text-merah-cabai">Alami</span>, Selera <span class="text-merah-cabai">Semua</span></p>
                <a href="#menu" class="mt-8 inline-block bg-orange-krim hover:bg-coklat-khusus text-white font-bold py-3 px-8 rounded-full text-lg shadow-lg transform hover:scale-105 transition duration-300 animate-zoom-in">Jelajahi Sekarang</a>
            </div>
        </section>

        <section id="program" class="section-padding bg-coklat-khusus text-white text-center">
            <div class="container mx-auto">
                <h2 class="text-4xl font-bold mb-4">Lagi Nyari Tempat Rekreasi Keluarga?</h2>
                <p class="text-lg leading-relaxed max-w-3xl mx-auto mb-8">
                    Restoran Soto Betawi UNIKOM menghadirkan suasana restoran keluarga yang hangat dan santap makanan yang lezat.
                    Dengan konsep makan lesehan, kami menjadi tempat yang sempurna bagi keluarga untuk berkumpul, menikmati hidangan sambil merasakan kehangatan kebersamaan.
                </p>
                <p class="text-xl font-semibold italic">"Hanya di sini Anda dan keluarga akan merasakan suasana yang belum pernah Anda jumpai sebelumnya"</p>
            </div>
        </section>

        <section id="menu" class="section-padding bg-gray-100">
            <div class="container mx-auto text-center">
                <h2 class="text-4xl font-bold text-coklat-khusus mb-10">Menu Kami</h2>
                <?php if (count($menus) > 0): ?>
                    <div class="menu-slider">
                        <?php foreach ($menus as $menu):
                            $img = !empty($menu['image_url']) ? $menu['image_url'] : 'assets/images/menu/default.jpg';
                        ?>
                            <div class="menu-card-clean rounded-xl overflow-hidden shadow-md bg-white transition-all duration-300 ease-in-out hover:shadow-lg hover:scale-[1.02]">
                                <div class="menu-card-image-clean w-full h-56 overflow-hidden">
                                    <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($menu['name']) ?>" class="w-full h-full object-cover transition-transform duration-300 ease-in-out group-hover:scale-105">
                                </div>
                                <div class="p-4 text-left">
                                    <h3 class="text-xl font-bold text-gray-800 mb-2"><?= htmlspecialchars($menu['name']) ?></h3>
                                    <p class="text-sm text-gray-600 mb-3 line-clamp-3"><?= htmlspecialchars($menu['description']) ?></p>
                                    <p class="text-lg font-semibold text-orange-krim">Rp. <?= number_format($menu['price'], 0, ',', '.') ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-center py-8 text-gray-500">Belum ada menu tersedia.</p>
                <?php endif; ?>
            </div>
        </section>


        <section id="reservasi" class="reservation-form-container section-padding bg-black bg-opacity-40">
            <div class="container mx-auto bg-white bg-opacity-90 p-8 rounded-lg shadow-lg max-w-2xl">
                <h2 class="text-4xl font-bold text-coklat-khusus text-center mb-6">Reservasi Sekarang!</h2>
                <p class="text-center text-gray-700 text-lg mb-8">Reservasi Mudah dan Cepat: Segera Dapatkan Tempat Anda di Restoran Kami</p>
                <div class="text-center">
                    <a href="customer/booking.php" class="inline-block bg-abu-khusus text-slate-800 font-bold py-3 px-8 rounded-full text-lg shadow-lg transform hover:scale-105 transition duration-300">Reservasi</a>
                </div>
            </div>
        </section>

        <section id="kontak" class="section-padding bg-gray-50">
            <div class="container mx-auto text-center">
                <h2 class="text-4xl font-bold text-coklat-khusus mb-8">Kontak Kami</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800 mb-4">Jam Operasional</h3>
                        <p class="text-lg text-gray-700">Senin - Jumat : 09.00 - 17.00</p>
                        <p class="text-lg text-gray-700">Sabtu - Minggu : 09.00 - 19.00</p>
                        <p class="text-lg text-gray-700 mt-4">WhatsApp: <span class="font-bold">08119657333</span></p>
                    </div>
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800 mb-4">Lokasi Kami</h3>
                        <p class="text-lg text-gray-700">Tamansari RT02/RW15, Kec. Tamansari, Kabupaten Bogor, Jawa Barat 16610</p>
                        <div class="mt-4">
                            <iframe
                                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3960.6756623668167!2d106.77663241477317!3d-6.591022895232749!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e69c5e5e4e5e4e5%3A0x4e5e4e5e4e5e4e5e!2sUNIKOM!5e0!3m2!1sen!2sid!4v1678901234567!5m2!1sen!2sid"
                                width="100%" height="300" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="bg-abu-khusus text-white p-6 text-center text-sm mt-auto">
        <div class="container mx-auto">
            <p>© <?php echo date("Y"); ?> Restoran Soto Betawi UNIKOM. Semua Hak Dilindungi.</p>
            <div class="flex justify-center space-x-4 mt-3">
                <a href="#" class="text-gray-400 hover:text-white"><i class="fab fa-facebook-f"></i></a>
                <a href="#" class="text-gray-400 hover:text-white"><i class="fab fa-instagram"></i></a>
                <a href="#" class="text-gray-400 hover:text-white"><i class="fab fa-whatsapp"></i></a>
            </div>
            <a href="login.php" class="text-gray-400 hover:text-white transition duration-300 text-xs mt-4 inline-block">Login Staff & Admin</a>
        </div>
    </footer>
        
    <script type="text/javascript" src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.min.js"></script>
    <script src="https://kit.fontawesome.com/YOUR_FONT_AWESOME_KIT_ID.js" crossorigin="anonymous"></script> 
    <script src="assets/js/script.js"></script>
</body>
</html>