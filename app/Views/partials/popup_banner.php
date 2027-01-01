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
    /* Bottom sheet: sits at the bottom of the screen and slides up */
    #ajPopupModal .modal-dialog { display: flex; align-items: flex-end; min-height: 100%;
        max-width: 500px; margin: 0 auto; }
    #ajPopupModal.fade .modal-dialog { transform: translateY(100%); transition: transform .45s ease-out; }
    #ajPopupModal.show .modal-dialog { transform: none; }
    #ajPopupModal .modal-content { border: 0; border-radius: 18px 18px 0 0;
        padding: 12px 12px calc(12px + env(safe-area-inset-bottom)); }
    #ajPopupModal .btn-close { position: absolute; top: 18px; right: 18px; z-index: 2; }
</style>

<div class="modal fade" id="ajPopupModal" tabindex="-1"
     aria-label="<?= esc($popup['title'], 'attr') ?>" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">

            <button type="button" class="btn-close bg-white rounded-circle p-2 opacity-100 shadow"
                    data-bs-dismiss="modal" aria-label="Close"></button>

            <?php if ($isVideo): ?>
                <video src="<?= $src ?>" class="w-100 rounded" style="max-height:75vh"
                       muted loop playsinline controls preload="metadata"></video>
                <?php if ($link): ?>
                    <a href="<?= esc($link, 'attr') ?>" class="btn btn-light w-100 mt-2">View offer</a>
                <?php endif; ?>
            <?php else: ?>
                <?php if ($link): ?><a href="<?= esc($link, 'attr') ?>"><?php endif; ?>
                <img src="<?= $src ?>" alt="<?= esc($popup['title'], 'attr') ?>"
                     class="d-block mx-auto rounded" style="max-width:100%;max-height:75vh">
                <?php if ($link): ?></a><?php endif; ?>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
// Wait for "load" so Bootstrap is ready even if its script comes later in the page
window.addEventListener('load', function () {
    var OPEN_AFTER = 3;   // seconds after the page loads
    var CLOSE_AFTER = 10; // seconds it stays open (0 = until the customer closes it)

    var el = document.getElementById('ajPopupModal');
    var video = el.querySelector('video');
    var frequency = <?= json_encode($popup['frequency']) ?>;
    // The key changes when the admin edits the popup, so the new version shows again
    var key = <?= json_encode('aj_popup_modal_' . $popup['id'] . '_' . $popup['updated_at']) ?>;
    var today = new Date().toDateString();
    var timer;

    if (!window.bootstrap) {
        console.warn('Popup banner: Bootstrap JavaScript is not loaded on this page.');
        return;
    }

    try {
        if ((frequency === 'session' && sessionStorage.getItem(key)) ||
            (frequency === 'day' && localStorage.getItem(key) === today)) {
            console.info('Popup banner: already shown, skipping.');
            return;
        }
    } catch (e) {}

    // Keeps the modal above any hidden or positioned page sections
    document.body.appendChild(el);
    var modal = new bootstrap.Modal(el);

    function stopTimer() { clearTimeout(timer); }

    function show() {
        // Wait if the customer has another modal open (login, address, search...)
        if (document.querySelector('.modal.show')) {
            setTimeout(show, 1000);
            return;
        }
        modal.show();
    }

    el.addEventListener('shown.bs.modal', function () {
        try {
            sessionStorage.setItem(key, '1');
            localStorage.setItem(key, today);
        } catch (e) {}

        if (video) video.play().catch(function () {});
        if (CLOSE_AFTER > 0) timer = setTimeout(function () { modal.hide(); }, CLOSE_AFTER * 1000);
    });

    el.addEventListener('hidden.bs.modal', function () {
        stopTimer();
        if (video) video.pause();
    });

    if (video) {
        // Stay open if the customer taps the video or its controls
        video.addEventListener('pointerdown', stopTimer);
        setTimeout(show, OPEN_AFTER * 1000);
    } else {
        var image = new Image();
        image.onload = function () { setTimeout(show, OPEN_AFTER * 1000); };
        image.onerror = function () { console.warn('Popup banner: image did not load: ' + image.src); };
        image.src = el.querySelector('img').src;
    }
});
</script>
<?php endif; ?>