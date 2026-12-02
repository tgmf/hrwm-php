<?php
// classes/Blog.php
// Blog data access (posts, tags), used by the public site and the admin panel.
// All datetimes are stored and compared in UTC.

class Blog extends Base
{
	private $tablePosts;
	private $tableTags;
	private $tablePostTags;
	private $tableVariants;
	private $sanitizer;
	private $lastError = '';

	// slugs that would collide with a route
	private $reservedSlugs = ['tag'];

	public function __construct(array $config)
	{
		parent::__construct($config);

		// tables from config
		$this->tablePosts = $this->getFromConfig('tables.blog_posts');
		$this->tableTags = $this->getFromConfig('tables.blog_tags');
		$this->tablePostTags = $this->getFromConfig('tables.blog_post_tags');
		$this->tableVariants = $this->getFromConfig('tables.blog_post_variants');
	}

	// Human readable reason of the last failed save/delete
	public function getLastError()
	{
		return $this->lastError;
	}

	/*****************************************************************************************************************
											Public (site)
	 *****************************************************************************************************************/

	// Published posts of a language, newest first, tags attached (one extra query for the whole page)
	public function getPublishedPosts($lang, $limit, $offset, $tagSlug = null)
	{
		$params = ['lang' => $lang];
		$join = '';
		if ($tagSlug !== null) {
			$join = "
				JOIN {$this->tablePostTags} pt ON pt.id_post = p.id
				JOIN {$this->tableTags} t ON t.id = pt.id_tag AND t.lang = :tag_lang AND t.slug = :tag_slug";
			$params['tag_lang'] = $lang;
			$params['tag_slug'] = $tagSlug;
		}

		// limit/offset are cast to int and inlined: bound strings break LIMIT with emulated prepares
		$query = "
			SELECT
				p.id, p.lang, p.translation_group, p.slug, p.title, p.excerpt, p.cover_image, p.published_at
			FROM
				{$this->tablePosts} p
				{$join}
			WHERE
				p.lang = :lang
			AND
				p.status = 'published'
			AND
				p.published_at <= UTC_TIMESTAMP()
			ORDER BY
				p.published_at DESC, p.id DESC
			LIMIT " . (int) $limit . " OFFSET " . (int) $offset;

		$posts = $this->objDatabase->Query($query, $params);
		return $this->attachTags(is_array($posts) ? $posts : []);
	}

	public function countPublishedPosts($lang, $tagSlug = null)
	{
		$params = ['lang' => $lang];
		$join = '';
		if ($tagSlug !== null) {
			$join = "
				JOIN {$this->tablePostTags} pt ON pt.id_post = p.id
				JOIN {$this->tableTags} t ON t.id = pt.id_tag AND t.lang = :tag_lang AND t.slug = :tag_slug";
			$params['tag_lang'] = $lang;
			$params['tag_slug'] = $tagSlug;
		}

		$query = "
			SELECT
				COUNT(*) AS cnt
			FROM
				{$this->tablePosts} p
				{$join}
			WHERE
				p.lang = :lang
			AND
				p.status = 'published'
			AND
				p.published_at <= UTC_TIMESTAMP()";

		$res = $this->objDatabase->Query($query, $params, false);
		return $res ? (int) $res['cnt'] : 0;
	}

	// Every published and due post of all languages (sitemap)
	public function getSitemapPosts()
	{
		$query = "
			SELECT
				lang, slug, published_at, updated_at
			FROM
				{$this->tablePosts}
			WHERE
				status = 'published'
			AND
				published_at <= UTC_TIMESTAMP()
			ORDER BY
				lang, published_at DESC, id DESC";

		$res = $this->objDatabase->Query($query);
		return is_array($res) ? $res : [];
	}

	// One published (and already due) post with its tags; false when none
	public function getPublishedPostBySlug($lang, $slug)
	{
		$query = "
			SELECT
				*
			FROM
				{$this->tablePosts}
			WHERE
				lang = :lang
			AND
				slug = :slug
			AND
				status = 'published'
			AND
				published_at <= UTC_TIMESTAMP()
			LIMIT 1";

		return $this->withTags($this->objDatabase->Query($query, ['lang' => $lang, 'slug' => $slug], false));
	}

