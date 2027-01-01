/* Video room of a channel in the viewer: webcam and screen sharing through LiveKit. Talking stays in TeamSpeak. */
(function () {
    "use strict";

    const configElement = document.getElementById("video-config");
    if (!configElement || !window.LivekitClient) return;

    const { maxPeople, text } = JSON.parse(configElement.textContent);
    const { Room, RoomEvent, Track, VideoPreset, DisconnectReason } = window.LivekitClient;
    const byId = id => document.getElementById("video-" + id);

    // Upper limits for the picture. Everything a person sends is multiplied by the number of viewers.
    const MAX_SCREENS = 2;
    const CAMERA = new VideoPreset(1280, 720, 1_200_000, 24);
    const CAMERA_SMALLER = [new VideoPreset(320, 180, 120_000, 15), new VideoPreset(640, 360, 400_000, 20)];
    const SCREEN = new VideoPreset(1920, 1080, 4_000_000, 30);
    const SCREEN_SMALLER = [new VideoPreset(1280, 720, 1_200_000, 15)];

    const GAP = 10;

    let room = null;
    let channel = null; // ID of the TeamSpeak channel the room belongs to
    let pinned = null; // key of the tile somebody clicked to see it large
    let cameras = []; // the ones the browser knows, empty until it was allowed to use one
    let chosenCamera = null; // stays the same when the room changes
    const tiles = new Map();

    function showError(message) {
        byId("error").textContent = message || "";
        byId("error").hidden = !message;
    }

    /** state: idle, waiting or connected */
    function setStatus(state, message) {
        byId("room").dataset.state = state;
        byId("status").textContent = message;
    }

    function makeIcon(name) {
        const icon = document.createElement("i");
        icon.className = "fas fa-" + name;
        icon.setAttribute("aria-hidden", "true");
        return icon;
    }

    function makeTool(iconName, label, action) {
        const button = document.createElement("button");
        button.type = "button";
        button.title = label;
        button.setAttribute("aria-label", label);
        button.append(makeIcon(iconName));
        button.addEventListener("click", action);
        return button;
    }

    function makeTile(key, name, isScreen) {
        const tile = document.createElement("div");
        tile.className = "video-tile" + (isScreen ? " is-screen" : "");

        const avatar = document.createElement("div");
        avatar.className = "video-avatar";
        const initials = document.createElement("span");
        initials.textContent = (name.match(/[\p{L}\p{N}]/u) || ["?"])[0].toUpperCase();
        avatar.append(initials);

        const label = document.createElement("div");
        label.className = "video-name";
        if (isScreen) label.append(makeIcon("desktop"));
        label.append(isScreen ? text.SCREEN_OF.replace("{0}", name) : name);

        const tools = document.createElement("div");
        tools.className = "video-tools";
        const pin = makeTool("expand-alt", text.PIN, () => {
            pinned = tile.classList.contains("is-focus") ? "none" : key;
            layout();
        });
        pin.dataset.pin = "";
        tools.append(pin);
        if (tile.requestFullscreen) {
            tools.append(makeTool("expand", text.FULLSCREEN, () =>
                document.fullscreenElement ? document.exitFullscreen() : tile.requestFullscreen()));
        }

        tile.append(avatar, label, tools);
        byId("stage").append(tile);
        tiles.set(key, tile);
        return tile;
    }

    function place(tile, left, top, width, height) {
        Object.assign(tile.style, { left: left + "px", top: top + "px", width: width + "px", height: height + "px" });
    }

    /** Fills an area with equally large 16:9 tiles, using the number of columns which makes them largest */
    function placeGrid(list, left, top, width, height) {
        let best = { size: 0, columns: 1 };
        for (let columns = 1; columns <= list.length; columns++) {
            const rows = Math.ceil(list.length / columns);
            const size = Math.min((width - GAP * (columns - 1)) / columns, (height - GAP * (rows - 1)) / rows * 16 / 9);
            if (size > best.size) best = { size, columns };
        }
        const tileHeight = best.size * 9 / 16;
        const rows = Math.ceil(list.length / best.columns);
        const startTop = top + (height - rows * tileHeight - (rows - 1) * GAP) / 2;

        list.forEach((tile, index) => {
            const row = Math.floor(index / best.columns);
            const inRow = Math.min(best.columns, list.length - row * best.columns);
            const startLeft = left + (width - inRow * best.size - (inRow - 1) * GAP) / 2;
            place(tile, startLeft + (index % best.columns) * (best.size + GAP), startTop + row * (tileHeight + GAP), best.size, tileHeight);
        });
    }

    /** One large tile (the clicked one, otherwise a shared screen) with the others beside or below it, or all equally large */
    function layout() {
        const width = byId("stage").clientWidth;
        const height = byId("stage").clientHeight;
        const focusKey = tiles.has(pinned) ? pinned
            : pinned === "none" ? null : [...tiles.keys()].find(key => tiles.get(key).classList.contains("is-screen"));
        const others = [];

        for (const [key, tile] of tiles) {
            const isFocus = key === focusKey;
            tile.classList.toggle("is-focus", isFocus);
            const pin = tile.querySelector("[data-pin]");
            pin.title = isFocus ? text.UNPIN : text.PIN;
            pin.setAttribute("aria-label", pin.title);
            pin.firstChild.className = "fas fa-" + (isFocus ? "compress-alt" : "expand-alt");
            if (!isFocus) others.push(tile);
        }

        if (!focusKey) {
            placeGrid(others, 0, 0, width, height);
        } else if (!others.length) {
            place(tiles.get(focusKey), 0, 0, width, height);
        } else if (width > height * 1.15) {
            const side = Math.min(260, width * .24);
            place(tiles.get(focusKey), 0, 0, width - side - GAP, height);
            placeGrid(others, width - side, 0, side, height);
        } else {
            const main = Math.min(width * 9 / 16, height * .6);
            place(tiles.get(focusKey), 0, 0, width, main);
            placeGrid(others, 0, main + GAP, width, height - main - GAP);
        }
    }

    function setVideo(tile, track) {
        const current = tile.querySelector("video");
        if (track && current && track.attachedElements.includes(current)) return;
        if (current) current.remove();
        tile.querySelector(".video-avatar").hidden = !!track;
        if (track) tile.prepend(track.attach());
    }

    /** Brings the tiles in line with who is in the room and what they are sending */
    function render() {
        const wanted = new Set();
        const people = room ? [room.localParticipant, ...room.remoteParticipants.values()] : [];

        for (const person of people) {
            const isMe = person === room.localParticipant;
            const name = (person.name || person.identity) + (isMe ? " (" + text.YOU + ")" : "");

            for (const source of [Track.Source.Camera, Track.Source.ScreenShare]) {
                const isScreen = source === Track.Source.ScreenShare;
                const publication = person.getTrackPublication(source);
                const track = publication && !publication.isMuted ? publication.videoTrack : null;
                if (isScreen && !track) continue;

                const key = person.identity + "/" + source;
                wanted.add(key);
                const tile = tiles.get(key) || makeTile(key, name, isScreen);
                tile.classList.toggle("is-mirrored", isMe && !isScreen && !(track && track.mediaStreamTrack.getSettings().facingMode === "environment"));
                setVideo(tile, track);
            }
        }

        for (const [key, tile] of tiles) {
            if (!wanted.has(key)) {
                tile.remove();
                tiles.delete(key);
                if (pinned === key) pinned = null;
            }
        }
        // after "show small again" the next shared screen may become large again
        if (pinned === "none" && ![...tiles.values()].some(tile => tile.classList.contains("is-screen"))) pinned = null;
        layout();

        if (room) {
            byId("count").textContent = text.COUNT.replace("{0}", people.length).replace("{1}", maxPeople);
            setButton("camera", room.localParticipant.isCameraEnabled, text.CAMERA_ON, text.CAMERA_OFF);
            setButton("screen", room.localParticipant.isScreenShareEnabled, text.SCREEN_ON, text.SCREEN_OFF);
            byId("sound").hidden = room.canPlaybackAudio;
            byId("switch").hidden = !room.localParticipant.isCameraEnabled || cameras.length < 2;
            byId("cameras").value = currentCamera() || "";
        }
    }

    function setButton(id, isOn, textOn, textOff) {
        byId(id).querySelector("span").textContent = isOn ? textOff : textOn;
        byId(id).setAttribute("aria-pressed", String(isOn));
    }

    function setJoined(joined) {
        const wasLarge = byId("room").classList.contains("is-large");
        byId("lobby").hidden = joined;
        byId("count").hidden = !joined;
        byId("controls").hidden = !joined;
        byId("voice").hidden = !joined;

        // the room is small until somebody joins
        if (byId("room").classList.toggle("is-large", joined) !== wasLarge && joined) {
            byId("room").scrollIntoView();
        }
    }

    async function getAccess() {
        const response = await fetch("api/video-token.php", {
            method: "POST",
            headers: { "X-CSRF-Token": document.querySelector('meta[name="csrf-token"]').content }
        });
        if (response.status === 409) throw new Error(text.NOT_ON_TEAMSPEAK);
        if ([400, 401, 403].includes(response.status)) throw new Error(text.DENIED);
        if (!response.ok) throw new Error(text.FAILED);
        return response.json();
    }

    async function join(withCamera) {
        showError("");
        setStatus("waiting", text.CONNECTING);
        byId("join").disabled = byId("join-camera").disabled = true;

        const newRoom = new Room({
            adaptiveStream: true, // small tiles get a small picture
            dynacast: true,       // sizes nobody watches are not sent
            videoCaptureDefaults: { resolution: CAMERA.resolution, ...(chosenCamera && { deviceId: { exact: chosenCamera } }) },
            publishDefaults: {
                videoCodec: "vp8",
                simulcast: true,
                videoEncoding: CAMERA.encoding,
                videoSimulcastLayers: CAMERA_SMALLER,
                screenShareEncoding: SCREEN.encoding,
                screenShareSimulcastLayers: SCREEN_SMALLER
            }
        });

        for (const event of [RoomEvent.ParticipantConnected, RoomEvent.ParticipantDisconnected, RoomEvent.TrackMuted,
            RoomEvent.TrackUnmuted, RoomEvent.TrackUnpublished, RoomEvent.LocalTrackPublished,
            RoomEvent.LocalTrackUnpublished, RoomEvent.AudioPlaybackStatusChanged]) {
            newRoom.on(event, render);
        }
        newRoom.on(RoomEvent.TrackSubscribed, track => {
            if (track.kind === Track.Kind.Audio) document.body.append(track.attach());
            render();
        });
        newRoom.on(RoomEvent.TrackUnsubscribed, track => {
            track.detach().forEach(element => element.remove());
            render();
        });
        newRoom.on(RoomEvent.Reconnecting, () => setStatus("waiting", text.RECONNECTING));
        newRoom.on(RoomEvent.Reconnected, () => setStatus("connected", text.CONNECTED));
        newRoom.on(RoomEvent.Disconnected, reason => {
            if (room !== newRoom) return;
            room = null;
            channel = null;
            pinned = null;
            render();
            setJoined(false);
            setStatus("idle", reason === DisconnectReason.DUPLICATE_IDENTITY ? text.REPLACED : text.DISCONNECTED);
        });

        try {
            const access = await getAccess();
            // the server has a public address, so no third-party STUN server has to learn about the visitors
            await newRoom.connect(access.url, access.token, { rtcConfig: { iceServers: [] } });
            room = newRoom;
            channel = access.channel ? access.channel.id : null;
            setJoined(true);
            setStatus("connected", text.CONNECTED);
            render();
            if (withCamera) toggleCamera();
        } catch (error) {
            newRoom.disconnect();
            setJoined(false);
            setStatus("idle", text.DISCONNECTED);
            showError([text.DENIED, text.NOT_ON_TEAMSPEAK].includes(error.message) ? error.message : text.FAILED); // a full room looks like any other failure
            console.error(error);
        } finally {
            byId("join").disabled = byId("join-camera").disabled = false;
        }
    }

    /**
     * Leaves the room and enters the one of the current channel. Camera and screen stay off there:
     * other people are in it, and somebody else may have moved this person.
     */
    async function changeRoom() {
        const oldRoom = room;
        room = null;
        channel = null;
        pinned = null;
        render();
        await oldRoom.disconnect();
        await join(false);
    }

    function countScreens() {
        return [room.localParticipant, ...room.remoteParticipants.values()]
            .filter(person => person.getTrackPublication(Track.Source.ScreenShare)).length;
    }

    async function toggle(button, action, failedText) {
        showError("");
        button.disabled = true;
        try {
            await action();
        } catch (error) {
            // closing the browser's selection window is not an error
            if (error.name !== "NotAllowedError" || button !== byId("screen")) showError(failedText);
            console.error(error);
        } finally {
            button.disabled = false;
            render();
        }
    }

    function toggleCamera() {
        return toggle(byId("camera"), async () => {
            const turnOn = !room.localParticipant.isCameraEnabled;
            if (turnOn && chosenCamera) {
                await listCameras();
                // unplugged in the meantime
                if (cameras.length && !cameras.some(camera => camera.deviceId === chosenCamera)) await useCamera(cameras[0].deviceId);
            }
            await room.localParticipant.setCameraEnabled(turnOn);
            if (turnOn) await listCameras();
        }, text.NO_CAMERA);
    }

    function currentCamera() {
        const publication = room && room.localParticipant.getTrackPublication(Track.Source.Camera);
        return publication && publication.videoTrack ? publication.videoTrack.mediaStreamTrack.getSettings().deviceId : null;
    }

    async function listCameras() {
        cameras = (await Room.getLocalDevices("videoinput", false)).filter(camera => camera.deviceId);
        byId("cameras").replaceChildren(...cameras.map((camera, index) => new Option(camera.label || String(index + 1), camera.deviceId)));
    }

    async function useCamera(id) {
        await room.switchActiveDevice("videoinput", id);
        chosenCamera = id;
    }

    function switchCamera(id) {
        const before = currentCamera();
        return toggle(byId("cameras"), async () => {
            try {
                await useCamera(id);
            } catch (error) {
                // the old one was already stopped, phones cannot open two at once
                if (before) await useCamera(before).catch(console.error);
                throw error;
            }
        }, text.NO_CAMERA);
    }

    byId("join").addEventListener("click", () => join(false));
    byId("join-camera").addEventListener("click", () => join(true));
    byId("leave").addEventListener("click", () => room && room.disconnect());
    byId("sound").addEventListener("click", () => room && room.startAudio());

    byId("camera").addEventListener("click", () => room && toggleCamera());

    byId("cameras").addEventListener("change", event => room && switchCamera(event.target.value));
    if (navigator.mediaDevices) {
        navigator.mediaDevices.addEventListener("devicechange", () => room && listCameras().then(render).catch(console.error));
    }

    byId("screen").addEventListener("click", event => {
        if (!room) return;
        const isOn = room.localParticipant.isScreenShareEnabled;
        if (!isOn && countScreens() >= MAX_SCREENS) {
            showError(text.TOO_MANY_SCREENS);
            return;
        }
        toggle(event.currentTarget, () => room.localParticipant.setScreenShareEnabled(!isOn, {
            resolution: SCREEN.resolution,
            audio: { echoCancellation: false, noiseSuppression: false, autoGainControl: false },
            systemAudio: "exclude", // the sound of the whole computer would send the TeamSpeak voices back
            selfBrowserSurface: "exclude",
            surfaceSwitching: "include"
        }), text.SHARE_FAILED);
    });

    /** For js/webclient.js */
    window.videoRoom = {
        isJoined: () => room !== null,
        getChannel: () => channel,
        isShowing: () => room !== null && (room.localParticipant.isCameraEnabled || room.localParticipant.isScreenShareEnabled),
        changeRoom,
        leave: () => room && room.disconnect()
    };

    // phones cannot share their screen
    if (!navigator.mediaDevices || !navigator.mediaDevices.getDisplayMedia) byId("screen").hidden = true;
    new ResizeObserver(() => requestAnimationFrame(layout)).observe(byId("stage"));
    window.addEventListener("pagehide", () => room && room.disconnect());
})();
