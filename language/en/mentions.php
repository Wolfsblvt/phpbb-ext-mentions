<?php
/**
 *
 * @Mention System. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2015, 2026 Wolfsblvt
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = [];
}

$lang = array_merge($lang, [
	'MENTIONS_EXT_NAME'	=> '@Mention System',

	'NOTIFICATION_TYPE_MENTION'	=> 'Someone mentions you in a post',
	'NOTIFICATION_MENTION'	=> [
		1 => '<strong>Mentioned</strong> by %1$s in:',
	],

	'MENTIONS_BUTTON_TITLE'	=> 'Mention a member: type @ and the first letters of the name',
	'MENTIONS_SUGGEST_LIST_LABEL'	=> 'Members to mention',
	'MENTIONS_SUGGEST_IN_TOPIC'	=> 'in this topic',
	'MENTIONS_SUGGEST_HINT'	=> 'Type a name',
	'MENTIONS_SUGGEST_NO_MATCH'	=> 'No member found',

	'MENTION_EXTENSION_NOT_ENABLEABLE_REASON'	=> 'A custom BBCode [mention] or [mention=] already exists. Remove or rename it to enable this extension.',
]);