	// One post regardless of status/date (admin preview); false when none
	public function getPostBySlug($lang, $slug)
	{
		$query = "
			SELECT
				*
			FROM
				{$this->tablePosts}
			WHERE
				lang = :lang
			AND
				slug = :slug
			LIMIT 1";

		return $this->withTags($this->objDatabase->Query($query, ['lang' => $lang, 'slug' => $slug], false));
	}

	// The same post in another language. Public view: published and due only.
	public function getTranslation(array $post, $onlyPublished = true)
	{
		if (empty($post['translation_group'])) {
			return false;
		}

		$extra = $onlyPublished ? "AND status = 'published' AND published_at <= UTC_TIMESTAMP()" : '';
		$query = "
			SELECT
				id, lang, slug, title, status
			FROM
				{$this->tablePosts}
			WHERE
				translation_group = :grp
			AND
				lang <> :lang
				{$extra}
			LIMIT 1";

		return $this->objDatabase->Query($query, ['grp' => $post['translation_group'], 'lang' => $post['lang']], false);
	}

	public function getTagsForPost($idPost)
	{
		$query = "
			SELECT
				t.id, t.lang, t.slug, t.name
			FROM
				{$this->tableTags} t
				JOIN {$this->tablePostTags} pt ON pt.id_tag = t.id
			WHERE
				pt.id_post = :id_post
			ORDER BY
				t.name";

		$res = $this->objDatabase->Query($query, ['id_post' => $idPost]);
		return is_array($res) ? $res : [];
	}

	public function getTagBySlug($lang, $slug)
	{
		$query = "
			SELECT
				id, lang, slug, name
			FROM
				{$this->tableTags}
			WHERE
				lang = :lang
			AND
				slug = :slug
			LIMIT 1";

		return $this->objDatabase->Query($query, ['lang' => $lang, 'slug' => $slug], false);
	}

	/*****************************************************************************************************************
											A/B variants
	 *****************************************************************************************************************/

	// Fields a variant may override; NULL in the variant row = keep the post's (A) value
	const VARIANT_FIELDS = ['title', 'excerpt', 'content_html', 'cover_image'];

	/**
	 * Active variants of the given posts, grouped: [id_post => [row, ...]] ordered by variant_key.
	 * $withContent = false skips content_html (post cards need only title/excerpt/cover).
	 */
	public function getActiveVariants(array $postIds, $withContent = true)
	{
		$ids = array_filter(array_map('intval', $postIds));
		if (empty($ids)) {
			return [];
		}

		$content = $withContent ? ', content_html' : '';
		// ids are cast to int above, safe to inline
		$query = "
			SELECT
				id, id_post, variant_key, weight, title, excerpt, cover_image{$content}
			FROM
				{$this->tableVariants}
			WHERE
				id_post IN (" . implode(',', $ids) . ")
			AND
				is_active = 1
			ORDER BY
				id_post, variant_key";

		$rows = $this->objDatabase->Query($query);
		$byPost = [];
		if (is_array($rows)) {
			foreach ($rows as $row) {
				$byPost[(int) $row['id_post']][] = $row;
			}
		}
		return $byPost;
	}

	// Every variant of a post, active or not (admin preview and editor)
	public function getVariantsForPost($idPost)
	{
		$query = "
			SELECT
				*
			FROM
				{$this->tableVariants}
			WHERE
				id_post = :id_post
			ORDER BY
				variant_key";

		$res = $this->objDatabase->Query($query, ['id_post' => (int) $idPost]);
		return is_array($res) ? $res : [];
	}

	/**
	 * Variant for a visitor bucket 0..99. Each variant's weight is its % of visitors, taken in
	 * variant_key order; A (the post itself) gets the rest. Returns the variant row, or null for A.
	 */
	public function pickVariant(array $variants, $bucket)
	{
		$edge = 0;
		foreach ($variants as $variant) {
			$edge += max(0, (int) $variant['weight']);
			if ($bucket < $edge) {
				return $variant;
			}
		}
		return null;
	}

