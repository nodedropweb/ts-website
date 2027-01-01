#!/bin/bash
# Sets up LiveKit, the media server behind the video in the viewer.
#
#   sudo bin/install-livekit.sh example.com     install or update
#   sudo bin/install-livekit.sh --remove        remove everything again
#   bin/install-livekit.sh --print-config IP    only show the configuration
#
# Needs Apache with HTTPS for the domain. Opens the ports 7881/tcp and 7882/udp in ufw.
set -euo pipefail

VERSION=1.14.1
SHA256=29343c0fec9fd0ef87e68fd339eb7aae4b8c9c22217db7b5695bb0290f91eb54 # linux_amd64
DIR=/srv/livekit
SITE=$(cd "$(dirname "$(readlink -f "$0")")/.." && pwd)
SITE_CONFIG=$SITE/src/private/livekit.json
UNIT=/etc/systemd/system/livekit.service
APACHE_CONF=/etc/apache2/conf-available/livekit.conf

print_config() { # address, key, secret
    cat <<YAML
# written by bin/install-livekit.sh
port: 7880
bind_addresses:
  - 127.0.0.1 # browsers come through Apache
rtc:
  tcp_port: 7881
  udp_port: 7882
  use_external_ip: false
  node_ip: $1
  ips:
    includes:
      - $1/32
room:
  max_participants: 8
  empty_timeout: 60
  departure_timeout: 20
  enabled_codecs:
    - mime: video/vp8
    - mime: video/rtx
    - mime: audio/opus
    - mime: audio/red
logging:
  level: warn
keys:
  $2: $3
YAML
}

print_apache() {
    cat <<'CONF'
# written by bin/install-livekit.sh
# Only the address browsers connect to, not the management API of LiveKit
ProxyPass "/livekit/rtc" "http://127.0.0.1:7880/rtc" upgrade=websocket
CONF
}

case "${1:-}" in
    --print-config) print_config "${2:?address missing}" testkey "${3:-testsecret-testsecret-testsecret-1234}"; exit ;;
    --print-apache) print_apache; exit ;;
    "") sed -n '2,8s/^# \{0,1\}//p' "$0"; exit 1 ;;
esac

[ "$(id -u)" = 0 ] || { echo "Please start with sudo."; exit 1; }

if [ "$1" = --remove ]; then
    systemctl disable --now livekit 2>/dev/null || true
    a2disconf -q livekit 2>/dev/null || true
    rm -f "$UNIT" "$APACHE_CONF" "$SITE_CONFIG"
    systemctl daemon-reload
    apache2ctl configtest && systemctl reload apache2
    ufw delete allow 7881/tcp || true
    ufw delete allow 7882/udp || true
    rm -f "$DIR/livekit-server" "$DIR/livekit.yaml"
    rmdir "$DIR" 2>/dev/null || true
    echo "LiveKit is removed."
    exit
fi

DOMAIN=$1
[[ $DOMAIN =~ ^[a-zA-Z0-9.-]+$ ]] || { echo "Not a domain: $DOMAIN"; exit 1; }
command -v curl >/dev/null || { echo "curl is missing, install it first."; exit 1; }
[ "$(uname -m)" = x86_64 ] || { echo "Only for x86_64."; exit 1; }
ADDRESS=$(ip -4 route get 1.1.1.1 | sed -n 's/.* src \([0-9.]*\).*/\1/p')
[ -n "$ADDRESS" ] || { echo "No IPv4 address found."; exit 1; }

echo "== LiveKit $VERSION for $DOMAIN ($ADDRESS)"
TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT
curl -fsSL -o "$TMP/livekit.tar.gz" "https://github.com/livekit/livekit/releases/download/v$VERSION/livekit_${VERSION}_linux_amd64.tar.gz"
echo "$SHA256  $TMP/livekit.tar.gz" | sha256sum -c -
tar -xzf "$TMP/livekit.tar.gz" -C "$TMP" livekit-server

id livekit >/dev/null 2>&1 || useradd --system --no-create-home --shell /usr/sbin/nologin livekit
install -d -m 755 "$DIR"
install -m 755 "$TMP/livekit-server" "$DIR/livekit-server"

KEY=site$(openssl rand -hex 6)
SECRET=$(openssl rand -hex 32)
install -m 640 -o root -g livekit /dev/null "$DIR/livekit.yaml"
print_config "$ADDRESS" "$KEY" "$SECRET" > "$DIR/livekit.yaml"

# PHP runs as the owner of the website's private folder
install -m 600 -o "$(stat -c %U "$SITE/src/private")" -g "$(stat -c %G "$SITE/src/private")" /dev/null "$SITE_CONFIG"
printf '{"url": "wss://%s/livekit", "key": "%s", "secret": "%s"}\n' "$DOMAIN" "$KEY" "$SECRET" > "$SITE_CONFIG"

cat > "$UNIT" <<UNITFILE
[Unit]
Description=LiveKit media server (video in the viewer)
After=network-online.target
Wants=network-online.target

[Service]
User=livekit
Group=livekit
ExecStart=$DIR/livekit-server --config $DIR/livekit.yaml
Restart=on-failure
RestartSec=5
# TeamSpeak goes first: at most one CPU core and 768 MB for video
Nice=5
CPUQuota=100%
MemoryMax=768M
LimitNOFILE=65536
NoNewPrivileges=true
ProtectSystem=full

[Install]
WantedBy=multi-user.target
UNITFILE
systemctl daemon-reload
systemctl enable -q livekit
systemctl restart livekit

echo "== Apache"
print_apache > "$APACHE_CONF"
a2enmod -q proxy proxy_http
a2enconf -q livekit
if ! apache2ctl configtest; then
    a2disconf -q livekit
    echo "Apache does not accept the configuration, it was switched off again."
    exit 1
fi
systemctl restart apache2 # a new module needs more than a reload

echo "== Firewall"
if command -v ufw >/dev/null; then
    ufw allow 7881/tcp comment "LiveKit"
    ufw allow 7882/udp comment "LiveKit"
else
    echo "ufw is not installed. If another firewall is in use, open 7881/tcp and 7882/udp there."
fi

echo "== Check"
sleep 3
systemctl is-active livekit
CODE=$(curl -s -o /dev/null -w '%{http_code}' "https://$DOMAIN/livekit/rtc/validate" || true)
if [ "$CODE" = 401 ]; then # the right answer without a token
    echo "Done. Video is in the viewer now: https://$DOMAIN/viewer"
else
    echo "LiveKit does not answer through Apache (HTTP $CODE). Look at: journalctl -u livekit -n 30"
    exit 1
fi
