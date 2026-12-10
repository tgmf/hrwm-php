<?php
// classes/PublicSite.php
// Public informational site: routing, language, content loading, meta, rendering.
class PublicSite extends Base
{
	// route name => [template page, layout, content file, header flags]. The first five are the file-based
	// landing pages: used only while the database has no row for them (or is down). 'page' is a SitePages row.
	private $routes = [
		'home' => ['home', 'layout', 'home'],
		'features' => ['features', 'layout', 'features'],
		'partners' => ['partners', 'layout', 'partners'],
		'integration' => ['integration', 'layout', 'integration'],
		'hr' => ['hr', 'layout', 'hr', ['show_menu' => false, 'button' => 'hero.cta_label', 'cta' => 'hr']],
		'page' => ['_body', 'layout', null],
		'blog' => ['blog_index', 'layout', 'blog'],
		'blog_tag' => ['blog_index', 'layout', 'blog'],
		'blog_post' => ['blog_post', 'layout', 'blog'],
	];

	private $siteConfig;
	private $lang;
	private $route;		// route name from $routes, or '404'
	private $params = [];	// slug etc.
	private $content = [];
	private $meta = [];	// per-request meta overrides (blog)
	private $blog;		// Blog, created on first use; false when the database is unreachable
	private $blogView = [];	// data of the current blog page (posts, pagination, post, tag...)
	private $altPaths = [];	// lang => route path for the language switch, where it is not 'same page'
	private $statusCode = 200;
	private $exportMode = false;	// true while a page is rendered to become the starting HTML of the editor
	private $siteContent;	// SiteContent: file defaults + admin overrides from the database
	private $db;		// Data; false when the database is unreachable, null until first use
	private $sitePages;	// SitePages: the landing pages stored in the database
	private $dbPages = [];	// all pages of all languages without bodies (routing, navigation)
	private $dbPage = null;	// the SitePages row served by this request
	private $abUid;		// visitor id for A/B tests (cookie ab_uid), null until a page has an active test
	private $abExposure;	// ['test' => 'post-12', 'variant' => 'a'|'b'...] of the post page, for the counters

	public function __construct(array $config)
	{
		parent::__construct($config);
		$this->siteConfig = $config['site'];
		$this->lang = $this->siteConfig['default_lang'];
		$this->siteContent = new SiteContent($config);
		$this->sitePages = new SitePages($config);
	}

