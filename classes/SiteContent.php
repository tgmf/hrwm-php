<?php
// classes/SiteContent.php
// Editable copy of the public site: the PHP files in site/content/{lang}/ are the defaults, the
// site_content table holds the admin's overrides on top of them. Also keeps the site settings
// (CTA links, noindex, blog page size, og image). Used by PublicSite (read) and the admin (write).
// Without a database connection everything falls back to the files.

class SiteContent extends Base
{
	// content files that can be edited
	const PAGES = ['common', 'home', 'features', 'partners', 'integration', 'hr', 'plans', 'blog', '404'];

	// pages edited as forms (shared strings and data blocks); the landing pages live in SitePages
	const FORM_PAGES = ['common', 'plans', 'blog', '404'];

	// the file-based landing pages: still rendered from their templates when the database has no row for them
	// (and while the database is down); they are also the source of the import into SitePages
	const HTML_PAGES = ['home', 'features', 'partners', 'integration', 'hr'];

	// keys of the shared copy that stay plain text: they go into attributes, <title>/meta, URLs or formats.
	// Every other text of the form pages may hold HTML and is output raw by the templates (PublicSite::html/fh).
	const PLAIN_KEYS = ['meta', 'brand', 'nav', 'lang_switch_label', 'date_format'];

	// lang value of the row that holds the global settings
	const SETTINGS_LANG = '';
	const SETTINGS_PAGE = 'settings';

	// settings each language has its own value of: the top-level value is the default language's,
	// the other languages' are under 'i18n' => [lang => [key => value]]; a language without one gets the default's
	const LANG_SETTINGS = ['cta', 'head_code', 'body_code'];

	private $tableContent;

	public function __construct(array $config)
	{
		parent::__construct($config);
		// the table name is optional in config.php: the default works without touching the server config
		$this->tableContent = isset($config['tables']['site_content']) ? $config['tables']['site_content'] : 'site_content';
	}

	/*****************************************************************************************************************
											Reading (public site and admin)
	 *****************************************************************************************************************/

	// Default copy from the PHP file; [] when there is no such file
	public function getDefaults($lang, $page)
	{
		if (!$this->isValidTarget($lang, $page)) {
			return [];
		}
		$file = __DIR__ . '/../site/content/' . $lang . '/' . $page . '.php';
		if (!is_file($file)) {
			return [];
		}
		$data = include $file;
		return is_array($data) ? $data : [];
	}

	// Overrides saved by the admin for several pages of one language: page => array
	public function getOverrides($lang, array $pages)
	{
		$pages = array_values(array_intersect($pages, self::PAGES));
		if ($this->objDatabase === null || empty($pages) || !in_array($lang, $this->config['site']['langs'], true)) {
			return [];
		}

		$marks = implode(',', array_fill(0, count($pages), '?'));
		$rows = $this->objDatabase->Query(
			"SELECT page, content_json FROM {$this->tableContent} WHERE lang = ? AND page IN ({$marks})",
			array_merge([$lang], $pages)
		);

		$result = [];
		if (is_array($rows)) {
			foreach ($rows as $row) {
				$decoded = json_decode($row['content_json'], true);
				if (is_array($decoded)) {
					$result[$row['page']] = $decoded;
				}
			}
		}
		return $result;
	}

	// What the site shows: defaults with the admin's overrides on top
	public function getEffective($lang, $page, ?array $overrides = null)
	{
		if ($overrides === null) {
			$all = $this->getOverrides($lang, [$page]);
			$overrides = isset($all[$page]) ? $all[$page] : [];
		}
		return $this->merge($this->getDefaults($lang, $page), $overrides);
	}

	// Which (lang, page) pairs have an override: ['ru|home' => 'updated_at', ...]
	public function getCustomized()
	{
		if ($this->objDatabase === null) {
			return [];
		}
		$rows = $this->objDatabase->Query("SELECT lang, page, updated_at FROM {$this->tableContent} WHERE lang <> ''");
		$result = [];
		if (is_array($rows)) {
			foreach ($rows as $row) {
				$result[$row['lang'] . '|' . $row['page']] = $row['updated_at'];
			}
		}
		return $result;
	}

