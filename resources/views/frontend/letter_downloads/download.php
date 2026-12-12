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
<style>
    .letter-download {
        box-sizing: border-box;
        width: min(100%, 460px);
        margin: clamp(24px, 10vh, 100px) auto;
        padding: 36px clamp(16px, 5vw, 40px) 26px;
        border: 1px solid #dfe5ef;
        border-radius: 22px;
        background: linear-gradient(#f2f7ff, white 145px);
        box-shadow: 0 16px 48px #19396412, 0 3px 8px #19396408;
        text-align: center;
        font: 16px/1.5 system-ui, sans-serif;
        color: #526179;
    }
    .letter-download h1 {
        margin: 18px 0 8px;
        color: #142541;
        font: 700 clamp(24px, 5vw, 29px)/1.2 system-ui, sans-serif;
        letter-spacing: -.03em;
    }
    .letter-download p, .letter-download form { margin: 0; }
    .letter-download strong { color: #2154cc; font-variant-numeric: tabular-nums; }
    .letter-download progress {
        display: block;
        width: 100%;
        height: 6px;
        margin-top: 20px;
        border: 0;
        border-radius: 6px;
        overflow: hidden;
        background: #e6edfa;
    }
    .letter-download progress::-webkit-progress-bar { background: #e6edfa; }
    .letter-download progress::-webkit-progress-value { background: #3267ee; }
    .letter-download progress::-moz-progress-bar { background: #3267ee; }
    .letter-download .g-recaptcha {
        display: flex;
        justify-content: safe center;
        overflow-x: auto;
        margin-top: 22px;
    }
    .letter-download [role="alert"] {
        margin-top: 16px;
        padding: 12px;
        border-radius: 10px;
        color: #a32132;
        background: #fff0f2;
    }
    .letter-download .letter-download-start {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        box-sizing: border-box;
        width: 100%;
        margin-top: 26px;
        padding: 14px;
        border: 0;
        border-radius: 12px;
        background: #2459db;
        box-shadow: 0 4px 10px #2459db30;
        color: white;
        font: 600 16px/1.4 system-ui, sans-serif;
        text-decoration: none;
        cursor: pointer;
    }
    .letter-download .letter-download-start:hover { background: #1846b6; }
    .letter-download .letter-download-return {
        display: inline-block;
        padding: 12px 0;
        margin-top: 8px;
        color: #526179;
        font-size: 14px;
        text-decoration: none;
    }
    .letter-download .letter-download-return:hover { text-decoration: underline; }
    .letter-download :focus-visible { outline: 3px solid #173b93; outline-offset: 4px; }
</style>
<main class="letter-download">
    <svg aria-hidden="true" width="100" height="80" viewBox="0 0 100 80" fill="none">
        <circle cx="50" cy="40" r="40" fill="#e1ebff"/>
        <g stroke="#2459db" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round">
            <path d="M29 60V20a5 5 0 0 1 5-5h22l14 14v31a5 5 0 0 1-5 5H34a5 5 0 0 1-5-5Z" fill="white"/>
            <path d="M56 15v14h14" fill="#bed4ff"/>
            <path d="M39 36h20M39 44h14M39 52h9"/>
            <circle cx="69" cy="58" r="15" fill="#2459db"/>
            <path d="M69 51v14m-6-6 6 6 6-6" stroke="white"/>
        </g>
    </svg>
    <?php if ($recaptchaEnabled): ?>
        <div class="letter-download-recaptcha">
            <h1><?= translator()->trans('letter-downloads.labels.recaptcha.title'); ?></h1>
            <p><?= translator()->trans('letter-downloads.labels.recaptcha.description'); ?></p>
            <?php if ($recaptchaFailed): ?>
                <p role="alert"><?= translator()->trans('letter-downloads.labels.recaptcha.failed'); ?></p>
            <?php endif; ?>
            <form method="post" action="<?= $generationUrl; ?>">
                <div class="g-recaptcha" data-sitekey="<?= $recaptchaSiteKey; ?>"></div>
                <button class="letter-download-start" type="submit">
                    <?= translator()->trans('letter-downloads.labels.recaptcha.submit'); ?>
                </button>
            </form>
        </div>
    <?php else: ?>
        <div class="letter-download-loading"
             data-generation-url="<?= $generationUrl; ?>"
             data-return-url="<?= $returnUrl; ?>"
             data-countdown="<?= $countdown; ?>">
            <h1><?= translator()->trans('letter-downloads.labels.loading.title'); ?></h1>
            <div role="status" hidden>
                <p>
                    <?= translator()->trans('letter-downloads.labels.loading.countdown'); ?>
                    <strong id="letter-download-countdown"><?= $countdown; ?></strong>
                    <?= translator()->trans('letter-downloads.labels.loading.seconds'); ?>
                </p>
                <p hidden><?= translator()->trans('letter-downloads.labels.loading.starting'); ?></p>
                <progress aria-hidden="true" max="<?= $countdown; ?>" value="0"></progress>
            </div>
            <noscript>
                <p><?= translator()->trans('letter-downloads.labels.loading.no_javascript'); ?></p>
            </noscript>
            <a href="<?= $generationUrl; ?>" class="letter-download-start">
                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4"/>
                </svg>
                <?= translator()->trans('letter-downloads.labels.loading.download_now'); ?>
            </a>
        </div>
    <?php endif; ?>
    <a href="<?= $returnUrl; ?>" class="letter-download-return">
        <span aria-hidden="true">←</span> <?= translator()->trans('letter-downloads.labels.loading.return'); ?>
    </a>
</main>
<?php if ($recaptchaEnabled): ?>
<script src="https://www.google.com/recaptcha/api.js" async defer></script>
<?php else: ?>
<script>
    (() => {
        const page = document.querySelector('.letter-download-loading');
        if (!page) {
            return;
        }

        const counter = document.getElementById('letter-download-countdown');
        const status = page.querySelector('[role="status"]');
        const progress = page.querySelector('progress');
        status.hidden = false;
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
            progress.value = progress.max - remaining;
            if (remaining <= 0) {
                counter.parentElement.hidden = true;
                counter.parentElement.nextElementSibling.hidden = false;
                startGeneration();
                return;
            }
            counter.textContent = String(remaining);
            window.setTimeout(tick, 1000);
        };

        window.setTimeout(tick, 1000);
    })();
</script>
<?php endif; ?>
