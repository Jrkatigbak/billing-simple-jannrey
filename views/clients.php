<h1>Clients</h1>
<div class="panel">
    <form class="inline" method="post">
        <?php renderFormFields('client'); ?>
        <label>
            Borrower name
            <input required name="name" maxlength="120" placeholder="Full name">
        </label>
        <label>
            Notification emails (optional)
            <input type="text" name="email" maxlength="2600" placeholder="first@example.com, second@example.com">
            <small>Separate up to 10 addresses with commas.</small>
        </label>
        <button class="primary">Add client</button>
    </form>
</div>
<section class="sectionhead">
    <h2>Client directory</h2>
</section>
<div class="panel">
    <?php if (!$clients): ?>
        Your clients will appear here.
    <?php endif; ?>
    <?php foreach ($clients as $clientRow): ?>
        <div class="item">
            <div>
                <strong><?= escapeHtml($clientRow['name']) ?></strong>
                <small>
                    <?= $clientRow['loans'] ?>
                    <?= $clientRow['loans'] == 1 ? 'loan' : 'loans' ?>
                </small>
                <form method="post">
                    <?php renderFormFields('client_email'); ?>
                    <input type="hidden" name="id" value="<?= $clientRow['id'] ?>">
                    <label>
                        Notification emails
                        <input type="text" name="email" maxlength="2600" value="<?= escapeHtml($clientRow['email'] ?? '') ?>" placeholder="first@example.com, second@example.com">
                        <small>Separate up to 10 addresses with commas.</small>
                    </label>
                    <button>Save email</button>
                </form>
            </div>
            <a class="button" href="?new&amp;client=<?= $clientRow['id'] ?>">New loan</a>
        </div>
    <?php endforeach; ?>
</div>
