<?php
session_start(); // Mulai sesi

// Sertakan file koneksi database
include '../includes/db_connect.php';

// Pastikan pengguna adalah kasir
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'kasir') {
    header("Location: ../login.php"); // Redirect ke halaman login jika bukan kasir
    exit();
}

$message = '';
$selected_order = null;
$order_items_details = [];

// Logika untuk memproses pembayaran
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['process_payment'])) {
    $order_id_to_pay = (int)$_POST['order_id']; // Cast to int for security
    $payment_method = $_POST['payment_method'];
    $total_amount_paid = (float)$_POST['total_amount_display']; // Cast to float for numeric operations

    // Validasi sederhana
    if (empty($order_id_to_pay) || empty($payment_method) || empty($total_amount_paid)) {
        $message = '<p class="text-red-500">Data pembayaran tidak lengkap.</p>';
    } else {
        mysqli_begin_transaction($conn); // Mulai transaksi

        try {
            // 1. Masukkan data transaksi ke tabel 'transactions'
            $stmt_trans = mysqli_prepare($conn, "INSERT INTO transactions (order_id, total_amount, payment_method) VALUES (?, ?, ?)");
            if (!$stmt_trans) {
                throw new Exception("Gagal menyiapkan query transaksi: " . mysqli_error($conn));
            }
            mysqli_stmt_bind_param($stmt_trans, "ids", $order_id_to_pay, $total_amount_paid, $payment_method);
            if (!mysqli_stmt_execute($stmt_trans)) {
                throw new Exception("Gagal mengeksekusi query transaksi: " . mysqli_error($conn));
            }
            mysqli_stmt_close($stmt_trans);

            // 2. Ubah status pesanan dari 'awaiting_payment' menjadi 'processing'
            //    (Ini akan memberitahu dapur untuk mulai bekerja)
            $stmt_order_update = mysqli_prepare($conn, "UPDATE orders SET status = 'processing' WHERE order_id = ? AND status = 'awaiting_payment'");
            if (!$stmt_order_update) {
                throw new Exception("Gagal menyiapkan query update order status: " . mysqli_error($conn));
            }
            mysqli_stmt_bind_param($stmt_order_update, "i", $order_id_to_pay);
            if (!mysqli_stmt_execute($stmt_order_update)) {
                throw new Exception("Gagal mengeksekusi query update order status: " . mysqli_error($conn));
            }
            // Penting: Cek apakah ada baris yang terpengaruh, untuk memastikan status awal benar
            if (mysqli_stmt_affected_rows($stmt_order_update) == 0) {
                 throw new Exception("Pesanan tidak ditemukan atau statusnya bukan 'awaiting_payment'. Pembayaran tidak diproses.");
            }
            mysqli_stmt_close($stmt_order_update);

            mysqli_commit($conn); // Commit transaksi
            $message = '<p class="text-green-500">Pembayaran untuk Pesanan #' . htmlspecialchars($order_id_to_pay) . ' berhasil diproses! Pesanan dikirim ke dapur.</p>';
            // Redirect untuk mencegah form resubmission dan membersihkan URL
            header("Location: payment_processing.php?message=" . urlencode(strip_tags($message)));
            exit();

        } catch (Exception $e) {
            mysqli_rollback($conn); // Rollback jika ada error
            $message = '<p class="text-red-500">Gagal memproses pembayaran: ' . htmlspecialchars($e->getMessage()) . '</p>';
        }
    }
}

