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
	'MENTIONS_TITLE_ACP'	=> '@Mention System',
	'MENTIONS_SETTINGS_ACP'	=> 'Einstellungen',

	'MENTIONS_TITLE'	=> '@Mention System',
	'MENTIONS_TITLE_EXPLAIN'	=> 'Mitglieder erwähnen einander in Beiträgen, indem sie @ tippen und einen Namen auswählen. Wer erwähnt wird, bekommt eine Benachrichtigung – außer er hat sie in seinen Einstellungen abgeschaltet oder darf das Forum nicht lesen.',

	'MENTIONS_SETTINGS_WRITING'	=> 'Erwähnungen schreiben',
	'MENTIONS_ACTIVE_AT'	=> 'Getipptes @Name erkennen',
	'MENTIONS_ACTIVE_AT_EXPLAIN'	=> 'Wenn aktiviert, wird &quot;@&quot; gefolgt von einem exakten Benutzernamen zur Erwähnung, auch wenn der Name nicht aus den Vorschlägen gewählt wurde. Wenn deaktiviert, gelten nur ausgewählte Namen und der BBCode [mention] als Erwähnung.',
	'MENTIONS_ACTIVE_BBCODE_TEXT'	=> 'Abweichenden Anzeigetext erlauben',
	'MENTIONS_ACTIVE_BBCODE_TEXT_EXPLAIN'	=> 'Wenn aktiviert, wird der Text im BBCode so angezeigt, wie er geschrieben wurde, falls er vom Benutzernamen abweicht – etwa ein Spitzname: [mention=&quot;Benutzername&quot;]Spitzname[/mention]. Der echte Name erscheint, wenn man mit der Maus darüberfährt. Wenn deaktiviert, zeigt eine Erwähnung immer den aktuellen Benutzernamen.',
	'MENTIONS_MAXIMUM_PER_POST'	=> 'Erwähnungen pro Beitrag',
	'MENTIONS_MAXIMUM_PER_POST_EXPLAIN'	=> 'Die höchste Anzahl an Erwähnungen in einem Beitrag; weitere bleiben normaler Text und benachrichtigen niemanden. 0 bedeutet keine Begrenzung. <em>(Standard: 50)</em>',

	'MENTIONS_SETTINGS_DISPLAY'	=> 'Erwähnungen anzeigen',
	'MENTIONS_REPLACE_IN_TEXT'	=> 'Erwähnungen verlinken und einfärben',
	'MENTIONS_REPLACE_IN_TEXT_EXPLAIN'	=> 'Wenn aktiviert, verweist eine Erwähnung auf das Profil des Mitglieds und trägt dessen Benutzernamen-Farbe. Wenn deaktiviert, wird sie als hervorgehobener Text angezeigt.',
	'MENTIONS_IMAGE_INLINE'	=> 'Avatar vor Erwähnungen',
	'MENTIONS_IMAGE_INLINE_EXPLAIN'	=> 'Wenn aktiviert, steht vor einer verlinkten Erwähnung ein kleiner Avatar.',

	'MENTIONS_SETTINGS_AUTOCOMPLETE'	=> 'Vorschläge beim Tippen',
	'MENTIONS_AUTOCOMPLETE_ENABLED'	=> 'Mitglieder vorschlagen',
	'MENTIONS_AUTOCOMPLETE_ENABLED_EXPLAIN'	=> 'Wenn aktiviert, öffnet das Tippen von @ im Antwort-, Schnellantwort- und Themen-Editor eine Liste passender Mitglieder.',
	'MENTIONS_AUTOCOMPLETE_TOPIC_POSTERS'	=> 'Beteiligte des Themas zuerst',
	'MENTIONS_AUTOCOMPLETE_TOPIC_POSTERS_EXPLAIN'	=> 'Wenn aktiviert, stehen Mitglieder, die im Thema geschrieben haben, zuerst – wer zuletzt geschrieben hat, ganz oben.',
	'MENTIONS_MIN_POSTS_SUGGEST'	=> 'Nötige Beiträge für Vorschläge',
	'MENTIONS_MIN_POSTS_SUGGEST_EXPLAIN'	=> 'Mitglieder mit weniger Beiträgen werden nicht vorgeschlagen, außer sie haben im Thema geschrieben. Erwähnen kann man sie trotzdem, indem man ihren vollen Namen tippt. <em>(Standard: 0)</em>',
]);
