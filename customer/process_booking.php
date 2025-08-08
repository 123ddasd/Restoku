<?php
include '../includes/db_connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $customer_name = $_POST['customer_name'];
    $customer_phone = $_POST['customer_phone'];
    $booking_date = $_POST['booking_date'];
    $booking_time = $_POST['booking_time'];
    $number_of_people = $_POST['number_of_people'];

    // Validasi sederhana (bisa diperluas)
    if (empty($customer_name) || empty($customer_phone) || empty($booking_date) || empty($booking_time) || empty($number_of_people)) {
        header("Location: booking.php?status=error&message=Semua_field_harus_diisi");
        exit();
    }

    // Hindari SQL Injection dengan prepared statements (meskipun prosedural)
    $stmt = mysqli_prepare($conn, "INSERT INTO bookings (customer_name, customer_phone, booking_date, booking_time, number_of_people) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssssi", $customer_name, $customer_phone, $booking_date, $booking_time, $number_of_people);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: booking.php?status=success");
    } else {
        header("Location: booking.php?status=error");
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
} else {
    header("Location: booking.php");
    exit();
}
?>