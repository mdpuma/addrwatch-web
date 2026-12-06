<?php
/*
 * Input validation / normalisation helpers shared by push.php and api.php.
 * Every function returns the normalised value, or null when the input is invalid.
 */

// Escape a value for HTML output (text and quoted attributes).
function h($s) {
	return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Full IPv4 or IPv6 address. IPv6 is returned in lowercase.
function validate_ip($ip) {
	if (!is_string($ip) || strlen($ip) > 42) return null;
	if (filter_var($ip, FILTER_VALIDATE_IP) === false) return null;
	return strtolower($ip);
}

// Full MAC address in any common notation:
//   00:1c:2b:3a:40:59, 00-1C-2B-3A-40-59, 001c.2b3a.4059 (cisco), 001c2b3a4059
// Returned as lowercase colon notation: 00:1c:2b:3a:40:59
function validate_mac($mac) {
	if (!is_string($mac)) return null;
	$mac = strtolower(trim($mac));
	if (preg_match('/^[0-9a-f]{2}([:-])[0-9a-f]{2}(\1[0-9a-f]{2}){4}$/', $mac)
	 || preg_match('/^[0-9a-f]{4}\.[0-9a-f]{4}\.[0-9a-f]{4}$/', $mac)
	 || preg_match('/^[0-9a-f]{12}$/', $mac)) {
		$hex = preg_replace('/[^0-9a-f]/', '', $mac);
		return implode(':', str_split($hex, 2));
	}
	return null;
}

// Linux interface name (IFNAMSIZ = 15 chars), e.g. eth0, ens3.801, br-lan, bond0:1
function validate_interface($if) {
	if (!is_string($if)) return null;
	return preg_match('/^[A-Za-z0-9][A-Za-z0-9._:@-]{0,14}$/', $if) ? $if : null;
}

// 802.1Q VLAN id, 0 = untagged (addrwatch prints 0 for untagged frames)
function validate_vlan($vlan) {
	if (is_int($vlan)) $vlan = (string)$vlan;
	if (!is_string($vlan) || !preg_match('/^[0-9]{1,4}$/', $vlan)) return null;
	$v = (int)$vlan;
	return ($v >= 0 && $v <= 4094) ? $v : null;
}

// RFC 1123 host name / FQDN of the sensor
function validate_hostname($host) {
	if (!is_string($host) || $host === '' || strlen($host) > 253) return null;
	$label = '[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?';
	return preg_match('/^'.$label.'(?:\.'.$label.')*\.?$/', $host) ? rtrim($host, '.') : null;
}

// addrwatch packet type (ARP_REQ, ARP_REP, ARP_ACD, ND_NS, ND_NA, ND_DAD, ...) - fits origin varchar(8)
function validate_origin($origin) {
	if (!is_string($origin)) return null;
	return preg_match('/^[A-Za-z0-9_]{0,8}$/', $origin) ? $origin : null;
}

/* ---- partial values used by the search form (LIKE '%...%') ---- */

// Part of an IPv4/IPv6 address: digits, hex, dots and colons only.
// Excludes LIKE wildcards (% _) and anything HTML/SQL-special.
function validate_ip_partial($ip) {
	if (!is_string($ip)) return null;
	$ip = strtolower(trim($ip));
	return preg_match('/^[0-9a-f.:]{0,42}$/', $ip) ? $ip : null;
}

// Part of a MAC address. Cisco dotted (001c.2b3a) and dash notation are
// converted to colon notation, like the original index.php did.
function validate_mac_partial($mac) {
	if (!is_string($mac)) return null;
	$mac = strtolower(trim($mac));
	if (!preg_match('/^[0-9a-f:.-]{0,17}$/', $mac)) return null;
	if (strpos($mac, '.') !== false) {
		// cisco style: aaaa.bbbb.cccc -> aa:aa:bb:bb:cc:cc
		if (!preg_match('/^[0-9a-f.]+$/', $mac)) return null;
		$hex = str_replace('.', '', $mac);
		return $hex === '' ? '' : implode(':', str_split($hex, 2));
	}
	return str_replace('-', ':', $mac);
}
