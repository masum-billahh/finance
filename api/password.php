<?php
require 'config.php';
$hash = password_hash('hello123', PASSWORD_DEFAULT);
db()->prepare("UPDATE users SET pass_hash=? WHERE username='admin'")->execute([$hash]);
echo "Done. Delete this file now.";