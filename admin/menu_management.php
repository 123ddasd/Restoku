<?php
session_start();
include '../includes/db_connect.php';

// Pastikan pengguna adalah admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$message = '';
$edit_menu = null; // Sudah diinisialisasi
$menus = []; // Inisialisasi $menus sebagai array kosong

// Logika Tambah/Edit Menu
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $status = $_POST['status'];
    $category = $_POST['category'];

    $uploaded_image_path = '';
    $old_image_path = $_POST['old_image_url'] ?? ''; // Ambil path gambar lama dari hidden input

    // Cek apakah ada file gambar yang diupload
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] == 0) {
        $target_dir = "../assets/images/menu/"; // Direktori penyimpanan gambar
        $file_extension = strtolower(pathinfo($_FILES["image_file"]["name"], PATHINFO_EXTENSION));
        $new_file_name = uniqid('menu_') . '.' . $file_extension; // Nama file unik
        $target_file = $target_dir . $new_file_name;

        // Validasi: Ukuran file (contoh: maks 5MB)
        if ($_FILES["image_file"]["size"] > 50000000) { // 5MB
            $message = '<p class="text-red-500">Maaf, ukuran file gambar terlalu besar (maks 50MB).</p>';
        }
        // Validasi: Tipe file
        $allowed_types = array("jpg", "png", "jpeg", "gif");
        if (!in_array($file_extension, $allowed_types)) {
            $message = '<p class="text-red-500">Maaf, hanya file JPG, JPEG, PNG & GIF yang diizinkan.</p>';
        }

        // Jika tidak ada error validasi, coba upload
        if (empty($message)) {
            if (move_uploaded_file($_FILES["image_file"]["tmp_name"], $target_file)) {
                $uploaded_image_path = "assets/images/menu/" . $new_file_name; // Path yang akan disimpan di DB

                // Jika ini mode edit dan ada gambar lama, hapus gambar lama
                if (!empty($old_image_path) && file_exists("../" . $old_image_path)) {
                     // Pastikan gambar lama bukan default.jpg atau sejenisnya jika Anda punya default
                    if (strpos($old_image_path, 'default.jpg') === false && strpos($old_image_path, 'default.png') === false) {
                        unlink("../" . $old_image_path);
                    }
                }
            } else {
                $message = '<p class="text-red-500">Maaf, terjadi kesalahan saat mengupload gambar Anda.</p>';
            }
        }
    } else if (isset($_POST['menu_id'])) { // Jika mode edit tapi tidak ada file baru diupload
        $uploaded_image_path = $old_image_path; // Tetap gunakan gambar lama
    } else {
        // Mode tambah, dan tidak ada file diupload
        $uploaded_image_path = ''; // Atau 'assets/images/menu/default.jpg' jika Anda ingin default
    }

    if (empty($message)) { // Lanjutkan hanya jika tidak ada error upload
        if (isset($_POST['menu_id']) && !empty($_POST['menu_id'])) {
            // Mode Edit
            $menu_id = $_POST['menu_id'];
            $stmt = mysqli_prepare($conn, "UPDATE menu SET name=?, description=?, price=?, status=?, category=?, image_url=? WHERE menu_id=?");
            mysqli_stmt_bind_param($stmt, "ssdsssi", $name, $description, $price, $status, $category, $uploaded_image_path, $menu_id);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt); // Tutup statement sebelum redirect
                mysqli_close($conn); // Tutup koneksi sebelum redirect
                header("Location: menu_management.php?message=" . urlencode("Menu berhasil diperbarui."));
                exit();
            } else {
                $message = '<p class="text-red-500">Gagal memperbarui menu: ' . htmlspecialchars(mysqli_error($conn)) . '</p>';
            }
            mysqli_stmt_close($stmt);
        } else {
            // Mode Tambah
            $stmt = mysqli_prepare($conn, "INSERT INTO menu (name, description, price, status, category, image_url) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssdsss", $name, $description, $price, $status, $category, $uploaded_image_path);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt); // Tutup statement sebelum redirect
                mysqli_close($conn); // Tutup koneksi sebelum redirect
                header("Location: menu_management.php?message=" . urlencode("Menu baru berhasil ditambahkan."));
                exit();
            } else {
                $message = '<p class="text-red-500">Gagal menambahkan menu: ' . htmlspecialchars(mysqli_error($conn)) . '</p>';
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Logika Hapus Menu
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $menu_id = $_GET['id'];

    mysqli_begin_transaction($conn); // Mulai Transaksi

    try {
        // Ambil path gambar sebelum menghapus record dari DB
        $stmt_get_image = mysqli_prepare($conn, "SELECT image_url FROM menu WHERE menu_id = ?");
        mysqli_stmt_bind_param($stmt_get_image, "i", $menu_id);
        mysqli_stmt_execute($stmt_get_image);
        $result_get_image = mysqli_stmt_get_result($stmt_get_image);
        $row_image = mysqli_fetch_assoc($result_get_image);
        $image_to_delete = $row_image['image_url'] ?? '';
        mysqli_stmt_close($stmt_get_image);

        // Hapus semua entri terkait di tabel 'order_items'
        // Jika Anda sudah setting ON DELETE CASCADE di database, baris ini bisa dihapus.
        // Jika belum atau tidak ingin mengandalkan cascade, biarkan baris ini.
        $stmt_delete_order_items = mysqli_prepare($conn, "DELETE FROM order_items WHERE menu_id = ?");
        mysqli_stmt_bind_param($stmt_delete_order_items, "i", $menu_id);
        mysqli_stmt_execute($stmt_delete_order_items);
        mysqli_stmt_close($stmt_delete_order_items);

        // Hapus menu dari tabel 'menu'
        $stmt = mysqli_prepare($conn, "DELETE FROM menu WHERE menu_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $menu_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        mysqli_commit($conn); // Commit Transaksi jika semua berhasil

        // Hapus file gambar fisik setelah berhasil menghapus dari DB (opsional)
        if (!empty($image_to_delete) && file_exists("../" . $image_to_delete)) {
            if (strpos($image_to_delete, 'default.jpg') === false && strpos($image_to_delete, 'default.png') === false) {
                unlink("../" . $image_to_delete);
            }
        }
        $message = '<p class="text-green-500">Menu berhasil dihapus.</p>';

    } catch (Exception $e) {
        mysqli_rollback($conn); // Rollback jika ada error
        $message = '<p class="text-red-500">Gagal menghapus menu: ' . htmlspecialchars($e->getMessage()) . '</p>';
    }
    mysqli_close($conn); // Tutup koneksi sebelum redirect
    header("Location: menu_management.php?message=" . urlencode(strip_tags($message))); // Redirect untuk menghindari resubmission form
    exit();
}

// Logika Ambil Data Menu untuk Edit (jika ada parameter id di URL)
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $menu_id = $_GET['id'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM menu WHERE menu_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $menu_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $edit_menu = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}

// Ambil semua menu dari database
// PERHATIKAN: Query ini harus ada setelah semua POST/GET logic agar $menus terisi dengan data terbaru
$result_all_menu = mysqli_query($conn, "SELECT * FROM menu ORDER BY name ASC");
if (mysqli_num_rows($result_all_menu) > 0) {
    while ($row = mysqli_fetch_assoc($result_all_menu)) {
        $menus[] = $row;
    }
}
// Menampilkan pesan setelah redirect
if (isset($_GET['message'])) {
    $message = '<p class="text-green-500">' . htmlspecialchars($_GET['message']) . '</p>';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Menu - RestoKU</title>
    <link rel="stylesheet" href="../assets/css/output.css">
</head>
<body class="bg-gray-100 flex flex-col min-h-screen">
    <header class="bg-orange-700 text-white p-4 shadow-md flex justify-between items-center">
        <h1 class="text-xl font-semibold">RestoKU - Manajemen Menu</h1>
        <nav>
            <a href="../dashboard.php" class="bg-orange-600 hover:bg-orange-800 text-white font-bold py-2 px-4 rounded">Kembali ke Dashboard</a>
            <a href="../logout.php" class="bg-gray-700 hover:bg-gray-800 text-white font-bold py-2 px-4 rounded ml-4">Logout</a>
        </nav>
    </header>

    <main class="container mx-auto p-6 flex-grow">
        <div class="bg-white p-6 rounded-lg shadow-md mb-6">
            <h2 class="text-2xl font-bold mb-4"><?php echo $edit_menu ? 'Edit' : 'Tambah'; ?> Menu</h2>
            <?php echo $message; ?>

            <form action="" method="POST" enctype="multipart/form-data">
                <?php if ($edit_menu): ?>
                    <input type="hidden" name="menu_id" value="<?php echo htmlspecialchars($edit_menu['menu_id']); ?>">
                    <input type="hidden" name="old_image_url" value="<?php echo htmlspecialchars($edit_menu['image_url'] ?? ''); ?>">
                <?php endif; ?>

                <div class="mb-4">
                    <label for="name" class="block text-gray-700 text-sm font-bold mb-2">Nama Menu:</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($edit_menu['name'] ?? ''); ?>" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" required>
                </div>
                <div class="mb-4">
                    <label for="description" class="block text-gray-700 text-sm font-bold mb-2">Deskripsi:</label>
                    <textarea id="description" name="description" rows="3" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"><?php echo htmlspecialchars($edit_menu['description'] ?? ''); ?></textarea>
                </div>
                <div class="mb-4">
                    <label for="price" class="block text-gray-700 text-sm font-bold mb-2">Harga:</label>
                    <input type="number" id="price" name="price" step="0.01" value="<?php echo htmlspecialchars($edit_menu['price'] ?? ''); ?>" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" required>
                </div>
                <div class="mb-4">
                    <label for="status" class="block text-gray-700 text-sm font-bold mb-2">Status Stok:</label>
                    <select id="status" name="status" class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" required>
                        <option value="ada" <?php echo ($edit_menu && $edit_menu['status'] == 'ada') ? 'selected' : ''; ?>>Ada</option>
                        <option value="habis" <?php echo ($edit_menu && $edit_menu['status'] == 'habis') ? 'selected' : ''; ?>>Habis</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="image_file" class="block text-gray-700 text-sm font-bold mb-2">Upload Gambar:</label>
                    <input type="file" id="image_file" name="image_file" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    <?php if ($edit_menu && !empty($edit_menu['image_url'])): ?>
                        <p class="text-sm text-gray-600 mt-2">Gambar saat ini:</p>
                        <img src="../<?php echo htmlspecialchars($edit_menu['image_url']); ?>" alt="Current Image" class="w-24 h-24 object-cover rounded-md mt-2">
                        <p class="text-xs text-gray-500 mt-1">Unggah file baru untuk mengganti gambar ini.</p>
                    <?php endif; ?>
                </div>
                <div class="mb-6">
                    <label for="category" class="block text-gray-700 text-sm font-bold mb-2">Kategori:</label>
                    <input type="text" id="category" name="category" value="<?php echo htmlspecialchars($edit_menu['category'] ?? ''); ?>" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                </div>

                <div class="flex items-center justify-between">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                        <?php echo $edit_menu ? 'Update Menu' : 'Tambah Menu'; ?>
                    </button>
                    <?php if ($edit_menu): ?>
                        <a href="menu_management.php" class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">Batal Edit</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="bg-white p-6 rounded-lg shadow-md">
            <h2 class="text-2xl font-bold mb-4">Daftar Menu</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full leading-normal">
                    <thead>
                        <tr>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Nama</th>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Deskripsi</th>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Harga</th>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Gambar</th>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Kategori</th>
                            <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($menus) > 0): ?>
                            <?php foreach ($menus as $menu): ?>
                                <tr>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars($menu['name']); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars($menu['description']); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm">Rp <?php echo number_format($menu['price'], 0, ',', '.'); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm">
                                        <span class="font-semibold <?php echo ($menu['status'] == 'ada' ? 'text-green-600' : 'text-red-600'); ?>">
                                            <?php echo htmlspecialchars(ucfirst($menu['status'])); ?>
                                        </span>
                                    </td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm">
                                        <?php if (!empty($menu['image_url'])): ?>
                                            <img src="../<?php echo htmlspecialchars($menu['image_url']); ?>" alt="Gambar Menu" class="w-16 h-16 object-cover rounded-md">
                                        <?php else: ?>
                                            Tidak Ada Gambar
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><?php echo htmlspecialchars($menu['category']); ?></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm whitespace-no-wrap">
                                        <a href="menu_management.php?action=edit&id=<?php echo htmlspecialchars($menu['menu_id']); ?>" class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</a>
                                        <a href="menu_management.php?action=delete&id=<?php echo htmlspecialchars($menu['menu_id']); ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus menu ini?');" class="text-red-600 hover:text-red-900">Hapus</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="px-5 py-5 border-b border-gray-200 bg-white text-sm text-center">Belum ada menu yang ditambahkan.</td>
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