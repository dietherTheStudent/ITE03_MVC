<?php
session_start();
require 'db.php';

// Get all users to see what's in the database
$result = $conn->query("SELECT id, name, email, password_hash FROM users");
?>
<!DOCTYPE html>
<html>
<head>
    <title>TIPid - Login Diagnostic</title>
    <style>
        body { font-family: Arial; margin: 20px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: left; }
        th { background: #f0f0f0; }
        .test-form { background: #f9f9f9; padding: 20px; margin: 20px 0; border-radius: 8px; }
        input { padding: 8px; margin: 5px 0; width: 100%; }
        button { padding: 10px 20px; background: #4CAF50; color: white; border: none; cursor: pointer; border-radius: 4px; }
        .result { margin-top: 20px; padding: 15px; border-radius: 4px; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        .info { background: #d1ecf1; color: #0c5460; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
    </style>
</head>
<body>
    <h1>🔍 TIPid Login Diagnostic</h1>
    
    <div class="info" style="margin-bottom: 20px;">
        <strong>Session Status:</strong> 
        <?php echo isset($_SESSION['user_id']) ? '✅ Logged in (ID: ' . $_SESSION['user_id'] . ')' : '❌ Not logged in'; ?>
    </div>

    <h2>📋 Users in Database</h2>
    <?php if ($result->num_rows > 0): ?>
        <table>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Password Hash (first 20 chars)</th>
            </tr>
            <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['id']); ?></td>
                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                    <td><code><?php echo substr($row['password_hash'], 0, 20); ?>...</code></td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <div class="error">❌ No users found in database</div>
    <?php endif; ?>

    <div class="test-form">
        <h2>🧪 Test Login</h2>
        <p>Enter credentials of any user above to test login:</p>
        <form method="POST">
            <input type="email" name="email" placeholder="Email" required />
            <input type="password" name="password" placeholder="Password" required />
            <button type="submit">Test Login</button>
        </form>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            
            echo "<div class='result info'><strong>Testing login for:</strong> " . htmlspecialchars($email) . "</div>";
            
            // Get user
            $stmt = $conn->prepare('SELECT id, name, email, password_hash FROM users WHERE email = ?');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                echo "<div class='result error'>❌ No account found with this email</div>";
            } else {
                $user = $result->fetch_assoc();
                
                // Test password
                $passwordMatch = password_verify($password, $user['password_hash']);
                
                echo "<div class='result " . ($passwordMatch ? 'success' : 'error') . "'>";
                echo "Password: " . ($passwordMatch ? "✅ CORRECT" : "❌ INCORRECT") . "<br>";
                echo "User ID: " . $user['id'] . "<br>";
                echo "Name: " . htmlspecialchars($user['name']) . "<br>";
                echo "Email: " . htmlspecialchars($user['email']) . "<br>";
                echo "Hash: <code>" . substr($user['password_hash'], 0, 30) . "...</code>";
                echo "</div>";
                
                if ($passwordMatch) {
                    // Simulate login
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_email'] = $user['email'];
                    echo "<div class='result success'>✅ Session started! Session ID: " . session_id() . "</div>";
                }
            }
        }
        ?>
    </div>

    <hr style="margin: 40px 0;">
    
    <h2>🔗 API Test</h2>
    <p>Test the login API endpoint directly:</p>
    <div class="test-form">
        <form id="apiTest" method="POST" action="api/auth.php?action=login">
            <input type="email" id="apiEmail" placeholder="Email" required />
            <input type="password" id="apiPassword" placeholder="Password" required />
            <button type="button" onclick="testAPI()">Test API</button>
        </form>
        <pre id="apiResult" style="background: #f4f4f4; padding: 10px; border-radius: 4px; display: none; overflow-x: auto;"></pre>
    </div>

    <script>
        async function testAPI() {
            const email = document.getElementById('apiEmail').value;
            const password = document.getElementById('apiPassword').value;
            const resultEl = document.getElementById('apiResult');
            
            try {
                const response = await fetch('api/auth.php?action=login', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'include',
                    body: JSON.stringify({ email, password })
                });
                
                const data = await response.json();
                resultEl.textContent = JSON.stringify(data, null, 2);
                resultEl.style.display = 'block';
            } catch (error) {
                resultEl.textContent = 'ERROR: ' + error.message;
                resultEl.style.display = 'block';
            }
        }
    </script>

    <hr style="margin: 40px 0;">
    <p style="color: #666; font-size: 0.9em;">
        💡 <strong>Troubleshooting:</strong> 
        <br>• Check the users table to see what's stored
        <br>• Use the "Test Login" form above to verify credentials
        <br>• Check if password verification is working
        <br>• Use the API Test to see raw response
        <br>• Open DevTools (F12) → Console to see errors
    </p>
</body>
</html>
