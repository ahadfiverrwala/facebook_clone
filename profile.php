<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    echo "<script>window.location.href='signup.php';</script>";
    exit();
}

$user_id = $_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE id=$user_id")->fetch_assoc();

// Handle profile updates
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['bio'])) {
        $bio = htmlspecialchars($_POST['bio']);
        $conn->query("UPDATE users SET bio='$bio' WHERE id=$user_id");
    }

    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
        $target_dir = "uploads/";
        $target_file = $target_dir . basename($_FILES["profile_pic"]["name"]);
        move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $target_file);
        $conn->query("UPDATE users SET profile_pic='$target_file' WHERE id=$user_id");
    }

    // Handle sending friend request
    if (isset($_POST['friend_id'])) {
        $friend_id = (int)$_POST['friend_id'];
        $check = $conn->query("SELECT * FROM friends WHERE (user_id=$user_id AND friend_id=$friend_id) OR (user_id=$friend_id AND friend_id=$user_id)");
        if ($check->num_rows == 0) {
            $conn->query("INSERT INTO friends (user_id, friend_id) VALUES ($user_id, $friend_id), ($friend_id, $user_id)");
        }
    }

    echo "<script>window.location.href='profile.php';</script>";
    exit();
}

// Get total number of friends
$friends_count = $conn->query("SELECT COUNT(*) as count FROM friends WHERE user_id=$user_id")->fetch_assoc()['count'];

