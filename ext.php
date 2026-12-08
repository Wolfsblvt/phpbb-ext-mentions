<?php
/**
 *
 * @Mention System. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2015, 2026 Wolfsblvt
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace wolfsblvt\mentions;

class ext extends \phpbb\extension\base
{
	const NOTIFICATION_TYPE = 'wolfsblvt.mentions.notification.type.mention';

	/**
	 * The extension needs phpBB 3.3 and PHP 7.4, and the name of its BBCode must be free.
	 *
	 * {@inheritdoc}
	 */
	public function is_enableable()
	{
		if (!phpbb_version_compare(PHPBB_VERSION, '3.3.0', '>=') || !phpbb_version_compare(PHP_VERSION, '7.4.0', '>='))
		{
			return false;
		}

		$db = $this->container->get('dbal.conn');
		$sql = 'SELECT bbcode_id
			FROM ' . $this->container->getParameter('tables.bbcodes') . "
			WHERE bbcode_tag = 'mention' OR bbcode_tag = 'mention='";
		$result = $db->sql_query_limit($sql, 1);
		$bbcode_exists = (bool) $db->sql_fetchrow($result);
		$db->sql_freeresult($result);

		if ($bbcode_exists)
		{
			// Say why, next to phpBB's own "cannot be enabled" message.
			$language = $this->container->get('language');
			$language->add_lang('mentions', 'wolfsblvt/mentions');
			$user = $this->container->get('user');
			$user->lang['EXTENSION_NOT_ENABLEABLE'] = $language->lang('EXTENSION_NOT_ENABLEABLE') . '<br />' . $language->lang('MENTION_EXTENSION_NOT_ENABLEABLE_REASON');
		}

		return !$bbcode_exists;
	}

	/**
	 * {@inheritdoc}
	 */
	public function enable_step($old_state)
	{
		if ($old_state === false)
		{
			$this->container->get('notification_manager')->enable_notifications(self::NOTIFICATION_TYPE);

			return 'notification';
		}

		return parent::enable_step($old_state);
	}

	/**
	 * {@inheritdoc}
	 */
	public function disable_step($old_state)
	{
		if ($old_state === false)
		{
			$this->container->get('notification_manager')->disable_notifications(self::NOTIFICATION_TYPE);

			return 'notification';
		}

		return parent::disable_step($old_state);
	}

	/**
	 * {@inheritdoc}
	 */
	public function purge_step($old_state)
	{
		if ($old_state === false)
		{
			$this->container->get('notification_manager')->purge_notifications(self::NOTIFICATION_TYPE);

			return 'notification';
		}

		return parent::purge_step($old_state);
	}
}
