#!/bin/bash


if [ -z $1 ]; then
  echo "please use $0 <interface>"
  echo " example as $0 eth0"
  exit
fi

echo "Starting addrwatch on $1"
PUSH_URL="https://icinga.iphost.md/addrwatch/push.php"

./addrwatch $1 | while read timestamp interface vlan macaddr ipaddr type; do
	if [ "$macaddr" = "5c:71:0d:e3:a4:3f" ]; then
		continue
	fi
  echo "$PUSH_URL?action=$type&ip_address=$ipaddr&mac_address=$macaddr&interface=$interface&hostname=$(hostname -f)&vlan_tag=$vlan"
	curl "$PUSH_URL?action=$type&ip_address=$ipaddr&mac_address=$macaddr&interface=$interface&hostname=$(hostname -f)&vlan_tag=$vlan"
done

