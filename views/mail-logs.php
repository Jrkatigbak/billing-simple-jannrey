<h1>Email logs</h1>
<?php if (isset($_GET['result'])): ?>
    <p role="status">
        <?= $_GET['result'] === 'sent' ? 'Email resent.' : 'Resend failed. Check the error below.' ?>
    </p>
<?php endif; ?>
<p class="quiet">Recent payment notifications, one row per recipient. Sent means the SMTP server accepted the message.</p>
<div class="panel tablebox">
    <table class="mail-log-table">
        <thead>
            <tr>
                <th>Created (UTC)</th>
                <th>Client and payment</th>
                <th>Recipient</th>
                <th>Type</th>
                <th>Status</th>
                <th>Last attempt (UTC)</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$mailLogs): ?>
                <tr><td colspan="7">No notification emails have been queued yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($mailLogs as $log):
                $kind = $log['kind'];
                $type = str_starts_with($kind, 'manual-')
                    ? 'Manual notice'
                    : ($kind === 'paid' || str_starts_with($kind, 'paid#') ? 'Payment received' : 'Reminder');
                $status = $log['state'] === 'sent'
                    ? 'Sent'
                    : ($log['state'] === 'cancelled' ? 'Cancelled' : ((int) $log['attempts'] > 0 ? 'Failed' : 'Pending'));
            ?>
                <tr>
                    <td><?= escapeHtml($log['created_at'] ?? '—') ?></td>
                    <td>
                        <a href="?loan=<?= (int) $log['loan'] ?>"><?= escapeHtml($log['name']) ?></a>
                        <small><?= escapeHtml($log['title']) ?> · <?= escapeHtml(monthName($log['month'])) ?></small>
                    </td>
                    <td><?= escapeHtml($log['recipient']) ?></td>
                    <td><?= escapeHtml($type) ?></td>
                    <td>
                        <span class="mail-state mail-state-<?= strtolower($status) ?>"><?= $status ?></span>
                        <?php if ($log['last_error']): ?>
                            <small class="mail-error"><?= escapeHtml($log['last_error']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td><?= escapeHtml($log['last_attempt_at'] ?? '—') ?></td>
                    <td>
                        <?php if ($log['state'] === 'pending' && (int) $log['attempts'] > 0): ?>
                            <form method="post">
                                <?php renderFormFields('resend_mail'); ?>
                                <input type="hidden" name="job_id" value="<?= (int) $log['id'] ?>">
                                <button type="submit">Resend</button>
                            </form>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php if ($hasMoreMailLogs && $mailLogs): ?>
    <p class="mail-log-next">
        <a class="button" href="?mail_logs&amp;before=<?= (int) $mailLogs[count($mailLogs) - 1]['id'] ?>">Older entries</a>
    </p>
<?php endif; ?>