	// Settings saved by the admin (only the keys that differ from config.php)
	public function getSettingsOverrides()
	{
		if ($this->objDatabase === null) {
			return [];
		}
		$row = $this->objDatabase->Query(
			"SELECT content_json FROM {$this->tableContent} WHERE lang = :lang AND page = :page LIMIT 1",
			['lang' => self::SETTINGS_LANG, 'page' => self::SETTINGS_PAGE],
			false
		);
		$decoded = $row ? json_decode($row['content_json'], true) : null;
		return is_array($decoded) ? $decoded : [];
	}

	// config.php 'site' with the saved settings on top
	public function getSettings()
	{
		return array_replace_recursive($this->config['site'], $this->getSettingsOverrides());
	}

	// Settings as one language sees them: its own values of LANG_SETTINGS on top of the default language's
	public function localizeSettings(array $settings, $lang)
	{
		if (isset($settings['i18n'][$lang]) && is_array($settings['i18n'][$lang])) {
			$settings = array_replace($settings, array_intersect_key($settings['i18n'][$lang], array_flip(self::LANG_SETTINGS)));
		}
		return $settings;
	}

	/**
	 * Defaults + overrides. Associative arrays are merged key by key, lists (0..n-1 keys) are replaced
	 * as a whole: a list the admin shortened must not get its deleted items back from the defaults.
	 */
	public function merge(array $defaults, array $overrides)
	{
		foreach ($overrides as $key => $value) {
			if (is_array($value) && isset($defaults[$key]) && is_array($defaults[$key])
				&& !$this->isList($value) && !$this->isList($defaults[$key])) {
				$defaults[$key] = $this->merge($defaults[$key], $value);
			} else {
				$defaults[$key] = $value;
			}
		}
		return $defaults;
	}

	/*****************************************************************************************************************
											Writing (admin)
	 *****************************************************************************************************************/

	/**
	 * Turns the posted form (name="c[...]") into the array to store. Lists carry a '__list' marker so
	 * an emptied list stays an empty list; list items keep the order of the form (the order of the DOM).
	 * Returns false (see getLastError) when the data is not acceptable.
	 */
	public function normalizeForm($posted)
	{
		if (!is_array($posted)) {
			$this->lastError = 'Пустая форма';
			return false;
		}
		$result = $this->normalizeNode($posted, 0, false);
		if ($result === false) {
			return false;
		}
		if (strlen(json_encode($result, JSON_UNESCAPED_UNICODE)) > 400000) {
			$this->lastError = 'Слишком большой объём данных';
			return false;
		}
		return $result;
	}

	// $plain: the node lies under a PLAIN_KEYS key (its texts are not HTML)
	private function normalizeNode($node, $depth, $plain)
	{
		if ($depth > 8) {
			$this->lastError = 'Слишком глубокая структура';
			return false;
		}

		$isList = isset($node['__list']);
		unset($node['__list']);

		$out = [];
		foreach ($node as $key => $value) {
			// list items inherit the list's kind; a named key may be a plain one
			$plainHere = $plain || (!$isList && in_array((string) $key, self::PLAIN_KEYS, true));
			if (is_array($value)) {
				$value = $this->normalizeNode($value, $depth + 1, $plainHere);
				if ($value === false) {
					return false;
				}
			} else {
				$value = str_replace("\r\n", "\n", (string) $value);
				if (strlen($value) > 20000) {
					$this->lastError = 'Слишком длинный текст в поле «' . $key . '»';
					return false;
				}
				// texts that may hold HTML are written raw to the page: same sanitizing as blog posts
				if (!$plainHere) {
					$value = $this->getSanitizer()->sanitize($value);
				}
			}

			if ($isList) {
				$out[] = $value;
			} else {
				if (!preg_match('/^[A-Za-z0-9_-]+$/', (string) $key)) {
					$this->lastError = 'Недопустимое имя поля';
					return false;
				}
				$out[$key] = $value;
			}
		}
		return $out;
	}