// Get users who previously logged in and are not already friends
$logged_in_users = $conn->query("
    SELECT * FROM users 
    WHERE id != $user_id 
      AND id NOT IN (
        SELECT friend_id FROM friends WHERE user_id = $user_id
    )
");

// Get user's posts
$user_posts = $conn->query("SELECT * FROM posts WHERE user_id=$user_id ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facebook Clone - Profile</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            color: #1c1e21;
        }

        /* Navbar */
        .navbar {
            background: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 0 20px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 60px;
        }

        .nav-brand {
            display: flex;
            align-items: center;
            font-size: 24px;
            font-weight: bold;
            color: #1877f2;
        }

        .nav-brand i {
            margin-right: 10px;
            font-size: 28px;
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .nav-btn {
            background: #1877f2;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .nav-btn:hover {
            background: #1565c0;
            transform: translateY(-1px);
        }

        .logout-btn {
            background: #dc3545;
        }

        .logout-btn:hover {
            background: #c82333;
        }

        /* Main Container */
        .main-container {
            max-width: 1200px;
            margin: 80px auto 20px;
            padding: 0 20px;
        }

        /* Profile Header */
        .profile-header {
            background: white;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            position: relative;
        }

        .profile-cover {
            height: 200px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 12px;
            margin-bottom: 20px;
            position: relative;
        }

        .profile-pic-large {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 5px solid white;
            position: absolute;
            bottom: -75px;
            left: 30px;
            object-fit: cover;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .profile-info {
            margin-top: 80px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }

        .profile-details h1 {
            font-size: 32px;
            font-weight: 700;
            color: #1c1e21;
            margin-bottom: 10px;
        }

        .profile-stats {
            display: flex;
            gap: 30px;
            color: #65676b;
            font-size: 16px;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .profile-actions {
            display: flex;
            gap: 15px;
        }

        .action-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .primary-btn {
            background: #1877f2;
            color: white;
        }

        .primary-btn:hover {
            background: #1565c0;
        }

        .secondary-btn {
            background: #e4e6ea;
            color: #1c1e21;
        }

        .secondary-btn:hover {
            background: #d8dadf;
        }

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 20px;
        }

        /* Left Column */
        .left-column {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .card h3 {
            margin-bottom: 15px;
            color: #1c1e21;
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .bio-section {
            margin-bottom: 20px;
        }

        .bio-text {
            color: #1c1e21;
            line-height: 1.5;
            margin-bottom: 15px;
        }

        .edit-bio-form {
            display: none;
        }

        .edit-bio-form.active {
            display: block;
        }

        .bio-textarea {
            width: 100%;
            min-height: 100px;
            padding: 12px;
            border: 1px solid #e4e6ea;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            resize: vertical;
        }

        .bio-textarea:focus {
            outline: none;
            border-color: #1877f2;
            box-shadow: 0 0 0 2px rgba(24, 119, 242, 0.2);
        }

        .bio-actions {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #1877f2;
            color: white;
        }

        .btn-secondary {
            background: #e4e6ea;
            color: #1c1e21;
        }

        .user-list {
            list-style: none;
        }

        .user-item {
            display: flex;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #e4e6ea;
        }

        .user-item:last-child {
            border-bottom: none;
        }

        .user-pic {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 12px;
            object-fit: cover;
        }

        .user-info {
            flex: 1;
        }

        .user-name {
            font-weight: 600;
            color: #1c1e21;
            margin-bottom: 2px;
        }

        .user-email {
            color: #65676b;
            font-size: 12px;
        }

        .add-friend-btn {
            background: #1877f2;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 500;
        }

        /* Right Column */
        .right-column {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .posts-section h2 {
            margin-bottom: 20px;
            color: #1c1e21;
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .post {
            border: 1px solid #e4e6ea;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .post-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }

        .post-author-pic {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 12px;
            object-fit: cover;
        }

        .post-author {
            font-weight: 600;
            color: #1c1e21;
            margin-bottom: 2px;
        }

        .post-time {
            color: #65676b;
            font-size: 12px;
        }

        .post-content {
            color: #1c1e21;
            line-height: 1.5;
            white-space: pre-wrap;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
            
            .profile-info {
                flex-direction: column;
                align-items: flex-start;
                gap: 20px;
            }
            
            .profile-actions {
                width: 100%;
                justify-content: center;
            }
            
            .profile-pic-large {
                left: 50%;
                transform: translateX(-50%);
            }
        }
    </style>
</head>
<body>

<div class="navbar">
    <div class="nav-container">
        <div class="nav-brand">
            <i class="fab fa-facebook"></i>
            Facebook Clone
        </div>
        <div class="nav-actions">
            <a href="index.php" class="nav-btn">
                <i class="fas fa-home"></i>
                Home
            </a>
            <form method="POST" action="logout.php" style="margin:0;">
                <button type="submit" class="nav-btn logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </button>
            </form>
        </div>
    </div>
</div>

<div class="main-container">
    <!-- Profile Header -->
    <div class="profile-header">
        <div class="profile-cover">
            <img src="<?= isset($user['profile_pic']) ? $user['profile_pic'] : 'uploads/default.jpg' ?>" alt="Profile Picture" class="profile-pic-large">
        </div>
        
        <div class="profile-info">
            <div class="profile-details">
                <h1><?= htmlspecialchars($user['name']) ?></h1>
                <div class="profile-stats">
                    <div class="stat-item">
                        <i class="fas fa-users"></i>
                        <span><?= $friends_count ?> Friends</span>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>Location</span>
                    </div>
                </div>
            </div>
            
            <div class="profile-actions">
                <button class="action-btn primary-btn" onclick="editBio()">
                    <i class="fas fa-edit"></i> Edit Profile
                </button>
                <button class="action-btn secondary-btn">
                    <i class="fas fa-share"></i> Share Profile
                </button>
            </div>
        </div>
    </div>

    <div class="content-grid">
        <!-- Left Column -->
        <div class="left-column">
            <!-- Bio Section -->
            <div class="card">
                <h3><i class="fas fa-user"></i> About</h3>
                <div class="bio-section">
                    <div class="bio-text" id="bio-text">
                        <?= isset($user['bio']) && !empty($user['bio']) ? htmlspecialchars($user['bio']) : 'No bio added yet.' ?>
                    </div>
                    
                    <form method="POST" class="edit-bio-form" id="edit-bio-form">
                        <textarea name="bio" class="bio-textarea" placeholder="Tell us about yourself..."><?= isset($user['bio']) ? htmlspecialchars($user['bio']) : '' ?></textarea>
                        <div class="bio-actions">
                            <button type="submit" class="btn btn-primary">Save</button>
                            <button type="button" class="btn btn-secondary" onclick="cancelEditBio()">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Profile Picture Upload -->
            <div class="card">
                <h3><i class="fas fa-camera"></i> Profile Picture</h3>
                <form method="POST" enctype="multipart/form-data">
                    <input type="file" name="profile_pic" accept="image/*" style="margin-bottom: 10px;">
                    <button type="submit" class="btn btn-primary">Upload Picture</button>
                </form>
            </div>

            <!-- People You May Know -->
            <div class="card">
                <h3><i class="fas fa-user-plus"></i> People You May Know</h3>
                <ul class="user-list">
                    <?php while ($other_user = $logged_in_users->fetch_assoc()) { ?>
                        <li class="user-item">
                            <img src="uploads/default.jpg" alt="User" class="user-pic">
                            <div class="user-info">
                                <div class="user-name"><?= htmlspecialchars($other_user['name']) ?></div>
                                <div class="user-email"><?= htmlspecialchars($other_user['email']) ?></div>
                            </div>
                            <form method="POST" style="margin:0;">
                                <input type="hidden" name="friend_id" value="<?= $other_user['id'] ?>">
                                <button type="submit" class="add-friend-btn">
                                    <i class="fas fa-user-plus"></i> Add Friend
                                </button>
                            </form>
                        </li>
                    <?php } ?>
                </ul>
            </div>
        </div>

        <!-- Right Column -->
        <div class="right-column">
            <div class="posts-section">
                <h2><i class="fas fa-newspaper"></i> Your Posts</h2>
                
                <?php if ($user_posts->num_rows > 0): ?>
                    <?php while ($post = $user_posts->fetch_assoc()) { ?>
                        <div class="post">
                            <div class="post-header">
                                <img src="<?= isset($user['profile_pic']) ? $user['profile_pic'] : 'uploads/default.jpg' ?>" alt="Profile Picture" class="post-author-pic">
                                <div>
                                    <div class="post-author"><?= htmlspecialchars($user['name']) ?></div>
                                    <div class="post-time">Just now</div>
                                </div>
                            </div>
                            <div class="post-content"><?= nl2br(htmlspecialchars($post['content'])) ?></div>
                        </div>
                    <?php } ?>
                <?php else: ?>
                    <div style="text-align: center; color: #65676b; padding: 40px;">
                        <i class="fas fa-newspaper" style="font-size: 48px; margin-bottom: 20px; opacity: 0.5;"></i>
                        <p>No posts yet. Start sharing your thoughts!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function editBio() {
    document.getElementById('bio-text').style.display = 'none';
    document.getElementById('edit-bio-form').classList.add('active');
}

function cancelEditBio() {
    document.getElementById('bio-text').style.display = 'block';
    document.getElementById('edit-bio-form').classList.remove('active');
}
</script>

</body>
</html>
