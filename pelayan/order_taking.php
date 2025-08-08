<?php
session_start(); // Mulai sesi

// Sertakan file koneksi database
include '../includes/db_connect.php';

// Pastikan pengguna adalah pelayan
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'pelayan') {
    header("Location: ../login.php"); // Redirect ke halaman login jika bukan pelayan
    exit();
}

$message = ''; // Variabel untuk menyimpan pesan sukses atau error

// Logika untuk menyimpan pesanan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_order'])) {
    $customer_name = $_POST['customer_name'];
    $table_number = $_POST['table_number'];
    $menu_ids_raw = $_POST['menu_items'] ?? [];
    $quantities_raw = $_POST['quantities'] ?? [];

    $ordered_items = [];
    foreach ($menu_ids_raw as $index => $menu_id) {
        $quantity = (int)$quantities_raw[$index];
        if ($quantity > 0) {
            $ordered_items[$menu_id] = $quantity;
        }
    }

    if (empty($customer_name) || empty($table_number) || empty($ordered_items)) {
        $message = '<p class="text-red-500">Nama pelanggan, nomor meja, dan minimal satu item menu harus diisi.</p>';
    } else {
        mysqli_begin_transaction($conn);

        try {
            // Simpan ke tabel orders
            // --- KOREKSI PENTING DI SINI: STATUS AWAL MENJADI 'awaiting_payment' ---
            $stmt = mysqli_prepare($conn, "INSERT INTO orders (customer_name, table_number, status, order_date) VALUES (?, ?, 'awaiting_payment', NOW())");
            // Menambahkan order_date agar konsisten dengan tabel
            if (!$stmt) {
                throw new Exception("Gagal menyiapkan query pesanan: " . mysqli_error($conn));
            }
            mysqli_stmt_bind_param($stmt, "ss", $customer_name, $table_number);
            if (!mysqli_stmt_execute($stmt)) {
                 throw new Exception("Gagal mengeksekusi query pesanan: " . mysqli_error($conn));
            }
            $order_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            if (!$order_id) {
                throw new Exception("Gagal membuat pesanan baru setelah insert."); // Pesan lebih spesifik
            }

            foreach ($ordered_items as $menu_id => $quantity) {
                // Mendapatkan harga menu dan status ketersediaan
                $stmt_menu_info = mysqli_prepare($conn, "SELECT name, price, status FROM menu WHERE menu_id = ?");
                if (!$stmt_menu_info) {
                    throw new Exception("Gagal menyiapkan query info menu: " . mysqli_error($conn));
                }
                mysqli_stmt_bind_param($stmt_menu_info, "i", $menu_id);
                if (!mysqli_stmt_execute($stmt_menu_info)) {
                    throw new Exception("Gagal mengeksekusi query info menu: " . mysqli_error($conn));
                }
                $result_menu_info = mysqli_stmt_get_result($stmt_menu_info);
                $menu_item = mysqli_fetch_assoc($result_menu_info);
                mysqli_stmt_close($stmt_menu_info);

                if (!$menu_item) {
                    throw new Exception("Menu ID tidak valid: " . htmlspecialchars($menu_id));
                }
                // Jika Anda ingin mengizinkan input meskipun menu habis tapi diberi tahu
                // if ($menu_item['status'] != 'ada') {
                //     throw new Exception("Menu '" . htmlspecialchars($menu_item['name']) . "' tidak tersedia.");
                // }
                // Lebih baik matikan input quantity untuk menu yang tidak tersedia di sisi HTML
                if ($menu_item['status'] != 'ada') {
                    // Bisa throw exception atau skip item ini, tergantung kebutuhan bisnis
                    // Untuk skenario ini, kita akan melewati item yang tidak tersedia jika quantity > 0
                    if ($quantity > 0) {
                         $message .= '<p class="text-yellow-500">Peringatan: Menu "' . htmlspecialchars($menu_item['name']) . '" tidak tersedia dan tidak akan ditambahkan.</p>';
                    }
                    continue; // Lewati item ini
                }


                $price_at_order = $menu_item['price'];

                // Simpan ke tabel order_items
                $stmt_item = mysqli_prepare($conn, "INSERT INTO order_items (order_id, menu_id, quantity, price_at_order) VALUES (?, ?, ?, ?)");
                if (!$stmt_item) {
                    throw new Exception("Gagal menyiapkan query order item: " . mysqli_error($conn));
                }
                mysqli_stmt_bind_param($stmt_item, "iiid", $order_id, $menu_id, $quantity, $price_at_order);
                if (!mysqli_stmt_execute($stmt_item)) {
                     throw new Exception("Gagal mengeksekusi query order item: " . mysqli_error($conn));
                }
                mysqli_stmt_close($stmt_item);
            }

            mysqli_commit($conn);
            $message = '<p class="text-green-500">Pesanan berhasil ditambahkan. Menunggu pembayaran dari Kasir.</p>';

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $message = '<p class="text-red-500">Terjadi kesalahan saat menyimpan pesanan: ' . htmlspecialchars($e->getMessage()) . '</p>';
        }
    }
}