	// Entry point: resolve the URL and render the page
	public function handle()
	{
		$path = (string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
		$this->loadSettings();

		// crawler files: built live, so new posts and pages, due scheduled posts and the noindex switch show up at once
		if ($path === '/robots.txt') {
			$this->renderRobots();
			return;
		}
		if ($path === '/sitemap.xml') {
			$this->renderSitemap();
			return;
		}

		$this->resolve($path);
		// CTA links and code snippets of the page's language
		$this->siteConfig = $this->siteContent->localizeSettings($this->siteConfig, $this->lang);
		if (in_array($this->route, ['blog', 'blog_tag', 'blog_post'], true)) {
			$this->prepareBlog();
		}

		// Route known, template not written yet -> 404
		if ($this->route !== '404' && !is_file($this->templatePath('pages/' . $this->routes[$this->route][0]))) {
			$this->route = '404';
		}
		$this->loadContent();

		$page = $this->route === '404' ? '404' : $this->routes[$this->route][0];
		// a legacy page whose body was saved by the earlier editor is shown from that body
		if (in_array($this->route, SiteContent::HTML_PAGES, true) && is_string($this->get('body_html')) && trim($this->get('body_html')) !== '') {
			$page = '_body';
		}
		$layout = $this->route === '404' ? 'layout' : $this->routes[$this->route][1];

		if ($this->route === '404' && $this->statusCode === 200) {
			$this->statusCode = 404;
		}
		http_response_code($this->statusCode);
		header('Content-Type: text/html; charset=utf-8');

		$s = $this;
		ob_start();
		include $this->templatePath('pages/' . $page);
		$body = ob_get_clean();
		include $this->templatePath($layout);
	}

	// robots.txt: an allow-list of the public site and the files its pages load; the app is closed.
	// With the site-wide noindex switch on, everything is closed.
	private function renderRobots()
	{
		header('Content-Type: text/plain; charset=utf-8');
		$lines = ['User-agent: *'];
		if (!empty($this->siteConfig['noindex'])) {
			$lines[] = 'Disallow: /';
			echo implode("\n", $lines) . "\n";
			return;
		}

		$default = $this->siteConfig['default_lang'];
		$pages = $this->landingPages();
		// landing pages of the default language live at the root next to the app: exact paths only ('/$' = home)
		foreach (array_keys($pages[$default]) as $slug) {
			$lines[] = 'Allow: /' . $slug . '$';
		}
		// everything under another language's prefix is the public site
		foreach ($this->siteConfig['langs'] as $lang) {
			if ($lang !== $default) {
				$lines[] = 'Allow: /' . $lang . '$';
				$lines[] = 'Allow: /' . $lang . '/';
			}
		}
		$lines[] = 'Allow: /blog';	// list, ?page=n, tags, posts
		$lines[] = 'Allow: /sitemap.xml$';	// crawlers obey robots.txt when fetching the sitemap too
		foreach (['css/', 'js/', 'img/', trim($this->siteConfig['blog_upload_dir'], '/') . '/', 'uploads/site/', 'favicon.ico'] as $asset) {
			$lines[] = 'Allow: /' . $asset;
		}
		$lines[] = 'Disallow: /';
		$lines[] = '';
		$lines[] = 'Sitemap: ' . $this->origin() . '/sitemap.xml';
		echo implode("\n", $lines) . "\n";
	}

	// sitemap.xml: landing pages, blog lists and published posts of every language. Empty while noindex is on.
	private function renderSitemap()
	{
		// without the database the list would be partial: ask the crawler to come back instead
		if (!$this->getDb()) {
			http_response_code(503);
			header('Retry-After: 300');
			return;
		}

		$urls = [];	// [path, lastmod or null]
		if (empty($this->siteConfig['noindex'])) {
			foreach ($this->landingPages() as $lang => $pages) {
				foreach ($pages as $slug => $updatedAt) {
					$urls[] = [$this->url((string) $slug, $lang), $updatedAt];
				}
			}
			$blog = $this->getBlog();
			if ($blog) {
				foreach ($this->siteConfig['langs'] as $lang) {
					$urls[] = [$this->url('blog', $lang), null];
				}
				foreach ($blog->getSitemapPosts() as $post) {
					// a post scheduled ahead was last edited before it went out: the later of the two
					$urls[] = [$this->url('blog/' . $post['slug'], $post['lang']), max((string) $post['published_at'], (string) $post['updated_at'])];
				}
			}
		}

		header('Content-Type: application/xml; charset=utf-8');
		$origin = $this->origin();
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
		foreach ($urls as $u) {
			// date only: updated_at and published_at are not in the same time zone
			$lastmod = $u[1] ? '<lastmod>' . substr($u[1], 0, 10) . '</lastmod>' : '';
			echo "\t<url><loc>" . htmlspecialchars($origin . $u[0], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>' . $lastmod . "</url>\n";
		}
		echo "</urlset>\n";
	}

	// Landing pages that answer 200, per language: lang => [slug => updated_at or null]. The database rows,
	// plus the file-based pages a language has no row for (resolve() still serves those).
	private function landingPages()
	{
		$pages = [];
		foreach ($this->siteConfig['langs'] as $lang) {
			$pages[$lang] = array_fill_keys(array_map('strval', array_keys(SitePages::LEGACY)), null);
		}
		foreach ($this->dbPages as $row) {
			if (isset($pages[$row['lang']])) {
				$pages[$row['lang']][(string) $row['slug']] = $row['updated_at'];
			}
		}
		return $pages;
	}

	// Parse the URL path into lang, route and params
	private function resolve($path)
	{
		$segments = array_values(array_filter(explode('/', $path), function ($seg) {
			return $seg !== '';
		}));

		// Language prefix: non-default langs only (the default one lives at the root)
		if (!empty($segments) && in_array($segments[0], $this->siteConfig['langs'], true)
			&& $segments[0] !== $this->siteConfig['default_lang']) {
			$this->lang = array_shift($segments);
		}

		$this->route = '404';
		foreach ($segments as $seg) {
			if (!preg_match('/^[a-z0-9_-]+$/', $seg)) {
				return;
			}
		}

		$count = count($segments);

		// a landing page of the database: '' (home) or one word, never a blog address
		if (($count === 0 || ($count === 1 && $segments[0] !== 'blog')) && !empty($this->dbPages)) {
			$slug = $count === 0 ? '' : $segments[0];
			foreach ($this->dbPages as $row) {
				if ($row['lang'] === $this->lang && (string) $row['slug'] === $slug) {
					$this->route = 'page';
					$this->dbPage = $row;
					$this->preparePage();
					return;
				}
			}
		}

		if ($count === 0) {
			$this->route = 'home';
		} elseif ($count === 1 && in_array($segments[0], ['features', 'partners', 'integration', 'hr', 'blog'], true)) {
			$this->route = $segments[0];
		} elseif ($segments[0] === 'blog' && $count === 3 && $segments[1] === 'tag') {
			$this->route = 'blog_tag';
			$this->params['slug'] = $segments[2];
		} elseif ($segments[0] === 'blog' && $count === 2 && $segments[1] !== 'tag') {
			$this->route = 'blog_post';
			$this->params['slug'] = $segments[1];
		}
	}

	// common copy + the copy of the page (the page's keys win on conflict)
	private function loadContent()
	{
		// a landing page of the database: its row is the page, the rest comes from the shared copy
		if ($this->route === 'page') {
			$row = $this->sitePages->getBody($this->dbPage['id']);
			if ($row) {
				$overrides = $this->siteContent->getOverrides($this->lang, ['common', 'plans']);
				$common = $this->siteContent->getEffective($this->lang, 'common', isset($overrides['common']) ? $overrides['common'] : []);
				$brand = isset($common['brand']) && is_string($common['brand']) ? $common['brand'] : '';
				$metaTitle = $row['meta_title'] !== '' ? $row['meta_title'] : $this->dbPage['title'] . ($brand !== '' ? ' — ' . $brand : '');
				$this->content = array_merge($common, [
					'meta' => ['title' => $metaTitle, 'description' => $row['meta_description']],
					'body_html' => $row['body_html'],
				]);
				$this->content['plans'] = $this->siteContent->getEffective($this->lang, 'plans', isset($overrides['plans']) ? $overrides['plans'] : []);
				return;
			}
			$this->route = '404';
		}

		// file defaults + the admin's overrides from the database (one query for all files of this page)
		$pageName = $this->route === '404' ? '404' : $this->routes[$this->route][2];
		$names = ['common', $pageName];
		if (in_array($this->route, SiteContent::HTML_PAGES, true)) {
			$names[] = 'plans';
		}
		$overrides = $this->siteContent->getOverrides($this->lang, $names);
		$common = $this->siteContent->getEffective($this->lang, 'common', isset($overrides['common']) ? $overrides['common'] : []);
		$page = $this->siteContent->getEffective($this->lang, $pageName, isset($overrides[$pageName]) ? $overrides[$pageName] : []);
		$this->content = array_merge($common, $page);
		// the site brand is one for all pages (the header shows it): a page's copy file does not override it
		if (isset($common['brand'])) {
			$this->content['brand'] = $common['brand'];
		}

		// Price list: the shared plans block ([plans] placeholder)
		if (in_array($this->route, SiteContent::HTML_PAGES, true)) {
			$this->content['plans'] = $this->siteContent->getEffective($this->lang, 'plans', isset($overrides['plans']) ? $overrides['plans'] : []);
		}
	}

	// Settings saved in the admin (CTA links, noindex, blog page size, og image) on top of config.php, and the page list
	private function loadSettings()
	{
		$db = $this->getDb();
		if ($db) {
			$this->siteContent->getObjDatabase($db);
			$this->sitePages->getObjDatabase($db);
			$this->siteConfig = $this->siteContent->getSettings();
			$this->dbPages = $this->sitePages->getAllLight();
		}
	}

	// One connection per request, shared by the content and the blog. null when the database is
	// unreachable: the site then runs on the file defaults. Data would die() with the raw DB error,
	// so it is created in its throwing mode.
	private function getDb()
	{
		if ($this->db === null) {
			// after a failed connect skip the database for 30 s: every request would otherwise wait for the timeout
			$downFlag = sys_get_temp_dir() . '/publicsite_db_down_' . md5(__DIR__);
			if (is_file($downFlag) && time() - filemtime($downFlag) < 30) {
				$this->db = false;
			} else {
				try {
					$this->db = new Data($this->config, false);
				} catch (Throwable $e) {
					$this->db = false;
					@touch($downFlag);
				}
			}
		}
		return $this->db ? $this->db : null;
	}

	private function templatePath($name)
	{
		return __DIR__ . '/../site/templates/' . $name . '.php';
	}

	// Raw lookup by dotted path ('hero.title', 'nav.0.label'); null when missing
	public function get($path)
	{
		$node = $this->content;
		foreach (explode('.', $path) as $key) {
			if (!is_array($node) || !array_key_exists($key, $node)) {
				return null;
			}
			$node = $node[$key];
		}
		return $node;
	}

	// String for output: escaped, except keys ending in _html. Missing -> [TODO key]
	public function t($path)
	{
		$value = $this->get($path);
		if (!is_string($value)) {
			return $this->e('[TODO ' . $path . ']');
		}
		return substr($path, -5) === '_html' ? $value : $this->e($value);
	}

	// String of the shared copy that may hold HTML, output raw (sanitized on save, see SiteContent); missing -> [TODO key]
	public function html($path)
	{
		$value = $this->get($path);
		return is_string($value) ? $value : $this->e('[TODO ' . $path . ']');
	}

	// Field of a content item that may hold HTML, output raw; missing -> [TODO key]
	public function fh($item, $key)
	{
		if (is_array($item) && isset($item[$key]) && is_string($item[$key])) {
			return $item[$key];
		}
		return $this->e('[TODO ' . $key . ']');
	}

	// Array for loops; empty when missing
	public function items($path)
	{
		$value = $this->get($path);
		return is_array($value) ? $value : [];
	}

	// Field of a content item, escaped; missing -> [TODO key]
	public function f($item, $key)
	{
		if (is_array($item) && isset($item[$key]) && is_string($item[$key])) {
			return $this->e($item[$key]);
		}
		return $this->e('[TODO ' . $key . ']');
	}

	// Site-relative image URL when the file exists on disk, otherwise null
	public function image($path)
	{
		$path = ltrim((string) $path, '/');
		if ($path === '' || !is_file(__DIR__ . '/../' . $path)) {
			return null;
		}
		return '/' . $path;
	}

	// Site logo from the settings ('/uploads/...'), null when not set or the file is gone
	public function logo()
	{
		return empty($this->siteConfig['logo']) ? null : $this->image($this->siteConfig['logo']);
	}

	// Markup of an SVG logo to inline in the page, so its ids and classes can be animated; null for a raster logo
	public function logoSvg()
	{
		$logo = $this->logo();
		if (!$logo || !preg_match('/\.svg$/i', $logo)) {
			return null;
		}
		require_once __DIR__ . '/SvgSanitizer.php';
		return SvgSanitizer::clean(file_get_contents(__DIR__ . '/..' . $logo));
	}

	// PNG drawn from an SVG logo at upload (apple-touch-icon, og image), null when there is none
	public function logoPng()
	{
		return empty($this->siteConfig['logo_png']) ? null : $this->image($this->siteConfig['logo_png']);
	}

	// Latest published posts for the home page; empty when the blog is unavailable
	public function latestPosts($limit)
	{
		$blog = $this->getBlog();
		return $blog ? $this->abPosts($blog, $blog->getPublishedPosts($this->lang, $limit, 0)) : [];
	}

	// Date of a post (UTC datetime) in the language's format
	public function formatDate($utcDateTime)
	{
		$format = $this->get('date_format');
		return date(is_string($format) ? $format : 'Y-m-d', strtotime($utcDateTime . ' UTC'));
	}

	// Data of the current blog page: posts, page, pages, base, tag, post, translation, preview, is_draft
	public function blogView($key)
	{
		return isset($this->blogView[$key]) ? $this->blogView[$key] : null;
	}

	// Blog on first use; null when the database is unreachable or the config lacks the blog tables.
	// Data::__construct() would die() with the raw DB error, so the connection is probed first.
	private function getBlog()
	{
		if ($this->blog === null) {
			$this->blog = false;
			$db = $this->getDb();
			if ($db) {
				try {
					$blog = new Blog($this->config);
					$blog->getObjDatabase($db);
					$this->blog = $blog;
				} catch (Throwable $e) {
					$this->blog = false;
				}
			}
		}
		return $this->blog ? $this->blog : null;
	}

	// Loads the data of /blog, /blog/tag/{slug} or /blog/{slug}; unknown things become 404
	private function prepareBlog()
	{
		$blog = $this->getBlog();
		if (!$blog) {
			$this->route = '404';
			$this->statusCode = 503;
			header('Retry-After: 300');
			return;
		}

		// language switch: the other language's blog list unless a post translation says otherwise
		foreach ($this->siteConfig['langs'] as $lang) {
			if ($lang !== $this->lang) {
				$this->altPaths[$lang] = 'blog';
			}
		}

		if ($this->route === 'blog_post') {
			$this->prepareBlogPost($blog);
		} else {
			$this->prepareBlogList($blog);
		}
	}

	private function prepareBlogList(Blog $blog)
	{
		$tag = null;
		if ($this->route === 'blog_tag') {
			$tag = $blog->getTagBySlug($this->lang, $this->params['slug']);
			if (!$tag) {
				$this->route = '404';
				return;
			}
		}

		// ?page=n: digits only, 1 is the canonical list itself
		$page = 1;
		if (isset($_GET['page'])) {
			if (!is_string($_GET['page']) || !ctype_digit($_GET['page']) || (int) $_GET['page'] < 1) {
				$this->route = '404';
				return;
			}
			$page = (int) $_GET['page'];
			if ($page === 1) {
				header('Location: ' . $this->url($this->currentRoutePath()), true, 301);
				exit;
			}
		}

		$perPage = max(1, (int) $this->siteConfig['blog_per_page']);
		$tagSlug = $tag ? $tag['slug'] : null;
		$total = $blog->countPublishedPosts($this->lang, $tagSlug);
		$pages = max(1, (int) ceil($total / $perPage));
		// out of range, or a tag with nothing published
		if ($page > $pages || ($tag && $total === 0)) {
			$this->route = '404';
			return;
		}

		$this->blogView = [
			'posts' => $this->abPosts($blog, $blog->getPublishedPosts($this->lang, $perPage, ($page - 1) * $perPage, $tagSlug)),
			'page' => $page,
			'pages' => $pages,
			'base' => $this->url($this->currentRoutePath()),
			'tag' => $tag,
		];
		$this->meta['canonical_query'] = $page > 1 ? '?page=' . $page : '';
		if ($tag) {
			// tag slugs are per language: no hreflang for tag pages
			$this->meta['alternates'] = [];
		}
	}

	private function prepareBlogPost(Blog $blog)
	{
		$preview = $this->isAdminPreview();
		$post = $preview
			? $blog->getPostBySlug($this->lang, $this->params['slug'])
			: $blog->getPublishedPostBySlug($this->lang, $this->params['slug']);
		if (!$post) {
			$this->route = '404';
			return;
		}

		// hreflang and the language switch point to the translation only when one exists (and is visible)
		$translation = $blog->getTranslation($post, !$preview);
		$origin = $this->origin();
		$alternates = [];
		if ($translation) {
			$this->altPaths[$translation['lang']] = 'blog/' . $translation['slug'];
			$alternates[$post['lang']] = $origin . $this->url('blog/' . $post['slug'], $post['lang']);
			$alternates[$translation['lang']] = $origin . $this->url('blog/' . $translation['slug'], $translation['lang']);
		}

		$isDue = !empty($post['published_at']) && strtotime($post['published_at'] . ' UTC') <= time();
		$this->blogView = [
			'post' => $post,
			'translation' => $translation,
			'preview' => $preview,
			'is_draft' => $post['status'] !== 'published' || !$isDue,
		];

		$this->meta['title'] = !empty($post['meta_title']) ? $post['meta_title'] : $post['title'];
		$this->meta['description'] = !empty($post['meta_description']) ? $post['meta_description'] : (string) $post['excerpt'];
		// no cover (or an SVG one: social networks take no SVG): the site logo (its PNG when it is an SVG);
		// no logo either: the site-wide og image (see meta())
		$logo = $this->logo();
		$logo = $logo && preg_match('/\.svg$/i', $logo) ? $this->logoPng() : $logo;
		$hasCover = !empty($post['cover_image']) && !preg_match('/\.svg$/i', $post['cover_image']);
		$this->meta['image'] = $hasCover ? '/' . ltrim($post['cover_image'], '/') : $logo;
		$this->meta['alternates'] = $alternates;
		if (!empty($post['published_at'])) {
			$this->meta['published_time'] = gmdate('c', strtotime($post['published_at'] . ' UTC'));
		}
		if ($preview) {
			$this->meta['noindex'] = true;
		}

		// A/B: the meta above always come from A (search engines and link previews get one stable version);
		// only what the visitor sees on the page follows the variant
		$this->blogView['post'] = $this->abPost($blog, $post, $preview);
	}

	/*****************************************************************************************************************
											A/B tests of blog posts
	 *****************************************************************************************************************/

	// The post page in the visitor's variant. Admin preview: ?variant=b shows that variant even while
	// inactive, with no cookie and no exposure for the counters.
	private function abPost(Blog $blog, array $post, $preview)
	{
		if ($preview) {
			$key = isset($_GET['variant']) && is_string($_GET['variant']) ? $_GET['variant'] : '';
			if ($key !== '' && $key !== 'a') {
				foreach ($blog->getVariantsForPost($post['id']) as $variant) {
					if ($variant['variant_key'] === $key) {
						return $blog->applyVariant($post, $variant);
					}
				}
			}
			return $post;
		}

		$variants = $blog->getActiveVariants([$post['id']]);
		if (empty($variants[(int) $post['id']])) {
			return $post;
		}
		if ($this->abIsBot()) {
			return $post;
		}

		$variant = $blog->pickVariant($variants[(int) $post['id']], $this->abBucket($post['id']));
		$this->abExposure = ['test' => 'post-' . (int) $post['id'], 'variant' => $variant ? $variant['variant_key'] : 'a'];
		return $variant ? $blog->applyVariant($post, $variant) : $post;
	}

	// Post cards (blog list, home page) in the visitor's variants, so a card and its post page match.
	// Every card under a test gets 'ab_variant' ('a' too): post_card.php marks it for the card counters.
	private function abPosts(Blog $blog, array $posts)
	{
		if (empty($posts)) {
			return $posts;
		}

		$variants = $blog->getActiveVariants(array_column($posts, 'id'), false);
		if (empty($variants) || $this->abIsBot()) {
			return $posts;
		}

		foreach ($posts as $i => $post) {
			$id = (int) $post['id'];
			if (!empty($variants[$id])) {
				$variant = $blog->pickVariant($variants[$id], $this->abBucket($id));
				$posts[$i] = $variant ? $blog->applyVariant($post, $variant) : $post + ['ab_variant' => 'a'];
			}
		}
		return $posts;
	}

	/**
	 * Crawlers, link previews, audit tools and requests without a user agent always get A, with no cookie:
	 * they keep no cookies, so they would land in a random variant on every request. The page still varies
	 * for real visitors, so it must not land in a shared cache either.
	 */
	private function abIsBot()
	{
		$ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
		if ($ua !== '' && !preg_match('/bot|crawl|spider|slurp|google-|facebookexternalhit|preview|lighthouse|headless/i', $ua)) {
			return false;
		}
		header('Cache-Control: private, no-cache');
		header('Vary: Cookie');
		return true;
	}

	/**
	 * Visitor's bucket 0..99 for a post. The visitor id is kept in the first-party cookie ab_uid, set only
	 * on the first page that has an active test, so the visitor keeps the same variant of a post.
	 * Hashing id + post spreads the visitor independently over each test.
	 */
	private function abBucket($idPost)
	{
		if ($this->abUid === null) {
			$uid = isset($_COOKIE['ab_uid']) && is_string($_COOKIE['ab_uid']) ? $_COOKIE['ab_uid'] : '';
			if (!preg_match('/^[a-f0-9]{16}$/', $uid)) {
				$uid = bin2hex(random_bytes(8));
				setcookie('ab_uid', $uid, [
					'expires' => time() + 365 * 86400,
					'path' => '/',
					'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
					'httponly' => true,	// JS gets the variant from data attributes, not from the cookie
					'samesite' => 'Lax',
				]);
			}
			$this->abUid = $uid;
			// the page now depends on the cookie: a shared cache must never store it
			header('Cache-Control: private, no-cache');
			header('Vary: Cookie');
		}
		return hexdec(substr(md5($this->abUid . ':' . (int) $idPost), 0, 7)) % 100;
	}

	// Test and variant of the post page for the counters (layout <html data-ab-*>); null when no test
	public function abExposure()
	{
		return $this->abExposure;
	}

	// ?preview=1 is honoured only for an Admin session. The session is started only when a session
	// cookie exists (no cookie = cannot be the admin), so ordinary visitors never get a session.
	private function isAdminPreview()
	{
		if (!isset($_GET['preview']) || $_GET['preview'] !== '1' || !isset($_COOKIE[session_name()])) {
			return false;
		}
		session_start();
		$isAdmin = isset($_SESSION['rights']) && $_SESSION['rights'] === 'Admin';
		session_write_close();
		if ($isAdmin) {
			header('Cache-Control: no-store, private');
		}
		return $isAdmin;
	}

	public function e($value)
	{
		return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
	}

	public function lang()
	{
		return $this->lang;
	}

	public function route()
	{
		return $this->route;
	}

	public function param($key)
	{
		return isset($this->params[$key]) ? $this->params[$key] : null;
	}

	// Relative URL of a route ('' = home, 'features', 'blog/slug') in a language
	public function url($route = '', $lang = null)
	{
		$lang = $lang === null ? $this->lang : $lang;
		$prefix = $lang === $this->siteConfig['default_lang'] ? '' : '/' . $lang;
		$url = $prefix . ($route === '' ? '' : '/' . ltrim($route, '/'));
		return $url === '' ? '/' : $url;
	}

	// Path of the current page without the language prefix ('' for home)
	private function currentRoutePath()
	{
		switch ($this->route) {
			case 'home':
				return '';
			case 'page':
				return (string) $this->dbPage['slug'];
			case 'blog_tag':
				return 'blog/tag/' . $this->params['slug'];
			case 'blog_post':
				return 'blog/' . $this->params['slug'];
			case '404':
				return '';
			default:
				return $this->route;
		}
	}

	// Same page in another language (for the language switch and hreflang)
	public function altUrl($lang)
	{
		if (isset($this->altPaths[$lang])) {
			return $this->url($this->altPaths[$lang], $lang);
		}
		return $this->url($this->currentRoutePath(), $lang);
	}

	// Telegram link from config.site.cta (the page language's, see SiteContent::LANG_SETTINGS)
	public function cta($key = 'default')
	{
		// while exporting, buttons carry the token /cta/<key>: the live link is put in at render time
		if ($this->exportMode) {
			return '/cta/' . (in_array($key, ['default', 'hr', 'partners', 'integration'], true) ? $key : 'default');
		}
		$cta = $this->siteConfig['cta'];
		return isset($cta[$key]) ? $cta[$key] : $cta['default'];
	}

	public function langs()
	{
		return $this->siteConfig['langs'];
	}

	public function origin()
	{
		$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
		$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
		// Host header is user input: keep only valid hostname characters
		$host = preg_replace('/[^a-zA-Z0-9.:-]/', '', $host);
		return ($https ? 'https://' : 'http://') . $host;
	}

	// Overrides for pages that know better than the content file (blog post)
	public function setMeta(array $meta)
	{
		$this->meta = array_merge($this->meta, $meta);
	}

	// Everything <head> needs
	public function meta()
	{
		$title = isset($this->meta['title']) ? $this->meta['title'] : $this->get('meta.title');
		$description = isset($this->meta['description']) ? $this->meta['description'] : $this->get('meta.description');
		$image = isset($this->meta['image']) ? $this->meta['image'] : $this->get('meta.image');
		if (is_string($image) && preg_match('/\.svg$/i', $image)) {
			$image = null;	// social networks take no SVG: the fallbacks below
		}
		if (!$image && !empty($this->siteConfig['og_image']) && $this->image($this->siteConfig['og_image'])) {
			$image = '/' . ltrim($this->siteConfig['og_image'], '/');
		}
		if (!$image && is_file(__DIR__ . '/../img/site/og.png')) {
			$image = '/img/site/og.png';
		}

		$origin = $this->origin();
		$path = $this->currentRoutePath();
		$meta = [
			'title' => is_string($title) ? $title : '[TODO meta.title]',
			'description' => is_string($description) ? $description : '[TODO meta.description]',
			'canonical' => $origin . $this->url($path) . (isset($this->meta['canonical_query']) ? $this->meta['canonical_query'] : ''),
			'image' => $image ? $origin . $image : null,
			'type' => $this->route === 'blog_post' ? 'article' : 'website',
			'noindex' => !empty($this->siteConfig['noindex']) || $this->route === '404' || !empty($this->meta['noindex']),
			'published_time' => isset($this->meta['published_time']) ? $this->meta['published_time'] : null,
			'alternates' => [],
		];

		// tag page: the tag name leads the title, the H1 shows the same name
		if ($this->route === 'blog_tag' && !empty($this->blogView['tag'])) {
			$meta['title'] = $this->blogView['tag']['name'] . ' — ' . $meta['title'];
		}

		// hreflang only for real pages; blog posts add theirs via setMeta()
		if ($this->route !== '404') {
			if (isset($this->meta['alternates'])) {
				$meta['alternates'] = $this->meta['alternates'];
			} else {
				foreach ($this->siteConfig['langs'] as $lang) {
					$meta['alternates'][$lang] = $origin . $this->url($path, $lang);
				}
			}
			if (!empty($meta['alternates'][$this->siteConfig['default_lang']])) {
				$meta['alternates']['x-default'] = $meta['alternates'][$this->siteConfig['default_lang']];
			}
		}
		return $meta;
	}

	// Analytics counters from the settings. Empty while the site is closed by noindex: a staging copy is not tracked.
	// IDs are validated on save (SiteContent::saveSettings), so they are safe to print.
	public function analytics()
	{
		if (!empty($this->siteConfig['noindex'])) {
			return ['ga' => '', 'ym' => ''];
		}
		return [
			'ga' => isset($this->siteConfig['ga_id']) ? (string) $this->siteConfig['ga_id'] : '',
			'ym' => isset($this->siteConfig['ym_id']) ? (string) $this->siteConfig['ym_id'] : '',
		];
	}

	// Admin code snippet from the settings ('head_code' or 'body_code'), printed as is: it is checked on save
	// (SiteContent::cleanSnippet) and only admins can set it. Shown with noindex too: it carries styles, not only counters.
	public function code($key)
	{
		return isset($this->siteConfig[$key]) && is_string($this->siteConfig[$key]) ? $this->siteConfig[$key] : '';
	}

	// Translation links of a database page: the page of the same translation group in another language
	// (whatever its address), else that language's home page
	private function preparePage()
	{
		$group = (int) $this->dbPage['translation_group'];
		$alternates = [];
		$origin = $this->origin();
		foreach ($this->siteConfig['langs'] as $lang) {
			$found = null;
			foreach ($this->dbPages as $row) {
				if ($row['lang'] === $lang && $group > 0 && (int) $row['translation_group'] === $group) {
					$found = (string) $row['slug'];
				}
			}
			if ($lang !== $this->lang) {
				$this->altPaths[$lang] = $found !== null ? $found : '';
			}
			if ($found !== null) {
				$alternates[$lang] = $origin . $this->url($found, $lang);
			}
		}
		// hreflang only when there is a translation
		$this->meta['alternates'] = count($alternates) > 1 ? $alternates : [];
	}

	// Header of the current page: is the main navigation shown, and the optional button
	public function pageFlags()
	{
		$flags = ['show_menu' => true, 'button_label' => '', 'button_url' => ''];
		if ($this->route === 'page') {
			$flags['show_menu'] = !empty($this->dbPage['show_menu']);
			$flags['button_label'] = (string) $this->dbPage['header_button_label'];
			$flags['button_url'] = $this->resolveLink((string) $this->dbPage['header_button_link']);
		} elseif (isset($this->routes[$this->route][3])) {
			// legacy file-based page with its flags in the route table
			$legacy = $this->routes[$this->route][3];
			$label = isset($legacy['button']) ? $this->get($legacy['button']) : null;
			$flags['show_menu'] = !empty($legacy['show_menu']);
			$flags['button_label'] = is_string($label) ? $label : '';
			$flags['button_url'] = isset($legacy['cta']) ? $this->cta($legacy['cta']) : '';
		}
		if ($flags['button_url'] === '') {
			$flags['button_label'] = '';
		}
		return $flags;
	}

	// '/cta/<key>' -> the Telegram link from the settings; http(s) addresses as they are; anything else -> ''
	private function resolveLink($link)
	{
		if (preg_match('#^/cta/(default|hr|partners|integration)$#', $link, $m)) {
			return $this->cta($m[1]);
		}
		return preg_match('#^https?://#i', $link) ? $link : '';
	}

	// Main navigation: the pages marked "in menu" (in their order), then the entries of the shared copy
	// (common.nav, e.g. the blog) that are not one of those pages
	public function navItems()
	{
		$items = [];
		$slugs = [];
		foreach ($this->dbPages as $row) {
			if ($row['lang'] === $this->lang && !empty($row['in_menu'])) {
				$items[] = ['label' => $row['title'], 'url' => $this->url((string) $row['slug'])];
				$slugs[(string) $row['slug']] = true;
			}
		}
		foreach ($this->items('nav') as $item) {
			if (!isset($item['label'], $item['route'])) {
				continue;
			}
			$route = preg_replace('/#.*$/', '', (string) $item['route']);
			if (!isset($slugs[$route])) {
				$items[] = ['label' => $item['label'], 'url' => $this->url((string) $item['route'])];
			}
		}
		return $items;
	}

	// Body of a page built in the editor: stored HTML with the placeholders and /cta/<key> links resolved
	public function renderBody()
	{
		$html = (string) $this->get('body_html');

		// [plans], [latest_posts]: a paragraph holding just the token becomes the live block
		$html = preg_replace_callback('#<p>\s*\[(plans|latest_posts)\]\s*</p>#', function ($m) {
			ob_start();
			$this->partial($m[1] === 'latest_posts' ? 'latest_posts_grid' : 'plans');
			return ob_get_clean();
		}, $html);

		// [latest_posts:N]: just N post cards, for a grid that holds other cards too (the home page blog row)
		$html = preg_replace_callback('#<p>\s*\[latest_posts:([1-6])\]\s*</p>#', function ($m) {
			ob_start();
			$this->partial('latest_posts_cards', ['limit' => (int) $m[1]]);
			return ob_get_clean();
		}, $html);

		// buttons/links to /cta/<key> point at the Telegram link from the settings
		$html = preg_replace_callback('#<a\s([^>]*?)href="/cta/(default|hr|partners|integration)"([^>]*)>#', function ($m) {
			$attrs = preg_replace('/\s(?:target|rel)="[^"]*"/', '', ' ' . $m[1] . ' ' . $m[3]);
			return '<a' . rtrim($attrs) . ' href="' . $this->e($this->cta($m[2])) . '" target="_blank" rel="noopener">';
		}, $html);

		return $html;
	}

	/**
	 * The page as the editor's starting HTML: its template rendered with the content of the files (and the
	 * admin's structured edits), buttons as /cta/<key> tokens, data-driven blocks as [plans] / [latest_posts].
	 * $route: home|features|partners|integration|hr.
	 */
	public function exportPageHtml($lang, $route, SiteContent $siteContent)
	{
		if (!in_array($route, SiteContent::HTML_PAGES, true) || !in_array($lang, $this->siteConfig['langs'], true)) {
			return '';
		}
		$this->exportMode = true;
		$this->lang = $lang;
		$this->route = $route;
		$this->params = [];
		$this->blogView = [];

		$common = $siteContent->getEffective($lang, 'common');
		$page = $siteContent->getEffective($lang, $this->routes[$route][2]);
		unset($page['body_html']);
		$this->content = array_merge($common, $page);

		$s = $this;
		ob_start();
		include $this->templatePath('pages/' . $this->routes[$route][0]);
		$html = ob_get_clean();
		$this->exportMode = false;
		return $html;
	}

	public function partial($partialName, array $vars = [])
	{
		// data-driven blocks stay placeholders in the editor's HTML
		if ($this->exportMode && $partialName === 'plans') {
			echo '<p>[plans]</p>';
			return;
		}
		if ($this->exportMode && $partialName === 'latest_posts') {
			// the section and its heading are plain HTML; only the cards are live
			echo '<section class="section section-alt"><div class="container">';
			if (is_string($this->get('blog.title'))) {
				echo '<h2>' . $this->t('blog.title') . '</h2>';
			}
			echo '<p>[latest_posts]</p></div></section>';
			return;
		}
		if ($this->exportMode && $partialName === 'latest_posts_cards') {
			echo '<p>[latest_posts:' . (isset($vars['limit']) ? max(1, min(6, (int) $vars['limit'])) : 3) . ']</p>';
			return;
		}
		$s = $this;
		extract($vars);
		include $this->templatePath('partials/' . $partialName);
	}
}
