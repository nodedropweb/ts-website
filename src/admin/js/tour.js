/* Guided tour of the admin pages. The steps come from adminTour() in _layout.php. */
(function () {
    var data = JSON.parse(document.getElementById("admin-tour").textContent)
    var seenKey = "tsw_admin_tour_seen"
    var steps, index, shield, spot, box

    var find = function (target) {
        return target ? document.querySelector('[data-tour="' + target + '"]') : null
    }

    // hidden elements, for example in the collapsed menu of a small screen
    var visible = function (el) {
        return el !== null && el.getClientRects().length > 0
    }

    function element(tag, className, parent, text) {
        var el = document.createElement(tag)
        el.className = className
        if (text !== undefined) el.textContent = text
        if (parent) parent.appendChild(el)
        return el
    }

    function place() {
        var step = steps[index]
        var target = find(step.target)
        var width = document.documentElement.clientWidth
        var height = window.innerHeight

        if (!visible(target)) {
            spot.hidden = true
            shield.classList.add("is-dark")
            box.style.left = Math.max(12, (width - box.offsetWidth) / 2) + "px"
            box.style.top = Math.max(12, (height - box.offsetHeight) / 2) + "px"
            return
        }

        var r = target.getBoundingClientRect()
        spot.hidden = false
        shield.classList.remove("is-dark")
        spot.style.left = (r.left - 6) + "px"
        spot.style.top = (r.top - 6) + "px"
        spot.style.width = (r.width + 12) + "px"
        spot.style.height = (r.height + 12) + "px"

        var left = Math.min(Math.max(12, r.left), width - box.offsetWidth - 12)
        var top = r.bottom + 16
        if (top + box.offsetHeight > height - 12) top = r.top - box.offsetHeight - 16
        // no room above or below: beside the element, or over it
        if (top < 12) {
            top = 12
            if (r.right + 16 + box.offsetWidth < width) left = r.right + 16
            else if (r.left - 16 - box.offsetWidth > 0) left = r.left - 16 - box.offsetWidth
        }
        box.style.left = left + "px"
        box.style.top = top + "px"
    }

    function show(i) {
        index = i
        var step = steps[i]
        box.textContent = ""
        element("span", "", element("div", "tour-progress", box)).style.width = (i + 1) / steps.length * 100 + "%"
        element("h5", "", box, step.title).id = "tour-title"
        element("p", "mb-3", box, step.text)

        var row = element("div", "d-flex align-items-center", box)
        element("small", "text-muted mr-auto", row, (i + 1) + " / " + steps.length)
        var button = function (label, style, action) {
            var b = element("button", "btn btn-sm ml-2 " + style, row, label)
            b.type = "button"
            b.addEventListener("click", action)
            return b
        }
        var last = i === steps.length - 1
        if (!last) button(data.labels.skip, "btn-link", close)
        if (i > 0) button(data.labels.back, "btn-outline-secondary", function () { show(i - 1) })
        var next = button(last ? data.labels.done : data.labels.next, "btn-primary", function () {
            last ? close() : show(i + 1)
        })

        var target = find(step.target)
        if (visible(target)) target.scrollIntoView({block: target.offsetHeight < window.innerHeight * .6 ? "center" : "start"})
        place()
        next.focus({preventScroll: true})
    }

    function onKey(e) {
        if (e.key === "Escape") close()
    }

    function start() {
        if (box) return
        // skip what this user or page does not have
        steps = data.steps.filter(function (s) { return !s.target || find(s.target) !== null })
        if (!steps.length) return
        shield = element("div", "tour-shield", document.body)
        spot = element("div", "tour-spot", document.body)
        box = element("div", "tour-box", document.body)
        box.setAttribute("role", "dialog")
        box.setAttribute("aria-labelledby", "tour-title")
        window.addEventListener("resize", place)
        window.addEventListener("scroll", place, true)
        document.addEventListener("keydown", onKey)
        show(0)
    }

    function close() {
        window.removeEventListener("resize", place)
        window.removeEventListener("scroll", place, true)
        document.removeEventListener("keydown", onKey)
        ;[shield, spot, box].forEach(function (el) { el.remove() })
        box = null
        try { localStorage.setItem(seenKey, "1") } catch (e) {}
    }

    var button = document.getElementById("admin-tour-start")
    if (button) {
        button.hidden = false
        button.addEventListener("click", start)
    }

    var seen = true
    try { seen = localStorage.getItem(seenKey) === "1" } catch (e) {}
    if (data.auto && !seen) start()
})()
