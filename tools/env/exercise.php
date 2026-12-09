<?php
/**
 * Exercises the extension on the local test board through phpBB's own posting, notification and
 * formatter code, and prints one PASS/FAIL line per expectation.
 *
 *   docker compose -f tools/env/compose.yml exec -T -u www-data board \
 *       php ext/wolfsblvt/mentions/tools/env/exercise.php
 *
 * It creates members, topics and posts and changes settings: run it on the throw-away test board
 * only. It is not part of the extension and must not be uploaded to a real board.
 */

if (PHP_SAPI !== 'cli')
{
	exit;
}

define('IN_PHPBB', true);
$phpbb_root_path = '/var/www/html/';
$phpEx = 'php';
require($phpbb_root_path . 'common.' . $phpEx);
require_once($phpbb_root_path . 'includes/functions_posting.' . $phpEx);
require_once($phpbb_root_path . 'includes/functions_user.' . $phpEx);
require_once($phpbb_root_path . 'includes/functions_admin.' . $phpEx);
require_once($phpbb_root_path . 'includes/functions_display.' . $phpEx);
require_once($phpbb_root_path . 'includes/acp/auth.' . $phpEx);

$user->session_begin();
$auth->acl($user->data);
$user->setup();

const TYPE = 'wolfsblvt.mentions.notification.type.mention';
const FORUM = 2;

$failures = 0;

function check($label, $condition, $detail = '')
{
	global $failures;
	$failures += $condition ? 0 : 1;
	echo ($condition ? 'PASS  ' : 'FAIL  ') . $label . (($detail !== '' && !$condition) ? "\n        " . $detail : '') . "\n";
}

function member($name, $type = USER_NORMAL)
{
	global $db;

	$sql = 'SELECT user_id FROM ' . USERS_TABLE . " WHERE username_clean = '" . $db->sql_escape(utf8_clean_string($name)) . "'";
	$result = $db->sql_query($sql);
	$user_id = (int) $db->sql_fetchfield('user_id');
	$db->sql_freeresult($result);

	return $user_id ?: (int) user_add([
		'username'		=> $name,
		'user_password'	=> '',
		'user_email'	=> strtolower(str_replace(' ', '.', $name)) . '@example.test',
		'group_id'		=> 2, // REGISTERED
		'user_type'		=> $type,
	]);
}

function act_as($user_id)
{
	global $db, $user, $auth;

	$result = $db->sql_query('SELECT * FROM ' . USERS_TABLE . ' WHERE user_id = ' . (int) $user_id);
	$user->data = array_merge($user->data, $db->sql_fetchrow($result));
	$db->sql_freeresult($result);
	$user->data['is_registered'] = true;
	$user->data['is_bot'] = false;
	$auth->acl($user->data);
}

function post($mode, $author_id, $message, array $extra = [])
{
	global $user;

	act_as($author_id);

	$uid = $bitfield = '';
	$flags = 0;
	generate_text_for_storage($message, $uid, $bitfield, $flags, true, true, true);

	$subject = $extra['topic_title'] ?? 'Mentions exercise';
	$poll = [];
	$data = array_merge([
		'forum_id'			=> FORUM,
		'topic_id'			=> 0,
		'icon_id'			=> 0,
		'enable_bbcode'		=> true,
		'enable_smilies'	=> true,
		'enable_urls'		=> true,
		'enable_sig'		=> true,
		'message'			=> $message,
		'message_md5'		=> md5($message),
		'bbcode_bitfield'	=> $bitfield,
		'bbcode_uid'		=> $uid,
		'post_edit_locked'	=> 0,
		'topic_title'		=> $subject,
		'notify_set'		=> false,
		'notify'			=> false,
		'post_time'			=> 0,
		'forum_name'		=> '',
		'enable_indexing'	=> true,
	], $extra);

	submit_post($mode, $subject, $extra['author_name'] ?? $user->data['username'], POST_NORMAL, $poll, $data);

	return $data;
}

