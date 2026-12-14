/*
 * Service worker. Pages are always loaded from the server (they contain live data,
 * login state and CSRF tokens) and are never stored. Only static files are cached.
 */
var CACHE = 'tsw-static-v1'
var OFFLINE = 'offline.html'

self.addEventListener('install', function (event) {
    event.waitUntil(caches.open(CACHE).then(function (cache) { return cache.add(OFFLINE) }))
    self.skipWaiting()
})

self.addEventListener('activate', function (event) {
    event.waitUntil(caches.keys().then(function (keys) {
        return Promise.all(keys.filter(function (key) { return key !== CACHE }).map(function (key) { return caches.delete(key) }))
    }).then(function () { return self.clients.claim() }))
})

self.addEventListener('fetch', function (event) {
    var request = event.request
    var url = new URL(request.url)
    var scope = new URL(self.registration.scope)

    if (request.method !== 'GET' || url.origin !== scope.origin || url.pathname.indexOf(scope.pathname) !== 0) return

    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(function () { return caches.match(OFFLINE) }))
        return
    }

    var path = url.pathname.slice(scope.pathname.length)
    if (!/^(css|js|lib|img)\//.test(path)) return

    // Libraries have the version in their path, so a cached copy never gets outdated.
    // Everything else asks the server first and uses the cache only without a connection.
    var cacheFirst = path.indexOf('lib/') === 0

    event.respondWith(caches.open(CACHE).then(function (cache) {
        function load() {
            return fetch(request).then(function (response) {
                if (response.ok) cache.put(request, response.clone())
                return response
            })
        }

        return cache.match(request).then(function (cached) {
            if (cacheFirst) return cached || load()
            return load().catch(function (error) {
                if (cached) return cached
                throw error
            })
        })
    }))
})

self.addEventListener('push', function (event) {
    var data = event.data ? event.data.json() : {}

    event.waitUntil(self.registration.showNotification(data.title || 'TeamSpeak', {
        body: data.body || '',
        icon: 'img/icons/defaulticon-256.png',
        tag: data.tag,
        data: {url: data.url || ''}
    }))
})

self.addEventListener('notificationclick', function (event) {
    event.notification.close()
    var url = new URL(event.notification.data.url, self.registration.scope).href

    event.waitUntil(self.clients.matchAll({type: 'window', includeUncontrolled: true}).then(function (windows) {
        var open = windows.filter(function (client) { return client.url === url })[0]
        return open ? open.focus() : self.clients.openWindow(url)
    }))
})
