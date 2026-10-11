<?php
// index.php
// Public site front controller. Deliberately does not load classes/requireClasses.php
// (it builds TGbot, session etc.) and never starts a session.
$config = require __DIR__ . '/config.php';

require_once __DIR__ . '/classes/Base.php';
require_once __DIR__ . '/classes/Data.php';
require_once __DIR__ . '/classes/Blog.php';
require_once __DIR__ . '/classes/SiteContent.php';
require_once __DIR__ . '/classes/SitePages.php';
require_once __DIR__ . '/classes/PublicSite.php';

// No DB connection here: PublicSite connects lazily and falls back to the file copy when the
// database is unreachable, so a DB outage must not take the static pages down.
$objSite = new PublicSite($config);
$objSite->handle();
