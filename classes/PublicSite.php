<?php
// classes/PublicSite.php
// Public informational site: routing, language, content loading, meta, rendering.
class PublicSite extends Base
{
	// route name => [template page, layout, content file]
	private $routes = [
		'home' => ['home', 'layout', 'home'],
		'features' => ['features', 'layout', 'features'],
		'partners' => ['partners', 'layout', 'partners'],
		'integration' => ['integration', 'layout', 'integration'],
		'hr' => ['hr', 'layout_standalone', 'hr'],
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
	private $siteContent;	// SiteContent: file defaults + admin overrides from the database
	private $db;		// Data; false when the database is unreachable, null until first use

	public function __construct(array $config)
	{
		parent::__construct($config);
		$this->siteConfig = $config['site'];
		$this->lang = $this->siteConfig['default_lang'];
		$this->siteContent = new SiteContent($config);
	}

	// Entry point: resolve the URL and render the page
	public function handle()
	{
		$path = (string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
		$this->resolve($path);
		$this->loadSettings();
		if (in_array($this->route, ['blog', 'blog_tag', 'blog_post'], true)) {
			$this->prepareBlog();
		}

		// Route known, template not written yet -> 404
		if ($this->route !== '404' && !is_file($this->templatePath('pages/' . $this->routes[$this->route][0]))) {
			$this->route = '404';
		}
		$this->loadContent();

		$page = $this->route === '404' ? '404' : $this->routes[$this->route][0];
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

	// common.php + the page content file (page keys win on conflict)
	private function loadContent()
	{
		// file defaults + the admin's overrides from the database (one query for all files of this page)
		$pageName = $this->route === '404' ? '404' : $this->routes[$this->route][2];
		$names = ['common', $pageName];
		if (in_array($this->route, ['partners', 'integration'], true)) {
			$names[] = 'plans';
		}
		$overrides = $this->siteContent->getOverrides($this->lang, $names);
		$common = $this->siteContent->getEffective($this->lang, 'common', isset($overrides['common']) ? $overrides['common'] : []);
		$page = $this->siteContent->getEffective($this->lang, $pageName, isset($overrides[$pageName]) ? $overrides[$pageName] : []);
		// Standalone pages (/hr) must not show the shared product footer; they use their own or none
		if ($this->route !== '404' && $this->routes[$this->route][1] === 'layout_standalone') {
			unset($common['footer_text']);
		}
		$this->content = array_merge($common, $page);

		// Price list is shared by /partners and /integration
		if (in_array($this->route, ['partners', 'integration'], true)) {
			$this->content['plans'] = $this->siteContent->getEffective($this->lang, 'plans', isset($overrides['plans']) ? $overrides['plans'] : []);
		}
	}

	// Settings saved in the admin (CTA links, noindex, blog page size, og image) on top of config.php
	private function loadSettings()
	{
		$db = $this->getDb();
		if ($db) {
			$this->siteContent->getObjDatabase($db);
			$this->siteConfig = $this->siteContent->getSettings();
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

	// Latest published posts for the home page; empty when the blog is unavailable
	public function latestPosts($limit)
	{
		$blog = $this->getBlog();
		return $blog ? $blog->getPublishedPosts($this->lang, $limit, 0) : [];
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
			'posts' => $blog->getPublishedPosts($this->lang, $perPage, ($page - 1) * $perPage, $tagSlug),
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
		$this->meta['image'] = !empty($post['cover_image']) ? '/' . ltrim($post['cover_image'], '/') : null;
		$this->meta['alternates'] = $alternates;
		if (!empty($post['published_at'])) {
			$this->meta['published_time'] = gmdate('c', strtotime($post['published_at'] . ' UTC'));
		}
		if ($preview) {
			$this->meta['noindex'] = true;
		}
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

	// Telegram link from config.site.cta
	public function cta($key = 'default')
	{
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

	public function partial($partialName, array $vars = [])
	{
		$s = $this;
		extract($vars);
		include $this->templatePath('partials/' . $partialName);
	}
}