/** Edits a post as its author, or as $editor_id (a moderator). */
function edit($post_id, $message, $editor_id = 0)
{
	global $db;

	$sql = 'SELECT p.*, u.username AS author_name, t.topic_title, t.topic_first_post_id, t.topic_last_post_id, t.topic_posts_approved,
			t.topic_posts_unapproved, t.topic_posts_softdeleted, t.topic_visibility, t.topic_type, t.topic_poster
		FROM ' . POSTS_TABLE . ' p, ' . TOPICS_TABLE . ' t, ' . USERS_TABLE . ' u
		WHERE t.topic_id = p.topic_id AND u.user_id = p.poster_id AND p.post_id = ' . (int) $post_id;
	$result = $db->sql_query($sql);
	$row = $db->sql_fetchrow($result);
	$db->sql_freeresult($result);

	$editor_id = $editor_id ?: $row['poster_id'];

	return post('edit', $editor_id, $message, array_merge($row, [
		'post_edit_reason'	=> '',
		'post_edit_user'	=> $editor_id,
		'topic_title'		=> $row['topic_title'],
	]));
}

/** @return array notification_read by user id, for one post */
function notified($post_id)
{
	global $db;

	$sql = 'SELECT n.user_id, n.notification_read
		FROM ' . NOTIFICATIONS_TABLE . ' n, ' . NOTIFICATION_TYPES_TABLE . " t
		WHERE t.notification_type_id = n.notification_type_id
			AND t.notification_type_name = '" . TYPE . "'
			AND n.item_id = " . (int) $post_id;
	$result = $db->sql_query($sql);
	$rows = [];
	while ($row = $db->sql_fetchrow($result))
	{
		$rows[(int) $row['user_id']] = (int) $row['notification_read'];
	}
	$db->sql_freeresult($result);
	ksort($rows);

	return $rows;
}

function names(array $user_ids)
{
	global $members;
	$names = array_keys(array_intersect($members, $user_ids));
	sort($names);

	return implode(', ', $names) ?: '(nobody)';
}

// The extension remembers member rows for the length of a request; a rename in between needs a fresh look.
function forget_members()
{
	global $phpbb_container;

	$cache = new ReflectionProperty(\wolfsblvt\mentions\core\users::class, 'by_id');
	$cache->setAccessible(true);
	$cache->setValue($phpbb_container->get('wolfsblvt.mentions.users'), []);
}

function parse($text)
{
	global $phpbb_container;

	return $phpbb_container->get('text_formatter.parser')->parse($text);
}

function render($xml)
{
	global $phpbb_container;

	return $phpbb_container->get('text_formatter.renderer')->render($xml);
}

function suggest($query, $topic_id)
{
	global $phpbb_container, $request;

	foreach ([\phpbb\request\request_interface::GET, \phpbb\request\request_interface::REQUEST] as $super_global)
	{
		$request->overwrite('q', $query, $super_global);
		$request->overwrite('t', $topic_id, $super_global);
	}
	$response = $phpbb_container->get('wolfsblvt.mentions.controller.suggest')->handle();

	return json_decode($response->getContent(), true)['users'];
}

// ---------------------------------------------------------------------------------------------
$members = [];
foreach (['alice', 'bob', 'carol', 'Anna Lena', 'erin', 'frank', 'gina', 'Ann', 'zoe', 'hugh'] as $name)
{
	$members[$name] = member($name);
}
$members['dave'] = member('dave', USER_INACTIVE);
extract(['a' => $members['alice'], 'b' => $members['bob'], 'c' => $members['carol']]);

// erin may not read the forum; hugh may not view the member list; frank switched the notification off.
$auth_admin = new \auth_admin();
$auth_admin->acl_set('user', FORUM, $members['erin'], ['f_read' => ACL_NEVER]);
$auth_admin->acl_set('user', 0, $members['hugh'], ['u_viewprofile' => ACL_NEVER]);
$db->sql_query('DELETE FROM ' . USER_NOTIFICATIONS_TABLE . " WHERE item_type = '" . TYPE . "' AND user_id = " . $members['frank']);
$db->sql_query('INSERT INTO ' . USER_NOTIFICATIONS_TABLE . ' ' . $db->sql_build_array('INSERT', [
	'item_type' => TYPE, 'item_id' => 0, 'user_id' => $members['frank'], 'method' => 'notification.method.board', 'notify' => 0,
]));
$config->set('wolfsblvt.mentions.maximum_at_mentions_per_post', 50);

