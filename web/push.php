<?php
/*
 * Receives ip/mac pairs from addrwatch sensors (addrwatch_to_web.sh, alert.sample.sh).
 * Accepts application/x-www-form-urlencoded POST (preferred) or GET query parameters.
 * Restrict access to sensor IPs in the web server (see nginx/addrwatch.conf).
 */

require __DIR__.'/lib.php';

header('Content-Type: text/plain; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function reject($msg) {
	http_response_code(400);
	echo $msg."\n";
	exit;
}

$in = ($_SERVER['REQUEST_METHOD'] === 'POST') ? $_POST : $_GET;
$param = function ($name) use ($in) {
	return (isset($in[$name]) && is_string($in[$name])) ? trim($in[$name]) : '';
};

$mac_address = validate_mac($param('mac_address'));
$ip_address  = validate_ip($param('ip_address'));
$interface   = validate_interface($param('interface'));
$vlan_tag    = validate_vlan($param('vlan_tag'));
$hostname    = validate_hostname($param('hostname'));
$origin      = validate_origin($param('action'));

if ($mac_address === null) reject('invalid mac_address');
if ($ip_address === null)  reject('invalid ip_address');
if ($interface === null)   reject('invalid interface');
if ($vlan_tag === null)    reject('invalid vlan_tag');
if ($hostname === null)    reject('invalid hostname');
if ($origin === null)      reject('invalid action');

include __DIR__.'/config.php';

if (in_array($mac_address, $CFG['mac_ignore'], true)) {
	exit;
}

// skip if ipv6 address is link local (fe80::/10)
if (preg_match('/^fe[89ab][0-9a-f]:/', $ip_address)) {
	echo "skipping link-local ipv6 address\n";
	exit;
}

// skip if this mac is already the last one seen for this ip
$sth = $sql->prepare("SELECT mac_address FROM addrwatch WHERE ip_address = :ip_address ORDER BY tstamp DESC LIMIT 1");
$sth->bindValue(':ip_address', $ip_address, PDO::PARAM_STR);
$sth->execute();
$last = $sth->fetch(PDO::FETCH_ASSOC);

if ($last !== false && $last['mac_address'] === $mac_address) {
	echo "skipping insert\n";
	exit;
}

$sth = $sql->prepare("INSERT INTO addrwatch (hostname, interface, vlan_tag, mac_address, ip_address, origin) VALUES (:hostname, :interface, :vlan_tag, :mac_address, :ip_address, :origin)");
$sth->bindValue(':hostname', $hostname, PDO::PARAM_STR);
$sth->bindValue(':interface', $interface, PDO::PARAM_STR);
$sth->bindValue(':vlan_tag', $vlan_tag, PDO::PARAM_INT);
$sth->bindValue(':mac_address', $mac_address, PDO::PARAM_STR);
$sth->bindValue(':ip_address', $ip_address, PDO::PARAM_STR);
$sth->bindValue(':origin', $origin, PDO::PARAM_STR);
$sth->execute();

echo "ok\n";
