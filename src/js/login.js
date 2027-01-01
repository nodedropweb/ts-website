var openLoginModal

$(function () {
    "use strict"
    var lm = $("#loginModal")
    var accounts
    var selectedCldbid

    lm.find("#loginModal-codeconfirm").submit(function (e) {
        e.preventDefault()
        var codeInput = $(e.target[0])
        var code = codeInput.val()

        callLoginApi("login", {cldbid: selectedCldbid, code: code}, function (json) {
            if (json.success) {
                hideAll()
                lm.find(".status-loader").show()
                location = location
            } else {
                codeInput.addClass("is-invalid")
            }
        })
    })

    $(document).on("click", "[data-selectaccount]", function () {
        selectedCldbid = $(this).data("selectaccount")
        selectAccount()
    })

    $(".logoutUser").click(function (e) {
        callLoginApi("logout", {}, function () {
            location = location
        })
    })

    $(document).on("click", "[data-openLoginModal]", function (e) {
        e.preventDefault()
        openLoginModal()
    })

    // every click on "log in" is a new attempt, answers and timers of the one before are ignored
    var attempt = 0
    var currentAttempt

    openLoginModal = function() {
        attempt++
        hideAll()
        lm.find(".status-loader").show()
        lm.modal("show")
        currentAttempt = {id: attempt, opened: false, failures: 0}
        loadAccounts(currentAttempt)
    }

    lm.on("hidden.bs.modal", function () {
        attempt++
    })

    function loadAccounts(current) {
        var again = function () {
            setTimeout(function () {
                if (current.id === attempt) loadAccounts(current)
            }, 2000)
        }

        callLoginApi("getclients", {}, function (json) {
            if (current.id !== attempt) return

            if (!json.success) {
                // while waiting, a single failed request does not matter
                if (current.opened && ++current.failures < 3) again()
                else showError()
                return
            }

            current.failures = 0
            accounts = json.data
            var ids = Object.keys(accounts)

            if (ids.length === 0) {
                hideAll()
                lm.find(".not-connected").show()

                // once per click, and right after it: later the browser would not allow it
                if (!current.opened) {
                    current.opened = true
                    location.href = lm.data("teamspeak")
                }

                again()
            } else if (ids.length === 1) {
                // If only one account, auto-select it
                selectedCldbid = ids[0]
                selectAccount(current)
            } else {
                var template = lm.find(".select-account #select-account-template").html()

                hideAll()
                lm.find(".select-account .list-group").html(ids.map(function (cldbid) {
                    return template.format(escapeHtml(accounts[cldbid]), cldbid)
                }).join(""))
                lm.find(".select-account").show()
            }
        }, function () {
            if (current.id !== attempt) return
            if (current.opened && ++current.failures < 3) again()
            else showError()
        })
    }

    function selectAccount(current) {
        current = current || currentAttempt

        // TeamSpeak was closed a moment ago, so a code from before is gone
        var data = {cldbid: selectedCldbid}
        if (current.opened) data.resend = 1

        callLoginApi("selectaccount", data, function (json) {
            if (current.id !== attempt) return

            // closed TeamSpeak in the meantime: wait for it again
            if (json.code === "USER_NOT_FOUND") {
                loadAccounts(current)
                return
            }

            if (json.code === "JUST_CONNECTED") {
                hideAll()
                lm.find(".just-connected").show()
                setTimeout(function () {
                    if (current.id === attempt) selectAccount(current)
                }, 1000)
                return
            }

            showCodeForm(json.success || json.code === "CODE_ALREADY_GENERATED" || json.code === "TOO_FAST")
            showNoPokeHint(json)
        })
    }

    // the channel does not allow pokes, so the code came as a message
    function showNoPokeHint(json) {
        if (json.success && json.poked === false) {
            lm.find(".code-message").text(lm.find(".code-actions").data("nopoke"))
        }
    }

    function showCodeForm(wasSent) {
        hideAll()
        lm.find(".code-message").text("")
        lm.find(".code-actions").show()

        if (!wasSent) {
            lm.find(".error-sendingcode").show()
            return
        }

        lm.find(".selected-nickname").text(accounts[selectedCldbid])
        lm.find(".confirmation-code").show().find("input").val("").removeClass("is-invalid").trigger("focus")
    }

    lm.find("[data-resendcode]").click(function () {
        var button = $(this).prop("disabled", true)
        var id = attempt
        var message = lm.find(".code-message").text("")

        callLoginApi("selectaccount", {cldbid: selectedCldbid, resend: 1, message: 1}, function (json) {
            button.prop("disabled", false)
            if (id !== attempt) return

            if (json.code === "TOO_FAST" || json.code === "JUST_CONNECTED") {
                message.text(lm.find(".code-actions").data("toofast"))
            } else if (json.code === "USER_NOT_FOUND") {
                currentAttempt.opened = true
                loadAccounts(currentAttempt)
            } else {
                showCodeForm(json.success)
                if (json.success) message.text(lm.find(".code-actions").data("sent"))
                showNoPokeHint(json)
            }
        }, function () {
            button.prop("disabled", false)
            showError()
        })
    })

    function callLoginApi(method, data, success, failed) {
        data.method = method
        $.ajax({
            headers: {
                "X-CSRF-TOKEN": csrfToken
            },
            url: "api/login.php",
            method: "post",
            data: data,
            success: success,
            error: function (result) {
                console.log(result)
                if (failed) failed()
                else showError()
            }
        })
    }

    function showError() {
        hideAll()
        lm.find(".error-generic").show()
    }

    function hideAll() {
        lm.find(".error-generic").hide()
        lm.find(".error-sendingcode").hide()
        lm.find(".status-loader").hide()
        lm.find(".not-connected").hide()
        lm.find(".just-connected").hide()
        lm.find(".select-account").hide()
        lm.find(".confirmation-code").hide()
        lm.find(".code-actions").hide()
    }
})
