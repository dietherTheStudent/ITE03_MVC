<h1>Create a New Post</h1>
<form action="/ite3/post/store" method="POST">
    <input type="text" name="title" placeholder="Post Title" required><br><br>
    <textarea name="content" placeholder="Write your content here..." rows="5" required></textarea><br><br>
    <button type="submit">Publish Post</button>
</form>