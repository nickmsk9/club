#!/bin/sh
set -eu
key=/run/chat-key/secret
if [ ! -s "$key" ]; then
    head -c 48 /dev/urandom | base64 > "$key.tmp"
    chmod 444 "$key.tmp"
    mv "$key.tmp" "$key"
fi
MERCURE_PUBLISHER_JWT_KEY=$(cat "$key")
MERCURE_SUBSCRIBER_JWT_KEY=$MERCURE_PUBLISHER_JWT_KEY
export MERCURE_PUBLISHER_JWT_KEY MERCURE_SUBSCRIBER_JWT_KEY
exec caddy run --config /etc/caddy/Caddyfile --adapter caddyfile
