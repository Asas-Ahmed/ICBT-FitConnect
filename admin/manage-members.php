<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/db.php'; // Proper PDO config with error logging
include('../includes/session-check.php');
checkRole(['admin']); // Only admins allowed

try {
    $stmt = $pdo->query("SELECT * FROM users WHERE role = 'member'");
    $members = $stmt->fetchAll();

    $stmt = $pdo->query("SELECT user_id, name AS full_name FROM users WHERE role = 'trainer'");
    $trainers = $stmt->fetchAll();

    $stmt = $pdo->query("
        SELECT tm.member_id, tm.trainer_id, u1.name AS member_name, u2.name AS trainer_name
        FROM trainer_members tm
        JOIN users u1 ON tm.member_id = u1.user_id
        JOIN users u2 ON tm.trainer_id = u2.user_id
    ");
    $assignments = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("[" . date('Y-m-d H:i:s') . "] MANAGE MEMBERS ERROR: " . $e->getMessage() . PHP_EOL, 3, ERROR_LOG_FILE);
    die("Error loading data: " . $e->getMessage()); // Display the error message
}

// Handle edit and delete requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['edit'])) {
        // Handle edit
        $memberId = $_POST['member_id'];
        $name = $_POST['name'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];

        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone_number = ? WHERE user_id = ?");
        $stmt->execute([$name, $email, $phone, $memberId]);
        header("Location: " . $_SERVER['PHP_SELF']); // Redirect to the same page
        exit;
    } elseif (isset($_POST['delete'])) {
        // Handle delete
        $memberId = $_POST['member_id'];

        $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->execute([$memberId]);
        header("Location: " . $_SERVER['PHP_SELF']); // Redirect to the same page
        exit;
    }
}
?>

<?php include('../includes/header.php'); ?>
    <link href="<?php echo BASE_URL; ?>assets/css/admin/manage-members.css" rel="stylesheet">
    <title>Manage Members | Admin</title>
</head>

<body>
    <?php include('../includes/loader.php'); ?>

    <!-- Navbar -->
    <?php include('../includes/navbar.php'); ?>
    
    <div class="page-wrapper">
        <div class="sidenav" id="admin_sidenav">
        <!-- Admin Dashboard Links -->
            <div class="admin-links">
                <a href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a href="manage-members.php">
                    <i class="fas fa-user-friends"></i>
                    <span>Manage Members</span>
                </a>
                <a href="manage-trainers.php">
                    <i class="fas fa-user-tie"></i>
                    <span>Manage Trainers</span>
                </a>
                <a href="manage-classes.php">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Manage Classes</span>
                </a>
                <a href="manage-attendance.php">
                    <i class="fas fa-clipboard-check"></i>
                    <span>Attendance Records</span>
                </a>
                <a href="manage-subscriptions.php">
                    <i class="fas fa-id-card-alt"></i>
                    <span>Subscriptions</span>
                </a>
                <a href="manage-payments.php">
                    <i class="fas fa-credit-card"></i>
                    <span>Payments</span>
                </a>
                <a href="manage-store.php">
                    <i class="fas fa-store"></i>
                    <span>Store</span>
                </a>
                <a href="../auth/logout.php" onclick="return confirm('Are you sure you want to log out?');">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>

        <main>
            <h1>Manage Members</h1>

            <section>
                <h2>Members List</h2>
                <?php if (!empty($members)): ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Joined Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($members as $member): ?>
                            <tr>
                                <td><?= htmlspecialchars($member['name']) ?></td>
                                <td><?= htmlspecialchars($member['email']) ?></td>
                                <td><?= htmlspecialchars($member['phone_number']) ?></td>
                                <td><?= htmlspecialchars($member['created_at']) ?></td>
                                <td class="action-btns">
                                    <button onclick="toggleEditForm(<?= $member['user_id'] ?>)">Edit</button>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this member?');">
                                        <input type="hidden" name="member_id" value="<?= $member['user_id'] ?>">
                                        <button type="submit" name="delete" style="background-color:#e74c3c;">Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <tr id="edit-form-<?= $member['user_id'] ?>" class="edit-form">
                                <td colspan="5">
                                    <form method="POST">
                                        <input type="hidden" name="member_id" value="<?= $member['user_id'] ?>">
                                        <input type="text" name="name" value="<?= htmlspecialchars($member['name']) ?>" required>
                                        <input type="email" name="email" value="<?= htmlspecialchars($member['email']) ?>" required>
                                        <input type="text" name="phone" value="<?= htmlspecialchars($member['phone_number']) ?>" required>
                                        <button type="submit" name="edit">Save</button>
                                        <button type="button" onclick="toggleEditForm(<?= $member['user_id'] ?>)">Cancel</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p>No members found.</p>
                <?php endif; ?>
            </section>

            <section>
                <h2>Trainer Assignments</h2>
                <?php if (!empty($assignments)): ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Trainer</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assignments as $assign): ?>
                            <tr>
                                <td><?= htmlspecialchars($assign['member_name']) ?></td>
                                <td><?= htmlspecialchars($assign['trainer_name']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p>No trainer assignments found.</p>
                <?php endif; ?>
            </section>
        </main>

        <!-- Back to top button -->
        <?php include('../includes/back-to-top.php'); ?>
    </div>

    <!-- Include scripts -->
    <script src="../assets/js/loader.js"></script>
    <script src="../assets/js/navbar.js"></script>
    <script src="../assets/js/back-to-top.js"></script>

    <!-- Lenis Smooth Scrolling -->
    <script type="module">
        import Lenis from 'https://unpkg.com/lenis@1.1.13/dist/lenis.mjs';

        const lenis = new Lenis();

        function raf(time) {
            lenis.raf(time);
            requestAnimationFrame(raf);
        }

        requestAnimationFrame(raf);
    </script>

    <!-- Force Navbar to be scrolled on page load -->
    <script>
    document.addEventListener("DOMContentLoaded", function () {
        document.querySelector(".navbar")?.classList.add("scrolled");

        // Prevent any scroll-based logic from removing it
        window.addEventListener('scroll', function(e) {
        document.querySelector(".navbar")?.classList.add("scrolled");
        });
    });
    </script>

    <!-- Prevent body scroll when mouse is over sidenav (including scrollbar) -->
    <script>
        const sidenav = document.getElementById('admin_sidenav');

        document.addEventListener('wheel', function(e) {
            // Check if mouse is over sidenav or its scrollbar
            if (e.target === sidenav || sidenav.contains(e.target)) {
                const atTop = sidenav.scrollTop === 0;
                const atBottom = Math.abs(sidenav.scrollHeight - sidenav.scrollTop - sidenav.clientHeight) < 1;
                if (
                    (e.deltaY < 0 && atTop) ||
                    (e.deltaY > 0 && atBottom)
                ) {
                    // Let the event bubble to allow body scroll
                    return;
                }
                // Prevent body scroll, scroll only sidenav
                sidenav.scrollTop += e.deltaY;
                e.preventDefault();
            }
        }, { passive: false });
    </script>

    <!-- Force reload on back/forward navigation -->
    <script>
        window.addEventListener('pageshow', function(event) {
            if (event.persisted || (window.performance && window.performance.getEntriesByType('navigation')[0].type === 'back_forward')) {
            window.location.reload();
            }
        });
    </script>

    <script>
        function toggleEditForm(memberId) {
            const form = document.getElementById('edit-form-' + memberId);
            if (form.style.display === 'table-row') {
                form.style.display = 'none';
            } else {
                form.style.display = 'table-row';
                form.classList.add('fade-in');
            }
        }
    </script>
</body>
</html>