// Logika untuk menampilkan detail pesanan yang dipilih
if (isset($_GET['select_order_id'])) {
    $order_id = (int)$_GET['select_order_id']; // Cast to int

    // Ambil detail pesanan utama
    // Pastikan hanya detail pesanan 'awaiting_payment' yang bisa dipilih untuk pembayaran
    $stmt_order = mysqli_prepare($conn, "SELECT order_id, table_number, order_date, status, customer_name FROM orders WHERE order_id = ? AND status = 'awaiting_payment'");
    if (!$stmt_order) {
        $message = '<p class="text-red-500">Gagal menyiapkan query detail pesanan: ' . htmlspecialchars(mysqli_error($conn)) . '</p>';
    } else {
        mysqli_stmt_bind_param($stmt_order, "i", $order_id);
        mysqli_stmt_execute($stmt_order);
        $result_order = mysqli_stmt_get_result($stmt_order);
        $selected_order = mysqli_fetch_assoc($result_order);
        mysqli_stmt_close($stmt_order);

        if ($selected_order) {
            // Ambil item-item pesanan
            $stmt_items = mysqli_prepare($conn, "SELECT oi.quantity, oi.price_at_order, m.name
                                                  FROM order_items oi
                                                  JOIN menu m ON oi.menu_id = m.menu_id
                                                  WHERE oi.order_id = ?");
            if (!$stmt_items) {
                $message = '<p class="text-red-500">Gagal menyiapkan query item pesanan: ' . htmlspecialchars(mysqli_error($conn)) . '</p>';
            } else {
                mysqli_stmt_bind_param($stmt_items, "i", $order_id);
                mysqli_stmt_execute($stmt_items);
                $result_items = mysqli_stmt_get_result($stmt_items);
                while ($row_item = mysqli_fetch_assoc($result_items)) {
                    $order_items_details[] = $row_item;
                }
                mysqli_stmt_close($stmt_items);
            }
        } else {
            $message = '<p class="text-yellow-500">Pesanan tidak ditemukan atau tidak dalam status siap bayar.</p>';
        }
    }
}

// Ambil daftar pesanan yang siap dibayar (status 'awaiting_payment')
$ready_orders = [];
$sql_ready_orders = "SELECT o.order_id, o.table_number, o.order_date, o.status, o.customer_name,
                             SUM(oi.quantity * oi.price_at_order) AS total_amount
                             FROM orders o
                             JOIN order_items oi ON o.order_id = oi.order_id
                             JOIN menu m ON oi.menu_id = m.menu_id
                             WHERE o.status = 'awaiting_payment' -- Hanya pesanan menunggu pembayaran
                             GROUP BY o.order_id, o.table_number, o.order_date, o.status, o.customer_name
                             ORDER BY o.order_date ASC";
$result_ready_orders = mysqli_query($conn, $sql_ready_orders);

if ($result_ready_orders) { // Cek apakah query berhasil sebelum memproses hasil
    if (mysqli_num_rows($result_ready_orders) > 0) {
        while ($row = mysqli_fetch_assoc($result_ready_orders)) {
            $ready_orders[] = $row;
        }
    }
} else {
    $message .= '<p class="text-red-500">Gagal mengambil daftar pesanan siap bayar: ' . htmlspecialchars(mysqli_error($conn)) . '</p>';
}

// Menampilkan pesan setelah redirect
if (isset($_GET['message'])) {
    // Pastikan untuk mendekode pesan jika dikodekan URL
    $message = '<p class="text-green-500">' . htmlspecialchars(urldecode($_GET['message'])) . '</p>';
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proses Pembayaran - RestoKU</title>
    <link rel="stylesheet" href="../assets/css/output.css">
</head>
<body class="bg-gray-100 flex flex-col min-h-screen">
    <header class="bg-blue-700 text-white p-4 shadow-md flex justify-between items-center">
        <h1 class="text-xl font-semibold">RestoKU - Proses Pembayaran</h1>
        <nav>
            <a href="../dashboard.php" class="bg-blue-600 hover:bg-blue-800 text-white font-bold py-2 px-4 rounded">Kembali ke Dashboard</a>
            <a href="../logout.php" class="bg-gray-700 hover:bg-gray-800 text-white font-bold py-2 px-4 rounded ml-4">Logout</a>
        </nav>
    </header>

    <main class="container mx-auto p-6 flex-grow">
        <div class="bg-white p-6 rounded-lg shadow-md mb-6">
            <h2 class="text-2xl font-bold mb-4">Pesanan Siap Bayar</h2>
            <?php echo $message; ?>

            <div class="overflow-x-auto mb-6">
                <table class="min-w-full leading-normal">
                    <thead>
                        <tr>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ID Pesanan</th>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Meja</th>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Pelanggan</th> <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Waktu Pesan</th>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Total Harga</th>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th> <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($ready_orders) > 0): ?>
                            <?php foreach ($ready_orders as $order): ?>
                                <tr>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars($order['order_id']); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars($order['table_number']); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars($order['customer_name']); ?></td> <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo date('H:i:s, d M Y', strtotime($order['order_date'])); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars(ucfirst($order['status'])); ?></td> <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm whitespace-no-wrap">
                                        <a href="payment_processing.php?select_order_id=<?php echo htmlspecialchars($order['order_id']); ?>" class="bg-indigo-500 hover:bg-indigo-600 text-white text-xs font-bold py-1 px-2 rounded">Pilih & Bayar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="px-5 py-5 border-b border-gray-200 bg-white text-sm text-center">Tidak ada pesanan siap bayar.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if ($selected_order): ?>
            <div class="bg-white p-6 rounded-lg shadow-md mb-6 printable-area" id="receipt">
                <h2 class="text-2xl font-bold mb-4">Detail Pembayaran Pesanan #<?php echo htmlspecialchars($selected_order['order_id']); ?></h2>
                <div class="mb-4">
                    <p class="text-gray-700"><strong>Meja:</strong> <?php echo htmlspecialchars($selected_order['table_number']); ?></p>
                    <p class="text-gray-700"><strong>Waktu Pesan:</strong> <?php echo date('H:i:s, d M Y', strtotime($selected_order['order_date'])); ?></p>
                    <p class="text-gray-700"><strong>Status Pesanan:</strong> <?php echo htmlspecialchars(ucfirst($selected_order['status'])); ?></p>
                    <p class="text-gray-700"><strong>Pelanggan:</strong> <?php echo htmlspecialchars($selected_order['customer_name']); ?></p> </div>

                <h3 class="text-xl font-semibold mb-3">Item Pesanan:</h3>
                <div class="overflow-x-auto mb-4">
                    <table class="min-w-full leading-normal">
                        <thead>
                            <tr>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Nama Menu</th>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Kuantitas</th>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Harga Satuan</th>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $grand_total = 0;
                            foreach ($order_items_details as $item):
                                $subtotal = $item['quantity'] * $item['price_at_order'];
                                $grand_total += $subtotal;
                            ?>
                                <tr>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars($item['name']); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars($item['quantity']); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm">Rp <?php echo number_format($item['price_at_order'], 0, ',', '.'); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm">Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="text-right text-xl font-bold text-gray-800 mb-6">
                    Total Pembayaran: Rp <?php echo number_format($grand_total, 0, ',', '.'); ?>
                </div>

                <form action="" method="POST" class="mb-4">
                    <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($selected_order['order_id']); ?>">
                    <input type="hidden" name="total_amount_display" value="<?php echo htmlspecialchars($grand_total); ?>">

                    <div class="mb-4">
                        <label for="payment_method" class="block text-gray-700 text-sm font-bold mb-2">Metode Pembayaran:</label>
                        <select id="payment_method" name="payment_method" class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" required>
                            <option value="">Pilih Metode Pembayaran</option>
                            <option value="Tunai">Tunai</option>
                            <option value="Kartu Debit">Kartu Debit</option>
                            <option value="Kartu Kredit">Kartu Kredit</option>
                            <option value="QRIS">QRIS</option>
                        </select>
                    </div>
                    <button type="submit" name="process_payment" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline w-full">
                        Proses Pembayaran
                    </button>
                </form>

                <button onclick="printReceipt()" class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline w-full mt-2">
                    Cetak Struk
                </button>
            </div>
        <?php endif; ?>
    </main>

    <footer class="bg-gray-800 text-white p-4 text-center mt-auto">
        &copy; <?php echo date("Y"); ?> RestoKU - Soto Betawi.
    </footer>

    <script>
        function printReceipt() {
            var printContents = document.getElementById('receipt').innerHTML;
            var originalContents = document.body.innerHTML;

            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents; // Mengembalikan konten asli
            location.reload(); // Mungkin perlu refresh untuk mengembalikan elemen yang hilang setelah print
        }
    </script>
</body>
</html>