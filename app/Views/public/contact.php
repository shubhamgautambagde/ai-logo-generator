<section class="section">
    <div class="container narrow">
        <h1>Contact us</h1>
        <p class="lead">Questions about plans, exports or onboarding? Send a note; messages appear in the admin inbox.</p>
        <form method="post" action="/contact" class="form-card">
            <?= csrf_field() ?>
            <div class="form-row">
                <label for="name">Your name</label>
                <input id="name" name="name" required maxlength="120" value="<?= old('name') ?>">
            </div>
            <div class="form-row">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" required maxlength="190" value="<?= old('email') ?>">
            </div>
            <div class="form-row">
                <label for="subject">Subject</label>
                <input id="subject" name="subject" required maxlength="160" value="<?= old('subject') ?>">
            </div>
            <div class="form-row">
                <label for="body">Message</label>
                <textarea id="body" name="body" rows="6" required minlength="10" maxlength="4000"><?= old('body') ?></textarea>
            </div>
            <button class="btn btn-primary" type="submit">Send message</button>
            <p class="muted small">Transactional email is logged to storage/logs/mail.log until an SMTP provider is configured by the administrator.</p>
        </form>
    </div>
</section>
