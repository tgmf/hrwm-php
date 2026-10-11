<?php
// classes/BlogSanitizer.php
// HTML sanitizing for blog posts (HTMLPurifier, standalone copy in lib/htmlpurifier/).
// Used by Blog::savePost(); never trust HTML coming from the client.

require_once __DIR__ . '/../lib/htmlpurifier/HTMLPurifier.auto.php';

// Keeps only images that live in our own blog upload dir
class BlogImgSrcTransform extends HTMLPurifier_AttrTransform
{
	private $allowedPrefix;

	public function __construct($allowedPrefix)
	{
		$this->allowedPrefix = $allowedPrefix;
	}

	public function transform($attr, $config, $context)
	{
		$src = isset($attr['src']) ? $attr['src'] : '';
		// Only our own upload dir, no path tricks; img without src is dropped by the purifier
		if (strpos($src, $this->allowedPrefix) !== 0 || strpos($src, '..') !== false) {
			unset($attr['src']);
		}
		return $attr;
	}
}

class BlogSanitizer
{
	private $purifier;
	private $uploadPrefix;

	// $uploadDir: config site.blog_upload_dir, e.g. 'uploads/blog/'
	public function __construct($uploadDir)
	{
		$this->uploadPrefix = '/' . trim($uploadDir, '/') . '/';
	}

	public function sanitize($html)
	{
		return $this->getPurifier()->purify((string) $html);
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

		$config = HTMLPurifier_Config::createDefault();
		$config->set('Core.Encoding', 'UTF-8');
		$config->set('HTML.Doctype', 'HTML 4.01 Transitional');
		$config->set('HTML.Allowed', 'p,h2,h3,h4,strong,em,a[href|title|target|rel],ul,ol,li,blockquote,'
			. 'img[src|alt|width|height],figure,figcaption,table,thead,tbody,tr,th,td,code,pre,br,hr');
		$config->set('Attr.AllowedFrameTargets', ['_blank']);
		$config->set('Attr.AllowedRel', ['noopener', 'noreferrer', 'nofollow']);
		$config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true]);
		$config->set('AutoFormat.RemoveEmpty', false);
		// Definition cache lives inside lib/ (denied by .htaccess); no cache if it is not writable
		if (is_writable($cacheDir)) {
			$config->set('Cache.SerializerPath', $cacheDir);
		} else {
			$config->set('Cache.DefinitionImpl', null);
		}

		// HTML5 elements that HTMLPurifier does not know
		$config->set('HTML.DefinitionID', 'blog-html5');
		$config->set('HTML.DefinitionRev', 3);
		$def = $config->maybeGetRawHTMLDefinition();
		if ($def) {
			$def->addElement('figure', 'Block', 'Optional: (figcaption, Flow) | (Flow, figcaption) | Flow', 'Common');
			$def->addElement('figcaption', 'Inline', 'Flow', 'Common');
			$img = $def->getAnonymousModule()->addBlankElement('img');
			$img->attr_transform_post[] = new BlogImgSrcTransform($this->uploadPrefix);
		}

		$this->purifier = new HTMLPurifier($config);
		return $this->purifier;
	}
}
