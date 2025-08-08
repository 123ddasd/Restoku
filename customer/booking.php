<?php
session_start();
// Hapus baris ini: include '../includes/db_connect.php';
// Karena file ini akan diakses langsung dan perlu koneksinya sendiri,
// kita akan mengembalikan include db_connect.php DI SINI.
// Kesalahan "Cannot redeclare" muncul jika di-include dua kali di eksekusi yang sama.

// Periksa apakah sudah ada koneksi (misalnya jika dipanggil dari halaman lain yang sudah terhubung)
if (!isset($conn) || !is_object($conn)) { // Pastikan $conn belum ada atau bukan objek mysqli yang valid
    include '../includes/db_connect.php'; // Masukkan kembali ini HANYA jika belum terhubung
}

// Untuk pre-fill nama pelanggan jika sudah login
$customer_name_prefill = isset($_SESSION['username']) ? $_SESSION['username'] : '';
$customer_phone_prefill = ''; // Anda perlu menyimpan nomor telepon di tabel users jika ingin pre-fill

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Meja - Soto Betawi</title>
    <link rel="stylesheet" href="../assets/css/output.css">
</head>
<body class="bg-gray-100 font-sans flex flex-col min-h-screen">
    <header class="bg-coklat-khusus text-white p-4 shadow-md flex justify-between items-center">
        <h1 class="text-xl font-bold">RestoKU - Booking Meja</h1>
        <nav>
                <a href="../index.php" class="bg-merah-cabai text-white font-bold py-2 px-4 rounded mr-2">Kembali</a>
        </nav>
    </header>

    <main class="container mx-auto p-6 flex-grow">
        <div class="bg-white p-8 rounded-lg shadow-lg max-w-md mx-auto">
            <h1 class="text-3xl font-bold mb-6 text-gray-800 text-center">Booking Meja</h1>
            <form action="process_booking.php" method="POST">
                <div class="mb-4">
                    <label for="name" class="block text-gray-700 text-sm font-bold mb-2">Nama Pelanggan:</label>
                    <input type="text" id="name" name="customer_name" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" required
                           value="<?php echo htmlspecialchars($customer_name_prefill); ?>">
                </div>

                <div class="mb-4">
                    <label for="phone" class="block text-gray-700 text-sm font-bold mb-2">Nomor Telepon:</label>
                    <input type="tel" id="phone" name="customer_phone" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" required
                           value="<?php echo htmlspecialchars($customer_phone_prefill); ?>">
                </div>

                <div class="mb-4">
                    <label for="date" class="block text-gray-700 text-sm font-bold mb-2">Tanggal Booking:</label>
                    <input type="date" id="date" name="booking_date" min="<?php echo date('Y-m-d'); ?>" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" required>
                </div>

                <div class="mb-4">
                    <label for="time" class="block text-gray-700 text-sm font-bold mb-2">Waktu Booking:</label>
                    <input type="time" id="time" name="booking_time" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" required>
                </div>

                <div class="mb-6">
                    <label for="people" class="block text-gray-700 text-sm font-bold mb-2">Jumlah Orang:</label>
                    <input type="number" id="people" name="number_of_people" min="1" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" required>
                </div>

                <button type="submit" class="bg-orange-600 hover:bg-orange-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline w-full">Konfirmasi Booking</button>
            </form>
            <?php
            if (isset($_GET['status'])) {
                if ($_GET['status'] == 'success') {
                    echo "<p class='text-green-600 text-center mt-4 font-semibold'>Booking berhasil! Kami akan segera mengkonfirmasi.</p>";
                } elseif ($_GET['status'] == 'error') {
                    echo "<p class='text-red-600 text-center mt-4 font-semibold'>Terjadi kesalahan saat booking. Mohon coba lagi.</p>";
                    if (isset($_GET['message'])) {
                        echo "<p class='text-red-500 text-center text-sm'>" . htmlspecialchars(str_replace('_', ' ', $_GET['message'])) . "</p>";
                    }
                }
            }
            ?>
        </div>
    </main>

    <footer class="bg-gray-800 text-white p-4 text-center text-sm mt-auto">
        &copy; <?php echo date("Y"); ?> RestoKU - Soto Betawi. All rights reserved.
    </footer>
    <script src="../assets/js/script.js"></script>
</body>
</html>