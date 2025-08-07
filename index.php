<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    echo "<script>window.location.href='signup.php';</script>";
    exit();
}

$user_id = $_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE id=$user_id")->fetch_assoc();

// Post creation handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['content'])) {
    $content = $conn->real_escape_string(trim($_POST['content']));
    if (!empty($content)) {
        $conn->query("INSERT INTO posts (user_id, content) VALUES ($user_id, '$content')");
    }
}

// Get number of friends
$friends_count = $conn->query("SELECT COUNT(*) as count FROM friends WHERE user_id=$user_id OR friend_id=$user_id")->fetch_assoc();
$friends_count = $friends_count['count'] / 2;

// Fetch all posts
$posts = $conn->query("SELECT posts.*, users.name FROM posts JOIN users ON posts.user_id = users.id ORDER BY posts.id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facebook Clone - Home</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f0f2f5 0%, #e4e6ea 100%);
            color: #1c1e21;
            min-height: 100vh;
        }

        /* Navbar */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            padding: 0 20px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 70px;
        }

        .nav-brand {
            display: flex;
            align-items: center;
            font-size: 28px;
            font-weight: 800;
            color: #1877f2;
            text-decoration: none;
        }

        .nav-brand i {
            margin-right: 12px;
            font-size: 32px;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .nav-btn {
            background: linear-gradient(135deg, #1877f2 0%, #42a5f5 100%);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 12px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            position: relative;
            overflow: hidden;
        }

        .nav-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .nav-btn:hover::before {
            left: 100%;
        }

        .nav-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(24, 119, 242, 0.3);
        }

        .logout-btn {
            background: linear-gradient(135deg, #dc3545 0%, #e74c3c 100%);
        }

        .logout-btn:hover {
            box-shadow: 0 8px 25px rgba(220, 53, 69, 0.3);
        }

        /* Main Container */
        .main-container {
            max-width: 1200px;
            margin: 90px auto 20px;
            padding: 0 20px;
            display: grid;
            grid-template-columns: 1fr 2fr 1fr;
            gap: 25px;
        }

        /* Left Sidebar */
        .left-sidebar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            height: fit-content;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .profile-card {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 16px;
            border: 1px solid rgba(0,0,0,0.05);
        }

        .profile-pic {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 15px;
            border: 4px solid #1877f2;
            box-shadow: 0 8px 25px rgba(24, 119, 242, 0.3);
            transition: all 0.3s ease;
        }

        .profile-pic:hover {
            transform: scale(1.05);
            box-shadow: 0 12px 35px rgba(24, 119, 242, 0.4);
        }

        .profile-name {
            font-size: 20px;
            font-weight: 700;
            color: #1c1e21;
            margin-bottom: 8px;
        }

        .profile-stats {
            color: #65676b;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .sidebar-menu {
            list-style: none;
        }

        .sidebar-menu li {
            margin-bottom: 8px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 15px;
            border-radius: 12px;
            color: #1c1e21;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 500;
            position: relative;
            overflow: hidden;
        }

        .sidebar-menu a::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(24, 119, 242, 0.1), transparent);
            transition: left 0.5s;
        }

        .sidebar-menu a:hover::before {
            left: 100%;
        }

        .sidebar-menu a:hover {
            background: linear-gradient(135deg, #1877f2 0%, #42a5f5 100%);
            color: white;
            transform: translateX(5px);
        }

        .sidebar-menu i {
            margin-right: 15px;
            width: 20px;
            text-align: center;
            font-size: 18px;
        }

        /* Main Content */
        .main-content {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .post-form {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 25px;
            border: 1px solid rgba(0,0,0,0.05);
            position: relative;
            overflow: hidden;
        }

        .post-form::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #1877f2, #42a5f5, #64b5f6);
        }

        .post-textarea {
            width: 100%;
            min-height: 120px;
            padding: 20px;
            border: 2px solid #e4e6ea;
            border-radius: 16px;
            font-size: 16px;
            resize: vertical;
            font-family: inherit;
            background: white;
            transition: all 0.3s ease;
        }

        .post-textarea:focus {
            outline: none;
            border-color: #1877f2;
            box-shadow: 0 0 0 4px rgba(24, 119, 242, 0.1);
            transform: translateY(-2px);
        }

        .post-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
        }

        .post-icons {
            display: flex;
            gap: 15px;
        }

        .post-icon {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid #e4e6ea;
        }

        .post-icon:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            border-color: #1877f2;
        }

        .post-icon i {
            font-size: 18px;
            color: #1877f2;
        }

        .post-btn {
            background: linear-gradient(135deg, #1877f2 0%, #42a5f5 100%);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 12px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .post-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .post-btn:hover::before {
            left: 100%;
        }

        .post-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(24, 119, 242, 0.4);
        }

        /* Posts */
        .post {
            background: white;
            border: 1px solid #e4e6ea;
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .post::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #1877f2, #42a5f5);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .post:hover::before {
            transform: scaleX(1);
        }

        .post:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.15);
        }

        .post-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }

        .post-author-pic {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            margin-right: 15px;
            object-fit: cover;
            border: 3px solid #1877f2;
        }

        .post-author {
            font-weight: 700;
            color: #1c1e21;
            margin-bottom: 4px;
            font-size: 16px;
        }

        .post-time {
            color: #65676b;
            font-size: 13px;
            font-weight: 500;
        }

        .post-content {
            color: #1c1e21;
            line-height: 1.6;
            margin-bottom: 20px;
            white-space: pre-wrap;
            font-size: 15px;
        }

        .post-actions-bar {
            display: flex;
            align-items: center;
            gap: 25px;
            padding-top: 20px;
            border-top: 1px solid #e4e6ea;
        }

        .action-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 18px;
            border: none;
            background: transparent;
            color: #65676b;
            cursor: pointer;
            border-radius: 12px;
            transition: all 0.3s ease;
            font-size: 14px;
            font-weight: 600;
            position: relative;
            overflow: hidden;
        }

        .action-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(24, 119, 242, 0.1), transparent);
            transition: left 0.5s;
        }

        .action-btn:hover::before {
            left: 100%;
        }

        .action-btn:hover {
            background: rgba(24, 119, 242, 0.1);
            color: #1877f2;
            transform: translateY(-2px);
        }

        .action-btn.liked {
            color: #1877f2;
            background: rgba(24, 119, 242, 0.1);
        }

        .action-btn i {
            font-size: 18px;
        }

        /* Comments */
        .comments-section {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e4e6ea;
        }

        .comment {
            display: flex;
            align-items: start;
            margin-bottom: 15px;
            padding: 15px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 16px;
            border: 1px solid rgba(0,0,0,0.05);
        }

        .comment-author {
            font-weight: 700;
            color: #1c1e21;
            margin-right: 10px;
        }

        .comment-text {
            color: #1c1e21;
            line-height: 1.5;
        }

        .comment-form {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .comment-input {
            flex: 1;
            padding: 15px;
            border: 2px solid #e4e6ea;
            border-radius: 25px;
            font-size: 14px;
            background: white;
            transition: all 0.3s ease;
        }

        .comment-input:focus {
            outline: none;
            border-color: #1877f2;
            box-shadow: 0 0 0 3px rgba(24, 119, 242, 0.1);
        }

        .comment-btn {
            background: linear-gradient(135deg, #1877f2 0%, #42a5f5 100%);
            color: white;
            border: none;
            padding: 15px 20px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .comment-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(24, 119, 242, 0.3);
        }

        /* Right Sidebar */
        .right-sidebar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            height: fit-content;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .friends-section h3 {
            margin-bottom: 20px;
            color: #1c1e21;
            font-size: 20px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .friend-item {
            display: flex;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #e4e6ea;
            transition: all 0.3s ease;
        }

        .friend-item:last-child {
            border-bottom: none;
        }

        .friend-item:hover {
            transform: translateX(5px);
        }

        .friend-pic {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            margin-right: 15px;
            object-fit: cover;
            border: 2px solid #1877f2;
        }

        .friend-name {
            color: #1c1e21;
            font-size: 15px;
            font-weight: 600;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .main-container {
                grid-template-columns: 1fr 2fr;
            }
            .right-sidebar {
                display: none;
            }
        }

        @media (max-width: 768px) {
            .main-container {
                grid-template-columns: 1fr;
                margin-top: 80px;
            }
            .left-sidebar {
                order: 2;
            }
            .main-content {
                order: 1;
            }
            .nav-container {
                padding: 0 15px;
            }
            .post-actions {
                flex-direction: column;
                gap: 15px;
            }
        }

        /* Loading animation */
        .loading {
            display: none;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        .spinner {
            width: 20px;
            height: 20px;
            border: 2px solid #ffffff;
            border-top: 2px solid transparent;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>

<div class="navbar">
    <div class="nav-container">
        <a href="index.php" class="nav-brand">
            <i class="fab fa-facebook"></i>
            Facebook Clone
        </a>
        <div class="nav-actions">
            <a href="profile.php" class="nav-btn">
                <i class="fas fa-user"></i>
                Profile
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
    <!-- Left Sidebar -->
    <div class="left-sidebar">
        <div class="profile-card">
            <img src="<?= isset($user['profile_pic']) ? $user['profile_pic'] : 'uploads/default.jpg' ?>" alt="Profile Picture" class="profile-pic">
            <div class="profile-name"><?= htmlspecialchars($user['name']) ?></div>
            <div class="profile-stats">
                <i class="fas fa-users"></i>
                <?= $friends_count ?> Friends
            </div>
        </div>
        
        <ul class="sidebar-menu">
            <li><a href="index.php"><i class="fas fa-home"></i> Home</a></li>
            <li><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
            <li><a href="friends.php"><i class="fas fa-users"></i> Friends</a></li>
            <li><a href="#"><i class="fas fa-bell"></i> Notifications</a></li>
            <li><a href="#"><i class="fas fa-cog"></i> Settings</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Post Form -->
        <div class="post-form">
            <form method="POST" id="post-form">
                <textarea name="content" class="post-textarea" placeholder="What's on your mind?" required></textarea>
                <div class="post-actions">
                    <div class="post-icons">
                        <div class="post-icon">
                            <i class="fas fa-image"></i>
                        </div>
                        <div class="post-icon">
                            <i class="fas fa-video"></i>
                        </div>
                        <div class="post-icon">
                            <i class="fas fa-smile"></i>
                        </div>
                    </div>
                    <button type="submit" class="post-btn" id="post-btn">
                        <span class="btn-text">
                            <i class="fas fa-paper-plane"></i> Post
                        </span>
                        <div class="loading">
                            <div class="spinner"></div>
                        </div>
                    </button>
                </div>
            </form>
        </div>

        <!-- All Posts -->
        <?php while ($row = $posts->fetch_assoc()) {
            $post_id = $row['id'];
            $likes = $conn->query("SELECT COUNT(*) as count FROM likes WHERE post_id=$post_id")->fetch_assoc();
            $comments = $conn->query("SELECT comments.comment, users.name FROM comments JOIN users ON comments.user_id = users.id WHERE comments.post_id = $post_id ORDER BY comments.id ASC");
            
            // Check if current user liked this post
            $user_liked = $conn->query("SELECT * FROM likes WHERE user_id=$user_id AND post_id=$post_id")->num_rows > 0;
        ?>
            <div class="post">
                <div class="post-header">
                    <img src="uploads/default.jpg" alt="Profile Picture" class="post-author-pic">
                    <div>
                        <div class="post-author"><?= htmlspecialchars($row['name']) ?></div>
                        <div class="post-time">Just now</div>
                    </div>
                </div>
                
                <div class="post-content"><?= nl2br(htmlspecialchars($row['content'])) ?></div>
                
                <div class="post-actions-bar">
                    <form method="GET" action="like.php" style="display:inline;">
                        <input type="hidden" name="post_id" value="<?= $post_id ?>">
                        <button type="submit" class="action-btn <?= $user_liked ? 'liked' : '' ?>">
                            <i class="fas fa-heart"></i> <?= $likes['count'] ?> Likes
                        </button>
                    </form>
                    <button class="action-btn" onclick="toggleComments(<?= $post_id ?>)">
                        <i class="fas fa-comment"></i> Comments
                    </button>
                    <button class="action-btn">
                        <i class="fas fa-share"></i> Share
                    </button>
                </div>

                <!-- Comments Section -->
                <div class="comments-section" id="comments-<?= $post_id ?>" style="display: none;">
                    <?php while ($comment = $comments->fetch_assoc()) { ?>
                        <div class="comment">
                            <span class="comment-author"><?= htmlspecialchars($comment['name']) ?>:</span>
                            <span class="comment-text"><?= htmlspecialchars($comment['comment']) ?></span>
                        </div>
                    <?php } ?>
                    
                    <form method="POST" action="comment.php" class="comment-form">
                        <input type="hidden" name="post_id" value="<?= $post_id ?>">
                        <input type="text" name="comment" class="comment-input" placeholder="Write a comment..." required>
                        <button type="submit" class="comment-btn">Post</button>
                    </form>
                </div>
            </div>
        <?php } ?>
    </div>

    <!-- Right Sidebar -->
    <div class="right-sidebar">
        <div class="friends-section">
            <h3><i class="fas fa-users"></i> Friends</h3>
            <div class="friend-item">
                <img src="uploads/default.jpg" alt="Friend" class="friend-pic">
                <div class="friend-name">John Doe</div>
            </div>
            <div class="friend-item">
                <img src="uploads/default.jpg" alt="Friend" class="friend-pic">
                <div class="friend-name">Jane Smith</div>
            </div>
            <div class="friend-item">
                <img src="uploads/default.jpg" alt="Friend" class="friend-pic">
                <div class="friend-name">Mike Johnson</div>
            </div>
        </div>
    </div>
</div>

<script>
// Form submission animation
document.getElementById('post-form').addEventListener('submit', function(e) {
    const postBtn = document.getElementById('post-btn');
    const btnText = postBtn.querySelector('.btn-text');
    const loading = postBtn.querySelector('.loading');
    
    btnText.style.display = 'none';
    loading.style.display = 'block';
    postBtn.disabled = true;
});

// Input focus effects
document.querySelectorAll('.post-textarea').forEach(textarea => {
    textarea.addEventListener('focus', function() {
        this.parentElement.style.transform = 'scale(1.02)';
    });
    
    textarea.addEventListener('blur', function() {
        this.parentElement.style.transform = 'scale(1)';
    });
});

function toggleComments(postId) {
    const commentsSection = document.getElementById('comments-' + postId);
    if (commentsSection.style.display === 'none') {
        commentsSection.style.display = 'block';
        commentsSection.style.animation = 'slideDown 0.3s ease-out';
    } else {
        commentsSection.style.display = 'none';
    }
}

// Add slide down animation
const style = document.createElement('style');
style.textContent = `
    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
`;
document.head.appendChild(style);
</script>

</body>
</html>
