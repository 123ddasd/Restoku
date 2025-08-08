<?php
session_start();
include 'includes/db_connect.php';

$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = mysqli_prepare($conn, "SELECT user_id, username, password, role FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);
        if ($password == $user['password']) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = $user['role'];
            header("Location: dashboard.php");
            exit();
        } else {
            $error_message = "Username atau password salah.";
        }
    } else {
        $error_message = "Username atau password salah.";
    }
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - RestoKU</title>
    <link href="assets/css/output.css" rel="stylesheet">
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-sm text-center">
        <h2 class="text-2xl font-semibold text-gray-800 mb-6">Login RestoKU</h2>
        <form action="login.php" method="POST" class="space-y-4 text-left">
            <div>
                <label for="username" class="block text-sm font-medium text-gray-600">Username</label>
                <input type="text" id="username" name="username" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-brown-500">
            </div>

<div class="relative mb-4">
  <label for="password" class="block text-sm font-medium text-gray-600">Password</label>
  <input type="password" id="password" name="password" required
    class="mt-1 block w-full px-4 py-2 pr-10 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-brown-500">

  <button type="button" onclick="togglePassword()"
    class="absolute top-1/2 right-3 -translate-y-1/2 transform text-gray-500">
    
    <!-- Eye icon -->
    <svg id="eye" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 block mt-5" fill="none" viewBox="0 0 24 24"
      stroke="currentColor" stroke-width="2">
      <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
      <path stroke-linecap="round" stroke-linejoin="round"
        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
    </svg>

    <!-- Eye-off icon -->
    <svg id="eye-off" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 hidden mt-5" fill="none" viewBox="0 0 24 24"
      stroke="currentColor" stroke-width="2">
      <path stroke-linecap="round" stroke-linejoin="round"
        d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.27-2.943-9.543-7a10.056 10.056 0 012.501-4.144M6.219 6.219A9.96 9.96 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.956 9.956 0 01-4.242 5.004M3 3l18 18" />
    </svg>
  </button>
</div>



            <button type="submit" class="w-full bg-green-500 text-white py-2 px-4 rounded hover:bg-green-900 transition">Login</button>
        </form>

        <?php if ($error_message): ?>
            <p class="text-red-500 text-sm mt-4"><?php echo htmlspecialchars($error_message); ?></p>
        <?php endif; ?>
    </div>
    <script>
  function togglePassword() {
    const passwordInput = document.getElementById('password');
    const eye = document.getElementById('eye');
    const eyeOff = document.getElementById('eye-off');

    const isPassword = passwordInput.type === 'password';
    passwordInput.type = isPassword ? 'text' : 'password';

    eye.classList.toggle('hidden', !isPassword);
    eyeOff.classList.toggle('hidden', isPassword);
  }
</script>

</body>
</html>
