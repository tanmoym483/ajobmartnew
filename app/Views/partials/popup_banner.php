<?php if (empty($popup)): ?>
<!-- popup banner: no active popup found -->
<?php else: ?>
<?php
$src     = site_url('popup-image/' . basename($popup['image']));
$isVideo = preg_match('/\.(mp4|webm)$/i', $popup['image']);
$link    = $popup['link_url'] ?: '';
if (str_starts_with($link, '/')) {
    $link = site_url(ltrim($link, '/'));
}
?>
<style>
    #ajSplash { display: none; position: fixed; inset: 0; z-index: 2147483647; background: #000;
        align-items: center; justify-content: center; transition: opacity .35s; }
    #ajSplash.open { display: flex; }
    #ajSplash.closing { opacity: 0; }
    /* Space around the banner and rounded corners: change these two values */
    #ajSplash { --gap: 20px; --radius: 18px; }
    #ajSplash img, #ajSplash video { display: block; width: auto; height: auto;
        max-width: calc(100vw - 2 * var(--gap));
        max-height: calc(100vh - 2 * var(--gap));
        max-height: calc(100dvh - 2 * var(--gap)); /* phones: excludes the address bar */
        border-radius: var(--radius); }
    #ajSplashSkip { position: absolute; top: calc(30px + env(safe-area-inset-top)); right: 30px; border: 0;
        border-radius: 20px; padding: 8px 16px; background: rgba(255, 255, 255, .92); color: #111;
        font-weight: 600; cursor: pointer; }
    #ajSplashOffer { position: absolute; top: calc(30px + env(safe-area-inset-top)); left: 30px;
        border-radius: 20px; padding: 8px 16px; background: #fff; font-weight: 600; text-decoration: none; }
</style>

<div id="ajSplash" role="dialog" aria-modal="true" aria-label="<?= esc($popup['title'], 'attr') ?>">
    <?php if ($isVideo): ?>
        <video src="<?= $src ?>" muted loop playsinline controls preload="auto"></video>
        <?php if ($link): ?>
            <a id="ajSplashOffer" href="<?= esc($link, 'attr') ?>">View offer</a>
        <?php endif; ?>
    <?php elseif ($link): ?>
        <a class="aj-media" href="<?= esc($link, 'attr') ?>"><img src="<?= $src ?>" alt="<?= esc($popup['title'], 'attr') ?>"></a>
    <?php else: ?>
        <img src="<?= $src ?>" alt="<?= esc($popup['title'], 'attr') ?>">
    <?php endif; ?>

    <button type="button" id="ajSplashSkip">Skip</button>
</div>

<script>
// Runs straight away, so the splash covers the page before it is seen
(function () {
    var CLOSE_AFTER = 15; // seconds it stays on screen (0 = until the customer taps Skip)

    var el = document.getElementById('ajSplash');
    var media = el.querySelector('img, video');
    var video = el.querySelector('video');
    var skip = document.getElementById('ajSplashSkip');
    var frequency = <?= json_encode($popup['frequency']) ?>;
    // The key changes when the admin edits the popup, so the new version shows again
    var key = <?= json_encode('aj_splash_' . $popup['id'] . '_' . $popup['updated_at']) ?>;
    var today = new Date().toDateString();
    var left = CLOSE_AFTER;
    var timer;

    try {
        if ((frequency === 'session' && sessionStorage.getItem(key)) ||
            (frequency === 'day' && localStorage.getItem(key) === today)) {
            el.remove();
            return;
        }
        sessionStorage.setItem(key, '1');
        localStorage.setItem(key, today);
    } catch (e) {}

    document.body.appendChild(el);
    document.documentElement.style.overflow = 'hidden';
    el.classList.add('open');

    function close() {
        clearInterval(timer);
        if (video) video.pause();
        el.classList.add('closing');
        document.documentElement.style.overflow = '';
        setTimeout(function () { el.remove(); }, 350);
    }

    skip.addEventListener('click', close);
    // Never leave the customer on a blank screen if the file is missing
    media.addEventListener('error', function () {
        console.warn('Popup banner: file did not load: ' + media.src);
        close();
    });

    if (CLOSE_AFTER > 0) {
        skip.textContent = 'Skip (' + left + ')';
        timer = setInterval(function () {
            left -= 1;
            if (left <= 0) close();
            else skip.textContent = 'Skip (' + left + ')';
        }, 1000);

        // Stay open if the customer taps the video or its controls
        if (video) video.addEventListener('pointerdown', function () {
            clearInterval(timer);
            skip.textContent = 'Skip';
        });
    }

    if (video) video.play().catch(function () {});
})();
</script>
<?php endif; ?>