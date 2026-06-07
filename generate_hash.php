<?php
// File sementara untuk generate password hash
// Jalankan via browser: http://tubeste.test/generate_hash.php

$password = 'P@ssw0rd123!';
$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);

echo "<h3>Password Hash Generator</h3>";
echo "<p><strong>Password:</strong> " . htmlspecialchars($password) . "</p>";
echo "<p><strong>Hash:</strong> <code>" . htmlspecialchars($hash) . "</code></p>";
echo "<hr>";
echo "<h4>Verifikasi:</h4>";
echo "<p>Cocok: " . (password_verify($password, $hash) ? 'YA ✓' : 'TIDAK ✗') . "</p>";
echo "<hr>";
echo "<p><small>Setelah selesai, hapus file ini dari server.</small></p>";
?>
