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
 * Version 2.0.0: settings of the 3.1 parser and editor that no longer exist are removed.
 */
class v2_0_0 extends \phpbb\db\migration\migration
{
	static public function depends_on()
	{
		return [
			'\phpbb\db\migration\data\v330\v330',
			'\wolfsblvt\mentions\migrations\v1_0_0_data_module',
		];
	}

	public function update_data()
	{
		return [
			// The [mention] BBCode is how a mention is stored now; it cannot be switched off.
			['config.remove', ['wolfsblvt.mentions.active_bbcode']],
			// The editor closes the BBCode itself and always asks the server for suggestions.
			['config.remove', ['wolfsblvt.mentions.autocomplete_autoclose_bbcode']],
			['config.remove', ['wolfsblvt.mentions.autocomplete_remote_load']],
			// Only limits the suggestions now, so every member can be found by default.
			['config.update', ['wolfsblvt.mentions.min_posts_suggest', 0]],
		];
	}
}
