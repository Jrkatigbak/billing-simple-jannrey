<?php
declare(strict_types=1);

$directory = sys_get_temp_dir() . '/billing-mail-test-' . bin2hex(random_bytes(8));
putenv('BILLING_DATA_DIR=' . $directory);
require dirname(__DIR__) . '/core.php';
require dirname(__DIR__) . '/app/mail.php';

function checkResult(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$db = db();
checkResult((int) $db->query('PRAGMA user_version')->fetchColumn() === 5, 'Email migration failed.');
checkResult(
    customerEmails('One@example.com, two@example.com, one@example.com') === 'One@example.com, two@example.com',
    'Recipient normalization failed.'
);
try {
    customerEmails('one@example.com, invalid-address');
    throw new RuntimeException('Invalid recipient was accepted.');
} catch (DomainException $error) {
}

query('INSERT INTO clients(name,email) VALUES(?,?)', [
    'Test client', 'one@example.com, two@example.com',
]);
$clientId = (int) $db->lastInsertId();
query('INSERT INTO loans(client,title,token,payment_day) VALUES(?,?,?,?)', [
    $clientId, 'Test loan', bin2hex(random_bytes(12)), 15,
]);
$loanId = (int) $db->lastInsertId();
query('INSERT INTO payments(loan,month,cents,paid,scheduled) VALUES(?,?,?,?,1)', [
    $loanId, '2026-12', 10000, 0,
]);

$first = queuePaymentMailJobs($loanId, '2026-12', 'reminder');
$repeat = queuePaymentMailJobs($loanId, '2026-12', 'reminder');
checkResult(count($first) === 2 && $first === $repeat, 'Reminder deduplication failed.');
checkResult((int) query('SELECT COUNT(*) FROM mail_jobs')->fetchColumn() === 2, 'Wrong recipient job count.');

query('INSERT INTO mail_settings(id,host,port,username,password,sender,reminder_days,enabled) VALUES(1,?,?,?,?,?,?,1)', [
    '127.0.0.1', 1, '', '', 'sender@example.com', 3,
]);
[$sent, $failed] = sendManualPaymentNotice($loanId, '2026-12');
checkResult($sent === 0 && $failed === 2, 'Failed sends were not recorded.');
$job = query(
    'SELECT id,attempts,last_error FROM mail_jobs WHERE kind LIKE "manual-reminder#%" ORDER BY id LIMIT 1'
)->fetch();
checkResult($job && (int) $job['attempts'] === 1 && $job['last_error'] !== null, 'Failure status missing.');
checkResult(resendMailJob((int) $job['id']) === false, 'Failed resend was reported as sent.');
checkResult(
    (int) query('SELECT attempts FROM mail_jobs WHERE id=?', [$job['id']])->fetchColumn() === 1,
    'Resend did not retry the email.'
);
cancelRemovedMailJobs($clientId, 'two@example.com');
checkResult(
    (int) query('SELECT COUNT(*) FROM mail_jobs WHERE recipient=? AND state="pending"', ['one@example.com'])->fetchColumn() === 0,
    'Removed recipient still has pending jobs.'
);

echo "Email notification checks passed.\n";
