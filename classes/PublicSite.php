<?php
// classes/PublicSite.php
// Public informational site: routing, language, content loading, meta, rendering.
class PublicSite extends Base
{
	// route name => [template page, layout]
	private $routes = [
		'home' => ['home', 'layout'],
		'features' => ['features', 'layout'],
		'partners' => ['partners', 'layout'],
		'integration' => ['integration', 'layout'],
		'hr' => ['hr', 'layout_standalone'],
		'blog' => ['blog_index', 'layout'],
		'blog_tag' => ['blog_tag', 'layout'],
		'blog_post' => ['blog_post', 'layout'],
	];

	private $siteConfig;
	private $lang;
	private $route;		// route name from $routes, or '404'
	private $params = [];	// slug etc.
	private $content = [];
	private $meta = [];	// per-request meta overrides (blog posts)

	public function __construct(array $config)
	{
		parent::__construct($config);
		$this->siteConfig = $config['site'];
		$this->lang = $this->siteConfig['default_lang'];
	}

	// Entry point: resolve the URL and render the page
	public function handle()
	{
		$path = (string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
		$this->resolve($path);

		// Route known, template not written yet -> 404
		if ($this->route !== '404' && !is_file($this->templatePath('pages/' . $this->routes[$this->route][0]))) {
			$this->route = '404';
		}
		$this->loadContent();

		$page = $this->route === '404' ? '404' : $this->routes[$this->route][0];
		$layout = $this->route === '404' ? 'layout' : $this->routes[$this->route][1];

		if ($this->route === '404') {
			http_response_code(404);
		}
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
		$dir = __DIR__ . '/../site/content/' . $this->lang . '/';
		$common = $this->loadContentFile($dir . 'common.php');
		$pageName = $this->route === '404' ? '404' : $this->routes[$this->route][0];
		$page = $this->loadContentFile($dir . $pageName . '.php');
		// Standalone pages (/hr) must not show the shared product footer; they use their own or none
		if ($this->route !== '404' && $this->routes[$this->route][1] === 'layout_standalone') {
			unset($common['footer_text']);
		}
		$this->content = array_merge($common, $page);

		// Price list is shared by /partners and /integration
		if (in_array($this->route, ['partners', 'integration'], true)) {
			$this->content['plans'] = $this->loadContentFile($dir . 'plans.php');
		}
	}

	private function loadContentFile($file)
	{
		if (!is_file($file)) {
			return [];
		}
		$data = include $file;
		return is_array($data) ? $data : [];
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

	// Latest published posts for the home page; empty until Blog is implemented (task 08)
	public function latestPosts($limit)
	{
		if (!method_exists('Blog', 'getPublishedPosts')) {
			return [];
		}
		$blog = new Blog($this->config);
		$blog->getObjDatabase(new Data($this->config));
		return $blog->getPublishedPosts($this->lang, $limit, 0);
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
		$this->meta = $meta;
	}

	// Everything <head> needs
	public function meta()
	{
		$title = isset($this->meta['title']) ? $this->meta['title'] : $this->get('meta.title');
		$description = isset($this->meta['description']) ? $this->meta['description'] : $this->get('meta.description');
		$image = isset($this->meta['image']) ? $this->meta['image'] : $this->get('meta.image');
		if (!$image && is_file(__DIR__ . '/../img/site/og.png')) {
			$image = '/img/site/og.png';
		}

		$origin = $this->origin();
		$path = $this->currentRoutePath();
		$meta = [
			'title' => is_string($title) ? $title : '[TODO meta.title]',
			'description' => is_string($description) ? $description : '[TODO meta.description]',
			'canonical' => $origin . $this->url($path),
			'image' => $image ? $origin . $image : null,
			'type' => $this->route === 'blog_post' ? 'article' : 'website',
			'noindex' => !empty($this->siteConfig['noindex']) || $this->route === '404',
			'alternates' => [],
		];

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