echo "\n== Parsing ==\n";
$xml = parse("Hi [mention u={$b}]bob[/mention], @carol and @Anna Lena!");
check('picked mention stores the member id', strpos($xml, '<MENTION user_id="' . $b . '">') !== false, $xml);
check('typed @Name becomes a mention', strpos($xml, '<MENTION user_id="' . $c . '">@carol</MENTION>') !== false, $xml);
check('typed @Name with a space: longest name wins', strpos($xml, '<MENTION user_id="' . $members['Anna Lena'] . '">@Anna Lena</MENTION>') !== false, $xml);
check('"@Anna" alone does not mention "Ann"', strpos(parse('see @Anna tomorrow'), 'MENTION') === false);
check('"@Ann," mentions Ann', strpos(parse('see @Ann, tomorrow'), '<MENTION user_id="' . $members['Ann'] . '">@Ann</MENTION>,') !== false);
check('an e-mail address is not a mention', strpos(parse('write to x@carol.example or me@carol'), 'MENTION') === false);
check('nothing inside [code] is a mention', strpos(parse("[code]@carol [mention u={$b}]bob[/mention][/code]"), 'MENTION') === false);
check('unknown name stays text', parse('[mention]nobody-here[/mention] and @nobody') === '<t>[mention]nobody-here[/mention] and @nobody</t>', parse('[mention]nobody-here[/mention] and @nobody'));
check('unknown id stays text', strpos(parse('[mention u=999999]ghost[/mention]'), 'MENTION') === false);
check('inactive account cannot be mentioned', strpos(parse('@dave [mention]dave[/mention]'), 'MENTION') === false);
check('typed attributes cannot forge display data', strpos(parse("[mention u={$b} user_id=2 profile_url=http://evil.example username=x]bob[/mention]"), 'evil') !== false
	&& strpos(parse("[mention u={$b} user_id=2 profile_url=http://evil.example username=x]bob[/mention]"), 'profile_url="') === false, parse("[mention u={$b} user_id=2 profile_url=http://evil.example username=x]bob[/mention]"));
$xml = parse('[mention="bob"]Bobby[/mention] [mention]carol[/mention]');
check('legacy [mention="Name"]Text[/mention] resolves, keeps its text as alias', (bool) preg_match('/<MENTION (alias="1" user_id="' . $b . '"|user_id="' . $b . '" alias="1")>/', $xml), $xml);
check('legacy [mention]Name[/mention] resolves', strpos($xml, '<MENTION user_id="' . $c . '">') !== false, $xml);
$xml = parse("😀 @carol 😀");
check('emoji stay numeric entities after resolving', strpos($xml, '&#128512;') !== false && strpos($xml, 'MENTION') !== false, $xml);

$config->set('wolfsblvt.mentions.maximum_at_mentions_per_post', 2);
$xml = parse("[mention u={$b}]bob[/mention] @carol @alice");
check('mentions beyond the per-post limit stay text', substr_count($xml, '<MENTION') === 2 && strpos($xml, ' @alice') !== false, $xml);
$config->set('wolfsblvt.mentions.maximum_at_mentions_per_post', 50);

$config->set('wolfsblvt.mentions.active_at', 0);
check('typed @Name can be switched off', strpos(parse('@carol'), 'MENTION') === false);
$config->set('wolfsblvt.mentions.active_at', 1);

// Opening a post for editing after a rename: the text carries the current name, so saving it
// again finds the same member.
$stored = parse("@carol, [mention]carol[/mention], [mention u={$c}]carol[/mention] and [mention=\"carol\"]Caz[/mention] [code]@carol[/code]");
$db->sql_query('UPDATE ' . USERS_TABLE . " SET username = 'Caroline B', username_clean = 'caroline b' WHERE user_id = " . $c);
forget_members();
$edit_text = $stored;
decode_message($edit_text);
check('editing after a rename shows the current name in every form',
	$edit_text === "@Caroline B, [mention]Caroline B[/mention], [mention u={$c}]Caroline B[/mention] and [mention u={$c}]Caz[/mention] [code]@carol[/code]", $edit_text);
