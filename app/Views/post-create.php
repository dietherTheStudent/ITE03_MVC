<?php $errors = $errors ?? []; $old = $old ?? []; ?>
<div class="page-header reveal">
    <h1>Create a New Post</h1>
    <p class="page-subtitle">Write and publish a new blog post.</p>
</div>

<div class="form-card reveal">
    <form action="/ite3/post/store" method="POST" class="post-form">
        <div class="form-group">
            <label for="title">Title</label>
            <input
                type="text"
                id="title"
                name="title"
                class="form-control"
                value="<?= htmlspecialchars($old['title'] ?? '') ?>"
                required
            >
            <?php if (!empty($errors['title'])): ?>
                <span class="form-error"><?= htmlspecialchars($errors['title']) ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="content">Content</label>
            <textarea id="content" name="content" class="form-control" rows="6" required><?= htmlspecialchars($old['content'] ?? '') ?></textarea>
            <?php if (!empty($errors['content'])): ?>
                <span class="form-error"><?= htmlspecialchars($errors['content']) ?></span>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn">Publish Post</button>
            <a href="/ite3/home" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