	// Save the override of one page; the defaults are not touched
	public function saveOverride($lang, $page, array $content, $idUser)
	{
		if (!$this->isValidTarget($lang, $page) || $this->objDatabase === null) {
			$this->lastError = 'Неизвестная страница';
			return false;
		}
		return $this->upsert($lang, $page, $content, $idUser);
	}

	// Back to the defaults from the file
	public function resetOverride($lang, $page)
	{
		if (!$this->isValidTarget($lang, $page) || $this->objDatabase === null) {
			return false;
		}
		return $this->objDatabase->Query(
			"DELETE FROM {$this->tableContent} WHERE lang = :lang AND page = :page",
			['lang' => $lang, 'page' => $page]
		) !== false;
	}

	/**
	 * Save the settings. $post: noindex (checkbox), blog_per_page, og_image, logo, logo_png, ga_id, ym_id, and per language
	 * l[<lang>][cta][default|hr|partners|integration], l[<lang>][head_code], l[<lang>][body_code] (see LANG_SETTINGS).
	 * Only valid values are stored. Returns false (see getLastError) on bad input.
	 */
	public function saveSettings(array $post, $idUser)
	{
		$settings = [];
		$settings['noindex'] = !empty($post['noindex']);

		$perPage = isset($post['blog_per_page']) ? (int) $post['blog_per_page'] : 0;
		if ($perPage < 1 || $perPage > 50) {
			$this->lastError = 'Постов на странице блога: от 1 до 50';
			return false;
		}
		$settings['blog_per_page'] = $perPage;

		// per-language settings: the default language's at the top level, the others under 'i18n'
		$settings['i18n'] = [];
		foreach ($this->config['site']['langs'] as $lang) {
			$in = isset($post['l'][$lang]) && is_array($post['l'][$lang]) ? $post['l'][$lang] : [];
			$suffix = ' (' . strtoupper($lang) . ')';
			$values = [];

			$cta = [];
			foreach (['default', 'hr', 'partners', 'integration'] as $key) {
				$url = isset($in['cta'][$key]) ? trim($in['cta'][$key]) : '';
				if (!preg_match('#^https?://[^\s"\'<>]+$#i', $url)) {
					$this->lastError = 'Ссылка «' . $key . '»' . $suffix . ' должна начинаться с http:// или https://';
					return false;
				}
				$cta[$key] = $url;
			}
			$values['cta'] = $cta;

			// code snippets printed at the end of <head> and of <body> on every page of the language
			foreach (['head_code' => 'Код в <head>', 'body_code' => 'Код в конце <body>'] as $key => $label) {
				$code = $this->cleanSnippet(isset($in[$key]) ? $in[$key] : '', $label . $suffix);
				if ($code === false) {
					return false;
				}
				$values[$key] = $code;
			}

			if ($lang === $this->config['site']['default_lang']) {
				$settings = array_merge($settings, $values);
			} else {
				$settings['i18n'][$lang] = $values;
			}
		}

		// og image and logo: a file under uploads/ or img/ of the site, or empty
		foreach (['og_image', 'logo'] as $key) {
			$path = ltrim(trim(isset($post[$key]) ? $post[$key] : ''), '/');
			if ($path !== '' && (strpos($path, '..') !== false || !preg_match('#^(uploads|img)/#', $path))) {
				$this->lastError = 'Картинка должна лежать в uploads/ или img/';
				return false;
			}
			$settings[$key] = $path;
		}

		// SVG logo: the PNG drawn from it in the browser (apple-touch-icon, og image); none for raster logos
		$png = preg_match('/\.svg$/i', $settings['logo']) ? ltrim(trim(isset($post['logo_png']) ? $post['logo_png'] : ''), '/') : '';
		if ($png !== '' && (strpos($png, '..') !== false || !preg_match('#^(uploads|img)/#', $png))) {
			$this->lastError = 'Картинка должна лежать в uploads/ или img/';
			return false;
		}
		$settings['logo_png'] = $png;

		// analytics counters: GA4 Measurement ID and Yandex Metrica counter number, empty = not connected
		$gaId = strtoupper(trim(isset($post['ga_id']) ? $post['ga_id'] : ''));
		if ($gaId !== '' && !preg_match('/^G-[A-Z0-9]{4,20}$/', $gaId)) {
			$this->lastError = 'Google Analytics: ID вида G-XXXXXXXXXX';
			return false;
		}
		$settings['ga_id'] = $gaId;

		$ymId = trim(isset($post['ym_id']) ? $post['ym_id'] : '');
		if ($ymId !== '' && !preg_match('/^\d{5,12}$/', $ymId)) {
			$this->lastError = 'Яндекс Метрика: номер счётчика — только цифры';
			return false;
		}
		$settings['ym_id'] = $ymId;

		if ($this->objDatabase === null) {
			$this->lastError = 'Нет подключения к базе';
			return false;
		}
		return $this->upsert(self::SETTINGS_LANG, self::SETTINGS_PAGE, $settings, $idUser);
	}

