function b64ToUint8(b64) {
  const pad = '='.repeat((4 - b64.length % 4) % 4);
  const raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
  return Uint8Array.from([...raw].map(c => c.charCodeAt(0)));
}

async function sendSubscription(sub) {
  const cfg = window.AJ_CART_CONFIG || {};
  const headers = { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
  if (cfg.csrfHeader && cfg.csrfHash) headers[cfg.csrfHeader] = cfg.csrfHash;

  const r = await fetch((window.AJ_PUSH && window.AJ_PUSH.subscribeUrl) || '/api/push/subscribe', {
    method: 'POST',
    credentials: 'same-origin',
    headers: headers,
    body: JSON.stringify(sub)
  });
  if (!r.ok) console.error('Push subscribe failed:', r.status);
  return r.ok;
}

async function enablePush() {
  if (!('serviceWorker' in navigator) || !('PushManager' in window)) return false;
  if (!window.VAPID_PUBLIC_KEY) return false;
  if (await Notification.requestPermission() !== 'granted') return false;

  const reg = await navigator.serviceWorker.ready;
  let sub = await reg.pushManager.getSubscription();
  if (!sub) {
    sub = await reg.pushManager.subscribe({
      userVisibleOnly: true,
      applicationServerKey: b64ToUint8(window.VAPID_PUBLIC_KEY)
    });
  }
  return sendSubscription(sub);
}

// If the user already allowed notifications, quietly re-save the subscription
// (keeps the database current and links it to the logged-in user).
window.addEventListener('load', async () => {
  if (!('serviceWorker' in navigator) || !('PushManager' in window)) return;
  if (Notification.permission !== 'granted') return;
  const reg = await navigator.serviceWorker.ready;
  const sub = await reg.pushManager.getSubscription();
  if (sub) sendSubscription(sub);
});


document.addEventListener('DOMContentLoaded', function () {
  var banner = document.getElementById('push-banner');
  if (!banner) return;

  var unsupported = !('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window);
  var dismissedAt = 0;
  try { dismissedAt = parseInt(localStorage.getItem('pushDismissed') || '0', 10); } catch (e) {}
  var recentlyDismissed = Date.now() - dismissedAt < 7 * 24 * 3600 * 1000;

  if (unsupported || Notification.permission !== 'default' || recentlyDismissed) return;
  banner.style.display = 'block';

  document.getElementById('push-enable-btn').addEventListener('click', async function () {
    var ok = await enablePush();
    banner.style.display = 'none';
    if (!ok && Notification.permission === 'denied') {
      alert('Notifications are blocked. You can allow them in your browser or app settings.');
    }
  });

  document.getElementById('push-later-btn').addEventListener('click', function () {
    try { localStorage.setItem('pushDismissed', String(Date.now())); } catch (e) {}
    banner.style.display = 'none';
  });
});