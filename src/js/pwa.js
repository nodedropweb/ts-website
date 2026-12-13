/* Registers the service worker and runs the "viewer as app" button on the home page */
(function () {
    "use strict"

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('sw.js').catch(function (error) {
            console.log('Service worker not registered: ' + error)
        })
    }

    var prompt = null

    // already running as installed app
    var standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone

    window.addEventListener('beforeinstallprompt', function (event) {
        if (!document.getElementById('install-viewer')) return
        event.preventDefault()
        prompt = event
    })

    function showButton() {
        var button = document.getElementById('install-viewer')
        if (button && !standalone && document.getElementById('install-help')) button.hidden = false
    }

    showButton()
    document.addEventListener('htmx:afterSwap', showButton)

    document.addEventListener('click', function (event) {
        if (!event.target.closest('#install-viewer')) return
        var dialog = document.getElementById('install-help')

        if (prompt) {
            prompt.prompt()
            prompt = null // can only be used once
        } else if (dialog && typeof dialog.showModal === 'function') {
            dialog.showModal()
        } else {
            location.href = 'viewer'
        }
    })
})();
