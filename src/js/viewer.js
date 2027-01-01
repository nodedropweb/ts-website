// for people who may use the video js/webclient.js brings the channels together with the state of its video rooms
if (!window.VIEWER_MANUAL_REFRESH) setInterval(refreshViewer, 10 * 1000)

function showViewer(html) {
    // the rows are replaced, an open popover would stay forever
    $(".client-popover").remove()
    $(".viewer-container").html(html)
    updateHooks()
}

function refreshViewer() {
    var showError = function () {
        $(".viewer-container").hide()
        $(".viewer-error").show()
    }

    var showData = function () {
        $(".viewer-container").show()
        $(".viewer-error").hide()
    }

    $.ajax({
        url: "api/getviewerhtml.php",
        success: function (result) {
            showViewer(result)
            showData()
        },
        error: function(result) {
            showError()
        },
        complete: function () {
            $(".viewer-container").addClass("loaded")
        }
    })
}

// Re-binds all interactive viewer handlers after the container HTML is replaced.
// Called once on page load (DOMContentLoaded) and after every AJAX refresh.
function updateHooks() {
    var container = $(".viewer-container")

    // show-empty-channels toggle
    var buttons = $("[data-emptychannels]")
    var applyEmptyChannelsState = function () {
        var hideEmpty = Cookies.get("tswebsite_hide_empty_channels") === "true"
        var emptyChannels = container.find(".not-occupied")

        if (hideEmpty) {
            emptyChannels.hide()
            buttons.filter('[data-emptychannels="hide"]').hide()
            buttons.filter('[data-emptychannels="show"]').show()
        } else {
            emptyChannels.show()
            buttons.filter('[data-emptychannels="hide"]').show()
            buttons.filter('[data-emptychannels="show"]').hide()
        }
    }

    applyEmptyChannelsState()

    buttons.off("click").on("click", function (e) {
        var el = $(this)
        var hideEmpty = el.data("emptychannels") === "hide"
        Cookies.set("tswebsite_hide_empty_channels", hideEmpty ? "true" : "false", {expires: 365})
        applyEmptyChannelsState()
    })

    // Banner and description of a channel; must not reach the connect handler of the channel
    container.find(".channel-info-btn").off("click keypress").on("click keypress", function (e) {
        e.stopPropagation()
        if (e.type === "click") {
            showChannelInfo($(this).data("cid"), String($(this).data("name")))
        }
    })

    // Number of people in the video room, a link to the part about it
    container.find("a.wc-badge").off("click keypress").on("click keypress", function (e) {
        e.stopPropagation()
    })

    // ENTER key on focused channel
    container.find("[data-channelid]").off("keypress").on("keypress", function (e) {
        if (e.which === 13) {
            $(this).click()
        }
    })

    // Click to connect to channel
    container.find("[data-channelid]").off("click").on("click", function (e) {
        if ($(this).parent(".channel-container").hasClass("is-spacer")) {
            return
        }
        var cid = $(this).data("channelid")
        // js/webclient.js changes the channel itself
        if (window.changeChannel && window.changeChannel(cid)) {
            return
        }
        if (!confirm(VIEWER_LANG.connection_alert)) {
            return
        }
        connectToChannel(cid)
    })

    // Hover / focus for client popovers
    container.find(".client-container").off("mouseenter mouseleave focusin focusout")
        .hover(function () {
            showPopover($(this).find(".client-name"))
        }, function () {
            $(this).find(".client-name").popover("hide")
        })
        .on("focusin focusout", function (e) {
            if (e.type === "focusin") {
                showPopover($(this).find(".client-name"))
            } else {
                $(this).find(".client-name").popover("hide")
            }
        })

    // Initialise popovers on client names
    container.find(".client-container .client-name").popover({
        title: VIEWER_LANG.client_info,
        content: function () {
            return '<div class="status-loader position-relative p-3"><div class="loader"></div></div>'
        },
        html: true,
        template: '<div class="popover client-popover" role="tooltip"><h3 class="popover-header"></h3><div class="popover-body"></div></div>',
        placement: "bottom",
        trigger: "manual"
    })
}

// show the viewer tip if no cookie present
if (!Cookies.get("tswebsite_viewertip_hide")) {
    var alert = $("#server-viewer-tip")
    alert.show()

    alert.find(".close").click(function (e) {
        e.preventDefault()
        Cookies.set("tswebsite_viewertip_hide", true, {expires: 365});
    })
}

function connectToChannel(cid) {
    window.location = "ts3server://" + TS3_DISPLAY_IP + "/?cid=" + cid
}

