<?php
session_start(); // Mulai sesi

// Sertakan file koneksi database
include '../includes/db_connect.php';

// Pastikan pengguna adalah chef
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'chef') {
    header("Location: ../login.php"); // Redirect ke halaman login jika bukan chef
    exit();
}

$message = ''; // Variabel untuk menyimpan pesan sukses atau error

// Logika untuk mengubah status pesanan
if (isset($_GET['action']) && isset($_GET['order_id']) && isset($_GET['new_status'])) {
    $order_id = (int)$_GET['order_id']; // Cast to int for security and type consistency
    $new_status = $_GET['new_status'];

    // --- KOREKSI PENTING DI SINI: SESUAIKAN allowed_statuses ---
    // Pastikan 'ready_to_serve' ada dalam daftar status yang diizinkan oleh ENUM database Anda
    $allowed_statuses = ['processing', 'ready_to_serve', 'served', 'completed', 'cancelled'];
    // Jika ENUM database Anda masih 'ready', Anda harus menggunakan 'ready' di sini dan di tombol.
    // Tetapi sangat disarankan untuk mengubah ENUM di database menjadi 'ready_to_serve'
    // agar lebih deskriptif dan konsisten dengan alur pelayan.
    // Lihat diskusi sebelumnya tentang ALTER TABLE orders MODIFY COLUMN status ENUM(...).
    // --------------------------------------------------------

    if (!in_array($new_status, $allowed_statuses)) {
        $message = '<p class="text-red-500">Status tidak valid.</p>';
    } else {
        // Menggunakan prepared statement untuk mencegah SQL Injection
        $stmt = mysqli_prepare($conn, "UPDATE orders SET status = ? WHERE order_id = ?");
        
        if ($stmt) { // Pastikan prepared statement berhasil dibuat
            mysqli_stmt_bind_param($stmt, "si", $new_status, $order_id);
            
            if (mysqli_stmt_execute($stmt)) {
                if (mysqli_stmt_affected_rows($stmt) > 0) {
                    $message = '<p class="text-green-500">Status pesanan berhasil diperbarui menjadi "' . htmlspecialchars(ucfirst(str_replace('_', ' ', $new_status))) . '".</p>';
                } else {
                    $message = '<p class="text-yellow-500">Tidak ada perubahan status atau pesanan tidak ditemukan.</p>';
                }
            } else {
                $message = '<p class="text-red-500">Gagal memperbarui status pesanan: ' . htmlspecialchars(mysqli_error($conn)) . '</p>';
            }
            mysqli_stmt_close($stmt);
        } else {
            $message = '<p class="text-red-500">Gagal menyiapkan query update: ' . htmlspecialchars(mysqli_error($conn)) . '</p>';
        }
        
        // Redirect untuk mencegah form resubmission dan membersihkan URL
        header("Location: order_processing.php?message=" . urlencode(strip_tags($message)));
        exit();
    }
}

// Ambil daftar pesanan yang pending atau processing (Chef hanya fokus pada ini)
$pending_orders = [];
$sql_pending_orders = "SELECT o.order_id, o.table_number, o.order_date, o.status, o.customer_name,
                         GROUP_CONCAT(CONCAT(mi.name, ' (x', oi.quantity, ')') SEPARATOR '; ') AS order_details
                         FROM orders o
                         JOIN order_items oi ON o.order_id = oi.order_id
                         JOIN menu mi ON oi.menu_id = mi.menu_id
                         WHERE o.status IN ('pending', 'processing')
                         GROUP BY o.order_id, o.table_number, o.order_date, o.status, o.customer_name
                         ORDER BY o.order_date ASC";
$result_pending_orders = mysqli_query($conn, $sql_pending_orders);

if ($result_pending_orders) { // Cek apakah query berhasil sebelum memproses hasil
    if (mysqli_num_rows($result_pending_orders) > 0) {
        while ($row = mysqli_fetch_assoc($result_pending_orders)) {
            $pending_orders[] = $row;
        }
    }
} else {
    $message .= '<p class="text-red-500">Gagal mengambil data pesanan: ' . htmlspecialchars(mysqli_error($conn)) . '</p>';
}


