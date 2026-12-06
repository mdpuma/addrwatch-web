#!/bin/bash
# goarpwatch alert hook: $1=action $2=ip_address $3=mac_address $4=interface

PUSH_URL="https://local.lan/addrwatch/push.php"
VLAN_TAG=801

echo "$*"

# echoing to remote syslog server
echo "$*" | logger -t goarpwatch -n 185.181.228.2

# POST, every value URL-encoded by curl
curl -sS --max-time 10 \
  --data-urlencode "action=$1" \
  --data-urlencode "ip_address=$2" \
  --data-urlencode "mac_address=$3" \
  --data-urlencode "interface=$4" \
  --data-urlencode "hostname=$(hostname -f)" \
  --data-urlencode "vlan_tag=$VLAN_TAG" \
  "$PUSH_URL"
