<?php
session_start(); // Mulai sesi

// Sertakan file koneksi database
include 'includes/db_connect.php';

// Pastikan pengguna sudah login
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || !isset($_SESSION['username'])) {
    header("Location: login.php"); // Redirect ke halaman login jika belum login
    exit();
}

$user_role = $_SESSION['user_role'];
$username = $_SESSION['username'];

// Logic untuk mengambil data dinamis berdasarkan peran
$dashboard_data = [];

if ($user_role == 'pelayan') {
    $today = date('Y-m-d');
    $sql_booking = "SELECT COUNT(*) AS total_bookings FROM bookings WHERE booking_date = '$today' AND status = 'pending'";
    $result_booking = mysqli_query($conn, $sql_booking);
    $row_booking = mysqli_fetch_assoc($result_booking);
    $dashboard_data['today_bookings'] = $row_booking['total_bookings'];

    // LOGIKA UNTUK STATUS PESANAN PELAYAN (Hitungan Total)
    // Mengambil semua pesanan dengan status tertentu
    $sql_orders_status = "SELECT
                            COUNT(CASE WHEN status = 'pending' THEN 1 END) AS pending_kitchen_orders,
                            COUNT(CASE WHEN status = 'processing' THEN 1 END) AS processing_kitchen_orders,
                            COUNT(CASE WHEN status = 'ready_to_serve' THEN 1 END) AS ready_to_serve_orders
                          FROM orders"; // Tanpa WHERE order_date = '$today'
    $result_orders_status = mysqli_query($conn, $sql_orders_status);
    if ($result_orders_status) {
        $row_orders_status = mysqli_fetch_assoc($result_orders_status);
        $dashboard_data['pending_kitchen_orders'] = $row_orders_status['pending_kitchen_orders'];
        $dashboard_data['processing_kitchen_orders'] = $row_orders_status['processing_kitchen_orders'];
        $dashboard_data['ready_to_serve_orders'] = $row_orders_status['ready_to_serve_orders'];
    } else {
        $dashboard_data['pending_kitchen_orders'] = 0;
        $dashboard_data['processing_kitchen_orders'] = 0;
        $dashboard_data['ready_to_serve_orders'] = 0;
        // Opsional: log error mysqli_error($conn);
    }

    // --- PERUBAHAN UTAMA DI SINI: Mengambil daftar pesanan untuk tampilan detail ---
    // Kolom `total_amount` dihapus karena tidak ada di tabel orders
    // Menambahkan WHERE clause untuk hanya menampilkan status yang relevan untuk dapur/pelayan
    $sql_all_orders_for_pelayan = "SELECT order_id, table_number, order_date, status, customer_name
                                   FROM orders
                                   WHERE status IN ('pending', 'processing', 'ready_to_serve')
                                   ORDER BY table_number DESC, order_date DESC"; // Urutkan juga berdasarkan tanggal untuk kronologi
    $result_all_orders = mysqli_query($conn, $sql_all_orders_for_pelayan);
    $dashboard_data['all_current_orders'] = [];
    if ($result_all_orders) {
        while ($row_order = mysqli_fetch_assoc($result_all_orders)) {
            $dashboard_data['all_current_orders'][] = $row_order;
        }
    }


} elseif ($user_role == 'chef') {
    $sql_orders = "SELECT COUNT(*) AS total_pending_orders FROM orders WHERE status IN ('pending', 'processing')";
    $result_orders = mysqli_query($conn, $sql_orders);
    $row_orders = mysqli_fetch_assoc($result_orders);
    $dashboard_data['pending_orders'] = $row_orders['total_pending_orders'];
} elseif ($user_role == 'kasir') {
    $today = date('Y-m-d');
    $sql_transactions = "SELECT SUM(total_amount) AS total_sales_today FROM transactions WHERE DATE(transaction_date) = '$today'";
    $result_transactions = mysqli_query($conn, $sql_transactions);
    $row_transactions = mysqli_fetch_assoc($result_transactions);
    $dashboard_data['total_sales_today'] = $row_transactions['total_sales_today'] ? number_format($row_transactions['total_sales_today'], 0, ',', '.') : 0;

    $sql_trans_count = "SELECT COUNT(*) AS count_transactions_today FROM transactions WHERE DATE(transaction_date) = '$today'";
    $result_trans_count = mysqli_query($conn, $sql_trans_count);
    $row_trans_count = mysqli_fetch_assoc($result_trans_count);
    $dashboard_data['count_transactions_today'] = $row_trans_count['count_transactions_today'];
} elseif ($user_role == 'admin') {
    $sql_total_menu = "SELECT COUNT(*) AS total_menu FROM menu";
    $result_total_menu = mysqli_query($conn, $sql_total_menu);
    $row_total_menu = mysqli_fetch_assoc($result_total_menu);
    $dashboard_data['total_menu'] = $row_total_menu['total_menu'];

    $sql_total_users = "SELECT COUNT(*) AS total_users FROM users";
    $result_total_users = mysqli_query($conn, $sql_total_users);
    $row_total_users = mysqli_fetch_assoc($result_total_users);
    $dashboard_data['total_users'] = $row_total_users['total_users'];
}

