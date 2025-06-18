<?php
session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "fitconnect_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize messages
$success = $error = "";

// Handle add/edit trainer
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING);
    $specialty = filter_input(INPUT_POST, 'specialty', FILTER_SANITIZE_STRING);
    $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING);

    if ($name && filter_var($email, FILTER_VALIDATE_EMAIL) && preg_match("/^[0-9]{10}$/", $phone) && in_array($status, ['active', 'inactive'])) {
        $conn->begin_transaction();
        try {
            if ($_POST['action'] == 'add') {
                $stmt = $conn->prepare("INSERT INTO trainer (name, email, phone, specialty, status) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssss", $name, $email, $phone, $specialty, $status);
                $stmt->execute();
                $stmt->close();
                $success = "Trainer added successfully!";
            } elseif ($_POST['action'] == 'edit' && isset($_POST['trainer_id'])) {
                $trainer_id = filter_input(INPUT_POST, 'trainer_id', FILTER_SANITIZE_NUMBER_INT);
                $stmt = $conn->prepare("UPDATE trainer SET name = ?, email = ?, phone = ?, specialty = ?, status = ? WHERE trainer_id = ?");
                $stmt->bind_param("sssssi", $name, $email, $phone, $specialty, $status, $trainer_id);
                $stmt->execute();
                $stmt->close();
                $success = "Trainer updated successfully!";
            }
            $conn->commit();
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Error: " . $e->getMessage();
        }
    } else {
        $error = "Please provide valid input for all required fields.";
    }
}

// Handle delete trainer
if (isset($_GET['delete_id'])) {
    $delete_id = filter_input(INPUT_GET, 'delete_id', FILTER_SANITIZE_NUMBER_INT);
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("DELETE FROM trainer WHERE trainer_id = ?");
        $stmt->bind_param("i", $delete_id);
        $stmt->execute();
        $stmt->close();
        $conn->commit();
        $success = "Trainer deleted successfully!";
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error deleting trainer: " . $e->getMessage();
    }
}

// Fetch all trainers
$result = $conn->query("SELECT * FROM trainer ORDER BY trainer_id DESC");
if (!$result) {
    die("Query Failed: " . $conn->error);
}
$trainers = $result->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Trainers - ICBT FitConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 p-6">
    <div class="max-w-4xl mx-auto">
        <h1 class="text-3xl font-bold mb-6">Trainer Management</h1>

        <?php if ($success): ?>
            <div class="bg-green-100 text-green-800 p-4 rounded mb-4"> <?= htmlspecialchars($success) ?> </div>
        <?php elseif ($error): ?>
            <div class="bg-red-100 text-red-800 p-4 rounded mb-4"> <?= htmlspecialchars($error) ?> </div>
        <?php endif; ?>

        <form method="POST" class="bg-white p-6 rounded shadow mb-6">
            <input type="hidden" name="action" value="add">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <input type="text" name="name" placeholder="Full Name" class="border p-2 rounded" required>
                <input type="email" name="email" placeholder="Email" class="border p-2 rounded" required>
                <input type="text" name="phone" placeholder="Phone (10 digits)" pattern="[0-9]{10}" class="border p-2 rounded" required>
                <input type="text" name="specialty" placeholder="Specialty" class="border p-2 rounded" required>
                <select name="status" class="border p-2 rounded">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <button type="submit" class="mt-4 px-4 py-2 bg-blue-600 text-white rounded">Add Trainer</button>
        </form>

        <table class="w-full bg-white rounded shadow overflow-hidden">
            <thead class="bg-gray-200">
                <tr>
                    <th class="text-left p-3">Name</th>
                    <th class="text-left p-3">Email</th>
                    <th class="text-left p-3">Phone</th>
                    <th class="text-left p-3">Specialty</th>
                    <th class="text-left p-3">Status</th>
                    <th class="text-left p-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($trainers as $trainer): ?>
                <tr class="border-t">
                    <td class="p-3"><?= htmlspecialchars($trainer['name']) ?></td>
                    <td class="p-3"><?= htmlspecialchars($trainer['email']) ?></td>
                    <td class="p-3"><?= htmlspecialchars($trainer['phone']) ?></td>
                    <td class="p-3"><?= htmlspecialchars($trainer['specialty']) ?></td>
                    <td class="p-3"><?= htmlspecialchars($trainer['status']) ?></td>
                    <td class="p-3">
                        <a href="?delete_id=<?= $trainer['trainer_id'] ?>" class="text-red-600 hover:underline" onclick="return confirm('Delete this trainer?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>