	public function getLastError()
	{
		return $this->lastError;
	}

	/*****************************************************************************************************************
											Helpers
	 *****************************************************************************************************************/

	private $lastError = '';
	private $sanitizer;

	/**
	 * A head/body code snippet as typed, if it is only whole <style>, <script>, <noscript>, <link>, <meta> elements and
	 * comments; false otherwise (see getLastError). This keeps a stray tag or text from breaking the page layout.
	 * It does not make the code harmless: a script runs as written, so the field is trusted admin input.
	 */
	private function cleanSnippet($code, $label)
	{
		$code = trim(str_replace("\r\n", "\n", (string) $code));
		if (strlen($code) > 16384) {
			$this->lastError = htmlspecialchars($label . ': не больше 16 КБ', ENT_QUOTES, 'UTF-8');
			return false;
		}
		$attrs = '(?:[^>"\']|"[^"]*"|\'[^\']*\')*';
		$token = '#\G(?:\s+|<!--.*?-->|<(script|style|noscript)\b' . $attrs . '>.*?</\1\s*>|<(?:link|meta)\b' . $attrs . '>)#si';
		for ($pos = 0, $len = strlen($code); $pos < $len; $pos += strlen($m[0])) {
			if (!preg_match($token, $code, $m, 0, $pos)) {
				$this->lastError = htmlspecialchars($label . ': можно только <style>, <script>, <link>, <meta>, <noscript> и комментарии; ошибка здесь: '
					. mb_substr(substr($code, $pos), 0, 40, 'UTF-8'), ENT_QUOTES, 'UTF-8');
				return false;
			}
		}
		return $code;
	}

	private function upsert($lang, $page, array $content, $idUser)
	{
		$json = json_encode($content, JSON_UNESCAPED_UNICODE);
		$res = $this->objDatabase->Query(
			"INSERT INTO {$this->tableContent} (lang, page, content_json, id_user)
			VALUES (:lang, :page, :json, :id_user)
			ON DUPLICATE KEY UPDATE content_json = VALUES(content_json), id_user = VALUES(id_user)",
			['lang' => $lang, 'page' => $page, 'json' => $json, 'id_user' => $idUser]
		);
		if ($res === false) {
			$this->lastError = 'Ошибка сохранения: ' . htmlspecialchars($this->objDatabase->getLastError(), ENT_QUOTES, 'UTF-8');
			if (function_exists('logEvent')) {
				logEvent('[SiteContent] save failed', ['lang' => $lang, 'page' => $page, 'db_error' => $this->objDatabase->getLastError()], 'ERROR');
			}
			return false;
		}
		return true;
	}

	private function isValidTarget($lang, $page)
	{
		return in_array($lang, $this->config['site']['langs'], true) && in_array($page, self::PAGES, true);
	}

	private function isList(array $a)
	{
		return $a === [] || array_keys($a) === range(0, count($a) - 1);
	}

	private function getSanitizer()
	{
		if ($this->sanitizer === null) {
			require_once __DIR__ . '/BlogSanitizer.php';
			$this->sanitizer = new BlogSanitizer($this->config['site']['blog_upload_dir']);
		}
		return $this->sanitizer;
	}
}
