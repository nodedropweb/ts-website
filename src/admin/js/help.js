/* Help tooltips of the admin pages. The rules come from _help.php, they also apply to
 * elements which scripts add later. */
(function () {
    var rules = JSON.parse(document.getElementById("admin-help").textContent)
    var tip = document.createElement("div")
    var current = null
    tip.className = "help-tip"
    tip.id = "admin-help-tip"
    tip.setAttribute("role", "tooltip")

    // the control a node stands for: itself, or the field of a label around a hidden checkbox
    function controls(node) {
        var list = [node]
        if (node.tagName === "LABEL" && node.control) list.push(node.control)
        if (node.classList.contains("custom-control") || node.classList.contains("custom-file")) {
            var input = node.querySelector("input")
            if (input) list.push(input)
        }
        return list
    }

    function matches(el, selector) {
        try { return el.matches(selector) } catch (e) { return false } // :has() in old browsers
    }

    function lookup(node) {
        for (; node && node !== document.body; node = node.parentElement) {
            var candidates = controls(node)
            for (var i = 0; i < rules.length; i++) {
                for (var j = 0; j < candidates.length; j++) {
                    if (matches(candidates[j], rules[i][0])) return {el: node, control: candidates[j], text: rules[i][1]}
                }
            }
        }
        return null
    }

    function hide() {
        if (!current) return
        current.control.removeAttribute("aria-describedby")
        tip.remove()
        current = null
    }

    function show(found) {
        if (current && current.el === found.el) return
        hide()
        current = found
        // the browser must not show its own tooltip on top
        ;[found.el, found.control].forEach(function (el) { el.removeAttribute("title") })
        tip.textContent = found.text
        document.body.appendChild(tip)
        found.control.setAttribute("aria-describedby", tip.id)

        var r = found.el.getBoundingClientRect()
        var left = Math.min(Math.max(8, r.left + r.width / 2 - tip.offsetWidth / 2),
            document.documentElement.clientWidth - tip.offsetWidth - 8)
        var top = r.bottom + 8
        if (top + tip.offsetHeight > window.innerHeight - 8) top = r.top - tip.offsetHeight - 8
        tip.style.left = left + "px"
        tip.style.top = top + "px"
    }

    var handle = function (e) {
        var found = e.target instanceof Element ? lookup(e.target) : null
        found ? show(found) : hide()
    }

    document.addEventListener("mouseover", handle)
    document.addEventListener("focusin", handle)
    document.addEventListener("focusout", hide)
    document.addEventListener("click", hide, true)
    document.addEventListener("keydown", function (e) { if (e.key === "Escape") hide() })
    window.addEventListener("scroll", hide, true)
})()
