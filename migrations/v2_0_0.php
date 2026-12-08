<?php
/**
 *
 * @Mention System. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2015, 2026 Wolfsblvt
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace wolfsblvt\mentions\migrations;

/**
 * Version 2.0.0: the settings and the ACP module of a fresh installation.
 *
 * There is deliberately no path from version 1.0 (phpBB 3.1): that version is disabled and its data deleted
 * before this one is installed.
 */
class v2_0_0 extends \phpbb\db\migration\migration
{
	static public function depends_on()
	{
		return ['\phpbb\db\migration\data\v330\v330'];
	}

	public function update_data()
	{
		return [
			// How a mention may be written
			['config.add', ['wolfsblvt.mentions.active_at', true]],
			['config.add', ['wolfsblvt.mentions.active_bbcode_text', true]],
			['config.add', ['wolfsblvt.mentions.maximum_at_mentions_per_post', 50]],

			// How a mention is displayed
			['config.add', ['wolfsblvt.mentions.replace_in_text', true]],
			['config.add', ['wolfsblvt.mentions.image_inline', true]],

			// Suggestions in the editor
			['config.add', ['wolfsblvt.mentions.autocomplete_enabled', true]],
			['config.add', ['wolfsblvt.mentions.autocomplete_topic_posters', true]],
			['config.add', ['wolfsblvt.mentions.min_posts_suggest', 0]],

			['module.add', ['acp', 'ACP_CAT_DOT_MODS', 'MENTIONS_TITLE_ACP']],
			['module.add', ['acp', 'MENTIONS_TITLE_ACP', [
				'module_basename'	=> '\wolfsblvt\mentions\acp\mentions_module',
				'modes'				=> ['settings'],
			]]],
		];
	}
}
