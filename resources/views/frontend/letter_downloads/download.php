<?php

$escape = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$generationUrl = $escape($generationUrl ?? '');
$returnUrl = $escape($returnUrl ?? '');
$countdown = max(1, (int)($countdown ?? 3));
$recaptchaEnabled = !empty($recaptchaEnabled);
$recaptchaSiteKey = $escape($recaptchaSiteKey ?? '');
$recaptchaFailed = !empty($recaptchaFailed);
?>
<?php if ($recaptchaEnabled): ?>
<main class="letter-download-recaptcha">
    <h1><?= translator()->trans('letter-downloads.labels.recaptcha.title'); ?></h1>
    <p><?= translator()->trans('letter-downloads.labels.recaptcha.description'); ?></p>
    <?php if ($recaptchaFailed): ?>
        <p role="alert"><?= translator()->trans('letter-downloads.labels.recaptcha.failed'); ?></p>
    <?php endif; ?>
    <form method="post" action="<?= $generationUrl; ?>">
        <div class="g-recaptcha" data-sitekey="<?= $recaptchaSiteKey; ?>"></div>
        <button type="submit"><?= translator()->trans('letter-downloads.labels.recaptcha.submit'); ?></button>
    </form>
    <p><a href="<?= $returnUrl; ?>" class="letter-download-return">
            <?= translator()->trans('letter-downloads.labels.loading.return'); ?>
        </a></p>
</main>
<script src="https://www.google.com/recaptcha/api.js" async defer></script>
<?php else: ?>
<main class="letter-download-loading"
      data-generation-url="<?= $generationUrl; ?>"
      data-return-url="<?= $returnUrl; ?>"
      data-countdown="<?= $countdown; ?>">
    <h1><?= translator()->trans('letter-downloads.labels.loading.title'); ?></h1>
    <p><?= translator()->trans('letter-downloads.labels.loading.countdown'); ?></p>
    <p aria-live="polite">
        <strong id="letter-download-countdown"><?= $countdown; ?></strong>
        <?= translator()->trans('letter-downloads.labels.loading.seconds'); ?>
    </p>
    <p>
        <a href="<?= $generationUrl; ?>" class="letter-download-start">
            <?= translator()->trans('letter-downloads.labels.loading.download_now'); ?>
        </a>
        <a href="<?= $returnUrl; ?>" class="letter-download-return">
            <?= translator()->trans('letter-downloads.labels.loading.return'); ?>
        </a>
    </p>
    <noscript>
        <p><?= translator()->trans('letter-downloads.labels.loading.no_javascript'); ?></p>
    </noscript>
</main>
<script>
    (() => {
        const page = document.querySelector('.letter-download-loading');
        if (!page) {
            return;
        }

        const counter = document.getElementById('letter-download-countdown');
        const generationUrl = page.dataset.generationUrl;
        const returnUrl = page.dataset.returnUrl;
        let remaining = Number.parseInt(page.dataset.countdown, 10);
        let hasReturned = false;

        const returnToRecipient = () => {
            if (hasReturned) {
                return;
            }
            hasReturned = true;
            window.location.replace(returnUrl);
        };
        const startGeneration = () => {
            const frame = document.createElement('iframe');
            frame.hidden = true;
            frame.title = 'Document download';
            frame.src = 'about:blank';
            frame.addEventListener('load', () => {
                frame.addEventListener('load', returnToRecipient, {once: true});
                frame.src = generationUrl;
            }, {once: true});
            document.body.appendChild(frame);
            window.setTimeout(returnToRecipient, 30000);
        };
        const tick = () => {
            remaining -= 1;
            counter.textContent = String(remaining);
            if (remaining <= 0) {
                startGeneration();
                return;
            }
            window.setTimeout(tick, 1000);
        };

        window.setTimeout(tick, 1000);
    })();
    </script>
    <?php endif; ?>