// Menampilkan pesan setelah redirect (jika ada dari aksi update_status)
if (isset($_GET['message'])) {
    // Pastikan untuk mendekode pesan jika dikodekan URL
    $message = '<p class="text-green-500">' . htmlspecialchars(urldecode($_GET['message'])) . '</p>';
}

mysqli_close($conn); // Tutup koneksi database
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengelolaan Pesanan - RestoKU</title>
    <link rel="stylesheet" href="../assets/css/output.css">
</head>
<body class="bg-gray-100 flex flex-col min-h-screen">
    <header class="bg-orange-700 text-white p-4 shadow-md flex justify-between items-center">
        <h1 class="text-xl font-semibold">RestoKU - Pengelolaan Pesanan Dapur</h1>
        <nav>
            <a href="../dashboard.php" class="bg-orange-600 hover:bg-orange-800 text-white font-bold py-2 px-4 rounded">Kembali ke Dashboard</a>
            <a href="../logout.php" class="bg-gray-700 hover:bg-gray-800 text-white font-bold py-2 px-4 rounded ml-4">Logout</a>
        </nav>
    </header>

    <main class="container mx-auto p-6 flex-grow">
        <div class="bg-white p-6 rounded-lg shadow-md">
            <h2 class="text-2xl font-bold mb-4">Pesanan yang Perlu Diproses</h2>
            <?php echo $message; // Menampilkan pesan error atau sukses jika ada ?>

            <div class="overflow-x-auto">
                <?php if (count($pending_orders) > 0): ?>
                    <table class="min-w-full leading-normal">
                        <thead>
                            <tr>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ID Pesanan</th>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Meja</th>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Waktu Pesan</th>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Pelanggan</th> <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Detail Pesanan</th>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_orders as $order): ?>
                                <tr>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars($order['order_id']); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars($order['table_number']); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo date('H:i:s, d M Y', strtotime($order['order_date'])); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars($order['customer_name']); ?></td> <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo nl2br(htmlspecialchars(str_replace('; ', "\n", $order['order_details']))); ?></td>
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
                                                case 'served': // Jika chef juga bisa melihat status 'served' (mungkin untuk laporan/riwayat)
                                                    $status_class = 'text-gray-500';
                                                    break;
                                                case 'completed': // Jika chef juga bisa melihat status 'completed'
                                                    $status_class = 'text-gray-700';
                                                    break;
                                                case 'cancelled':
                                                    $status_class = 'text-red-600 font-semibold';
                                                    break;
                                                default:
                                                    $status_class = 'text-gray-600';
                                                    break;
                                            }
                                        ?>
                                        <span class="<?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                    </td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm whitespace-no-wrap">
                                        <?php if ($order['status'] == 'pending'): ?>
                                            <a href="order_processing.php?action=update_status&order_id=<?php echo htmlspecialchars($order['order_id']); ?>&new_status=processing" class="bg-yellow-500 hover:bg-yellow-600 text-white text-xs font-bold py-1 px-2 rounded mr-1">Proses</a>
                                        <?php endif; ?>
                                        <?php if ($order['status'] == 'processing'): ?>
                                            <a href="order_processing.php?action=update_status&order_id=<?php echo htmlspecialchars($order['order_id']); ?>&new_status=ready_to_serve" class="bg-green-500 hover:bg-green-600 text-white text-xs font-bold py-1 px-2 rounded">Siap Disajikan</a>
                                        <?php endif; ?>
                                        <a href="order_processing.php?action=update_status&order_id=<?php echo htmlspecialchars($order['order_id']); ?>&new_status=cancelled" onclick="return confirm('Batalkan pesanan ini?');" class="bg-red-500 hover:bg-red-600 text-white text-xs font-bold py-1 px-2 rounded ml-1">Batalkan</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="px-5 py-5 border-b border-gray-200 bg-white text-sm text-center">Tidak ada pesanan yang menunggu diproses.</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>

        <footer class="bg-gray-800 text-white p-4 text-center mt-auto">
            &copy; <?php echo date("Y"); ?> RestoKU - Soto Betawi.
        </footer>
    </body>
</html>