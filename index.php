<?php
// index.php
// Public site front controller. Deliberately does not load classes/requireClasses.php
// (it builds TGbot, session etc.) and never starts a session.
$config = require __DIR__ . '/config.php';

require_once __DIR__ . '/classes/Base.php';
require_once __DIR__ . '/classes/Data.php';
require_once __DIR__ . '/classes/Blog.php';
require_once __DIR__ . '/classes/PublicSite.php';

// No DB connection yet: the pages so far are static copy, so a DB outage must not take them
// down. Data is created and injected here once the blog needs it (tasks 08-09).
$objSite = new PublicSite($config);
$objSite->handle();
