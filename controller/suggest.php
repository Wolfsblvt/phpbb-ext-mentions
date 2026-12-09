<?php
/**
 *
 * @Mention System. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2015, 2026 Wolfsblvt
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace wolfsblvt\mentions\controller;

use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Answers the editor's question "who could this @ be?".
 *
 * People who posted in the topic come first, the most recent poster on top; then members whose
 * name starts with what was typed; then members whose name contains it. Members outside the topic
 * are searched only for somebody who may view the member list (u_viewprofile).
 */
class suggest
{
	const LIMIT = 8;

	/** @var \wolfsblvt\mentions\core\users */
	protected $users;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\user */
	protected $user;

	public function __construct(\wolfsblvt\mentions\core\users $users, \phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\request\request_interface $request, \phpbb\user $user)
	{
		$this->users = $users;
		$this->auth = $auth;
		$this->config = $config;
		$this->db = $db;
		$this->request = $request;
		$this->user = $user;
	}

	/**
	 * GET /mentions/suggest?q=<typed text>&t=<topic id>
	 *
	 * @return JsonResponse {"users": [{"id", "name", "colour", "avatar", "inTopic"}]}
	 */
	public function handle()
	{
		if (!$this->user->data['is_registered'] || $this->user->data['is_bot'] || !$this->config['wolfsblvt.mentions.autocomplete_enabled'])
		{
			return new JsonResponse(['users' => []], 403);
		}

		// variable() returns the text HTML-escaped, which is how usernames are stored and cleaned.
		$query = utf8_clean_string($this->request->variable('q', '', true));
		$topic_id = $this->request->variable('t', 0);

		$user_ids = [];
		if ($topic_id && $this->config['wolfsblvt.mentions.autocomplete_topic_posters'])
		{
			$user_ids = $this->topic_posters($topic_id, $query);
		}
		$in_topic = array_flip($user_ids);

		// The search over all members is a member list: phpBB shows that only with this permission.
		// Without it, the people in the topic the asker can read are all that is offered.
		if ($query !== '' && $this->auth->acl_gets('u_viewprofile', 'a_user', 'a_useradd', 'a_userdel'))
		{
			$any = $this->db->get_any_char();
			foreach ([$query . $any, $any . $query . $any] as $pattern)
			{
				if (count($user_ids) < self::LIMIT)
				{
					$user_ids = array_merge($user_ids, $this->members_like($pattern, $user_ids));
				}
			}
		}

		$user_ids = array_slice($user_ids, 0, self::LIMIT);
		$rows = $this->users->get_by_ids($user_ids);

		$users = [];
		foreach ($user_ids as $user_id)
		{
			if (isset($rows[$user_id]))
			{
				$row = $rows[$user_id];
				$users[] = [
					'id'		=> (int) $user_id,
					'name'		=> html_entity_decode($row['username'], ENT_COMPAT, 'UTF-8'),
					'colour'	=> preg_match('/^[0-9a-f]{6}$/i', $row['user_colour']) ? '#' . $row['user_colour'] : '',
					'avatar'	=> html_entity_decode($this->users->avatar_src($row), ENT_COMPAT, 'UTF-8'),
					'inTopic'	=> isset($in_topic[$user_id]),
				];
			}
		}

		return new JsonResponse(['users' => $users]);
	}

	/**
	 * Members with a visible post in the topic, most recent poster first. Nothing is returned for
	 * a topic the asking member may not read.
	 *
	 * @param int $topic_id
	 * @param string $query Cleaned text; empty for everybody
	 * @return int[] User ids
	 */
	protected function topic_posters($topic_id, $query)
	{
		$sql = 'SELECT forum_id
			FROM ' . TOPICS_TABLE . '
			WHERE topic_id = ' . (int) $topic_id;
		$result = $this->db->sql_query($sql);
		$forum_id = (int) $this->db->sql_fetchfield('forum_id');
		$this->db->sql_freeresult($result);

		if (!$forum_id || !$this->auth->acl_get('f_read', $forum_id))
		{
			return [];
		}

		$any = $this->db->get_any_char();
		$sql = 'SELECT p.poster_id, MAX(p.post_time) AS last_post_time
			FROM ' . POSTS_TABLE . ' p, ' . USERS_TABLE . ' u
			WHERE p.topic_id = ' . (int) $topic_id . '
				AND p.post_visibility = ' . ITEM_APPROVED . '
				AND u.user_id = p.poster_id
				AND u.user_id <> ' . (int) $this->user->data['user_id'] . '
				AND ' . $this->users->sql_mentionable('u.') .
				(($query !== '') ? ' AND u.username_clean ' . $this->db->sql_like_expression($any . $query . $any) : '') . '
			GROUP BY p.poster_id
			ORDER BY last_post_time DESC';
		$result = $this->db->sql_query_limit($sql, self::LIMIT);

		$user_ids = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$user_ids[] = (int) $row['poster_id'];
		}
		$this->db->sql_freeresult($result);

		return $user_ids;
	}

	/**
	 * @param string $pattern LIKE pattern for username_clean
	 * @param int[] $exclude User ids already found
	 * @return int[] User ids, by name
	 */
	protected function members_like($pattern, array $exclude)
	{
		$exclude[] = (int) $this->user->data['user_id'];

		$sql = 'SELECT user_id
			FROM ' . USERS_TABLE . '
			WHERE username_clean ' . $this->db->sql_like_expression($pattern) . '
				AND ' . $this->users->sql_mentionable() . '
				AND user_posts >= ' . (int) $this->config['wolfsblvt.mentions.min_posts_suggest'] . '
				AND ' . $this->db->sql_in_set('user_id', $exclude, true) . '
			ORDER BY username_clean';
		$result = $this->db->sql_query_limit($sql, self::LIMIT);

		$user_ids = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$user_ids[] = (int) $row['user_id'];
		}
		$this->db->sql_freeresult($result);

		return $user_ids;
	}
}