// Ambil daftar menu
$menus = [];
$result_menu = mysqli_query($conn, "SELECT menu_id, name, price, status FROM menu ORDER BY name ASC");
if ($result_menu) { // Cek apakah query berhasil
    if (mysqli_num_rows($result_menu) > 0) {
        while ($row = mysqli_fetch_assoc($result_menu)) {
            $menus[] = $row;
        }
    }
} else {
    $message .= '<p class="text-red-500">Gagal mengambil daftar menu: ' . htmlspecialchars(mysqli_error($conn)) . '</p>';
}

mysqli_close($conn); // Tutup koneksi database
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Pesanan - RestoKU</title>
    <link rel="stylesheet" href="../assets/css/output.css">
</head>
<body class="bg-gray-100 flex flex-col min-h-screen">
    <header class="bg-orange-700 text-white p-4 shadow-md flex justify-between items-center">
        <h1 class="text-xl font-semibold">RestoKU - Input Pesanan</h1>
        <nav>
            <a href="../dashboard.php" class="bg-orange-600 hover:bg-orange-800 text-white font-bold py-2 px-4 rounded">Kembali ke Dashboard</a>
            <a href="../logout.php" class="bg-gray-700 hover:bg-gray-800 text-white font-bold py-2 px-4 rounded ml-4">Logout</a>
        </nav>
    </header>

    <main class="container mx-auto p-6 flex-grow">
        <div class="bg-white p-6 rounded-lg shadow-md">
            <h2 class="text-2xl font-bold mb-4">Buat Pesanan Baru</h2>
            <?php echo $message; ?>

            <form action="" method="POST">
                <div class="mb-4">
                    <label for="customer_name" class="block text-gray-700 text-sm font-bold mb-2">Nama Pelanggan:</label>
                    <input type="text" id="customer_name" name="customer_name" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" required>
                </div>
                <div class="mb-4">
                    <label for="table_number" class="block text-gray-700 text-sm font-bold mb-2">Nomor Meja:</label>
                    <input type="text" id="table_number" name="table_number" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" required>
                </div>

                <h3 class="text-xl font-semibold mb-3">Pilih Menu:</h3>
                <div id="menu-list" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                    <?php if (count($menus) > 0): ?>
                        <?php foreach ($menus as $menu):
                            $is_available = ($menu['status'] == 'ada');
                        ?>
                            <div class="border p-4 rounded-lg <?php echo $is_available ? 'bg-gray-50' : 'bg-gray-200 grayscale-filter'; ?> flex items-center justify-between">
                                <div>
                                    <h4 class="font-bold text-lg"><?php echo htmlspecialchars($menu['name']); ?></h4>
                                    <p class="text-gray-600">Rp <?php echo number_format($menu['price'], 0, ',', '.'); ?></p>
                                    <p class="text-sm font-semibold <?php echo $is_available ? 'text-green-600' : 'text-red-600'; ?>">
                                        Status: <?php echo htmlspecialchars(ucfirst($menu['status'])); ?>
                                    </p>
                                </div>
                                <div class="flex items-center">
                                    <input type="hidden" name="menu_items[]" value="<?php echo htmlspecialchars($menu['menu_id']); ?>">
                                    <input type="number" name="quantities[]" min="0" value="0"
                                            class="w-20 p-2 border rounded-md text-center"
                                            <?php echo !$is_available ? 'disabled' : ''; ?>>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="col-span-full text-center text-gray-500">Tidak ada menu tersedia saat ini. Silakan tambahkan menu terlebih dahulu.</p>
                    <?php endif; ?>
                </div>

                <button type="submit" name="submit_order" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">Simpan Pesanan</button>
            </form>
        </div>
    </main>

    <footer class="bg-gray-800 text-white p-4 text-center mt-auto">
        &copy; <?php echo date("Y"); ?> RestoKU - Soto Betawi.
    </footer>
</body>
</html>