function showChannelInfo(cid, name) {
    var modal = $("#channel-info-modal")
    var body = modal.find(".modal-body")

    modal.find(".modal-title").text(name)
    modal.find("[data-connect]").data("cid", cid)
    body.html('<div class="status-loader position-relative p-3"><div class="loader"></div></div>')
    modal.modal("show")

    $.ajax({
        url: "api/getchannelinfo.php",
        data: { cid: cid },
        success: function (result) {
            body.html(result)
        },
        error: function () {
            body.text(VIEWER_LANG.viewer_error)
        }
    })
}

$("#channel-info-modal [data-connect]").on("click", function () {
    var cid = $(this).data("cid")
    if (window.changeChannel && window.changeChannel(cid)) {
        $("#channel-info-modal").modal("hide")
        return
    }
    connectToChannel(cid)
})

// Content of the popover of a user: name and state, groups and times
function clientCard(el, data) {
    var row = el.closest(".client-container")
    var channel = row.parent().children(".channel").find(".channel-name").text().replace(/[║╔╝]/g, "").trim()

    var state = ["online", VIEWER_LANG.status_online]
    if (Number(data.client_output_muted)) state = ["muted", VIEWER_LANG.sound_muted]
    else if (Number(data.client_input_muted)) state = ["muted", VIEWER_LANG.mic_muted]
    if (Number(data.client_away)) {
        state = ["away", data.client_away_message ? VIEWER_LANG.away + ": " + data.client_away_message : VIEWER_LANG.away]
    }

    // the picture of the person, or the first letter of the name
    var avatar = row.attr("data-avatar")
    var picture = avatar
        ? '<img class="cp-avatar" src="' + escapeHtml(avatar) + '" width="56" height="56" alt="">'
        : '<span class="cp-avatar">' + escapeHtml(Array.from(String(data.client_nickname).trim())[0] || "?") + '</span>'

    var groups = row.find(".client-icons img").map(function () {
        var name = $(this).attr("data-original-title") || $(this).attr("title")
        return name ? '<li><img src="' + escapeHtml($(this).attr("src")) + '" alt="">' + escapeHtml(name) + '</li>' : ""
    }).get().join("")

    var fact = function (icon, label, value) {
        return '<li><i class="fas fa-fw ' + icon + '" aria-hidden="true"></i><span>' + label + '</span><b>' + escapeHtml(value) + '</b></li>'
    }

    return '<div class="cp-head">'
        + picture
        + '<div><div class="cp-name">' + escapeHtml(data.client_nickname) + '</div>'
        + '<div class="cp-state is-' + state[0] + '">' + escapeHtml(state[1]) + (channel ? " · " + escapeHtml(channel) : "") + '</div></div></div>'
        + (groups ? '<ul class="cp-groups">' + groups + '</ul>' : "")
        + '<ul class="cp-facts">'
        + fact("fa-bolt", VIEWER_LANG.last_active, dayjs().subtract(Math.round(data.client_idle_time / 1000), "second").fromNow())
        + fact("fa-clock", VIEWER_LANG.online_time, dayjs.unix(data.client_lastconnected).fromNow(true))
        + fact("fa-calendar-alt", VIEWER_LANG.first_joined, dayjs.unix(data.client_created).fromNow())
        + '</ul>'
}

// Popover helper
function showPopover(el) {
    el.popover("show")

    var cldbid = el.parent().data("clientdbid")

    if (!cldbid) {
        return
    }

    var popoverDebounceMs = 250

    setTimeout(function () {
        var popoverId = el.attr("aria-describedby")

        if (!$("#" + popoverId).length) {
            return
        }

        $.ajax({
            url: "api/getclientinfo.php",
            data: { cldbid: cldbid },
            success: function (result) {
                if (!result.success) {
                    updatePopover(el.attr("aria-describedby"), "Result error", result.message || ":(")
                    return
                }

                var describeSeconds = function (seconds) {
                    return dayjs().subtract(seconds, 'second').fromNow()
                }

                var describeTimestamp = function (timestamp, skipSuffix) {
                    if (skipSuffix === undefined)
                        skipSuffix = true
                    return dayjs.unix(timestamp).fromNow(skipSuffix)
                }

                updatePopover(popoverId, "", clientCard(el, result.data))
            },
            error: function () {
                updatePopover(popoverId, "Ajax error", VIEWER_LANG.viewer_error)
            },
            complete: function () {
                el.popover("update")
            }
        })
    }, popoverDebounceMs)
}

function updatePopover(id, header, body) {
    if (!id) return
    var popover = $("#" + id)
    popover.find(".popover-header").html(header)
    popover.find(".popover-body").html(body)
}

// Initial hook binding after DOM is ready
$(function () {
    updateHooks()
})
