/*
 * Looks after page changes done by htmx (hx-boost). Only pages whose template sets $boost take part,
 * links to all other pages load normally. Scripts with page content listen to htmx:afterSwap themselves.
 */
(function () {
    "use strict"

    if (!window.htmx) return

    function updateNavigation() {
        var current = location.pathname

        Array.prototype.forEach.call(document.querySelectorAll('#main-navbar .navbar-nav .nav-link[href]'), function (link) {
            var href = link.getAttribute('href')
            if (href === '#') return
            var path = new URL(href, document.baseURI).pathname
            link.parentNode.classList.toggle('active', current === path || current.indexOf(path + '/') === 0)
        })

        // the language chooser returns to the page we are on now
        var returnTo = document.querySelector('input[name="return-to"]')
        if (returnTo) returnTo.value = current
    }

    document.addEventListener('htmx:beforeSwap', function (event) {
        // something unexpected (maintenance page, error): load it the normal way
        if (event.detail.xhr.responseText.indexOf('id="page"') === -1) {
            event.detail.shouldSwap = false
            location.href = event.detail.pathInfo.finalRequestPath
        } else {
            $('.tooltip').remove()
        }
    })

    function loadNormally(event) {
        location.href = event.detail.pathInfo.finalRequestPath
    }

    document.addEventListener('htmx:responseError', loadNormally)
    document.addEventListener('htmx:sendError', loadNormally)

    document.addEventListener('htmx:afterSwap', function () {
        $('#mainNavbarNavDropdown.show').collapse('hide')

        // embedded videos stay blocked or get loaded according to the consent
        if (window.klaro && window.klaroConfig) window.klaro.getManager(window.klaroConfig).applyConsents()
    })

    // the address is updated after the swap
    document.addEventListener('htmx:pushedIntoHistory', updateNavigation)

    // with a <base> element "#section" links would lead to the home page
    document.addEventListener('click', function (event) {
        var link = event.target.closest('#page a[href^="#"]')
        if (!link || link.getAttribute('href').length < 2 || !document.querySelector('base')) return

        var target = document.getElementById(decodeURIComponent(link.getAttribute('href').slice(1)))
        if (target) {
            event.preventDefault()
            target.scrollIntoView({behavior: 'smooth'})
        }
    })
})();
