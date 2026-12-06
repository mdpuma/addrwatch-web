#!/bin/bash
# Run addrwatch on an interface and push every ip/mac event to the web interface.

if [ -z "$1" ]; then
  echo "please use $0 <interface> [vlan]"
  echo " example as $0 eth0 604"
  exit 1
fi

PUSH_URL="https://local.lan/addrwatch/push.php"
IGNORE_MAC="5c:71:0d:e3:a4:3f"
SENSOR_HOSTNAME=$(hostname -f)

echo "Starting addrwatch on $1"

./addrwatch "$1" | while read -r timestamp interface vlan macaddr ipaddr type; do
  if [ "$macaddr" = "$IGNORE_MAC" ]; then
    continue
  fi
  if [ ! -z "$2" ]; then
    vlan=$2
  fi
  echo "$timestamp $interface vlan=$vlan $macaddr $ipaddr $type"
  # POST, every value URL-encoded by curl
  curl -sS --max-time 10 \
    --data-urlencode "action=$type" \
    --data-urlencode "ip_address=$ipaddr" \
    --data-urlencode "mac_address=$macaddr" \
    --data-urlencode "interface=$interface" \
    --data-urlencode "hostname=$SENSOR_HOSTNAME" \
    --data-urlencode "vlan_tag=$vlan" \
    "$PUSH_URL"
done
