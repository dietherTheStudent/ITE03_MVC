<?php
$cssVer = filemtime(__DIR__ . '/../../../public/css/style.css');
$jsVer = filemtime(__DIR__ . '/../../../public/js/app.js');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DevBlog CMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/ite3/public/css/style.css?v=<?= $cssVer ?>">
</head>
<body>
    <nav>
        <a href="/ite3/home" class="logo">DevBlog CMS</a>
        <div>
            <a href="/ite3/home">Home</a>
            <a href="/ite3/post/create">Create Post</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="/ite3/logout" style="color: #ef4444;">Logout (<?= htmlspecialchars($_SESSION['username']) ?>)</a>
            <?php else: ?>
                <a href="/ite3/login">Login</a>
            <?php endif; ?>
        </div>
    </nav>

    <div class="container">
        <main>
            <?php echo $content; ?>
        </main>

        <footer>
            <p>&copy; <?php echo date('Y'); ?> DevBlog CMS - Capstone Model</p>
        </footer>
    </div>

    <div id="toast-container"></div>

    <div id="deleteModal" class="modal-overlay" hidden>
        <div class="modal-content">
            <h3>Delete this post?</h3>
            <p>This action cannot be undone.</p>
            <div class="modal-btns">
                <button type="button" id="cancelDelete" class="btn btn-secondary">Cancel</button>
                <button type="button" id="confirmDelete" class="btn btn-danger">Delete</button>
            </div>
        </div>
    </div>

    <script src="/ite3/public/js/app.js?v=<?= $jsVer ?>"></script>
    <?php if (!empty($_SESSION['flash'])): ?>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                showToast(<?= json_encode($_SESSION['flash'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>);
            });
        </script>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>
</body>
</html>
