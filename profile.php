<?php
session_start();
require "pdo.php";

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$languages = ["PHP", "JavaScript", "Python", "Java", "C++"];

$profileCreated = false;
$error = "";
$fullname = $age = $course = $favorite = $bio = "";
$photo_path = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $fullname = htmlspecialchars(trim($_POST['fullname']));
    $age      = htmlspecialchars(trim($_POST['age']));
    $course   = htmlspecialchars(trim($_POST['course']));
    $favorite = htmlspecialchars(trim($_POST['favorite']));
    $bio      = htmlspecialchars(trim($_POST['bio']));

    if (empty($fullname) || empty($age) || empty($course) || empty($bio)) {
        $error = "Please complete all fields.";
    } elseif (!is_numeric($age) || $age < 1 || $age > 120) {
        $error = "Please enter a valid age.";
    } else {

        // Handle photo upload
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {

            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $file_type     = $_FILES['photo']['type'];
            $file_size     = $_FILES['photo']['size'];
            $max_size      = 2 * 1024 * 1024; // 2MB

            if (!in_array($file_type, $allowed_types)) {
                $error = "Only JPG, PNG, GIF, and WEBP images are allowed.";
            } elseif ($file_size > $max_size) {
                $error = "Image must be under 2MB.";
            } else {
                $upload_dir = "uploads/";
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                $ext      = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                $filename = uniqid("profile_", true) . "." . $ext;
                $dest     = $upload_dir . $filename;

                if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
                    $photo_path = $dest;
                } else {
                    $error = "Failed to upload image. Check folder permissions.";
                }
            }
        }

        if (empty($error)) {
            $stmt = $pdo->prepare("
                INSERT INTO profiles (user_id, fullname, age, course, favorite_language, bio, photo)
                VALUES (:user_id, :fullname, :age, :course, :favorite_language, :bio, :photo)
            ");
            $stmt->execute([
                'user_id'           => $_SESSION['user_id'],
                'fullname'          => $fullname,
                'age'               => (int)$age,
                'course'            => $course,
                'favorite_language' => $favorite,
                'bio'               => $bio,
                'photo'             => $photo_path,
            ]);
            $profileCreated = true;
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Profile Generator</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f9;
            padding: 30px;
        }
        .container { width: 520px; margin: auto; }
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .topbar a {
            padding: 8px 15px;
            background-color: #6c757d;
            color: white;
            border-radius: 5px;
            text-decoration: none;
        }
        form {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0px 0px 10px #ccc;
        }
        input, select, textarea {
            width: 100%;
            padding: 8px;
            margin-top: 5px;
            margin-bottom: 15px;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        button {
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 15px;
            width: 100%;
        }
        button:hover { background-color: #0056b3; }

        /* Photo upload */
        .photo-upload-area {
            border: 2px dashed #ccc;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            margin-top: 5px;
            margin-bottom: 15px;
            background: #fafafa;
            transition: border-color 0.2s;
        }
        .photo-upload-area:hover { border-color: #007bff; background: #f0f7ff; }
        .photo-upload-area input[type="file"] { display: none; }
        .upload-icon { font-size: 40px; color: #aaa; }
        .upload-hint { color: #888; font-size: 13px; margin: 4px 0; }
        #previewImg {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            margin: 10px auto;
            display: none;
            border: 3px solid #007bff;
        }

        /* Profile card */
        .profile-card {
            margin-top: 30px;
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0px 0px 10px #ccc;
            text-align: center;
        }
        .profile-card .profile-photo {
            width: 130px;
            height: 130px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #007bff;
            margin-bottom: 15px;
        }
        .avatar-placeholder {
            width: 130px;
            height: 130px;
            border-radius: 50%;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 55px;
            margin: 0 auto 15px;
        }
        .profile-card p { text-align: left; margin: 7px 0; }
        .minor { color: red; }
        .adult { color: green; }
        .error   { color: red;   background: #fff0f0; padding: 10px; border-radius: 5px; margin-bottom: 15px; }
        .success { color: green; background: #f0fff4; padding: 10px; border-radius: 5px; margin-bottom: 15px; }
    </style>
</head>
<body>

<div class="container">

    <div class="topbar">
        <h2>Student Profile Generator</h2>
        <a href="dashboard.php">← Dashboard</a>
    </div>

    <?php if (!empty($error)): ?>
        <p class="error">⚠️ <?php echo $error; ?></p>
    <?php endif; ?>

    <?php if ($profileCreated): ?>
        <p class="success">✅ Profile saved successfully!</p>
    <?php endif; ?>

    <form id="profileForm" method="POST" enctype="multipart/form-data">

        <label>Profile Photo <span style="color:#aaa;font-size:12px;">(optional · max 2MB · JPG/PNG/GIF/WEBP)</span></label>
        <div class="photo-upload-area" onclick="document.getElementById('photo').click()">
            <input type="file" id="photo" name="photo" accept="image/*">
            <div id="uploadPrompt">
                <div class="upload-icon">📷</div>
                <p class="upload-hint">Click to choose a photo from your computer</p>
            </div>
            <img id="previewImg" src="" alt="Preview">
            <p id="fileName" style="color:#555;font-size:13px;margin:5px 0 0;"></p>
        </div>

        <label>Full Name:</label>
        <input type="text" id="fullname" name="fullname" value="<?php echo $fullname; ?>" placeholder="Enter your full name">

        <label>Age:</label>
        <input type="number" id="age" name="age" value="<?php echo $age; ?>" placeholder="Enter your age" min="1" max="120">

        <label>Course:</label>
        <input type="text" id="course" name="course" value="<?php echo $course; ?>" placeholder="e.g. BSIT, BSCS">

        <label>Favorite Programming Language:</label>
        <select id="favorite" name="favorite">
            <?php foreach ($languages as $lang): ?>
                <option value="<?php echo $lang; ?>" <?php echo ($favorite == $lang) ? 'selected' : ''; ?>>
                    <?php echo $lang; ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Short Bio:</label>
        <textarea id="bio" name="bio" rows="4" placeholder="Write a short bio..."><?php echo $bio; ?></textarea>

        <button type="submit">Generate &amp; Save Profile</button>

    </form>

    <?php if ($profileCreated): ?>
        <div class="profile-card">
            <?php if (!empty($photo_path)): ?>
                <img class="profile-photo" src="<?php echo htmlspecialchars($photo_path); ?>" alt="Profile Photo">
            <?php else: ?>
                <div class="avatar-placeholder">👤</div>
            <?php endif; ?>

            <h3><?php echo $fullname; ?></h3>
            <p><strong>Age:</strong> <?php echo $age; ?></p>
            <p><strong>Course:</strong> <?php echo $course; ?></p>
            <p><strong>Favorite Language:</strong> <?php echo $favorite; ?></p>
            <p><strong>Bio:</strong> <?php echo $bio; ?></p>

            <?php if ($age < 18): ?>
                <p class="minor"><strong>Status:</strong> Minor Student</p>
            <?php else: ?>
                <p class="adult"><strong>Status:</strong> Adult Student</p>
            <?php endif; ?>

            <?php if ($favorite == "PHP"): ?>
                <p><strong>Message:</strong> Great! You are ready for OOP in PHP!</p>
            <?php else: ?>
                <p><strong>Message:</strong> You will soon learn OOP using PHP!</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

</div>

<script>
document.getElementById("photo").addEventListener("change", function() {
    const file = this.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById("previewImg");
            preview.src = e.target.result;
            preview.style.display = "block";
            document.getElementById("uploadPrompt").style.display = "none";
            document.getElementById("fileName").textContent = file.name;
        };
        reader.readAsDataURL(file);
    }
});

document.getElementById("profileForm").addEventListener("submit", function(event) {
    const fullname = document.getElementById("fullname").value.trim();
    const age      = document.getElementById("age").value.trim();
    const course   = document.getElementById("course").value.trim();
    const bio      = document.getElementById("bio").value.trim();

    if (fullname === "" || age === "" || course === "" || bio === "") {
        alert("Please complete all fields.");
        event.preventDefault();
    }
});
</script>

</body>
</html>
