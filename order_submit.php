<?php
include 'includes/config.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Location: search.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get form data
$route_id = sanitize($_POST['route_id']);
$passengers = intval($_POST['passengers']);
$total_price = floatval($_POST['total_price']);
$contact_name = sanitize($_POST['contact_name']);
$contact_email = sanitize($_POST['contact_email']);
$contact_phone = sanitize($_POST['contact_phone']);
$payment_method = sanitize($_POST['payment_method']);
$special_request = sanitize($_POST['special_request'] ?? '');
$selected_seats = explode(',', sanitize($_POST['selected_seats']));

// Get route details
$route_query = "SELECT * FROM routes WHERE id = '$route_id'";
$route_result = mysqli_query($conn, $route_query);
$route = mysqli_fetch_assoc($route_result);

// Start transaction
mysqli_begin_transaction($conn);

try {
    // Generate booking number
    $booking_number = 'BK' . date('Ymd') . strtoupper(substr(uniqid(), -6));
    
    // Insert booking
    $booking_query = "INSERT INTO bookings (booking_number, user_id, route_id, seats_booked, 
                          total_amount, contact_name, contact_email, contact_phone, 
                          payment_method, special_request, status, payment_status) 
                      VALUES ('$booking_number', '$user_id', '$route_id', '$passengers', 
                          '$total_price', '$contact_name', '$contact_email', '$contact_phone',
                          '$payment_method', '$special_request', 'confirmed', 'pending')";
    
    if (!mysqli_query($conn, $booking_query)) {
        throw new Exception('Gagal membuat pemesanan: ' . mysqli_error($conn));
    }
    
    $booking_id = mysqli_insert_id($conn);
    
    // Insert passengers
    $passenger_names = $_POST['passenger_name'];
    $passenger_ages = $_POST['passenger_age'];
    $passenger_genders = $_POST['passenger_gender'];
    $passenger_ids = $_POST['passenger_id'] ?? array_fill(0, $passengers, '');
    $passenger_seats = $_POST['passenger_seat'];
    
    for ($i = 0; $i < $passengers; $i++) {
        $name = sanitize($passenger_names[$i]);
        $age = intval($passenger_ages[$i]);
        $gender = sanitize($passenger_genders[$i]);
        $id_number = sanitize($passenger_ids[$i]);
        $seat = sanitize($passenger_seats[$i]);
        
        $passenger_query = "INSERT INTO passengers (booking_id, name, age, gender, id_number, seat_number)
                           VALUES ('$booking_id', '$name', '$age', '$gender', '$id_number', '$seat')";
        
        if (!mysqli_query($conn, $passenger_query)) {
            throw new Exception('Gagal menambah penumpang: ' . mysqli_error($conn));
        }
    }
    
    // Update available seats
    $update_seats_query = "UPDATE routes SET available_seats = available_seats - $passengers 
                          WHERE id = '$route_id' AND available_seats >= $passengers";
    
    if (!mysqli_query($conn, $update_seats_query)) {
        throw new Exception('Kursi tidak tersedia');
    }
    
    // Commit transaction
    mysqli_commit($conn);
    
    // Set session for success page
    $_SESSION['booking_id'] = $booking_id;
    $_SESSION['booking_number'] = $booking_number;
    
    // Redirect to success page
    header('Location: order_success.php');
    exit();
    
} catch (Exception $e) {
    // Rollback transaction on error
    mysqli_rollback($conn);
    
    $_SESSION['message'] = $e->getMessage();
    $_SESSION['message_type'] = 'error';
    header('Location: order.php?route_id=' . $route_id . '&passengers=' . $passengers);
    exit();
}
?>