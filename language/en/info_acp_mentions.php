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
	'MENTIONS_SETTINGS_ACP'	=> 'Settings',

	'MENTIONS_TITLE'	=> '@Mention System',
	'MENTIONS_TITLE_EXPLAIN'	=> 'Members mention each other in posts by typing @ and picking a name. A mentioned member gets a notification, unless they switched it off in their preferences or cannot read the forum.',

	'MENTIONS_SETTINGS_WRITING'	=> 'Writing mentions',
	'MENTIONS_ACTIVE_AT'	=> 'Recognise a typed @Name',
	'MENTIONS_ACTIVE_AT_EXPLAIN'	=> 'If enabled, &quot;@&quot; followed by an exact username becomes a mention even when the name was not picked from the suggestions. If disabled, only picked names and the [mention] BBCode are mentions.',
	'MENTIONS_ACTIVE_BBCODE_TEXT'	=> 'Allow a different display text',
	'MENTIONS_ACTIVE_BBCODE_TEXT_EXPLAIN'	=> 'If enabled, the text inside the BBCode is shown as written when it differs from the username, for example a nickname: [mention=&quot;Username&quot;]Nickname[/mention]. The real name appears when hovering. If disabled, a mention always shows the member’s current username.',
	'MENTIONS_MAXIMUM_PER_POST'	=> 'Mentions per post',
	'MENTIONS_MAXIMUM_PER_POST_EXPLAIN'	=> 'The largest number of mentions in one post; further ones stay ordinary text and notify nobody. Set to 0 for no limit. <em>(Default: 50)</em>',

	'MENTIONS_SETTINGS_DISPLAY'	=> 'Showing mentions',
	'MENTIONS_REPLACE_IN_TEXT'	=> 'Link and colour mentions',
	'MENTIONS_REPLACE_IN_TEXT_EXPLAIN'	=> 'If enabled, a mention links to the member’s profile and uses their username colour. If disabled, it is shown as highlighted text.',
	'MENTIONS_IMAGE_INLINE'	=> 'Avatar in front of mentions',
	'MENTIONS_IMAGE_INLINE_EXPLAIN'	=> 'If enabled, a small avatar is shown in front of a linked mention.',

	'MENTIONS_SETTINGS_AUTOCOMPLETE'	=> 'Suggestions while typing',
	'MENTIONS_AUTOCOMPLETE_ENABLED'	=> 'Suggest members',
	'MENTIONS_AUTOCOMPLETE_ENABLED_EXPLAIN'	=> 'If enabled, typing @ in the reply, quick reply and new topic editors opens a list of matching members.',
	'MENTIONS_AUTOCOMPLETE_TOPIC_POSTERS'	=> 'People in the topic first',
	'MENTIONS_AUTOCOMPLETE_TOPIC_POSTERS_EXPLAIN'	=> 'If enabled, members who posted in the topic are listed first, the most recent poster on top.',
	'MENTIONS_MIN_POSTS_SUGGEST'	=> 'Posts needed to be suggested',
	'MENTIONS_MIN_POSTS_SUGGEST_EXPLAIN'	=> 'Members with fewer posts are not suggested, unless they posted in the topic. They can still be mentioned by typing their full name. <em>(Default: 0)</em>',
]);
