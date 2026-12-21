/* "Right now in TeamSpeak" card on the home page: who is online and in which game. Refreshes itself. */
(function () {
    "use strict"

    var timer = null
    init()
    document.addEventListener('htmx:afterSwap', init) // new page content, new elements

    function init() {
        clearInterval(timer)
        var card = document.querySelector('[data-online-now]')
        if (!card) return

        var list = card.querySelector('[data-online-now-list]')
        var busy = false

        function el(tag, className, text) {
            var node = document.createElement(tag)
            if (className) node.className = className
            if (text !== undefined) node.textContent = text
            return node
        }

        function render(data) {
            list.textContent = ''
            data.games.forEach(function (game) {
                var row = el('a', 'interest-row')
                row.href = 'spiele/' + encodeURIComponent(game.slug)
                row.setAttribute('hx-boost', 'true')

                if (game.cover) {
                    var img = el('img')
                    img.src = game.cover
                    img.alt = ''
                    img.loading = 'lazy'
                    row.appendChild(img)
                } else {
                    var icon = el('span', 'interest-row-icon')
                    icon.style.background = game.accent
                    icon.appendChild(el('i', 'fas ' + game.icon))
                    row.appendChild(icon)
                }

                var text = el('span', 'interest-row-text')
                text.appendChild(el('strong', '', game.title))
                text.appendChild(el('span', 'interest-row-names', game.names.join(', ')))
                row.appendChild(text)

                var count = el('span', 'interest-row-count')
                count.appendChild(el('i', 'fas fa-user'))
                count.appendChild(document.createTextNode(' ' + game.names.length))
                row.appendChild(count)
                list.appendChild(row)
            })

            if (data.others.length) {
                var other = el('p', 'online-now-others mb-0')
                other.appendChild(el('i', 'fas fa-headset'))
                other.appendChild(document.createTextNode(' ' + card.dataset.othersLabel + ' ' + data.others.join(', ')))
                list.appendChild(other)
            }

            card.hidden = !data.games.length && !data.others.length
            if (window.htmx) window.htmx.process(list)
        }

        function load() {
            if (busy || document.hidden || !document.body.contains(card)) return
            busy = true
            fetch('api/online-now.php', {headers: {Accept: 'application/json'}})
                .then(function (response) { return response.json() })
                .then(function (data) { if (data.success) render(data) })
                .catch(function () {})
                .then(function () { busy = false })
        }

        load()
        timer = setInterval(load, 20000)
        document.addEventListener('visibilitychange', load)
    }
})()
