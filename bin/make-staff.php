<?php
declare(strict_types=1);

// Makes a customer of the public site a member of staff:
//   php bin/make-staff.php name@example.com

require __DIR__ . '/../src/autoload.php';

$db = Park\Db::connect(getenv('DATABASE_URL') ?: 'mysql://root@127.0.0.1:3306/london_park');
$done = $db->run("UPDATE users SET role = 'staff' WHERE site_id = 1 AND email = ?", [strtolower($argv[1] ?? '')]);
echo $done ? "Done. They can use /staff now.\n" : "No account has that email. Register on the site first.\n";