	// The post with the variant's non-NULL fields on top. Only keys the post already has are replaced,
	// so a card (no content_html) stays a card. 'ab_variant' tells the templates which version this is.
	public function applyVariant(array $post, array $variant)
	{
		foreach (self::VARIANT_FIELDS as $field) {
			if (array_key_exists($field, $post) && isset($variant[$field])) {
				$post[$field] = $variant[$field];
			}
		}
		$post['ab_variant'] = $variant['variant_key'];
		return $post;
	}

	// One variant for the admin editor; false when none
	public function getVariantById($id)
	{
		$query = "
			SELECT
				*
			FROM
				{$this->tableVariants}
			WHERE
				id = :id
			LIMIT 1";

		return $this->objDatabase->Query($query, ['id' => (int) $id], false);
	}

	/**
	 * Insert or update a variant. Returns the variant id, or false (see getLastError()).
	 * $data: id (0 = new), id_post, title, excerpt, content_html, cover_image, weight, is_active.
	 * Empty fields are stored as NULL = the post's (A) value. A new variant gets the next free key b..z.
	 */
	public function saveVariant(array $data)
	{
		$id = !empty($data['id']) ? (int) $data['id'] : 0;
		$existing = false;
		if ($id > 0) {
			$existing = $this->getVariantById($id);
			if (!$existing) {
				$this->lastError = 'Вариант не найден';
				return false;
			}
			$idPost = (int) $existing['id_post'];
		} else {
			$idPost = isset($data['id_post']) ? (int) $data['id_post'] : 0;
			if (!$this->getPostById($idPost)) {
				$this->lastError = 'Пост не найден';
				return false;
			}
		}

		$weight = isset($data['weight']) ? trim((string) $data['weight']) : '';
		if (!ctype_digit($weight) || (int) $weight < 1 || (int) $weight > 100) {
			$this->lastError = 'Доля — целое число от 1 до 100';
			return false;
		}
		$weight = (int) $weight;
		$isActive = !empty($data['is_active']) ? 1 : 0;

		$fields = [
			'title' => $this->nullIfEmpty(isset($data['title']) ? mb_substr(trim($data['title']), 0, 255) : ''),
			'excerpt' => $this->nullIfEmpty(isset($data['excerpt']) ? trim($data['excerpt']) : ''),
			'content_html' => $this->nullIfEmpty(trim($this->getSanitizer()->sanitize(isset($data['content_html']) ? $data['content_html'] : ''))),
			'cover_image' => $this->normalizeCover(isset($data['cover_image']) ? $data['cover_image'] : ''),
		];
		if (count(array_filter($fields, 'is_string')) === 0) {
			$this->lastError = 'Вариант ничем не отличается от A: заполните хотя бы одно поле';
			return false;
		}
		if ($isActive && !$this->checkActiveWeights($idPost, $weight, $id)) {
			return false;
		}

		$fields['weight'] = $weight;
		$fields['is_active'] = $isActive;

		if ($existing) {
			// Data::Query() detects DML by the first space-separated word: keep "UPDATE <table>" on one line
			$query = "UPDATE {$this->tableVariants}
				SET
					title = :title, excerpt = :excerpt, content_html = :content_html, cover_image = :cover_image,
					weight = :weight, is_active = :is_active
				WHERE
					id = :id";
			$fields['id'] = $id;
			if ($this->objDatabase->Query($query, $fields) === false) {
				$this->lastError = $this->logDbError('Ошибка сохранения варианта');
				return false;
			}
			return $id;
		}

		$taken = array_column($this->getVariantsForPost($idPost), 'variant_key');
		$free = array_values(array_diff(range('b', 'z'), $taken));
		if (empty($free)) {
			$this->lastError = 'Больше вариантов добавить нельзя';
			return false;
		}
		$fields['id_post'] = $idPost;
		$fields['variant_key'] = $free[0];
		$query = "
			INSERT INTO {$this->tableVariants}
				(id_post, variant_key, title, excerpt, content_html, cover_image, weight, is_active)
			VALUES
				(:id_post, :variant_key, :title, :excerpt, :content_html, :cover_image, :weight, :is_active)";
		if ($this->objDatabase->Query($query, $fields) === false) {
			$this->lastError = $this->logDbError('Ошибка сохранения варианта');
			return false;
		}
		return $this->objDatabase->lastInsertId();
	}

