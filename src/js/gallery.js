/* Screenshot viewer for game pages. Without JavaScript the thumbnails link to the full image. */
(function () {
    "use strict"

    init()
    document.addEventListener('htmx:afterSwap', init) // new page content, new elements

    function init() {
        var links = Array.prototype.slice.call(document.querySelectorAll('.game-gallery a'))
        var dialog = document.getElementById('game-lightbox')
        if (!links.length || !dialog || typeof dialog.showModal !== 'function') return

        var image = dialog.querySelector('img')
        var counter = dialog.querySelector('.game-lightbox-counter')
        var current = 0

        function show(index) {
            current = (index + links.length) % links.length
            image.src = links[current].href
            image.alt = links[current].querySelector('img').alt
            counter.textContent = (current + 1) + ' / ' + links.length
        }

        links.forEach(function (link, index) {
            link.addEventListener('click', function (e) {
                e.preventDefault()
                show(index)
                dialog.showModal()
            })
        })

        dialog.addEventListener('click', function (e) {
            var button = e.target.closest('[data-lightbox]')
            if (button) {
                var action = button.getAttribute('data-lightbox')
                if (action === 'close') dialog.close()
                else show(current + (action === 'next' ? 1 : -1))
            } else if (e.target === dialog) {
                dialog.close()
            }
        })

        dialog.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowRight') show(current + 1)
            if (e.key === 'ArrowLeft') show(current - 1)
        })
    }
})();
