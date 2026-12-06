<?php
/*
 * JSON search API used by the web interface (assets/js/app.js).
 *
 * POST api.php   Content-Type: application/json
 *   {"ip_address": "10.0.", "mac_address": "001c.2b3a"}  -> search history (addrwatch table)
 *   {"vlan_tag": 801}                                     -> search history of one VLAN
 *   {"subnet": "10.0.1.15"}                               -> known pairs of the /24 (known_pairs table)
 *   {}                                                    -> last 100 events
 *   {"list": "vlans"}                                     -> {"vlans": [0, 801, ...]} known VLAN ids
 *
 * "vlan_tag" (0-4094) can be combined with any of the above to filter by VLAN.
 *
 * Response: {"mode": "latest|search|subnet", "rows": [...], "truncated": bool}
 *       or  {"error": "message"} with a 4xx/5xx status.
 */

require __DIR__.'/lib.php';

const SEARCH_LIMIT = 1000;

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function respond($code, $data) {
	http_response_code($code);
	echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
	exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	header('Allow: POST');
	respond(405, ['error' => 'method not allowed']);
}
// Requiring a JSON content type means a cross-site page can only send this
// request after a CORS preflight, which this endpoint never approves.
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
	respond(415, ['error' => 'content-type must be application/json']);
}

$body = file_get_contents('php://input', false, null, 0, 4096);
$req = json_decode($body === '' ? '{}' : $body, true);
if (!is_array($req)) respond(400, ['error' => 'invalid json']);

$str = function ($name) use ($req) {
	if (!isset($req[$name])) return '';
	return is_string($req[$name]) ? $req[$name] : null;
};

$ip     = validate_ip_partial($str('ip_address'));
$mac    = validate_mac_partial($str('mac_address'));
$subnet = $str('subnet');
$list   = $str('list');

// vlan_tag: optional, JSON number or numeric string
$vlan = null;
if (isset($req['vlan_tag']) && $req['vlan_tag'] !== '') {
	$vlan = validate_vlan($req['vlan_tag']);
	if ($vlan === null) respond(400, ['error' => 'VLAN must be a number from 0 to 4094']);
}

if ($ip === null)  respond(400, ['error' => 'IP address may contain only hex digits, "." and ":"']);
if ($mac === null) respond(400, ['error' => 'MAC address may contain only hex digits, ":", "-" and "."']);
if ($subnet === null || ($subnet !== '' && filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false)) {
	respond(400, ['error' => 'subnet must be an IPv4 address']);
}
if ($list !== '' && $list !== 'vlans') respond(400, ['error' => 'unknown list']);

try {
	include __DIR__.'/config.php';
	$table = '`'.str_replace('`', '', $DB['table']).'`';

	if ($list === 'vlans') {
		// uses the vlan_tag index
		$vlans = $sql->query("SELECT DISTINCT vlan_tag FROM $table ORDER BY vlan_tag")->fetchAll(PDO::FETCH_COLUMN);
		respond(200, ['vlans' => array_map('intval', $vlans)]);
	}

	$where = [];
	$params = [];
	if ($vlan !== null) {
		$where[] = 'vlan_tag = :vlan_tag';
		$params[':vlan_tag'] = [$vlan, PDO::PARAM_INT];
	}

	if ($ip !== '' || $mac !== '' || ($vlan !== null && $subnet === '')) {
		$mode = 'search';
		// ip/mac are validated above and cannot contain the LIKE wildcards % or _
		if ($mac !== '') { $where[] = 'mac_address LIKE :mac_address'; $params[':mac_address'] = ['%'.$mac.'%', PDO::PARAM_STR]; }
		if ($ip !== '')  { $where[] = 'ip_address LIKE :ip_address';   $params[':ip_address']  = ['%'.$ip.'%', PDO::PARAM_STR]; }
		$sth = $sql->prepare("SELECT tstamp, ip_address, mac_address, interface, vlan_tag, origin FROM $table
			WHERE ".implode(' AND ', $where)."
			ORDER BY tstamp DESC LIMIT ".(SEARCH_LIMIT + 1));
	} elseif ($subnet !== '') {
		$mode = 'subnet';
		$o = explode('.', $subnet);
		// trailing dot: 10.0.1. must not match 10.0.10x.
		$where[] = 'ip_address LIKE :ip_address';
		$params[':ip_address'] = [$o[0].'.'.$o[1].'.'.$o[2].'.%', PDO::PARAM_STR];
		$sth = $sql->prepare("SELECT last_change, ip_address, mac_address, vlan_tag, changes FROM known_pairs
			WHERE ".implode(' AND ', $where)." LIMIT ".(SEARCH_LIMIT + 1));
	} else {
		$mode = 'latest';
		$sth = $sql->prepare("SELECT tstamp, ip_address, mac_address, interface, vlan_tag, origin FROM $table
			ORDER BY tstamp DESC LIMIT 100");
	}

	foreach ($params as $name => [$value, $type]) $sth->bindValue($name, $value, $type);
	$sth->execute();
	$rows = $sth->fetchAll(PDO::FETCH_ASSOC);

	if ($mode === 'subnet') {
		usort($rows, function ($a, $b) {
			return ip2long($a['ip_address']) <=> ip2long($b['ip_address']);
		});
	}
} catch (Throwable $e) {
	error_log('addrwatch api: '.$e->getMessage());
	respond(500, ['error' => 'database error']);
}

$truncated = count($rows) > SEARCH_LIMIT;
if ($truncated) $rows = array_slice($rows, 0, SEARCH_LIMIT);

respond(200, ['mode' => $mode, 'rows' => $rows, 'truncated' => $truncated, 'vlan_tag' => $vlan]);