	// Active <-> inactive. Returns the new is_active (0|1), or false (see getLastError()).
	public function toggleVariant($id)
	{
		$variant = $this->getVariantById($id);
		if (!$variant) {
			$this->lastError = 'Вариант не найден';
			return false;
		}

		$new = (int) $variant['is_active'] ? 0 : 1;
		if ($new && !$this->checkActiveWeights($variant['id_post'], $variant['weight'], $variant['id'])) {
			return false;
		}
		$res = $this->objDatabase->Query(
			"UPDATE {$this->tableVariants} SET is_active = :is_active WHERE id = :id",
			['is_active' => $new, 'id' => (int) $id]
		);
		if ($res === false) {
			$this->lastError = $this->logDbError('Ошибка сохранения варианта');
			return false;
		}
		return $new;
	}

	public function deleteVariant($id)
	{
		$res = $this->objDatabase->Query("DELETE FROM {$this->tableVariants} WHERE id = :id", ['id' => (int) $id]);
		return $res !== false && $res > 0;
	}

	// The active variants of a post, with this one ($weight, $excludeId = itself) added, may not take over 100%
	private function checkActiveWeights($idPost, $weight, $excludeId)
	{
		$row = $this->objDatabase->Query(
			"SELECT COALESCE(SUM(weight), 0) AS total FROM {$this->tableVariants} WHERE id_post = :id_post AND is_active = 1 AND id <> :id",
			['id_post' => (int) $idPost, 'id' => (int) $excludeId],
			false
		);
		$others = $row ? (int) $row['total'] : 0;
		if ($others + (int) $weight > 100) {
			$this->lastError = 'Активные варианты заняли бы больше 100% посетителей: другим уже отдано ' . $others . '%, свободно ' . (100 - $others) . '%';
			return false;
		}
		return true;
	}

	/*****************************************************************************************************************
											Admin
	 *****************************************************************************************************************/

	// Posts for the admin table (no content), with tags and the number of translations
	public function getAdminPosts($lang = null, $status = null)
	{
		$where = [];
		$params = [];
		if ($lang !== null && $lang !== '') {
			$where[] = 'p.lang = :lang';
			$params['lang'] = $lang;
		}
		if ($status !== null && $status !== '') {
			$where[] = 'p.status = :status';
			$params['status'] = $status;
		}
		$whereSql = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);

		$query = "
			SELECT
				p.id, p.lang, p.translation_group, p.slug, p.title, p.status, p.published_at, p.updated_at,
				(SELECT COUNT(*) FROM {$this->tablePosts} p2 WHERE p2.translation_group = p.translation_group AND p2.id <> p.id) AS translations_count,
				(SELECT COUNT(*) FROM {$this->tableVariants} v WHERE v.id_post = p.id AND v.is_active = 1) AS ab_active
			FROM
				{$this->tablePosts} p
			{$whereSql}
			ORDER BY
				p.updated_at DESC, p.id DESC";

