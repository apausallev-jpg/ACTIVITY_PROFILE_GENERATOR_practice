<?php
session_start();
require "pdo.php";

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

// Handle delete
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_id'])) {
    $delete_id = (int)$_POST['delete_id'];

    // First get the photo path so we can delete the file too
    $stmt = $pdo->prepare("SELECT photo FROM profiles WHERE id = :id AND user_id = :user_id");
    $stmt->execute(['id' => $delete_id, 'user_id' => $_SESSION['user_id']]);
    $row = $stmt->fetch();

    if ($row) {
        // Delete photo file from server if it exists
        if (!empty($row['photo']) && file_exists($row['photo'])) {
            unlink($row['photo']);
        }

        // Delete from database
        $stmt = $pdo->prepare("DELETE FROM profiles WHERE id = :id AND user_id = :user_id");
        $stmt->execute(['id' => $delete_id, 'user_id' => $_SESSION['user_id']]);
    }

    header("Location: dashboard.php");
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM profiles WHERE user_id = :user_id ORDER BY created_at DESC");
$stmt->execute(['user_id' => $_SESSION['user_id']]);
$profiles = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f9;
            padding: 30px;
        }
        .container { width: 750px; margin: auto; }
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0px 0px 10px #ccc;
            margin-bottom: 25px;
        }
        .topbar h2 { margin: 0; }
        .topbar div a {
            padding: 8px 15px;
            color: white;
            border-radius: 5px;
            text-decoration: none;
            margin-left: 10px;
        }
        .btn-new    { background-color: #007bff; }
        .btn-logout { background-color: #dc3545; }

        .profile-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0px 0px 10px #ccc;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 20px;
            position: relative;
        }
        .photo-wrap img {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #007bff;
            flex-shrink: 0;
        }
        .no-photo {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 38px;
            flex-shrink: 0;
        }
        .info { flex: 1; }
        .info h3 { margin: 0 0 6px; }
        .info p  { margin: 4px 0; font-size: 14px; }
        .minor { color: red; }
        .adult { color: green; }

        /* Delete button */
        .btn-delete {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 8px 14px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 13px;
            align-self: flex-start;
            flex-shrink: 0;
        }
        .btn-delete:hover { background-color: #b02a37; }

        /* Confirm modal */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            justify-content: center;
            align-items: center;
        }
        .modal-overlay.active { display: flex; }
        .modal {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.3);
            text-align: center;
            width: 320px;
        }
        .modal h3 { margin-top: 0; }
        .modal p  { color: #555; }
        .modal-buttons { display: flex; gap: 10px; justify-content: center; margin-top: 20px; }
        .modal-buttons button {
            padding: 9px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }
        .btn-confirm { background-color: #dc3545; color: white; }
        .btn-confirm:hover { background-color: #b02a37; }
        .btn-cancel  { background-color: #6c757d; color: white; }
        .btn-cancel:hover { background-color: #555; }

        .empty-msg { color: #888; }
        .empty-msg a { color: #007bff; text-decoration: none; }
    </style>
</head>
<body>

<div class="container">

    <div class="topbar">
        <h2>Welcome, <?php echo htmlspecialchars($_SESSION['user']); ?>!</h2>
        <div>
            <a href="profile.php" class="btn-new">+ New Profile</a>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </div>

    <h3>Your Saved Profiles (<?php echo count($profiles); ?>)</h3>

    <?php if (empty($profiles)): ?>
        <p class="empty-msg">No profiles yet. <a href="profile.php">Create one!</a></p>
    <?php else: ?>
        <?php foreach ($profiles as $p): ?>
            <div class="profile-card">

                <div class="photo-wrap">
                    <?php if (!empty($p['photo']) && file_exists($p['photo'])): ?>
                        <img src="<?php echo htmlspecialchars($p['photo']); ?>" alt="Photo">
                    <?php else: ?>
                        <div class="no-photo">👤</div>
                    <?php endif; ?>
                </div>

                <div class="info">
                    <h3><?php echo htmlspecialchars($p['fullname']); ?></h3>
                    <p><strong>Age:</strong> <?php echo $p['age']; ?>
                        — <span class="<?php echo $p['age'] < 18 ? 'minor' : 'adult'; ?>">
                            <?php echo $p['age'] < 18 ? 'Minor' : 'Adult'; ?> Student
                        </span>
                    </p>
                    <p><strong>Course:</strong> <?php echo htmlspecialchars($p['course']); ?></p>
                    <p><strong>Favorite Language:</strong> <?php echo htmlspecialchars($p['favorite_language']); ?></p>
                    <p><strong>Bio:</strong> <?php echo htmlspecialchars($p['bio']); ?></p>
                    <p><small style="color:#aaa;">Created: <?php echo $p['created_at']; ?></small></p>
                </div>

                <!-- Delete button triggers modal -->
                <button class="btn-delete" onclick="confirmDelete(<?php echo $p['id']; ?>, '<?php echo htmlspecialchars($p['fullname'], ENT_QUOTES); ?>')">
                    🗑 Delete
                </button>

            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</div>

<!-- Confirmation Modal -->
<div class="modal-overlay" id="modalOverlay">
    <div class="modal">
        <h3>Delete Profile</h3>
        <p>Are you sure you want to delete <strong id="modalName"></strong>'s profile? This cannot be undone.</p>
        <div class="modal-buttons">
            <form method="POST" id="deleteForm">
                <input type="hidden" name="delete_id" id="deleteId">
                <div style="display:flex;gap:10px;">
                    <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn-confirm">Yes, Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function confirmDelete(id, name) {
    document.getElementById("deleteId").value = id;
    document.getElementById("modalName").textContent = name;
    document.getElementById("modalOverlay").classList.add("active");
}

function closeModal() {
    document.getElementById("modalOverlay").classList.remove("active");
}

// Close modal if clicking outside
document.getElementById("modalOverlay").addEventListener("click", function(e) {
    if (e.target === this) closeModal();
});
</script>

</body>
</html>