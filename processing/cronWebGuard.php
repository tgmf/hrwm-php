<?php
// processing/cronWebGuard.php
// Included first by the crons that may also be started from a browser (testing/debugging).
// CLI (real cron): passes. Browser: only a signed-in platform admin, everybody else gets 403. There is no database
// connection here yet: Access refreshes the session flag on every page of the app.
if (PHP_SAPI !== 'cli') {
	session_start();
	if (empty($_SESSION['is_platform_admin'])) {
		http_response_code(403);
		exit('Forbidden');
	}
	// a closed tab must not stop a run half way; plain text output is easier to read
	ignore_user_abort(true);
	@set_time_limit(300);
	header('Content-Type: text/plain; charset=utf-8');
}