		$posts = $this->objDatabase->Query($query, $params);
		return $this->attachTags(is_array($posts) ? $posts : []);
	}

	// Full post for the edit form, with tags; false when none
	public function getPostById($id)
	{
		$query = "
			SELECT
				*
			FROM
				{$this->tablePosts}
			WHERE
				id = :id
			LIMIT 1";

		return $this->withTags($this->objDatabase->Query($query, ['id' => (int) $id], false));
	}

	// Languages of the post's group that already have a post (to offer "create translation")
	public function getGroupLangs($translationGroup)
	{
		if (empty($translationGroup)) {
			return [];
		}
		$res = $this->objDatabase->Query(
			"SELECT lang FROM {$this->tablePosts} WHERE translation_group = :grp",
			['grp' => $translationGroup]
		);
		return is_array($res) ? array_column($res, 'lang') : [];
	}

	/**
	 * Insert or update a post. Returns the post id, or false (see getLastError()).
	 * $data: id, lang, title, slug, excerpt, content_html, cover_image, meta_title, meta_description,
	 *        status, published_at (UTC 'Y-m-d H:i:s' or 'Y-m-d\TH:i'), translation_group
	 */
	public function savePost(array $data, $idUser)
	{
		try {

			$result = $this->doSavePost($data, $idUser);
		} catch (Throwable $e) {
			$this->lastError = 'Исключение: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
			$this->debug('savePost exception', ['message' => $e->getMessage(), 'at' => basename($e->getFile()) . ':' . $e->getLine()], 'ERROR');
			return false;
		}

		if ($result === false) {
			$this->debug('savePost failed', ['id' => isset($data['id']) ? $data['id'] : null, 'error' => $this->lastError], 'ERROR');
		}
		return $result;
	}

	private function doSavePost(array $data, $idUser)
	{
		$id = !empty($data['id']) ? (int) $data['id'] : 0;
		$lang = isset($data['lang']) ? (string) $data['lang'] : '';
		$title = trim(isset($data['title']) ? (string) $data['title'] : '');
		$status = isset($data['status']) ? (string) $data['status'] : 'draft';

		// validation
		if (!in_array($lang, $this->config['site']['langs'], true)) {
			$this->lastError = 'Неизвестный язык';
			return false;
		}
		if ($title === '') {
			$this->lastError = 'Заполните заголовок';
			return false;
		}
		if (!in_array($status, ['draft', 'published'], true)) {
			$this->lastError = 'Неизвестный статус';
			return false;
		}

		$existing = false;
		if ($id > 0) {
			$existing = $this->getPostById($id);
			if (!$existing) {
				$this->lastError = 'Пост не найден';
				return false;
			}
		}

		// slug: manual value or title, always normalized and unique within the language
		$slugSource = trim(isset($data['slug']) ? (string) $data['slug'] : '');
		$slug = $this->ensureUniqueSlug($lang, $this->slugify($slugSource !== '' ? $slugSource : $title), $id ?: null);

		// published_at (UTC): keep what was given; on first publish fill it with "now"
		$publishedAt = $this->normalizeDateTime(isset($data['published_at']) ? $data['published_at'] : '');
		if (isset($data['published_at']) && trim($data['published_at']) !== '' && $publishedAt === null) {
			$this->lastError = 'Неверная дата публикации';
			return false;
		}
		if ($status === 'published' && $publishedAt === null) {
			$publishedAt = ($existing && !empty($existing['published_at'])) ? $existing['published_at'] : gmdate('Y-m-d H:i:s');
		}

		// translation group: the new post joins the group of the post it translates
		$group = !empty($data['translation_group']) ? (int) $data['translation_group'] : null;
		if ($group !== null && !$existing) {
			if (in_array($lang, $this->getGroupLangs($group), true)) {
				$this->lastError = 'Перевод на этот язык уже существует';
				return false;
			}
		}
		if ($existing) {
			// language of an existing post cannot collide with its group
			$group = $existing['translation_group'] ? (int) $existing['translation_group'] : null;
			if ($lang !== $existing['lang'] && $group !== null && in_array($lang, $this->getGroupLangs($group), true)) {
				$this->lastError = 'Перевод на этот язык уже существует';
				return false;
			}
		}

		$fields = [
			'lang' => $lang,
			'slug' => $slug,
			'title' => $title,
			'excerpt' => $this->nullIfEmpty(isset($data['excerpt']) ? trim($data['excerpt']) : ''),
			'content_html' => $this->getSanitizer()->sanitize(isset($data['content_html']) ? $data['content_html'] : ''),
			'cover_image' => $this->normalizeCover(isset($data['cover_image']) ? $data['cover_image'] : ''),
			'meta_title' => $this->nullIfEmpty(isset($data['meta_title']) ? trim($data['meta_title']) : ''),
			'meta_description' => $this->nullIfEmpty(isset($data['meta_description']) ? trim($data['meta_description']) : ''),
			'status' => $status,
			'published_at' => $publishedAt,
		];

		if ($existing) {
			// Data::Query() detects DML by the first space-separated word: keep "UPDATE <table>" on one line
			$query = "UPDATE {$this->tablePosts}
				SET
					lang = :lang, slug = :slug, title = :title, excerpt = :excerpt, content_html = :content_html,
					cover_image = :cover_image, meta_title = :meta_title, meta_description = :meta_description,
					status = :status, published_at = :published_at
				WHERE
					id = :id";
			$fields['id'] = $id;
			if ($this->objDatabase->Query($query, $fields) === false) {
				$this->lastError = $this->logDbError('Ошибка сохранения');
				return false;
			}
			return $id;
		}

		$fields['id_user'] = $idUser;
		$fields['translation_group'] = $group;
		$query = "
			INSERT INTO {$this->tablePosts}
				(lang, slug, title, excerpt, content_html, cover_image, meta_title, meta_description, status, published_at, id_user, translation_group)
			VALUES
				(:lang, :slug, :title, :excerpt, :content_html, :cover_image, :meta_title, :meta_description, :status, :published_at, :id_user, :translation_group)";
		if ($this->objDatabase->Query($query, $fields) === false) {
			$this->lastError = $this->logDbError('Ошибка сохранения');
			return false;
		}
		$newId = $this->objDatabase->lastInsertId();

		// a post without a group starts its own: group id = id of the first post
		if ($group === null) {
			$this->objDatabase->Query("UPDATE {$this->tablePosts} SET translation_group = :id WHERE id = :id2", ['id' => $newId, 'id2' => $newId]);
		}
		return $newId;
	}

	// Draft <-> published. First publish fills published_at. Returns the new status or false.
	public function togglePostStatus($id)
	{
		$post = $this->getPostById($id);
		if (!$post) {
			return false;
		}

		$new = $post['status'] === 'published' ? 'draft' : 'published';
		$publishedAt = $post['published_at'];
		if ($new === 'published' && empty($publishedAt)) {
			$publishedAt = gmdate('Y-m-d H:i:s');
		}
		$res = $this->objDatabase->Query(
			"UPDATE {$this->tablePosts} SET status = :status, published_at = :published_at WHERE id = :id",
			['status' => $new, 'published_at' => $publishedAt, 'id' => (int) $id]
		);
		return $res === false ? false : $new;
	}

	// Delete a post; links go by FK cascade, then tags left without posts are removed
	public function deletePost($id)
	{
		$res = $this->objDatabase->Query("DELETE FROM {$this->tablePosts} WHERE id = :id", ['id' => (int) $id]);
		if ($res === false) {
			return false;
		}
		$this->deleteOrphanTags();
		return $res > 0;
	}

	// Replace the tags of a post (names; missing tags are created in the post's language)
	public function setPostTags($idPost, $lang, array $names)
	{
		// normalize: trim, unique by slug, drop empty
		$tags = [];
		foreach ($names as $name) {
			$name = trim(preg_replace('/\s+/u', ' ', (string) $name));
			if ($name === '') {
				continue;
			}
			$name = mb_substr($name, 0, 100);
			$slug = $this->slugify($name);
			$tags[$slug] = $name;
		}

		$this->objDatabase->beginTransaction();
		try {
			$this->objDatabase->Query("DELETE FROM {$this->tablePostTags} WHERE id_post = :id", ['id' => (int) $idPost]);

			foreach ($tags as $slug => $name) {
				$tag = $this->getTagBySlug($lang, $slug);
				if ($tag) {
					$idTag = (int) $tag['id'];
				} else {
					$this->objDatabase->Query(
						"INSERT INTO {$this->tableTags} (lang, slug, name) VALUES (:lang, :slug, :name)",
						['lang' => $lang, 'slug' => $slug, 'name' => $name]
					);
					$idTag = $this->objDatabase->lastInsertId();
				}
				$this->objDatabase->Query(
					"INSERT IGNORE INTO {$this->tablePostTags} (id_post, id_tag) VALUES (:id_post, :id_tag)",
					['id_post' => (int) $idPost, 'id_tag' => $idTag]
				);
			}

			$this->deleteOrphanTags();
			$this->objDatabase->commit();
		} catch (Exception $e) {
			$this->objDatabase->rollBack();
			$this->lastError = 'Ошибка сохранения тегов';
			return false;
		}
		return true;
	}

	/*****************************************************************************************************************
											Slugs
	 *****************************************************************************************************************/

	// Appends -2, -3... until (lang, slug) is free; reserved route words count as taken
	public function ensureUniqueSlug($lang, $slug, $excludeId = null)
	{
		$candidate = $slug;
		$n = 1;
		while (true) {
			$taken = in_array($candidate, $this->reservedSlugs, true);
			if (!$taken) {
				$row = $this->objDatabase->Query(
					"SELECT id FROM {$this->tablePosts} WHERE lang = :lang AND slug = :slug AND id <> :id LIMIT 1",
					['lang' => $lang, 'slug' => $candidate, 'id' => $excludeId === null ? 0 : (int) $excludeId],
					false
				);
				$taken = (bool) $row;
			}
			if (!$taken) {
				return $candidate;
			}
			$n++;
			$suffix = '-' . $n;
			$candidate = rtrim(substr($slug, 0, 190 - strlen($suffix)), '-') . $suffix;
		}
	}

	/*****************************************************************************************************************
											Helpers
	 *****************************************************************************************************************/

	private function getSanitizer()
	{
		if ($this->sanitizer === null) {
			require_once __DIR__ . '/BlogSanitizer.php';
			$this->sanitizer = new BlogSanitizer($this->config['site']['blog_upload_dir']);
		}
		return $this->sanitizer;
	}

	// Adds 'tags' to a single post (false/empty passes through)
	private function withTags($post)
	{
		if (!$post) {
			return false;
		}
		$post['tags'] = $this->getTagsForPost($post['id']);
		return $post;
	}

	// Adds 'tags' to every post of a list with ONE query
	private function attachTags(array $posts)
	{
		if (empty($posts)) {
			return $posts;
		}

		$ids = array_map('intval', array_column($posts, 'id'));
		$query = "
			SELECT
				pt.id_post, t.id, t.slug, t.name
			FROM
				{$this->tablePostTags} pt
				JOIN {$this->tableTags} t ON t.id = pt.id_tag
			WHERE
				pt.id_post IN (" . implode(',', $ids) . ")
			ORDER BY
				t.name";

		$rows = $this->objDatabase->Query($query);
		$byPost = [];
		if (is_array($rows)) {
			foreach ($rows as $row) {
				$byPost[$row['id_post']][] = ['id' => $row['id'], 'slug' => $row['slug'], 'name' => $row['name']];
			}
		}
		foreach ($posts as $i => $post) {
			$posts[$i]['tags'] = isset($byPost[$post['id']]) ? $byPost[$post['id']] : [];
		}
		return $posts;
	}

	private function deleteOrphanTags()
	{
		$this->objDatabase->Query("
			DELETE t FROM {$this->tableTags} t
			LEFT JOIN {$this->tablePostTags} pt ON pt.id_tag = t.id
			WHERE pt.id_tag IS NULL");
	}

	// Line in the platform journal (platform_journal.log), tagged [Blog]
	private function debug($message, array $context = [], $level = 'INFO')
	{
		if (function_exists('logEvent')) {
			logEvent('[Blog] ' . $message, $context, $level);
		}
	}

	// Message for the admin toast; the same DB error goes to the platform journal (Data::Query() swallows it)
	private function logDbError($message)
	{
		$dbError = $this->objDatabase->getLastError();
		if (function_exists('logEvent')) {
			logEvent('[Blog] ' . $message, ['db_error' => $dbError], 'ERROR');
		}
		return $message . ': ' . htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8');
	}

	private function nullIfEmpty($value)
	{
		return $value === '' ? null : $value;
	}

	// 'Y-m-d H:i:s' or datetime-local 'Y-m-d\TH:i' -> 'Y-m-d H:i:s' (UTC as given); null when empty/invalid
	private function normalizeDateTime($value)
	{
		$value = trim((string) $value);
		if ($value === '') {
			return null;
		}
		foreach (['Y-m-d H:i:s', 'Y-m-d\TH:i:s', 'Y-m-d\TH:i', 'Y-m-d H:i'] as $format) {
			$dt = DateTime::createFromFormat($format, $value, new DateTimeZone('UTC'));
			if ($dt && $dt->format($format) === $value) {
				return $dt->format('Y-m-d H:i:s');
			}
		}
		return null;
	}

	// Cover path must be inside the blog upload dir; stored without leading slash
	private function normalizeCover($path)
	{
		$path = ltrim(trim((string) $path), '/');
		$dir = trim($this->config['site']['blog_upload_dir'], '/') . '/';
		if ($path === '' || strpos($path, $dir) !== 0 || strpos($path, '..') !== false) {
			return null;
		}
		return substr($path, 0, 255);
	}
}
