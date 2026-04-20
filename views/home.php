<h1>Welcome to the Blog</h1>
<a href="/ITE03_MVC/post/create">Add New Post</a>
<hr>

<?php $posts = $posts ?? []; ?>
<?php if (empty($posts)): ?>
    <p>No posts have been published yet.</p>
<?php else: ?>
    <?php foreach ($posts as $post): ?>
        <div>
            <h3><?= htmlspecialchars($post['title']) ?></h3>
            <p><?= htmlspecialchars($post['content']) ?></p>
            <small>Posted on: <?= htmlspecialchars($post['created_at']) ?></small>
        </div>
        <hr>
    <?php endforeach; ?>
<?php endif; ?>