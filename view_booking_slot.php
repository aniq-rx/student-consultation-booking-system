<?php
session_start();

require_once __DIR__ . "/config/db.php";

$sql = "SELECT consultation_booking.booking_id, consultation_slot.slot_date, consultation_slot.start_time, consultation_slot.end_time, consultation_slot.status
        FROM consultation_slot
        JOIN student ON consultation_slot.matric_no = student.matric_no
        JOIN consultation_booking ON consultation_slot.slot_id = consultation_booking.slot_id
        ORDER BY consultation_slot.slot_date ASC, consultation_slot.start_time ASC";
$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Booking Slots</title>
	<style>
		body { font-family: Arial, sans-serif; margin: 24px; }
		table { width: 100%; border-collapse: collapse; }
		th, td { border: 1px solid #ccc; padding: 10px; text-align: left; }
		th { background: #f2f2f2; }
	</style>
</head>
<body>
	<h1>Booking Slots</h1>
	<table border="1">
    <tr>
        <th>Slot ID</th>
        <th>Date</th>
        <th>Time</th>
        <th>Status</th>
    </tr>
    <?php while($row = $result->fetch_assoc()): ?>
    <tr>
        <td><?= htmlspecialchars($row['slot_id']) ?></td>
        <td><?= htmlspecialchars($row['slot_date']) ?></td>
        <td><?= htmlspecialchars($row['start_time']) ?> - <?= htmlspecialchars($row['end_time']) ?></td>
        <td><?= htmlspecialchars($row['status']) ?></td>
    </tr>
    <?php endwhile; ?>
</table>
</body>
</html>