check('  and saving that text mentions the same member four times', substr_count(parse(htmlspecialchars_decode($edit_text)), 'user_id="' . $c . '"') === 4, parse(htmlspecialchars_decode($edit_text)));
$db->sql_query('UPDATE ' . USERS_TABLE . " SET username = 'carol', username_clean = 'carol' WHERE user_id = " . $c);
forget_members();

echo "\n== Rendering ==\n";
act_as($a);
$html = render(parse("[mention u={$b}]bob[/mention] [mention=\"bob\"]Bobby[/mention] @alice <b>x</b>"));
check('mention links to the profile with the current name', (bool) preg_match('~<a href="[^"]*mode=viewprofile&amp;u=' . $b . '[^"]*" class="mention[^"]*"[^>]*>(<img [^>]*>)?@bob</a>~', $html), $html);
check('alias shows its own text and the real name as title', (bool) preg_match('~title="@bob"[^>]*>Bobby</a>|>Bobby</a>~', $html) && strpos($html, 'title="@bob"') !== false, $html);
check('a mention of the reader is marked', strpos($html, 'mention-self') !== false, $html);
check('other markup is still escaped', strpos($html, '&lt;b&gt;x&lt;/b&gt;') !== false, $html);

echo "\n== Notifications ==\n";
$first = post('post', $a, "Hello [mention u={$b}]bob[/mention], @carol, @Anna Lena, @alice, @dave, @erin, @frank [mention]bob[/mention]\n[code]@gina[/code]");
$topic_id = (int) $first['topic_id'];
$got = array_keys(notified($first['post_id']));
check('new topic notifies bob, carol, Anna Lena', names($got) === 'Anna Lena, bob, carol', names($got));
check('  not the author, an inactive account, a member without read access, or one who switched it off',
	!array_intersect($got, [$a, $members['dave'], $members['erin'], $members['frank']]), names($got));

// phpBB creates a notification as read when the member has already read the topic up to that second.
sleep(1);
$reply = post('reply', $b, "[quote=alice post_id={$first['post_id']} user_id={$a}]Hello [mention u={$c}]carol[/mention][/quote]\nThanks @alice", ['topic_id' => $topic_id]);
check('a quoted mention notifies nobody again; the new one does', names(array_keys(notified($reply['post_id']))) === 'alice', names(array_keys(notified($reply['post_id']))));

$unread_before = notified($reply['post_id']);
act_as($a);
markread('topic', FORUM, $topic_id, time());
$unread_after = notified($reply['post_id']);
check('reading the topic marks the mention notification read', ($unread_before[$a] ?? null) === 0 && ($unread_after[$a] ?? null) === 1, json_encode([$unread_before, $unread_after]));

$notifications = $phpbb_container->get('notification_manager');
$notifications->mark_notifications(TYPE, $first['post_id'], $b);
edit($first['post_id'], "Hello [mention u={$b}]bob[/mention] and now @gina");
$after = notified($first['post_id']);
check('edit: newly mentioned gina is notified', isset($after[$members['gina']]), names(array_keys($after)));
check('edit: carol and Anna Lena, no longer mentioned, lose the notification', !isset($after[$c]) && !isset($after[$members['Anna Lena']]), names(array_keys($after)));
check('edit: bob keeps his one, already read, notification', ($after[$b] ?? null) === 1, json_encode($after));

// A moderator's edit of somebody else's post must not notify in the author's name.
$moderated = post('reply', $c, 'Carol asks @bob', ['topic_id' => $topic_id]);
check('reply notifies bob', names(array_keys(notified($moderated['post_id']))) === 'bob');
edit($moderated['post_id'], 'Carol asks @bob and, says the moderator, @gina', 2);
check('moderator edit: an added mention notifies nobody', names(array_keys(notified($moderated['post_id']))) === 'bob', names(array_keys(notified($moderated['post_id']))));
edit($moderated['post_id'], 'The moderator removed every name', 2);
check('moderator edit: a removed mention keeps its notification', names(array_keys(notified($moderated['post_id']))) === 'bob', names(array_keys(notified($moderated['post_id']))));
edit($moderated['post_id'], 'Carol herself now asks @gina');
check('the author\'s own edit afterwards updates who is notified', names(array_keys(notified($moderated['post_id']))) === 'gina', names(array_keys(notified($moderated['post_id']))));

