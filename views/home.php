<h1>Welcome to the Blog</h1>
<a href="/ite3/post/create">Add New Post</a>
<hr>

<?php foreach ($posts as $post): ?>
    <div>
        <h3><?= htmlspecialchars($post['title']) ?></h3>
        <p><?= htmlspecialchars($post['content']) ?></p>
        <small>Posted on: <?= $post['created_at'] ?></small>
    </div>
    <hr>
<?php endforeach; ?>