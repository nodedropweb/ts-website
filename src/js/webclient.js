/* Channel list and video on one page: marks the channels with video and follows the person from channel to channel.
   The list itself comes from js/viewer.js, the video room from js/video.js. */
(function () {
    "use strict";

    const configElement = document.getElementById("webclient-config");
    if (!configElement || !window.videoRoom) return;

    const { refreshSeconds, state: firstState, text } = JSON.parse(configElement.textContent);
    const byId = id => document.getElementById("wc-" + id);
    const container = document.querySelector(".viewer-container");
    const defaultTitle = byId("title").textContent;

    let lastHtml = null;
    let myChannel = null;
    let moves = 0; // counts channel changes, answers from before the last one are outdated
    let isMoving = false;
    let timesOffline = 0;
    let timesFailed = 0;
    let noticeTimer = 0;

    function showNotice(message) {
        byId("notice").textContent = message;
        byId("notice").hidden = false;
        clearTimeout(noticeTimer);
        noticeTimer = setTimeout(() => { byId("notice").hidden = true; }, 10000);
    }

    function makeBadge(title, icons, count) {
        const badge = document.createElement("span");
        badge.className = "wc-badge";
        badge.title = title;
        for (const name of icons) {
            const icon = document.createElement("i");
            icon.className = "fas fa-" + name;
            icon.setAttribute("aria-hidden", "true");
            badge.append(icon);
        }
        const label = document.createElement("span");
        label.className = "sr-only";
        label.textContent = title;
        badge.append(label);
        if (count) {
            const number = document.createElement("b");
            number.textContent = count;
            number.setAttribute("aria-hidden", "true");
            badge.append(number);
        }
        return badge;
    }

    function inRoomText(count) {
        return (count === 1 ? text.ONE : text.SEVERAL).replace("{0}", count);
    }

    /** Own channel, channels with people in the video room, and who shows camera or screen */
    function markChannels(channel, video) {
        container.querySelectorAll(".wc-badge").forEach(badge => badge.remove());
        container.querySelectorAll(".channel[data-channelid]").forEach(row => {
            const cid = Number(row.dataset.channelid);
            const isMine = !!channel && cid === channel.id;
            row.classList.toggle("wc-mine", isMine);
            if (isMine) row.setAttribute("aria-current", "true"); else row.removeAttribute("aria-current");

            const people = video[cid];
            if (!people) return;
            const count = Object.keys(people).length;
            row.querySelector(".channel-icons").prepend(makeBadge(inRoomText(count), ["video"], count));

            for (const client of row.parentNode.querySelectorAll(":scope > .client-container")) {
                const person = people[client.dataset.clientdbid];
                if (!person || !(person.camera || person.screen)) continue;
                const icons = [], titles = [];
                if (person.camera) { icons.push("video"); titles.push(text.CAMERA); }
                if (person.screen) { icons.push("desktop"); titles.push(text.SCREEN); }
                client.querySelector(".client-icons").prepend(makeBadge(titles.join(", "), icons));
            }
        });
    }

    function updateLobby(channel, video) {
        byId("offline").hidden = !!channel;
        byId("ready").hidden = !channel;
        if (!channel) return;
        const count = Object.keys(video[channel.id] || {}).length;
        byId("lobby-title").textContent = text.LOBBY.replace("{0}", channel.name);
        byId("lobby-text").textContent = count ? inRoomText(count) : text.NOBODY;
    }

    async function follow(channel) {
        timesOffline = channel ? 0 : timesOffline + 1;
        if (!videoRoom.isJoined()) return;

        if (!channel) {
            // restarting TeamSpeak should not end the video at once
            if (timesOffline >= 3) {
                videoRoom.leave();
                showNotice(text.LEFT);
            }
        } else if (channel.id !== videoRoom.getChannel()) {
            const wasShowing = videoRoom.isShowing();
            await videoRoom.changeRoom();
            if (videoRoom.isJoined()) showNotice((wasShowing ? text.MOVED_OFF : text.MOVED).replace("{0}", channel.name));
        }
    }

    async function apply(state) {
        if (state.html !== undefined && state.html !== lastHtml) {
            lastHtml = state.html;
            window.showViewer(state.html);
        }
        myChannel = state.channel;
        markChannels(state.channel, state.video);
        updateLobby(state.channel, state.video);
        document.getElementById("wc-title").textContent = state.channel ? state.channel.name : defaultTitle;
        await follow(state.channel);
    }

    async function refresh() {
        const roomBefore = videoRoom.getChannel();
        const movesBefore = moves;
        try {
            const response = await fetch("api/webclient.php");
            if (response.status === 401 || response.status === 403) {
                location.reload(); // logged out or without the server group
                return;
            }
            if (!response.ok) throw new Error("HTTP " + response.status);
            const state = await response.json();
            // an answer from before entering a room could be about the channel before
            if (videoRoom.getChannel() === roomBefore && moves === movesBefore) await apply(state);
            timesFailed = 0;
        } catch (error) {
            timesFailed++;
            console.error(error);
        }
        const failed = timesFailed > 1;
        container.hidden = failed;
        document.querySelector(".wc-list .viewer-error").style.display = failed ? "" : "none";
    }

    async function move(cid) {
        isMoving = true;
        moves++;
        container.classList.add("wc-moving");
        try {
            const response = await fetch("api/webclient.php", {
                method: "POST",
                headers: { "X-CSRF-Token": document.querySelector('meta[name="csrf-token"]').content },
                body: new URLSearchParams({ cid })
            });
            const answer = await response.json();
            moves++;
            if (response.ok) {
                await apply(answer);
            } else if (answer.code === "PASSWORD") {
                showNotice(text.MOVE_PASSWORD);
                window.connectToChannel(cid); // TeamSpeak asks for it
            } else {
                showNotice(text["MOVE_" + answer.code] || text.MOVE_FAILED);
            }
        } catch (error) {
            showNotice(text.MOVE_FAILED);
            console.error(error);
        } finally {
            isMoving = false;
            container.classList.remove("wc-moving");
        }
    }

    /** Called by js/viewer.js. Returns false when TeamSpeak has to be opened instead. */
    window.changeChannel = cid => {
        if (!myChannel) return false;
        if (cid && cid !== myChannel.id && !isMoving) move(cid);
        return true;
    };

    async function loop() {
        if (!document.hidden || videoRoom.isJoined()) await refresh();
        setTimeout(loop, refreshSeconds * 1000);
    }

    if (firstState) apply(firstState);
    document.addEventListener("visibilitychange", () => { if (!document.hidden) refresh(); });
    setTimeout(loop, firstState ? refreshSeconds * 1000 : 0);
})();
