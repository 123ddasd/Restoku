<?php
session_start();
include '../includes/db_connect.php';

// Pastikan pengguna adalah admin 
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$message = '';
$edit_user = null;

// Logika Tambah/Edit Pengguna
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $role = $_POST['role'];
    $password = $_POST['password'] ?? '';

    if (isset($_POST['user_id']) && !empty($_POST['user_id'])) {
        // Mode Edit
        $user_id = $_POST['user_id'];
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "UPDATE users SET username=?, password=?, role=? WHERE user_id=?");
            mysqli_stmt_bind_param($stmt, "sssi", $username, $hashed_password, $role, $user_id);
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE users SET username=?, role=? WHERE user_id=?");
            mysqli_stmt_bind_param($stmt, "ssi", $username, $role, $user_id);
        }

        if (mysqli_stmt_execute($stmt)) {
            $message = '<p class="text-green-500">Pengguna berhasil diperbarui.</p>';
        } else {
            $message = '<p class="text-red-500">Gagal memperbarui pengguna: ' . htmlspecialchars(mysqli_error($conn)) . '</p>';
        }
        mysqli_stmt_close($stmt);
    } else {
        // Mode Tambah
        if (empty($password)) {
            $message = '<p class="text-red-500">Password harus diisi untuk pengguna baru.</p>';
        } else {
            // Cek apakah username sudah ada
            $stmt_check = mysqli_prepare($conn, "SELECT user_id FROM users WHERE username = ?");
            mysqli_stmt_bind_param($stmt_check, "s", $username);
            mysqli_stmt_execute($stmt_check);
            mysqli_stmt_store_result($stmt_check);

            if (mysqli_stmt_num_rows($stmt_check) > 0) {
                $message = '<p class="text-red-500">Username sudah digunakan. Silakan pilih username lain.</p>';
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($conn, "INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "sss", $username, $hashed_password, $role);
                if (mysqli_stmt_execute($stmt)) {
                    $message = '<p class="text-green-500">Pengguna baru berhasil ditambahkan.</p>';
                } else {
                    $message = '<p class="text-red-500">Gagal menambahkan pengguna: ' . htmlspecialchars(mysqli_error($conn)) . '.</p>';
                }
                mysqli_stmt_close($stmt);
            }
            mysqli_stmt_close($stmt_check);
        }
    }
}

// Logika Hapus Pengguna
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $user_id = $_GET['id'];
    if ($user_id == $_SESSION['user_id']) {
        $message = '<p class="text-red-500">Anda tidak bisa menghapus akun Anda sendiri.</p>';
    } else {
        $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        if (mysqli_stmt_execute($stmt)) {
            $message = '<p class="text-green-500">Pengguna berhasil dihapus.</p>';
        } else {
            $message = '<p class="text-red-500">Gagal menghapus pengguna: ' . htmlspecialchars(mysqli_error($conn)) . '</p>';
        }
        mysqli_stmt_close($stmt);
    }
    header("Location: user_management.php?message=" . urlencode(strip_tags($message)));
    exit();
}

// Logika Ambil Data Pengguna untuk Edit
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $user_id = $_GET['id'];
    $stmt = mysqli_prepare($conn, "SELECT user_id, username, role FROM users WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $edit_user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}

// Ambil semua pengguna
$users = [];
$result_all_users = mysqli_query($conn, "SELECT user_id, username, role FROM users ORDER BY username ASC");
if (mysqli_num_rows($result_all_users) > 0) {
    while ($row = mysqli_fetch_assoc($result_all_users)) {
        $users[] = $row;
    }
}

// Pesan dari URL (setelah redirect)
if (isset($_GET['message'])) {
    $message = '<p class="text-green-500">' . htmlspecialchars($_GET['message']) . '</p>';
}
?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengguna - RestoKU</title>
    <link rel="stylesheet" href="../assets/css/output.css">
</head>
<body class="bg-gray-100 flex flex-col min-h-screen">
    <header class="bg-orange-700 text-white p-4 shadow-md flex justify-between items-center">
        <h1 class="text-xl font-semibold">RestoKU - Manajemen Pengguna</h1>
        <nav>
            <a href="../dashboard.php" class="bg-orange-600 hover:bg-orange-800 text-white font-bold py-2 px-4 rounded">Kembali ke Dashboard</a>
            <a href="../logout.php" class="bg-gray-700 hover:bg-gray-800 text-white font-bold py-2 px-4 rounded ml-4">Logout</a>
        </nav>
    </header>

    <main class="container mx-auto p-6 flex-grow">
        <div class="bg-white p-6 rounded-lg shadow-md mb-6">
            <h2 class="text-2xl font-bold mb-4"><?php echo $edit_user ? 'Edit' : 'Tambah'; ?> Pengguna</h2>
            <?php echo $message; ?>

            <form action="" method="POST">
                <?php if ($edit_user): ?>
                    <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($edit_user['user_id']); ?>">
                <?php endif; ?>

                <div class="mb-4">
                    <label for="username" class="block text-gray-700 text-sm font-bold mb-2">Username:</label>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($edit_user['username'] ?? ''); ?>" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" required <?php echo $edit_user ? 'readonly' : ''; ?>>
                    <?php if ($edit_user): ?>
                        <p class="text-xs text-gray-500 mt-1">Username tidak bisa diubah saat mode edit.</p>
                    <?php endif; ?>
                </div>
                <div class="mb-4">
                    <label for="password" class="block text-gray-700 text-sm font-bold mb-2">Password: <?php echo $edit_user ? '(Kosongkan jika tidak diubah)' : ''; ?></label>
                    <input type="password" id="password" name="password" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" <?php echo $edit_user ? '' : 'required'; ?>>
                </div>
                <div class="mb-6">
                    <label for="role" class="block text-gray-700 text-sm font-bold mb-2">Peran (Role):</label>
                    <select id="role" name="role" class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" required>
                        <option value="admin" <?php echo ($edit_user && $edit_user['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                        <option value="pelayan" <?php echo ($edit_user && $edit_user['role'] == 'pelayan') ? 'selected' : ''; ?>>Pelayan</option>
                        <option value="chef" <?php echo ($edit_user && $edit_user['role'] == 'chef') ? 'selected' : ''; ?>>Chef</option>
                        <option value="kasir" <?php echo ($edit_user && $edit_user['role'] == 'kasir') ? 'selected' : ''; ?>>Kasir</option>
                    </select>
                </div>

                <div class="flex items-center justify-between">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                        <?php echo $edit_user ? 'Update Pengguna' : 'Tambah Pengguna'; ?>
                    </button>
                    <?php if ($edit_user): ?>
                        <a href="user_management.php" class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">Batal Edit</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="bg-white p-6 rounded-lg shadow-md">
            <h2 class="text-2xl font-bold mb-4">Daftar Pengguna</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full leading-normal">
                    <thead>
                        <tr>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Username</th>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Peran (Role)</th>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($users) > 0): ?>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars(ucfirst($user['role'])); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm whitespace-no-wrap">
                                        <a href="user_management.php?action=edit&id=<?php echo htmlspecialchars($user['user_id']); ?>" class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</a>
                                        <?php if ($user['user_id'] != $_SESSION['user_id']): // Jangan tampilkan hapus untuk akun sendiri ?>
                                            <a href="user_management.php?action=delete&id=<?php echo htmlspecialchars($user['user_id']); ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus pengguna ini?');" class="text-red-600 hover:text-red-900">Hapus</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="px-5 py-5 border-b border-gray-200 bg-white text-sm text-center">Belum ada pengguna lain.</td>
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