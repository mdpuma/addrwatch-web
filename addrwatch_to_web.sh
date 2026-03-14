#!/bin/bash -x

./addrwatch eth3 | while read timestamp interface vlan macaddr ipaddr type; do
	if [ "$macaddr" = "5c:71:0d:e3:a4:3f" ]; then
		continue
	fi
	curl "https://icinga.iphost.md/addrwatch/push.php?action=$type&ip_address=$ipaddr&mac_address=$macaddr&interface=$interface&hostname=$(hostname -f)&vlan_tag=$vlan"
done

