<?php
// Static page shell: all data is loaded by assets/js/app.js from api.php
// and inserted with textContent, so no request data is ever echoed here.
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' data:; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>addrwatch Web interface</title>
	<link href="assets/css/bootstrap.min.css" rel="stylesheet">
	<link href="assets/css/app.css" rel="stylesheet">
	<script src="assets/js/app.js" defer></script>
</head>
<body>
<main class="container py-4">
	<form id="search" class="row g-2 align-items-end mb-3" novalidate>
		<div class="col-sm-4 col-md-3">
			<label for="ip_address" class="form-label">IP Address</label>
			<input type="text" class="form-control" id="ip_address" name="ip_address"
				placeholder="1.1.1.1" maxlength="42" autocomplete="off" spellcheck="false"
				pattern="[0-9A-Fa-f.:]*">
			<div class="invalid-feedback">Only hex digits, "." and ":"</div>
		</div>
		<div class="col-sm-4 col-md-3">
			<label for="mac_address" class="form-label">MAC Address</label>
			<input type="text" class="form-control" id="mac_address" name="mac_address"
				placeholder="00:1c:2b:3a:40:59" maxlength="17" autocomplete="off" spellcheck="false"
				pattern="[0-9A-Fa-f:.\-]*">
			<div class="invalid-feedback">Only hex digits, ":", "-" and "."</div>
		</div>
		<div class="col-sm-2 col-md-2">
			<label for="vlan_tag" class="form-label">VLAN</label>
			<input type="text" class="form-control" id="vlan_tag" name="vlan_tag"
				placeholder="any" maxlength="4" inputmode="numeric" autocomplete="off"
				pattern="([0-9]|[1-9][0-9]{1,2}|[1-3][0-9]{3}|40[0-8][0-9]|409[0-4])?" list="vlan_list">
			<datalist id="vlan_list"></datalist>
			<div class="invalid-feedback">0 – 4094</div>
		</div>
		<div class="col-auto">
			<button type="submit" class="btn btn-primary">Search</button>
			<button type="button" id="reset" class="btn btn-outline-secondary">Latest</button>
		</div>
	</form>

	<div id="status" class="small text-body-secondary mb-2" role="status" aria-live="polite"></div>

	<div class="table-responsive">
		<table class="table table-bordered table-sm table-hover align-middle">
			<thead id="thead"></thead>
			<tbody id="tbody"></tbody>
		</table>
	</div>
</main>
</body>
</html>
