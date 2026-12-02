<?php
// classes/SitePages.php
// Landing pages of the public site, stored in the database and edited in the admin's HTML editor.
// Every page is the same kind of record: language, url slug, title, SEO meta, an HTML body and two flags:
//   show_menu - the header of the page shows the main navigation
//   in_menu   - the page is listed in the main navigation (of the pages that show it)
// plus an optional button in the header. Used by PublicSite (read) and the admin (write).
// Versions of one page in different languages share translation_group (= id of the first one), as blog posts do:
// they are linked whatever their addresses are.

class SitePages extends Base
{
	// the pages the site had before they moved to the database: slug => [titles per lang, flags]
	// (menu labels come from the copy files; these are only the fallbacks and the flags)
	const LEGACY = [
		'' => ['route' => 'home', 'title' => ['ru' => 'Главная', 'en' => 'Home'], 'show_menu' => 1, 'in_menu' => 0, 'menu_order' => 0],
		'features' => ['route' => 'features', 'title' => ['ru' => 'Возможности', 'en' => 'Features'], 'show_menu' => 1, 'in_menu' => 1, 'menu_order' => 10],
		'partners' => ['route' => 'partners', 'title' => ['ru' => 'Партнёрам', 'en' => 'Partners'], 'show_menu' => 1, 'in_menu' => 1, 'menu_order' => 20],
		'integration' => ['route' => 'integration', 'title' => ['ru' => 'Интеграция', 'en' => 'Integration'], 'show_menu' => 1, 'in_menu' => 1, 'menu_order' => 30],
		'hr' => ['route' => 'hr', 'title' => ['ru' => 'HR-сервис', 'en' => 'HR service'], 'show_menu' => 0, 'in_menu' => 0, 'menu_order' => 0, 'button_cta' => 'hr'],
	];

	// url words that belong to the app or to the site itself
	const RESERVED_SLUGS = ['blog', 'login', 'en', 'ru', 'cta', 'index', 'botindex', 'siterouter', 'favicon', 'robots'];

	private $tablePages;
	private $lastError = '';
	private $sanitizer;

	public function __construct(array $config)
	{
		parent::__construct($config);
		// the table name is optional in config.php: the default works without touching the server config
		$this->tablePages = isset($config['tables']['site_pages']) ? $config['tables']['site_pages'] : 'site_pages';
	}

	public function getLastError()
	{
		return $this->lastError;
	}

	/*****************************************************************************************************************
											Reading
	 *****************************************************************************************************************/

	// All pages of all languages without the body: routing, the main navigation, the admin list
	public function getAllLight()
	{
		if ($this->objDatabase === null) {
			return [];
		}
		$rows = $this->objDatabase->Query(
			"SELECT id, lang, translation_group, slug, title, show_menu, in_menu, menu_order, header_button_label, header_button_link, updated_at
			FROM {$this->tablePages} ORDER BY lang, menu_order, id"
		);
		return is_array($rows) ? $rows : [];
	}

	// The versions of one page in all languages (to link them and to offer "create translation")
	public function getGroupPages($translationGroup)
	{
		if ($this->objDatabase === null || empty($translationGroup)) {
			return [];
		}
		$rows = $this->objDatabase->Query(
			"SELECT id, lang, slug, title FROM {$this->tablePages} WHERE translation_group = :grp ORDER BY lang",
			['grp' => (int) $translationGroup]
		);
		return is_array($rows) ? $rows : [];
	}

	public function getById($id)
	{
		if ($this->objDatabase === null) {
			return false;
		}
		return $this->objDatabase->Query("SELECT * FROM {$this->tablePages} WHERE id = :id LIMIT 1", ['id' => (int) $id], false);
	}

	// SEO meta + body of one page
	public function getBody($id)
	{
		if ($this->objDatabase === null) {
			return false;
		}
		return $this->objDatabase->Query(
			"SELECT meta_title, meta_description, body_html FROM {$this->tablePages} WHERE id = :id LIMIT 1",
			['id' => (int) $id], false
		);
	}

	public function getByLangSlug($lang, $slug)
	{
		if ($this->objDatabase === null) {
			return false;
		}
		return $this->objDatabase->Query(
			"SELECT * FROM {$this->tablePages} WHERE lang = :lang AND slug = :slug LIMIT 1",
			['lang' => $lang, 'slug' => $slug], false
		);
	}

	/*****************************************************************************************************************
											Writing (admin)
	 *****************************************************************************************************************/

