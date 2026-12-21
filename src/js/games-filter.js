/* Search and filters on the games page. Without JavaScript the bar stays hidden and all games are shown. */
(function () {
    "use strict"

    init()
    document.addEventListener('htmx:afterSwap', init) // new page content, new elements

    function init() {
        var bar = document.querySelector('[data-game-filter]')
        var grid = document.querySelector('.game-grid')
        if (!bar || !grid || bar.dataset.ready) return
        bar.dataset.ready = '1'

        var tiles = Array.prototype.slice.call(grid.querySelectorAll('.game-tile'))
        var chips = Array.prototype.slice.call(bar.querySelectorAll('.game-chip'))
        var search = bar.querySelector('[data-filter-search]')
        var count = bar.querySelector('[data-filter-count]')
        var empty = document.querySelector('[data-filter-empty]')
        var active = chips[0]

        function isLive(tile) {
            var badge = tile.querySelector('.now-playing')
            return !!badge && !badge.hidden
        }

        function matches(tile, chip) {
            var kind = chip.dataset.chip
            if (kind === 'all') return true
            if (kind === 'live') return isLive(tile)
            if (kind === 'keen') return parseInt(tile.dataset.keen, 10) > 0
            return new RegExp(chip.dataset.match, 'i').test(tile.dataset.genre)
        }

        // chips which would show nothing are not offered
        function updateChips() {
            chips.forEach(function (chip) {
                if (chip.dataset.chip === 'all') return
                var any = tiles.some(function (tile) { return matches(tile, chip) })
                chip.hidden = !any && chip !== active
            })
        }

        function apply() {
            var words = search.value.toLowerCase().split(/\s+/).filter(Boolean)
            var shown = 0

            tiles.forEach(function (tile) {
                var ok = matches(tile, active) && words.every(function (word) {
                    return tile.dataset.search.indexOf(word) !== -1
                })
                tile.hidden = !ok
                if (ok) shown++
            })

            var filtered = active.dataset.chip !== 'all' || words.length > 0
            count.textContent = filtered ? shown + ' / ' + tiles.length : ''
            if (empty) empty.hidden = shown > 0
        }

        chips.forEach(function (chip) {
            chip.addEventListener('click', function () {
                // a second click on the same chip switches the filter off again
                active = (chip === active && chip.dataset.chip !== 'all') ? chips[0] : chip
                chips.forEach(function (c) {
                    var on = c === active
                    c.classList.toggle('is-active', on)
                    c.setAttribute('aria-pressed', on ? 'true' : 'false')
                })
                apply()
            })
        })

        search.addEventListener('input', apply)

        // "/" jumps to the search, like on most game sites
        document.addEventListener('keydown', function (event) {
            if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) return
            if (/^(input|textarea|select)$/i.test(event.target.tagName) || event.target.isContentEditable) return
            if (!document.body.contains(search)) return
            event.preventDefault()
            search.focus()
        })

        // the "playing now" badges are updated every ten seconds
        setInterval(function () {
            if (!document.body.contains(bar)) return
            updateChips()
            if (active.dataset.chip === 'live') apply()
        }, 10000)

        bar.hidden = false
        updateChips()
        apply()
    }
})()
