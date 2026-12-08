<?php
/**
 *
 * @Mention System. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2015, 2026 Wolfsblvt
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace wolfsblvt\mentions\core;

/**
 * Looks up the members a mention can point at.
 *
 * Only real, active accounts are mentionable: guests, bots and inactive accounts are not.
 */
class users
{
	const COLUMNS = 'user_id, username, username_clean, user_colour, user_avatar, user_avatar_type, user_avatar_width, user_avatar_height';

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var array Rows already loaded in this request, by user id. False marks an id that is not mentionable. */
	protected $by_id = [];

	public function __construct(\phpbb\db\driver\driver_interface $db)
	{
		$this->db = $db;
	}

	/**
	 * The SQL condition that makes an account mentionable.
	 *
	 * @param string $alias Table alias including the dot, or an empty string
	 * @return string
	 */
	public function sql_mentionable($alias = '')
	{
		return $this->db->sql_in_set($alias . 'user_type', [USER_NORMAL, USER_FOUNDER]);
	}

	/**
	 * Clean a name the way phpBB stores username_clean. Usernames are stored HTML-escaped, so the
	 * plain text is escaped first.
	 *
	 * @param string $plain_name Name as plain text
	 * @return string
	 */
	public function clean($plain_name)
	{
		return utf8_clean_string(htmlspecialchars(trim($plain_name), ENT_COMPAT, 'UTF-8'));
	}

	/**
	 * @param int[] $user_ids
	 * @return array Mentionable user rows by user id; unknown ids are left out
	 */
	public function get_by_ids(array $user_ids)
	{
		$user_ids = array_unique(array_map('intval', $user_ids));
		$missing = array_diff($user_ids, array_keys($this->by_id));

		if ($missing)
		{
			$this->by_id += array_fill_keys($missing, false);

			$sql = 'SELECT ' . self::COLUMNS . '
				FROM ' . USERS_TABLE . '
				WHERE ' . $this->db->sql_in_set('user_id', $missing) . '
					AND ' . $this->sql_mentionable();
			$result = $this->db->sql_query($sql);
			while ($row = $this->db->sql_fetchrow($result))
			{
				$this->by_id[(int) $row['user_id']] = $row;
			}
			$this->db->sql_freeresult($result);
		}

		return array_filter(array_intersect_key($this->by_id, array_flip($user_ids)));
	}

	/**
	 * @param string[] $clean_names Names as returned by clean()
	 * @return array Mentionable user rows by username_clean
	 */
	public function get_by_clean_names(array $clean_names)
	{
		$clean_names = array_values(array_unique(array_filter($clean_names, 'strlen')));
		if (!$clean_names)
		{
			return [];
		}

		$rows = [];
		$sql = 'SELECT ' . self::COLUMNS . '
			FROM ' . USERS_TABLE . '
			WHERE ' . $this->db->sql_in_set('username_clean', $clean_names) . '
				AND ' . $this->sql_mentionable();
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$rows[$row['username_clean']] = $row;
			$this->by_id[(int) $row['user_id']] = $row;
		}
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/**
	 * The address of a member's avatar image, HTML-escaped, or an empty string.
	 *
	 * @param array $row User row with the avatar columns
	 * @return string
	 */
	public function avatar_src(array $row)
	{
		if (empty($row['user_avatar']))
		{
			return '';
		}

		$html = phpbb_get_user_avatar($row);

		return preg_match('/\ssrc="([^"]+)"/', $html, $match) ? $match[1] : '';
	}
}
