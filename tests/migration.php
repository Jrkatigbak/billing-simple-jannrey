<?php
declare(strict_types=1);

$directory = sys_get_temp_dir() . '/billing-migration-test-' . bin2hex(random_bytes(8));
mkdir($directory, 0700, true);
putenv('BILLING_DATA_DIR=' . $directory);
$legacy = new PDO('sqlite:' . $directory . '/billing.sqlite');
$legacy->exec('CREATE TABLE mail_jobs(id INTEGER PRIMARY KEY, loan INTEGER NOT NULL, month TEXT NOT NULL, kind TEXT NOT NULL, due_date TEXT NOT NULL, recipient TEXT NOT NULL, state TEXT NOT NULL DEFAULT "pending", attempts INTEGER NOT NULL DEFAULT 0, UNIQUE(loan,month,kind))');
$legacy->exec("INSERT INTO mail_jobs(loan,month,kind,due_date,recipient,state,attempts) VALUES(1,'2026-12','paid','2026-12','client@example.com','sent',0)");
$legacy->exec('CREATE TABLE mail_settings(id INTEGER PRIMARY KEY CHECK(id=1), host TEXT NOT NULL, port INTEGER NOT NULL, username TEXT NOT NULL, password TEXT NOT NULL, sender TEXT NOT NULL, reminder_days INTEGER NOT NULL, enabled INTEGER NOT NULL DEFAULT 0)');
$legacy->exec("INSERT INTO mail_settings(id,host,port,username,password,sender,reminder_days,enabled) VALUES(1,'smtp.example.com',587,'','','sender@example.com',3,1)");
$legacy->exec('PRAGMA user_version=4');
$legacy = null;

require dirname(__DIR__) . '/core.php';
$db = db();
if ((int) $db->query('PRAGMA user_version')->fetchColumn() !== 6) {
    throw new RuntimeException('Schema did not upgrade.');
}
$job = $db->query('SELECT recipient,state,created_at FROM mail_jobs WHERE id=1')->fetch();
if ($job['recipient'] !== 'client@example.com' || $job['state'] !== 'sent' || $job['created_at'] !== null) {
    throw new RuntimeException('Existing email history was changed during upgrade.');
}
$settings = $db->query('SELECT host,public_url FROM mail_settings WHERE id=1')->fetch();
if ($settings['host'] !== 'smtp.example.com' || $settings['public_url'] !== null) {
    throw new RuntimeException('Existing SMTP settings were changed during upgrade.');
}
echo "Existing email jobs and SMTP settings preserved during migration.\n";
