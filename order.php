<?php
include 'includes/config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$route_id   = (int)($_GET['route_id'] ?? 0);
$passengers = (int)($_GET['passengers'] ?? 1);

/* Ambil data rute & bus */
$route = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT r.*, b.total_seats
    FROM routes r
    JOIN buses b ON r.bus_id = b.id
    WHERE r.id = '$route_id'
"));

if (!$route) {
    header("Location: search.php");
    exit();
}

/* Ambil kursi yang sudah dipesan */
$booked_seats = [];
$q = mysqli_query($conn,"
    SELECT p.seat_number
    FROM passengers p
    JOIN bookings b ON p.booking_id = b.id
    WHERE b.route_id = '$route_id' AND b.status != 'cancelled'
");
while ($r = mysqli_fetch_assoc($q)) {
    $booked_seats[] = $r['seat_number'];
}

/* Handle submit */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['order_data'] = [
        'route_id' => $route_id,
        'passengers' => $passengers,
        'selected_seats' => $_POST['selected_seats'],
        'passenger_data' => []
    ];

    for ($i = 1; $i <= $passengers; $i++) {
        $_SESSION['order_data']['passenger_data'][] = [
            'name' => $_POST["passenger_name_$i"],
            'age' => $_POST["passenger_age_$i"],
            'gender' => $_POST["passenger_gender_$i"],
            'seat_number' => $_POST['selected_seats'][$i - 1]
        ];
    }

    header("Location: order_submit.php");
    exit();
}

include 'includes/header.php';
?>

<!-- ================= HTML ================= -->

<div class="container">

<h2>Pilih Kursi</h2>

<form method="POST" id="orderForm">

<div class="seats">
<?php
for ($i = 1; $i <= $route['total_seats']; $i++) {
    $class = in_array($i, $booked_seats) ? 'seat booked' : 'seat available';
    echo "<button type='button' class='$class' data-seat='$i'>$i</button>";
}
?>
</div>

<div id="hiddenSeats"></div>

<hr>

<h3>Data Penumpang</h3>

<?php for ($i = 1; $i <= $passengers; $i++): ?>
<div class="passenger">
    <h4>Penumpang <?= $i ?></h4>
    <input type="text" name="passenger_name_<?= $i ?>" placeholder="Nama" required>
    <input type="number" name="passenger_age_<?= $i ?>" placeholder="Usia" required>
    <select name="passenger_gender_<?= $i ?>" required>
        <option value="">Jenis Kelamin</option>
        <option value="Male">Laki-laki</option>
        <option value="Female">Perempuan</option>
    </select>
</div>
<?php endfor; ?>

<!-- ================= RINGKASAN ================= -->

<div class="summary">
<h3>Ringkasan Pemesanan</h3>
<p><b>Jumlah Penumpang:</b> <?= $passengers ?></p>
<p><b>Kursi Dipilih:</b> <span id="summarySeats">-</span></p>

<table>
<thead>
<tr>
    <th>No</th>
    <th>Nama</th>
    <th>Usia</th>
    <th>Gender</th>
    <th>Kursi</th>
</tr>
</thead>
<tbody id="summaryPassengers"></tbody>
</table>
</div>

<br>
<button type="submit" class="submit" id="submitBtn" disabled>Lanjutkan</button>

</form>
</div>

<!-- ================= CSS ================= -->

<style>
body {
    background:#f4f6f8;
    font-family:Arial, sans-serif;
}
.container {
    max-width:1000px;
    margin:auto;
}
.seats {
    margin-bottom:15px;
}
.seat {
    width:45px;
    height:45px;
    margin:5px;
    border:none;
    border-radius:6px;
    font-weight:bold;
    cursor:pointer;
}
.available {
    background:#2ecc71;
    color:white;
}
.selected {
    background:#3498db !important;
    color:white;
}
.booked {
    background:#e74c3c;
    color:white;
    cursor:not-allowed;
}
.passenger {
    background:white;
    padding:10px;
    margin-bottom:10px;
    border-radius:6px;
}
input, select {
    width:100%;
    padding:8px;
    margin-bottom:8px;
}
.summary {
    background:white;
    padding:15px;
    border-radius:8px;
}
table {
    width:100%;
    border-collapse:collapse;
}
th, td {
    border:1px solid #ccc;
    padding:6px;
    text-align:center;
}
.submit {
    background:#3498db;
    color:white;
    padding:12px 30px;
    border:none;
    border-radius:6px;
    cursor:pointer;
}
.submit:disabled {
    background:#aaa;
    cursor:not-allowed;
}
</style>

<!-- ================= JAVASCRIPT ================= -->

<script>
const maxSeats = <?= $passengers ?>;
let selectedSeats = [];

const summarySeats = document.getElementById('summarySeats');
const summaryPassengers = document.getElementById('summaryPassengers');
const submitBtn = document.getElementById('submitBtn');

document.querySelectorAll('.seat.available').forEach(btn => {
    btn.addEventListener('click', () => {
        const seat = btn.dataset.seat;

        if (btn.classList.contains('selected')) {
            btn.classList.remove('selected');
            selectedSeats = selectedSeats.filter(s => s !== seat);
        } else {
            if (selectedSeats.length >= maxSeats) {
                alert('Jumlah kursi melebihi jumlah penumpang');
                return;
            }
            btn.classList.add('selected');
            selectedSeats.push(seat);
        }
        update();
    });
});

function update() {
    document.getElementById('hiddenSeats').innerHTML =
        selectedSeats.map(s => `<input type="hidden" name="selected_seats[]" value="${s}">`).join('');

    summarySeats.textContent = selectedSeats.length ? selectedSeats.join(', ') : '-';

    summaryPassengers.innerHTML = '';
    for (let i = 1; i <= maxSeats; i++) {
        const name = document.querySelector(`[name=passenger_name_${i}]`).value || '';
        const age = document.querySelector(`[name=passenger_age_${i}]`).value || '';
        const gender = document.querySelector(`[name=passenger_gender_${i}]`).value || '';
        const seat = selectedSeats[i - 1] ?? '';

        summaryPassengers.innerHTML += `
        <tr>
            <td>${i}</td>
            <td>${name}</td>
            <td>${age}</td>
            <td>${gender}</td>
            <td>${seat}</td>
        </tr>`;
    }

    submitBtn.disabled = selectedSeats.length !== maxSeats;
}

document.querySelectorAll('input, select').forEach(el => {
    el.addEventListener('input', update);
});
</script>

<?php include 'includes/footer.php'; ?>