$queued = post('reply', $c, "Waiting for a moderator, @gina", ['topic_id' => $topic_id, 'force_approved_state' => ITEM_UNAPPROVED]);
check('a post waiting for approval notifies nobody', notified($queued['post_id']) === [], names(array_keys(notified($queued['post_id']))));
echo "      (post {$queued['post_id']} now waits in the moderator queue; approving it there must notify gina)\n";

$doomed = post('reply', $c, "Soon gone, @bob", ['topic_id' => $topic_id]);
check('reply notifies bob', names(array_keys(notified($doomed['post_id']))) === 'bob');
act_as(2);
delete_posts('post_id', [$doomed['post_id']]);
check('deleting the post deletes the notification', notified($doomed['post_id']) === []);

// The suggestion checks below rely on bob being the latest poster by a full second.
sleep(1);
$for_admin = post('reply', $b, 'A word for the board owner: @admin', ['topic_id' => $topic_id]);
check('the founder can be mentioned', isset(notified($for_admin['post_id'])[2]));

echo "\n== Suggestions ==\n";
$second = post('post', $members['zoe'], 'Another topic, nobody else here.', ['topic_title' => 'Second topic']);
act_as($a);
$all = suggest('', $topic_id);
check('empty query in a topic lists its posters, latest first, without the asker', array_column($all, 'name') === ['bob', 'carol'], json_encode(array_column($all, 'name')));
$ann = suggest('ann', $topic_id);
check('query lists matching members by name', array_column($ann, 'name') === ['Ann', 'Anna Lena'], json_encode(array_column($ann, 'name')));
$letters = suggest('o', $topic_id);
check('topic posters come before other members', $letters && $letters[0]['inTopic'] && $letters[0]['name'] === 'bob' && in_array('zoe', array_column($letters, 'name')), json_encode($letters));
check('inactive accounts are not suggested', !in_array('dave', array_column(suggest('da', $topic_id), 'name')));
check('a member outside the topic is found by name', array_column(suggest('zo', $topic_id), 'name') === ['zoe'] && array_column(suggest('zo', 0), 'name') === ['zoe'], json_encode([suggest('zo', $topic_id), suggest('zo', 0)]));
act_as($members['hugh']);
check('without u_viewprofile: no member search outside a topic', suggest('zo', 0) === [] && suggest('bo', 0) === [], json_encode([suggest('zo', 0), suggest('bo', 0)]));
check('without u_viewprofile: no member search inside a topic either', suggest('zo', $topic_id) === [], json_encode(suggest('zo', $topic_id)));
$in_topic = suggest('bo', $topic_id);
check('without u_viewprofile: posters of a readable topic are still offered', array_column($in_topic, 'name') === ['bob'] && $in_topic[0]['inTopic'], json_encode($in_topic));
check('  also in the other topic, and only them', array_column(suggest('', $second['topic_id']), 'name') === ['zoe'] && suggest('bo', $second['topic_id']) === [], json_encode([suggest('', $second['topic_id']), suggest('bo', $second['topic_id'])]));
act_as($members['erin']);
check('posters of a topic the asker cannot read are not revealed', !array_filter(suggest('', $topic_id)), json_encode(suggest('', $topic_id)));
act_as(ANONYMOUS);
$user->data['is_registered'] = false;
check('guests get no suggestions', $phpbb_container->get('wolfsblvt.mentions.controller.suggest')->handle()->getStatusCode() === 403);

echo "\n" . ($failures ? "$failures FAILED" : 'All passed') . ". Topic: {$topic_id}, first post: {$first['post_id']}\n";
exit($failures ? 1 : 0);
