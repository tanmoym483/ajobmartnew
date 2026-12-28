(function () {
    'use strict';

    function b64ToUint8(b64) {
        const pad = '='.repeat((4 - b64.length % 4) % 4);

        const raw = atob(
            (b64 + pad).replace(/-/g, '+').replace(/_/g, '/')
        );

        return Uint8Array.from(
            [...raw].map(c => c.charCodeAt(0))
        );
    }

    function isPushSupported() {
        return (
            'serviceWorker' in navigator &&
            'PushManager' in window &&
            'Notification' in window
        );
    }

    function isCustomerLoggedIn() {
        return Boolean(
            window.AJ_CART_CONFIG &&
            window.AJ_CART_CONFIG.loggedIn
        );
    }

    async function sendSubscription(subscription) {
        const cfg = window.AJ_CART_CONFIG || {};

        const headers = {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        };

        if (cfg.csrfHeader && cfg.csrfHash) {
            headers[cfg.csrfHeader] = cfg.csrfHash;
        }

        try {
            const response = await fetch(
                (window.AJ_PUSH && window.AJ_PUSH.subscribeUrl)
                    || '/api/push/subscribe',
                {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: headers,
                    body: JSON.stringify(subscription)
                }
            );

            if (!response.ok) {
                console.error(
                    'AjobMart push subscription failed:',
                    response.status
                );

                return false;
            }

            console.log('AjobMart push subscription saved.');

            return true;

        } catch (error) {
            console.error(
                'AjobMart push subscription error:',
                error
            );

            return false;
        }
    }

    async function enablePush() {

        if (!isPushSupported()) {
            console.warn('Push notifications are not supported.');
            return false;
        }

        if (!isCustomerLoggedIn()) {
            console.warn('Customer login required for notifications.');
            return false;
        }

        if (!window.VAPID_PUBLIC_KEY) {
            console.error('VAPID public key is missing.');
            return false;
        }

        try {
            const permission = await Notification.requestPermission();

            if (permission !== 'granted') {
                return false;
            }

            const registration = await navigator.serviceWorker.ready;

            let subscription =
                await registration.pushManager.getSubscription();

            if (!subscription) {
                subscription =
                    await registration.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: b64ToUint8(
                            window.VAPID_PUBLIC_KEY
                        )
                    });
            }

            return await sendSubscription(subscription);

        } catch (error) {
            console.error(
                'AjobMart notification activation failed:',
                error
            );

            return false;
        }
    }

    // Make the function available for other AjobMart scripts if required.
    window.enableAjobmartPush = enablePush;


    // Re-save an existing subscription for the currently logged-in customer.
    window.addEventListener('load', async function () {

        if (!isPushSupported()) return;

        if (!isCustomerLoggedIn()) return;

        if (Notification.permission !== 'granted') return;

        try {
            const registration = await navigator.serviceWorker.ready;

            const subscription =
                await registration.pushManager.getSubscription();

            if (subscription) {
                await sendSubscription(subscription);
            }

        } catch (error) {
            console.error(
                'AjobMart existing push subscription error:',
                error
            );
        }
    });


    // Notification permission banner.
    document.addEventListener('DOMContentLoaded', function () {

        const banner = document.getElementById('push-banner');

        if (!banner) return;

        if (!isPushSupported()) return;

        if (!isCustomerLoggedIn()) return;

        if (Notification.permission !== 'default') return;

        let dismissedAt = 0;

        try {
            dismissedAt = parseInt(
                localStorage.getItem('pushDismissed') || '0',
                10
            );
        } catch (error) {
            // Continue without dismissal storage.
        }

        const recentlyDismissed =
            Date.now() - dismissedAt < 7 * 24 * 60 * 60 * 1000;

        if (recentlyDismissed) return;

        const enableButton =
            document.getElementById('push-enable-btn');

        const laterButton =
            document.getElementById('push-later-btn');

        if (!enableButton || !laterButton) return;

        banner.style.display = 'block';

        enableButton.addEventListener('click', async function () {

            enableButton.disabled = true;

            const originalText = enableButton.textContent;

            enableButton.textContent = 'Enabling...';

            const success = await enablePush();

            if (success) {
                banner.style.display = 'none';
            } else {
                enableButton.disabled = false;
                enableButton.textContent = originalText;

                if (Notification.permission === 'denied') {
                    alert(
                        'Notifications are blocked. Please allow notifications in your browser or app settings.'
                    );

                    banner.style.display = 'none';
                } else {
                    alert(
                        'Unable to enable notifications. Please try again.'
                    );
                }
            }
        });

        laterButton.addEventListener('click', function () {

            try {
                localStorage.setItem(
                    'pushDismissed',
                    String(Date.now())
                );
            } catch (error) {
                // Ignore storage errors.
            }

            banner.style.display = 'none';
        });
    });

})();