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

// Logika untuk mengubah status pesanan menjadi 'completed' oleh pelayan
if (isset($_GET['action']) && $_GET['action'] == 'complete_order' && isset($_GET['order_id'])) {
    $order_id = (int)$_GET['order_id']; // Cast to int for security and type consistency
    $new_status = 'completed'; // Status yang akan diatur oleh pelayan

    // Hanya izinkan pelayan mengubah status jika pesanan sebelumnya 'ready_to_serve'
    // Menggunakan prepared statement untuk mencegah SQL Injection
    $stmt = mysqli_prepare($conn, "UPDATE orders SET status = ? WHERE order_id = ? AND status = 'ready_to_serve'");
    
    if ($stmt) { // Pastikan prepared statement berhasil dibuat
        mysqli_stmt_bind_param($stmt, "si", $new_status, $order_id);

        if (mysqli_stmt_execute($stmt)) {
            if (mysqli_stmt_affected_rows($stmt) > 0) {
                $message = '<p class="text-green-500">Status pesanan berhasil diperbarui menjadi "Selesai Disajikan".</p>';
            } else {
                // Ini bisa terjadi jika order_id tidak ditemukan atau statusnya bukan 'ready_to_serve'
                $message = '<p class="text-yellow-500">Pesanan tidak ditemukan atau sudah tidak dalam status "Siap Disajikan".</p>';
            }
        } else {
            $message = '<p class="text-red-500">Gagal memperbarui status pesanan: ' . htmlspecialchars(mysqli_error($conn)) . '</p>';
        }
        mysqli_stmt_close($stmt);
    } else {
        $message = '<p class="text-red-500">Gagal menyiapkan query update: ' . htmlspecialchars(mysqli_error($conn)) . '</p>';
    }

    // Redirect untuk mencegah form resubmission dan membersihkan URL
    header("Location: order_status_view.php?message=" . urlencode(strip_tags($message)));
    exit();
}

// Menampilkan pesan setelah redirect (jika ada dari aksi update_status)
if (isset($_GET['message'])) {
    // Pastikan untuk mendekode pesan jika dikodekan URL
    $message = '<p class="text-green-500">' . htmlspecialchars(urldecode($_GET['message'])) . '</p>';
}

// Ambil daftar pesanan yang pending, processing, atau ready_to_serve
$current_orders = [];
$sql_current_orders = "SELECT o.order_id, o.table_number, o.order_date, o.status, o.customer_name,
                           GROUP_CONCAT(CONCAT(mi.name, ' (x', oi.quantity, ')') SEPARATOR '; ') AS order_details
                           FROM orders o
                           JOIN order_items oi ON o.order_id = oi.order_id
                           JOIN menu mi ON oi.menu_id = mi.menu_id
                           WHERE o.status IN ('pending', 'processing', 'ready_to_serve')
                           GROUP BY o.order_id, o.table_number, o.order_date, o.status, o.customer_name
                           ORDER BY o.table_number DESC, o.order_date ASC"; // Urutkan juga berdasarkan tanggal
$result_current_orders = mysqli_query($conn, $sql_current_orders);

if ($result_current_orders) {
    if (mysqli_num_rows($result_current_orders) > 0) {
        while ($row = mysqli_fetch_assoc($result_current_orders)) {
            $current_orders[] = $row;
        }
    }
} else {
    // Penting: Jika query pengambilan data gagal, set message
    $message .= '<p class="text-red-500">Gagal mengambil data pesanan: ' . htmlspecialchars(mysqli_error($conn)) . '</p>';
}

mysqli_close($conn); // Tutup koneksi database
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Pesanan - RestoKU</title>
    <link rel="stylesheet" href="../assets/css/output.css">
</head>
<body class="bg-gray-100 flex flex-col min-h-screen">
    <header class="bg-orange-700 text-white p-4 shadow-md flex justify-between items-center">
        <h1 class="text-xl font-semibold">RestoKU - Status Pesanan Dapur</h1>
        <nav>
            <a href="../dashboard.php" class="bg-orange-600 hover:bg-orange-800 text-white font-bold py-2 px-4 rounded">Kembali ke Dashboard</a>
            <a href="../logout.php" class="bg-gray-700 hover:bg-gray-800 text-white font-bold py-2 px-4 rounded ml-4">Logout</a>
        </nav>
    </header>

    <main class="container mx-auto p-6 flex-grow">
        <div class="bg-white p-6 rounded-lg shadow-md">
            <h2 class="text-2xl font-bold mb-4">Daftar Status Pesanan</h2>
            <?php echo $message; // Menampilkan pesan error atau sukses jika ada ?>

            <div class="overflow-x-auto">
                <?php if (count($current_orders) > 0): ?>
                    <table class="min-w-full leading-normal">
                        <thead>
                            <tr>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ID Pesanan</th>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Meja</th>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Pelanggan</th>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Waktu Pesan</th>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Detail Pesanan</th>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($current_orders as $order): ?>
                                <tr>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars($order['order_id']); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars($order['table_number']); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo date('H:i:s, d M Y', strtotime($order['order_date'])); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo nl2br(htmlspecialchars(str_replace('; ', "\n", $order['order_details']))); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm">
                                        <?php
                                            $status_text = ucfirst(str_replace('_', ' ', htmlspecialchars($order['status'])));
                                            $status_class = '';
                                            switch ($order['status']) {
                                                case 'pending':
                                                    $status_class = 'text-yellow-600 font-semibold';
                                                    break;
                                                case 'processing':
                                                    $status_class = 'text-blue-600 font-semibold';
                                                    break;
                                                case 'ready_to_serve':
                                                    $status_class = 'text-green-600 font-bold';
                                                    break;
                                                case 'completed':
                                                    $status_class = 'text-gray-500 font-semibold';
                                                    break;
                                                default:
                                                    $status_class = 'text-gray-600';
                                                    break;
                                            }
                                        ?>
                                        <span class="<?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                    </td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm whitespace-no-wrap">
                                        <?php if ($order['status'] == 'ready_to_serve'): ?>
                                            <a href="order_status_view.php?action=complete_order&order_id=<?php echo htmlspecialchars($order['order_id']); ?>"
                                               onclick="return confirm('Apakah pesanan ini sudah selesai disajikan dan dibayar?');"
                                               class="bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold py-1 px-2 rounded">
                                               Selesai Disajikan
                                            </a>
                                        <?php elseif ($order['status'] == 'completed'): ?>
                                            <span class="text-gray-500 text-xs">Sudah Selesai</span>
                                        <?php else: ?>
                                            <span class="text-gray-500 text-xs">Menunggu Dapur</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="text-center text-gray-600 text-lg">Tidak ada pesanan aktif yang perlu dipantau saat ini.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer class="bg-gray-800 text-white p-4 text-center mt-auto">
        &copy; <?php echo date("Y"); ?> RestoKU - Soto Betawi.
    </footer>
</body>
</html>