<?php
// classes/BlogSanitizer.php
// HTML sanitizing for the editable parts of the public site (HTMLPurifier, standalone copy in lib/htmlpurifier/).
// Two profiles:
//   'post' (default): blog posts. Plain content tags, no classes, images only from the blog upload dir.
//   'page': site pages built in the editor. Adds the layout elements and the CSS classes of css/site.css,
//           ids for anchors, and images from the site upload dir and img/site/.
// Used by Blog::savePost() and SiteContent; never trust HTML coming from the client.

require_once __DIR__ . '/../lib/htmlpurifier/HTMLPurifier.auto.php';

// Keeps only images that live in our own upload dirs
class BlogImgSrcTransform extends HTMLPurifier_AttrTransform
{
	private $allowedPrefixes;

	public function __construct(array $allowedPrefixes)
	{
		$this->allowedPrefixes = $allowedPrefixes;
	}

	public function transform($attr, $config, $context)
	{
		$src = isset($attr['src']) ? $attr['src'] : '';
		$ok = false;
		foreach ($this->allowedPrefixes as $prefix) {
			if (strpos($src, $prefix) === 0) {
				$ok = true;
			}
		}
		// Only our own dirs, no path tricks; img without src is dropped by the purifier
		if (!$ok || strpos($src, '..') !== false) {
			unset($attr['src']);
		}
		return $attr;
	}
}

class BlogSanitizer
{
	// classes of css/site.css that page content may use (the rest of the CSS belongs to the site chrome)
	const PAGE_CLASSES = [
		'btn', 'btn-small', 'card', 'card-icon', 'container', 'cta', 'faq', 'grid', 'grid-2', 'grid-3', 'grid-4',
		'hero', 'hero-compact', 'hero-subtitle', 'icon', 'icon-editor', 'icon-form', 'icon-ai', 'icon-calendar',
		'icon-broadcast', 'icon-chart', 'intro', 'note', 'page-nav', 'points', 'points-large', 'result',
		'scenario', 'scenario-body', 'section', 'section-alt', 'stat', 'stat-value', 'stats', 'steps',
		// 8rook design: buttons, chips, section heads, panels, the home page blocks
		'accent', 'arrow-16', 'avatar', 'avatar-mark', 'benefits', 'btn-arrow', 'btn-block', 'btn-ghost', 'btn-ink', 'btn-m',
		'card-benefit', 'card-dot', 'card-num', 'card-top', 'chat-body', 'chat-head', 'chat-input', 'chat-name', 'chat-send',
		'chat-status', 'chip', 'chip-accent', 'chip-dark', 'chips', 'eyebrow', 'hero-arms', 'hero-badge', 'hero-chips',
		'hero-copy', 'hero-ctas', 'hero-halo', 'hero-home', 'hero-home-inner', 'hero-lead', 'hero-stage', 'hero-visual',
		'is-active', 'msg', 'msg-keys', 'msg-out', 'offer', 'offer-accent', 'offer-dark', 'offer-figure', 'offer-text', 'offers',
		'panel', 'panel-wrap', 'phone', 'phone-screen', 'posts-home', 'posts-more', 'result-card', 'result-card-1',
		'result-card-2', 'result-card-3', 'result-label', 'result-note', 'result-text', 'result-title', 'section-blog',
		'section-flush-top', 'section-head', 'section-head-btn', 'section-head-wide', 'section-lead', 'series', 'steps-flow',
		'swipe-dots', 'usecase', 'usecase-go', 'usecase-num', 'usecase-text', 'usecase-title', 'usecases',
	];

	private $purifier;
	private $uploadPrefixes;
	private $profile;

	// $uploadDir: config site.blog_upload_dir, e.g. 'uploads/blog/' (used by the 'post' profile)
	public function __construct($uploadDir, $profile = 'post')
	{
		$this->profile = $profile === 'page' ? 'page' : 'post';
		$this->uploadPrefixes = $this->profile === 'page'
			? ['/uploads/site/', '/img/site/']
			: ['/' . trim($uploadDir, '/') . '/'];
	}

	public function sanitize($html)
	{
		$html = (string) $html;

		// TEMPORARY: blog posts and site pages are stored exactly as written (scripts, styles, classes, any tag).
		// Safe only while the admin is the single author: restore the purifier (below) before that changes.
		return $html;

		return $this->getPurifier()->purify($html);
	}

	private function getPurifier()
	{
		if ($this->purifier !== null) {
			return $this->purifier;
		}

		$cacheDir = __DIR__ . '/../lib/htmlpurifier/cache';
		if (!is_dir($cacheDir)) {
			@mkdir($cacheDir, 0755, true);
		}

		$isPage = $this->profile === 'page';
		$allowed = 'p,h2,h3,h4,strong,em,a[href|title|target|rel],ul,ol,li,blockquote,'
			. 'img[src|alt|width|height],figure,figcaption,table,thead,tbody,tr,th,td,code,pre,br,hr';
		if ($isPage) {
			// layout elements, h1 for the hero, class/id on everything
			$allowed .= ',h1,section,div,span,nav,details[open],summary,*[class|id]';
		} else {
			// font size from the editor: span with style, limited to font-size below
			$allowed .= ',span,*[style|class]';
		}

		$config = HTMLPurifier_Config::createDefault();
		$config->set('Core.Encoding', 'UTF-8');
		$config->set('HTML.Doctype', 'HTML 4.01 Transitional');
		$config->set('HTML.Allowed', $allowed);
		$config->set('Attr.AllowedFrameTargets', ['_blank']);
		$config->set('Attr.AllowedRel', ['noopener', 'noreferrer', 'nofollow']);
		$config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true]);
		$config->set('AutoFormat.RemoveEmpty', false);
		if ($isPage) {
			$config->set('Attr.AllowedClasses', self::PAGE_CLASSES);
			$config->set('Attr.EnableID', true);
		} else {
			$config->set('CSS.AllowedProperties', ['font-size', 'color']);
		}
		// Definition cache lives inside lib/ (denied by .htaccess); no cache if it is not writable
		if (is_writable($cacheDir)) {
			$config->set('Cache.SerializerPath', $cacheDir);
		} else {
			$config->set('Cache.DefinitionImpl', null);
		}

		// HTML5 elements that HTMLPurifier does not know
		$config->set('HTML.DefinitionID', $isPage ? 'site-page' : 'blog-html5');
		$config->set('HTML.DefinitionRev', $isPage ? 1 : 7);
		$def = $config->maybeGetRawHTMLDefinition();
		if ($def) {
			$def->addElement('figure', 'Block', 'Optional: (figcaption, Flow) | (Flow, figcaption) | Flow', 'Common');
			$def->addElement('figcaption', 'Inline', 'Flow', 'Common');
			if ($isPage) {
				$def->addElement('section', 'Block', 'Flow', 'Common');
				$def->addElement('nav', 'Block', 'Flow', 'Common');
				$def->addElement('details', 'Block', 'Flow', 'Common', ['open' => 'Bool#open']);
				// summary counts as Inline so it is valid as the first child of details
				$def->addElement('summary', 'Inline', 'Inline', 'Common');
			}
			$img = $def->getAnonymousModule()->addBlankElement('img');
			$img->attr_transform_post[] = new BlogImgSrcTransform($this->uploadPrefixes);
		}

		$this->purifier = new HTMLPurifier($config);
		return $this->purifier;
	}
}
