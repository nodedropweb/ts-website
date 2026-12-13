/* Game covers and screenshots appear while scrolling. Without JavaScript they are simply visible. */
(function () {
    "use strict"

    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return

    var observer = new IntersectionObserver(function (entries) {
        var delay = 0

        entries.forEach(function (entry) {
            if (!entry.isIntersecting) return

            // whatever enters the screen together appears one after the other
            entry.target.style.setProperty('--reveal-delay', Math.min(delay++ * 70, 560) + 'ms')
            entry.target.classList.add('is-revealed')
            observer.unobserve(entry.target)
        })
    }, {threshold: 0.15})

    function watch() {
        Array.prototype.forEach.call(document.querySelectorAll('.game-tile:not(.reveal), .game-gallery a:not(.reveal)'), function (item) {
            item.classList.add('reveal')
            observer.observe(item)
        })
    }

    watch()
    document.addEventListener('htmx:afterSwap', watch)
})();