	/**
	 * Create or update a page. $data: id, lang, slug, title, meta_title, meta_description, body_html,
	 * show_menu, in_menu, menu_order, header_button_label, header_button_link, translation_group (new page only:
	 * the group of the page it translates). Returns the id, or false (see getLastError()).
	 */
	public function save(array $data, $idUser)
	{
		if ($this->objDatabase === null) {
			$this->lastError = 'Нет подключения к базе';
			return false;
		}

		$id = !empty($data['id']) ? (int) $data['id'] : 0;
		$existing = $id > 0 ? $this->getById($id) : false;
		if ($id > 0 && !$existing) {
			$this->lastError = 'Страница не найдена';
			return false;
		}

		// a page never changes its language
		$lang = $existing ? $existing['lang'] : (isset($data['lang']) ? (string) $data['lang'] : '');
		if (!in_array($lang, $this->config['site']['langs'], true)) {
			$this->lastError = 'Неизвестный язык';
			return false;
		}

		$title = trim(isset($data['title']) ? (string) $data['title'] : '');
		if ($title === '' || mb_strlen($title) > 150) {
			$this->lastError = 'Название: от 1 до 150 символов';
			return false;
		}

		// slug: '' is the home page; otherwise a-z, 0-9 and dashes; not a word of the app and not an existing file
		$slug = isset($data['slug']) ? trim((string) $data['slug']) : '';
		if ($slug !== '') {
			$slug = $this->slugify($slug);
			if (in_array($slug, self::RESERVED_SLUGS, true)
				|| file_exists(__DIR__ . '/../' . $slug) || file_exists(__DIR__ . '/../' . $slug . '.php')) {
				$this->lastError = 'Адрес «' . $slug . '» занят приложением или сайтом, выберите другой';
				return false;
			}
		}
		$same = $this->objDatabase->Query(
			"SELECT id FROM {$this->tablePages} WHERE lang = :lang AND slug = :slug AND id <> :id LIMIT 1",
			['lang' => $lang, 'slug' => $slug, 'id' => $id], false
		);
		if ($same) {
			$this->lastError = 'Страница с таким адресом уже есть на этом языке';
			return false;
		}

		// translation group: a new page joins the group of the page it translates; an existing page keeps its own
		$group = !$existing && !empty($data['translation_group']) ? (int) $data['translation_group'] : null;
		if ($group !== null && in_array($lang, array_column($this->getGroupPages($group), 'lang'), true)) {
			$this->lastError = 'Перевод на этот язык уже существует';
			return false;
		}

		$body = trim(isset($data['body_html']) ? (string) $data['body_html'] : '');
		if ($body === '') {
			$this->lastError = 'Страница не может быть пустой';
			return false;
		}
		$body = $this->getSanitizer()->sanitize($body);
		if (strlen($body) > 400000) {
			$this->lastError = 'Слишком большой объём страницы';
			return false;
		}

		// the header button: a label and where it leads (/cta/<key> from the settings, or an http(s) address)
		$buttonLabel = mb_substr(trim(isset($data['header_button_label']) ? (string) $data['header_button_label'] : ''), 0, 100);
		$buttonLink = trim(isset($data['header_button_link']) ? (string) $data['header_button_link'] : '');
		if ($buttonLabel !== '' && !preg_match('#^(/cta/(default|hr|partners|integration)|https?://[^\s"\'<>]+)$#i', $buttonLink)) {
			$this->lastError = 'Ссылка кнопки: /cta/default (hr, partners, integration) или адрес с http(s)://';
			return false;
		}
		if ($buttonLabel === '') {
			$buttonLink = '';
		}

		$fields = [
			'slug' => $slug,
			'title' => $title,
			'meta_title' => mb_substr(trim(isset($data['meta_title']) ? (string) $data['meta_title'] : ''), 0, 255),
			'meta_description' => mb_substr(trim(isset($data['meta_description']) ? (string) $data['meta_description'] : ''), 0, 500),
			'body_html' => $body,
			'show_menu' => empty($data['show_menu']) ? 0 : 1,
			'in_menu' => empty($data['in_menu']) ? 0 : 1,
			'menu_order' => max(-9999, min(9999, (int) (isset($data['menu_order']) ? $data['menu_order'] : 0))),
			'header_button_label' => $buttonLabel,
			'header_button_link' => $buttonLink,
		];

		if ($existing) {
			$fields['id'] = $id;
			// Data::Query() detects DML by the first space-separated word: keep "UPDATE <table>" on one line
			$res = $this->objDatabase->Query("UPDATE {$this->tablePages}
				SET slug = :slug, title = :title, meta_title = :meta_title, meta_description = :meta_description, body_html = :body_html,
					show_menu = :show_menu, in_menu = :in_menu, menu_order = :menu_order,
					header_button_label = :header_button_label, header_button_link = :header_button_link
				WHERE id = :id", $fields);
			if ($res === false) {
				return $this->dbFailure('Ошибка сохранения');
			}
			return $id;
		}

		$fields['lang'] = $lang;
		$fields['id_user'] = $idUser;
		$fields['translation_group'] = $group;
		$res = $this->objDatabase->Query("INSERT INTO {$this->tablePages}
			(lang, slug, title, meta_title, meta_description, body_html, show_menu, in_menu, menu_order, header_button_label, header_button_link, id_user, translation_group)
			VALUES (:lang, :slug, :title, :meta_title, :meta_description, :body_html, :show_menu, :in_menu, :menu_order, :header_button_label, :header_button_link, :id_user, :translation_group)", $fields);
		if ($res === false) {
			return $this->dbFailure('Ошибка сохранения');
		}
		$newId = $this->objDatabase->lastInsertId();

		// a page without a group starts its own: group id = id of the first page
		if ($group === null) {
			$this->objDatabase->Query("UPDATE {$this->tablePages} SET translation_group = :id WHERE id = :id2", ['id' => $newId, 'id2' => $newId]);
		}
		return $newId;
	}

	public function delete($id)
	{
		if ($this->objDatabase === null) {
			return false;
		}
		$res = $this->objDatabase->Query("DELETE FROM {$this->tablePages} WHERE id = :id", ['id' => (int) $id]);
		return $res !== false && $res > 0;
	}

	/*****************************************************************************************************************
											Moving the old file-based pages into the database
	 *****************************************************************************************************************/

	// Legacy pages (home, features, partners, integration, hr) that have no row yet: [['lang' => 'ru', 'slug' => 'hr'], ...]
	public function getMissingLegacy()
	{
		$have = [];
		foreach ($this->getAllLight() as $row) {
			$have[$row['lang'] . '|' . $row['slug']] = true;
		}
		$missing = [];
		foreach ($this->config['site']['langs'] as $lang) {
			foreach (array_keys(self::LEGACY) as $slug) {
				if (!isset($have[$lang . '|' . $slug])) {
					$missing[] = ['lang' => $lang, 'slug' => (string) $slug];
				}
			}
		}
		return $missing;
	}

	/**
	 * Create the rows of the missing legacy pages. The body is what the page shows today: a body saved
	 * by the earlier editor, otherwise the page's template rendered with its copy. Returns the number created.
	 */
	public function importLegacy(SiteContent $siteContent, PublicSite $site, $idUser)
	{
		$created = 0;
		foreach ($this->getMissingLegacy() as $m) {
			$lang = $m['lang'];
			$def = self::LEGACY[$m['slug']];

			$effective = $siteContent->getEffective($lang, $def['route']);
			$body = isset($effective['body_html']) && is_string($effective['body_html']) && trim($effective['body_html']) !== ''
				? $effective['body_html']
				: $site->exportPageHtml($lang, $def['route'], $siteContent);
			$meta = isset($effective['meta']) && is_array($effective['meta']) ? $effective['meta'] : [];

			// menu label from the nav of the copy files, else the fallback title
			$title = $def['title'][$lang];
			$common = $siteContent->getEffective($lang, 'common');
			if (isset($common['nav']) && is_array($common['nav'])) {
				foreach ($common['nav'] as $item) {
					if (isset($item['route'], $item['label']) && $item['route'] === $def['route'] && is_string($item['label'])) {
						$title = $item['label'];
					}
				}
			}

			$buttonLabel = '';
			$buttonLink = '';
			if (isset($def['button_cta']) && isset($effective['hero']['cta_label']) && is_string($effective['hero']['cta_label'])) {
				$buttonLabel = $effective['hero']['cta_label'];
				$buttonLink = '/cta/' . $def['button_cta'];
			}

			// the same built-in page in another language is its translation
			$group = 0;
			foreach ($this->getAllLight() as $row) {
				if ((string) $row['slug'] === $m['slug'] && $row['lang'] !== $lang && !empty($row['translation_group'])) {
					$group = (int) $row['translation_group'];
				}
			}

			$id = $this->save([
				'lang' => $lang, 'slug' => $m['slug'], 'title' => $title, 'translation_group' => $group,
				'meta_title' => isset($meta['title']) ? $meta['title'] : '', 'meta_description' => isset($meta['description']) ? $meta['description'] : '',
				'body_html' => $body, 'show_menu' => $def['show_menu'], 'in_menu' => $def['in_menu'], 'menu_order' => $def['menu_order'],
				'header_button_label' => $buttonLabel, 'header_button_link' => $buttonLink,
			], $idUser);
			if ($id !== false) {
				$created++;
			}
		}
		return $created;
	}

	/*****************************************************************************************************************
											Helpers
	 *****************************************************************************************************************/

	private function dbFailure($message)
	{
		$dbError = $this->objDatabase->getLastError();
		$this->lastError = $message . ': ' . htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8');
		if (function_exists('logEvent')) {
			logEvent('[SitePages] ' . $message, ['db_error' => $dbError], 'ERROR');
		}
		return false;
	}

	private function getSanitizer()
	{
		if ($this->sanitizer === null) {
			require_once __DIR__ . '/BlogSanitizer.php';
			$this->sanitizer = new BlogSanitizer($this->config['site']['blog_upload_dir'], 'page');
		}
		return $this->sanitizer;
	}
}