mysqli_close($conn); // Tutup koneksi database
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - RestoKU Soto Betawi</title>
    <link rel="stylesheet" href="assets/css/output.css">
    <style>
        /* CSS tambahan jika diperlukan */
    </style>
</head>
<body class="font-sans bg-gray-100 flex flex-col min-h-screen">
    <div class="bg-orange-800 text-white p-4 shadow-md flex justify-between items-center">
        <h1 class="text-2xl font-bold">RestoKU - Soto Betawi</h1>
        <div class="text-base">
            Selamat Datang, <strong class="font-semibold"><?php echo htmlspecialchars($username); ?></strong> (<?php echo ucfirst($user_role); ?>)
            <a href="logout.php" class="ml-4 px-3 py-1 border border-white rounded-md hover:bg-white hover:text-orange-800 transition duration-300">Logout</a>
        </div>
    </div>

    <div class="flex-1 p-6 max-w-6xl mx-auto my-5 bg-white rounded-lg shadow-lg">
        <h2 class="text-3xl font-bold mb-6 text-gray-800">Dashboard <?php echo ucfirst($user_role); ?></h2>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 mb-8">
            <?php if ($user_role == 'pelayan'): ?>
                <div class="bg-amber-100 p-6 rounded-lg shadow-sm text-center">
                    <h3 class="text-xl font-semibold text-orange-800 mb-2">Booking Pending Hari Ini</h3>
                    <p class="text-5xl font-extrabold text-gray-900"><?php echo htmlspecialchars($dashboard_data['today_bookings']); ?></p>
                </div>
                <div class="bg-yellow-100 p-6 rounded-lg shadow-sm text-center">
                    <h3 class="text-xl font-semibold text-yellow-800 mb-2">Pesanan Menunggu Dapur</h3>
                    <p class="text-5xl font-extrabold text-gray-900"><?php echo htmlspecialchars($dashboard_data['pending_kitchen_orders']); ?></p>
                </div>
                <div class="bg-blue-100 p-6 rounded-lg shadow-sm text-center">
                    <h3 class="text-xl font-semibold text-blue-800 mb-2">Pesanan Sedang Diproses</h3>
                    <p class="text-5xl font-extrabold text-gray-900"><?php echo htmlspecialchars($dashboard_data['processing_kitchen_orders']); ?></p>
                </div>
                <div class="bg-green-100 p-6 rounded-lg shadow-sm text-center">
                    <h3 class="text-xl font-semibold text-green-800 mb-2">Pesanan Siap Disajikan</h3>
                    <p class="text-5xl font-extrabold text-gray-900"><?php echo htmlspecialchars($dashboard_data['ready_to_serve_orders']); ?></p>
                </div>

                <div class="col-span-full mt-8">
                    <h3 class="text-2xl font-bold mb-4 text-gray-800">Detail Pesanan Aktif</h3>
                    <?php if (!empty($dashboard_data['all_current_orders'])): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full bg-white border border-gray-200 rounded-lg shadow-md">
                                <thead class="bg-gray-100">
                                    <tr>
                                        <th class="py-3 px-4 text-left text-sm font-medium text-gray-600 uppercase tracking-wider">ID Pesanan</th>
                                        <th class="py-3 px-4 text-left text-sm font-medium text-gray-600 uppercase tracking-wider">No. Meja</th>
                                        <th class="py-3 px-4 text-left text-sm font-medium text-gray-600 uppercase tracking-wider">Tanggal Pesan</th>
                                        <th class="py-3 px-4 text-left text-sm font-medium text-gray-600 uppercase tracking-wider">Pelanggan</th>
                                        <th class="py-3 px-4 text-left text-sm font-medium text-gray-600 uppercase tracking-wider">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach ($dashboard_data['all_current_orders'] as $order): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="py-3 px-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($order['order_id']); ?></td>
                                            <td class="py-3 px-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($order['table_number']); ?></td>
                                            <td class="py-3 px-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($order['order_date']); ?></td>
                                            <td class="py-3 px-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                            <td class="py-3 px-4 whitespace-nowrap text-sm font-semibold">
                                                <?php
                                                    $status_class = '';
                                                    switch ($order['status']) {
                                                        case 'pending':
                                                            $status_class = 'text-yellow-600';
                                                            break;
                                                        case 'processing':
                                                            $status_class = 'text-blue-600';
                                                            break;
                                                        case 'ready_to_serve':
                                                            $status_class = 'text-green-600';
                                                            break;
                                                        // Tambahkan kasus lain jika ada status yang berbeda seperti 'completed' atau 'cancelled'
                                                        default:
                                                            $status_class = 'text-gray-600';
                                                            break;
                                                    }
                                                ?>
                                                <span class="<?php echo $status_class; ?>"><?php echo ucfirst(str_replace('_', ' ', htmlspecialchars($order['status']))); ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-center text-gray-600 text-lg">Belum ada pesanan aktif saat ini.</p>
                    <?php endif; ?>
                </div>

            <?php elseif ($user_role == 'chef'): ?>
                <div class="bg-green-100 p-6 rounded-lg shadow-sm text-center">
                    <h3 class="text-xl font-semibold text-green-800 mb-2">Pesanan Menunggu Diproses</h3>
                    <p class="text-5xl font-extrabold text-gray-900"><?php echo htmlspecialchars($dashboard_data['pending_orders']); ?></p>
                </div>
            <?php elseif ($user_role == 'kasir'): ?>
                <div class="bg-blue-100 p-6 rounded-lg shadow-sm text-center">
                    <h3 class="text-xl font-semibold text-blue-800 mb-2">Total Penjualan Hari Ini</h3>
                    <p class="text-4xl font-extrabold text-gray-900">Rp <?php echo htmlspecialchars($dashboard_data['total_sales_today']); ?></p>
                </div>
                <div class="bg-blue-100 p-6 rounded-lg shadow-sm text-center">
                    <h3 class="text-xl font-semibold text-blue-800 mb-2">Jumlah Transaksi Hari Ini</h3>
                    <p class="text-5xl font-extrabold text-gray-900"><?php echo htmlspecialchars($dashboard_data['count_transactions_today']); ?></p>
                </div>
            <?php elseif ($user_role == 'admin'): ?>
                <div class="bg-red-100 p-6 rounded-lg shadow-sm text-center">
                    <h3 class="text-xl font-semibold text-red-800 mb-2">Total Menu Tersedia</h3>
                    <p class="text-5xl font-extrabold text-gray-900"><?php echo htmlspecialchars($dashboard_data['total_menu']); ?></p>
                </div>
                <div class="bg-red-100 p-6 rounded-lg shadow-sm text-center">
                    <h3 class="text-xl font-semibold text-red-800 mb-2">Total Pengguna Sistem</h3>
                    <p class="text-5xl font-extrabold text-gray-900"><?php echo htmlspecialchars($dashboard_data['total_users']); ?></p>
                </div>
            <?php endif; ?>
        </div>

        <h3 class="text-2xl font-bold mb-4 text-gray-800">Menu Navigasi Cepat</h3>
        <div class="flex flex-wrap gap-4 justify-center">
            <?php if ($user_role == 'pelayan'): ?>
                <a href="pelayan/booking_management.php" class="bg-orange-200 text-orange-900 px-6 py-4 rounded-lg font-semibold shadow-md hover:bg-orange-300 transform hover:scale-105 transition duration-300 ease-in-out min-w-[180px] text-center">Manajemen Booking Meja</a>
                <a href="pelayan/order_taking.php" class="bg-orange-200 text-orange-900 px-6 py-4 rounded-lg font-semibold shadow-md hover:bg-orange-300 transform hover:scale-105 transition duration-300 ease-in-out min-w-[180px] text-center">Input Pesanan</a>
                <a href="pelayan/order_status_view.php" class="bg-orange-200 text-orange-900 px-6 py-4 rounded-lg font-semibold shadow-md hover:bg-orange-300 transform hover:scale-105 transition duration-300 ease-in-out min-w-[180px] text-center">Lihat Detail Pesanan Dapur</a>
            <?php elseif ($user_role == 'chef'): ?>
                <a href="chef/order_processing.php" class="bg-green-200 text-green-900 px-6 py-4 rounded-lg font-semibold shadow-md hover:bg-green-300 transform hover:scale-105 transition duration-300 ease-in-out min-w-[180px] text-center">Kelola Pesanan Dapur</a>
            <?php elseif ($user_role == 'kasir'): ?>
                <a href="kasir/payment_processing.php" class="bg-blue-200 text-blue-900 px-6 py-4 rounded-lg font-semibold shadow-md hover:bg-blue-300 transform hover:scale-105 transition duration-300 ease-in-out min-w-[180px] text-center">Proses Pembayaran</a>
                <a href="admin/reports.php" class="bg-blue-200 text-blue-900 px-6 py-4 rounded-lg font-semibold shadow-md hover:bg-blue-300 transform hover:scale-105 transition duration-300 ease-in-out min-w-[180px] text-center">Lihat Laporan Penjualan</a>
            <?php elseif ($user_role == 'admin'): ?>
                <a href="admin/menu_management.php" class="bg-red-200 text-red-900 px-6 py-4 rounded-lg font-semibold shadow-md hover:bg-red-300 transform hover:scale-105 transition duration-300 ease-in-out min-w-[180px] text-center">Manajemen Menu</a>
                <a href="admin/reports.php" class="bg-red-200 text-red-900 px-6 py-4 rounded-lg font-semibold shadow-md hover:bg-red-300 transform hover:scale-105 transition duration-300 ease-in-out min-w-[180px] text-center">Laporan Penjualan</a>
                <a href="admin/user_management.php" class="bg-red-200 text-red-900 px-6 py-4 rounded-lg font-semibold shadow-md hover:bg-red-300 transform hover:scale-105 transition duration-300 ease-in-out min-w-[180px] text-center">Manajemen Pengguna</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="mt-auto bg-gray-800 text-white p-4 text-center text-sm">
        &copy; <?php echo date("Y"); ?> RestoKU - Soto Betawi. All rights reserved.
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>