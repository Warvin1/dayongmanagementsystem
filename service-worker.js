// Service worker: nag-cache sa app ug nagdumala sa push notifications.
const cacheName = "dms-v18";

// Install event: modagan kung unang beses gi-install ang service worker.
self.addEventListener("install", (event) => {
  event.waitUntil(
    // Nagbukas sa app cache ug nagbutang sa kinahanglan nga static files.
    caches.open(cacheName).then((cache) => cache.addAll([
      "./",
      "./index.html",
      "./login.html",
      "./signup.html",
      "./dashboard.html",
      "./announcements.html",
      "./calendar.html",
      "./members.html",
      "./notifications.html",
      "./download.html",
      "./app.css",
      "./app.js",
      "./supabase-config.js",
      "./icon.svg",
      "./icon-192.png",
      "./icon-512.png"
    ]))
  );
  self.skipWaiting();
});

// Activate event: mopuli sa bag-ong cache ug motangtang sa tigulang.
self.addEventListener("activate", (event) => {
  event.waitUntil(
    caches.keys().then((keys) => Promise.all(
      keys.filter((key) => key !== cacheName).map((key) => caches.delete(key))
    ))
  );
  self.clients.claim();
});

// Fetch event: mogamit og network una, dayon cache kung walay internet.
self.addEventListener("fetch", (event) => {
  if (event.request.method !== "GET") return;
  event.respondWith(
    fetch(event.request).catch(async () => {
      const cached = await caches.match(event.request);
      return cached || caches.match("./login.html");
    })
  );
});

// Push event: mobasa sa notification payload ug mopakita sa device.
self.addEventListener("push", (event) => {
  // Default payload kung walay data nga nadawat.
  let payload = {};
  // Ang push data kasagarang JSON; fallback ra kini kung plain text.
  try {
    payload = event.data ? event.data.json() : {};
  } catch {
    payload = { body: event.data ? event.data.text() : "" };
  }

  const title = payload.title || "DMS update";
  // Notification options: text, icon tag, vibration, ug target URL.
  const options = {
    body: payload.body || "There is a new DMS update.",
    tag: payload.tag || `dms-${Date.now()}`,
    renotify: true,
    vibrate: [200, 100, 200],
    data: { url: payload.url || "dashboard.html" }
  };

  event.waitUntil(self.registration.showNotification(title, options));
});

// Notification click: moabli o mo-focus sa target nga page.
self.addEventListener("notificationclick", (event) => {
  event.notification.close();
  const requestedUrl = new URL(event.notification.data?.url || "dashboard.html", self.registration.scope);
  const targetUrl = requestedUrl.origin === self.location.origin
    ? requestedUrl.href
    : new URL("dashboard.html", self.registration.scope).href;

  event.waitUntil(
    self.clients.matchAll({ type: "window", includeUncontrolled: true }).then((clients) => {
      for (const client of clients) {
        if (client.url.startsWith(self.registration.scope) && "focus" in client) {
          return client.navigate(targetUrl).then(() => client.focus());
        }
      }
      return self.clients.openWindow(targetUrl);
    })
  );
});
