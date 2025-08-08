<?php
session_start();
include '../includes/db_connect.php';

// Pastikan pengguna adalah pelayan
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'pelayan') {
    header("Location: ../login.php");
    exit();
}

$message = '';

// Logika untuk mengubah status booking
if (isset($_GET['action']) && isset($_GET['id']) && isset($_GET['status'])) {
    $booking_id = $_GET['id'];
    $new_status = $_GET['status'];

    // >>> PERBAIKAN: Tambahkan 'confirmed' ke allowed_statuses <<<
    $allowed_statuses = ['confirmed', 'used', 'cancelled'];
    if (!in_array($new_status, $allowed_statuses)) {
        $message = '<p class="text-red-500">Status tidak valid.</p>';
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE bookings SET status = ? WHERE booking_id = ?");
        mysqli_stmt_bind_param($stmt, "si", $new_status, $booking_id);
        if (mysqli_stmt_execute($stmt)) {
            $message = '<p class="text-green-500">Status booking berhasil diperbarui menjadi "' . htmlspecialchars(ucfirst($new_status)) . '".</p>';
        } else {
            $message = '<p class="text-red-500">Gagal memperbarui status booking: ' . htmlspecialchars(mysqli_error($conn)) . '</p>';
        }
        mysqli_stmt_close($stmt);
        header("Location: booking_management.php?message=" . urlencode(strip_tags($message)));
        exit();
    }
}

// Ambil daftar booking
$bookings = [];
$sql_bookings = "SELECT * FROM bookings ORDER BY booking_date DESC, booking_time DESC";
$result_bookings = mysqli_query($conn, $sql_bookings);
if (mysqli_num_rows($result_bookings) > 0) {
    while ($row = mysqli_fetch_assoc($result_bookings)) {
        $bookings[] = $row;
    }
}

// Menampilkan pesan setelah redirect
if (isset($_GET['message'])) {
    $message = '<p class="text-green-500">' . htmlspecialchars($_GET['message']) . '</p>';
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Booking Meja - RestoKU</title>
    <link rel="stylesheet" href="../assets/css/output.css">
</head>
<body class="bg-gray-100 flex flex-col min-h-screen">
    <header class="bg-orange-700 text-white p-4 shadow-md flex justify-between items-center">
        <h1 class="text-xl font-semibold">RestoKU - Manajemen Booking Meja</h1>
        <nav>
            <a href="../dashboard.php" class="bg-orange-600 hover:bg-orange-800 text-white font-bold py-2 px-4 rounded">Kembali ke Dashboard</a>
            <a href="../logout.php" class="bg-gray-700 hover:bg-gray-800 text-white font-bold py-2 px-4 rounded ml-4">Logout</a>
        </nav>
    </header>

    <main class="container mx-auto p-6 flex-grow">
        <div class="bg-white p-6 rounded-lg shadow-md">
            <h2 class="text-2xl font-bold mb-4">Daftar Booking Meja</h2>
            <?php echo $message; ?>

            <div class="overflow-x-auto">
                <table class="min-w-full leading-normal">
                    <thead>
                        <tr>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ID Booking</th>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Nama Pelanggan</th>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Telepon</th>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Tanggal & Waktu</th>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Jumlah Orang</th>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($bookings) > 0): ?>
                            <?php foreach ($bookings as $booking): ?>
                                <tr>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars($booking['booking_id']); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars($booking['customer_name']); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars($booking['customer_phone']); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm">
                                        <?php echo date('d M Y', strtotime($booking['booking_date'])); ?> <br>
                                        <?php echo date('H:i', strtotime($booking['booking_time'])); ?>
                                    </td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars($booking['number_of_people']); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm">
                                        <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full
                                            <?php
                                            if ($booking['status'] == 'pending') echo 'bg-yellow-100 text-yellow-800';
                                            else if ($booking['status'] == 'confirmed') echo 'bg-green-100 text-green-800';
                                            else if ($booking['status'] == 'used') echo 'bg-blue-100 text-blue-800';
                                            else if ($booking['status'] == 'cancelled') echo 'bg-red-100 text-red-800';
                                            ?>">
                                            <?php echo htmlspecialchars(ucfirst($booking['status'])); ?>
                                        </span>
                                    </td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm whitespace-no-wrap">
                                        <?php if ($booking['status'] == 'pending'): ?>
                                            <a href="booking_management.php?action=status&id=<?php echo htmlspecialchars($booking['booking_id']); ?>&status=confirmed" class="text-green-600 hover:text-green-900 mr-3">Konfirmasi</a>
                                            <a href="booking_management.php?action=status&id=<?php echo htmlspecialchars($booking['booking_id']); ?>&status=cancelled" onclick="return confirm('Batalkan booking ini?');" class="text-red-600 hover:text-red-900">Batalkan</a>
                                        <?php elseif ($booking['status'] == 'confirmed'): ?>
                                            <a href="booking_management.php?action=status&id=<?php echo htmlspecialchars($booking['booking_id']); ?>&status=used" class="text-blue-600 hover:text-blue-900 mr-3">Tandai Digunakan</a>
                                            <a href="booking_management.php?action=status&id=<?php echo htmlspecialchars($booking['booking_id']); ?>&status=cancelled" onclick="return confirm('Batalkan booking ini?');" class="text-red-600 hover:text-red-900">Batalkan</a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="px-5 py-5 border-b border-gray-200 bg-white text-sm text-center">Tidak ada booking meja saat ini.</td>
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