<?php
session_start();
include '../includes/db_connect.php';

// Pastikan pengguna adalah admin atau kasir
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'kasir')) {
    header("Location: ../login.php");
    exit();
}

$report_type = $_GET['type'] ?? 'daily'; // Default laporan harian
$report_data = [];
$report_title = '';

if ($report_type == 'daily') {
    $report_title = 'Laporan Penjualan Harian';
    $sql = "SELECT DATE(transaction_date) AS report_date, SUM(total_amount) AS total_sales, COUNT(DISTINCT order_id) AS total_orders
            FROM transactions
            GROUP BY DATE(transaction_date)
            ORDER BY report_date DESC";
    $result = mysqli_query($conn, $sql);
    while ($row = mysqli_fetch_assoc($result)) {
        $report_data[] = $row;
    }
} elseif ($report_type == 'monthly') {
    $report_title = 'Laporan Penjualan Bulanan';
    $sql = "SELECT DATE_FORMAT(transaction_date, '%Y-%m') AS report_month, SUM(total_amount) AS total_sales, COUNT(DISTINCT order_id) AS total_orders
            FROM transactions
            GROUP BY DATE_FORMAT(transaction_date, '%Y-%m')
            ORDER BY report_month DESC";
    $result = mysqli_query($conn, $sql);
    while ($row = mysqli_fetch_assoc($result)) {
        $report_data[] = $row;
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($report_title); ?> - RestoKU</title>
    <link rel="stylesheet" href="../assets/css/output.css">
</head>
<body class="bg-gray-100 flex flex-col min-h-screen">
    <header class="bg-orange-700 text-white p-4 shadow-md flex justify-between items-center">
        <h1 class="text-xl font-semibold">RestoKU - Laporan Penjualan</h1>
        <nav>
            <a href="../dashboard.php" class="bg-orange-600 hover:bg-orange-800 text-white font-bold py-2 px-4 rounded">Kembali ke Dashboard</a>
            <a href="../logout.php" class="bg-gray-700 hover:bg-gray-800 text-white font-bold py-2 px-4 rounded ml-4">Logout</a>
        </nav>
    </header>

    <main class="container mx-auto p-6 flex-grow">
        <div class="bg-white p-6 rounded-lg shadow-md">
            <h2 class="text-2xl font-bold mb-4"><?php echo htmlspecialchars($report_title); ?></h2>

            <div class="mb-4">
                <a href="reports.php?type=daily" class="py-2 px-4 rounded <?php echo ($report_type == 'daily' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-800 hover:bg-gray-300'); ?>">Harian</a>
                <a href="reports.php?type=monthly" class="py-2 px-4 rounded ml-2 <?php echo ($report_type == 'monthly' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-800 hover:bg-gray-300'); ?>">Bulanan</a>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full leading-normal">
                    <thead>
                        <tr>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Tanggal/Bulan</th>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Total Penjualan</th>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Jumlah Pesanan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($report_data) > 0): ?>
                            <?php foreach ($report_data as $data): ?>
                                <tr>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars($data[$report_type == 'daily' ? 'report_date' : 'report_month']); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm">Rp <?php echo number_format($data['total_sales'], 0, ',', '.'); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars($data['total_orders']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="px-5 py-5 border-b border-gray-200 bg-white text-sm text-center">Tidak ada data penjualan untuk periode ini.</td>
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