/* Turns notifications of this browser on and off, see push.php */
$(function () {
    "use strict"
    var box = document.getElementById('push-device')
    if (!box) return

    function show(state, on) {
        box.querySelectorAll('[data-push-state]').forEach(function (el) {
            el.hidden = el.getAttribute('data-push-state') !== state
        })
        box.querySelector('[data-push-action="enable"]').hidden = on !== false
        box.querySelector('[data-push-action="test"]').hidden = on !== true
        box.querySelector('[data-push-action="disable"]').hidden = on !== true
    }

    function api(data) {
        return fetch('api/push.php', {
            method: 'POST',
            headers: {'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content},
            body: new URLSearchParams(data),
            credentials: 'same-origin'
        }).then(function (response) { return response.json() }).then(function (json) {
            if (!json.success) throw new Error('refused')
        })
    }

    // errors are shown on the page and noted on the server
    function report(text) {
        api({action: 'report', text: text}).catch(function () {})
    }

    function fail(step, error, on) {
        var reason = step + ': ' + (error && (error.name + ' ' + error.message) || 'unknown')
        // some browsers (e.g. Ecosia) offer notifications but have no push service behind them
        show(/push service/i.test(reason) ? 'noservice' : 'error', on)
        box.querySelector('[data-push-reason]').textContent = reason
        report(reason)
    }

    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        show('unsupported')
        report('unsupported')
        return
    }

    var key = Uint8Array.from(atob(box.dataset.key.replace(/-/g, '+').replace(/_/g, '/')), function (c) { return c.charCodeAt(0) })

    function save(subscription) {
        var json = subscription.toJSON()
        return api({action: 'subscribe', endpoint: json.endpoint, p256dh: json.keys.p256dh, auth: json.keys.auth})
    }

    function subscription() {
        return navigator.serviceWorker.ready.then(function (registration) { return registration.pushManager.getSubscription() })
    }

    function refresh() {
        if (Notification.permission === 'denied') {
            report('blocked')
            return show('blocked')
        }

        subscription().then(function (current) {
            if (!current || Notification.permission !== 'granted') return show('off', false)
            // tells the server again, somebody else may have been logged in here before
            return save(current).then(function () { show('on', true) })
        }).catch(function (error) { fail('check', error, false) })
    }

    box.addEventListener('click', function (event) {
        var button = event.target.closest('[data-push-action]')
        if (!button) return
        var action = button.getAttribute('data-push-action')
        button.disabled = true

        var work
        if (action === 'enable') {
            work = Notification.requestPermission().then(function (permission) {
                if (permission !== 'granted') return report('permission ' + permission)
                return navigator.serviceWorker.ready.then(function (registration) {
                    return registration.pushManager.subscribe({userVisibleOnly: true, applicationServerKey: key})
                }).then(save)
            }).then(refresh)
        } else if (action === 'disable') {
            work = subscription().then(function (current) {
                if (!current) return
                return api({action: 'unsubscribe', endpoint: current.endpoint}).then(function () { return current.unsubscribe() })
            }).then(refresh)
        } else {
            work = api({action: 'test'}).then(function () {
                show('sent', true)
                return new Promise(function (resolve) { setTimeout(resolve, 10000) })
            })
        }

        work.catch(function (error) { fail(action, error, action !== 'enable') })
            .then(function () { button.disabled = false })
    })

    refresh()
})
