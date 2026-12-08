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

	'NOTIFICATION_TYPE_MENTION'	=> 'Jemand erwähnt dich in einem Beitrag',
	'NOTIFICATION_MENTION'	=> [
		1 => '<strong>Erwähnt</strong> von %1$s in:',
	],

	'MENTIONS_BUTTON_TITLE'	=> 'Mitglied erwähnen: @ und die ersten Buchstaben des Namens tippen',
	'MENTIONS_SUGGEST_LIST_LABEL'	=> 'Mitglieder zum Erwähnen',
	'MENTIONS_SUGGEST_IN_TOPIC'	=> 'in diesem Thema',
	'MENTIONS_SUGGEST_HINT'	=> 'Namen eingeben',
	'MENTIONS_SUGGEST_NO_MATCH'	=> 'Kein Mitglied gefunden',

	'MENTION_EXTENSION_NOT_ENABLEABLE_REASON'	=> 'Es existiert bereits ein eigener BBCode [mention] oder [mention=]. Entferne ihn oder benenne ihn um, um diese Erweiterung zu aktivieren.',
]);
