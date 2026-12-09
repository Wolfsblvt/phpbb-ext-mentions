<?php
/**
 *
 * @Mention System. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2015, 2026 Wolfsblvt
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace wolfsblvt\mentions\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class listener implements EventSubscriberInterface
{
	const NOTIFICATION_TYPE = 'wolfsblvt.mentions.notification.type.mention';

	/** @var \wolfsblvt\mentions\core\text */
	protected $text;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\notification\manager */
	protected $notification_manager;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	public function __construct(\wolfsblvt\mentions\core\text $text, \phpbb\config\config $config, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\notification\manager $notification_manager, \phpbb\template\template $template, \phpbb\user $user, \phpbb\db\driver\driver_interface $db)
	{
		$this->text = $text;
		$this->config = $config;
		$this->helper = $helper;
		$this->language = $language;
		$this->notification_manager = $notification_manager;
		$this->template = $template;
		$this->user = $user;
		$this->db = $db;
	}

	static public function getSubscribedEvents()
	{
		return [
			'core.user_setup'									=> 'load_language',

			// Text: one BBCode, resolved after parsing, dressed before rendering
			'core.text_formatter_s9e_configure_after'			=> 'configure_formatter',
			'core.text_formatter_s9e_parse_after'				=> 'resolve_mentions',
			'core.text_formatter_s9e_render_before'				=> 'add_display_data',
			'core.decode_message_before'						=> 'refresh_names_for_edit',
			'core.acp_bbcodes_modify_create'					=> 'reserve_bbcode_name',

			// Notifications, at the same moments phpBB handles its quote notification
			'core.submit_post_end'								=> 'notify_on_submit',
			'core.approve_posts_after'							=> 'notify_on_post_approval',
			'core.approve_topics_after'							=> 'notify_on_topic_approval',
			'core.delete_posts_before'							=> 'delete_with_post',
			'core.markread_before'								=> 'mark_read',

			// Editor
			'core.posting_modify_template_vars'					=> 'set_up_full_editor',
			'core.viewtopic_modify_quick_reply_template_vars'	=> 'set_up_quick_reply',
		];
	}

	public function load_language($event)
	{
		$lang_set_ext = $event['lang_set_ext'];
		$lang_set_ext[] = ['ext_name' => 'wolfsblvt/mentions', 'lang_set' => 'mentions'];
		$event['lang_set_ext'] = $lang_set_ext;
	}

	public function configure_formatter($event)
	{
		$this->text->configure($event['configurator']);
	}

	public function resolve_mentions($event)
	{
		$event['xml'] = $this->text->resolve($event['xml']);
	}

	public function add_display_data($event)
	{
		$event['xml'] = $this->text->add_display_data($event['xml']);
	}

	/**
	 * A stored text is about to become the text a writer edits or quotes.
	 */
	public function refresh_names_for_edit($event)
	{
		$event['message_text'] = $this->text->refresh_names($event['message_text']);
	}

	/**
	 * A board BBCode called "mention" would collide with ours.
	 */
	public function reserve_bbcode_name($event)
	{
		if (preg_match('/^\[mention[=\]\s]/i', trim($event['bbcode_match'])))
		{
			trigger_error($this->language->lang('BBCODE_INVALID_TAG_NAME') . adm_back_link($event['u_action'] ?? ''), E_USER_WARNING);
		}
	}

	/**
	 * A visible post was submitted, or edited by its author. Posts waiting for approval notify
	 * nobody; they do once a moderator approves them.
	 */
	public function notify_on_submit($event)
	{
		if ($event['post_visibility'] != ITEM_APPROVED)
		{
			return;
		}

		$data = $event['data'];
		$mode = $event['mode'];
		$is_edit = in_array($mode, ['edit', 'edit_topic', 'edit_first_post', 'edit_last_post'], true);

		$post = array_merge($data, [
			'topic_title'	=> $data['topic_title'] ?? $event['subject'],
			'post_username'	=> $event['username'],
			'poster_id'		=> $is_edit ? (int) $data['poster_id'] : (int) $this->user->data['user_id'],
			'post_text'		=> $data['message'],
			'post_time'		=> !empty($data['post_time']) ? $data['post_time'] : time(),
			'post_subject'	=> $event['subject'],
		]);

		if ($is_edit)
		{
			// As phpBB does for quotes: only the author's own edit changes who was mentioned. A
			// moderator's edit would otherwise notify in the author's name.
			if ($this->user->data['user_id'] == $post['poster_id'])
			{
				$this->notification_manager->update_notifications(self::NOTIFICATION_TYPE, $post);
			}
		}
		else if (in_array($mode, ['post', 'reply', 'quote'], true))
		{
			$this->notification_manager->add_notifications(self::NOTIFICATION_TYPE, $post);
		}
	}

	public function notify_on_post_approval($event)
	{
		if ($event['action'] != 'approve')
		{
			return;
		}

		foreach ($event['post_info'] as $post)
		{
			$this->notification_manager->add_notifications(self::NOTIFICATION_TYPE, $post);
			$this->notification_manager->mark_notifications(self::NOTIFICATION_TYPE, $post['post_id'], $this->user->data['user_id']);
		}
	}

	public function notify_on_topic_approval($event)
	{
		if ($event['action'] != 'approve')
		{
			return;
		}

		foreach ($event['topic_info'] as $topic)
		{
			// An already visible topic that is approved again after an edit has notified before.
			if ($topic['topic_visibility'] != ITEM_UNAPPROVED || !isset($topic['post_text']))
			{
				continue;
			}

			$post = array_merge($topic, [
				'post_id'		=> $topic['topic_first_post_id'],
				'post_subject'	=> $topic['topic_title'],
				'post_time'		=> $topic['topic_time'],
				'poster_id'		=> $topic['topic_poster'],
				'post_username'	=> $topic['topic_first_poster_name'],
			]);

			$this->notification_manager->add_notifications(self::NOTIFICATION_TYPE, $post);
			$this->notification_manager->mark_notifications(self::NOTIFICATION_TYPE, $post['post_id'], $this->user->data['user_id']);
		}
	}

	public function delete_with_post($event)
	{
		$types = $event['delete_notifications_types'];
		$types[] = self::NOTIFICATION_TYPE;
		$event['delete_notifications_types'] = $types;
	}

	/**
	 * Reading the forum, topic or everything also reads the mention notifications in it.
	 */
	public function mark_read($event)
	{
		$user_id = (int) $this->user->data['user_id'];
		$time = $event['post_time'];

		switch ($event['mode'])
		{
			case 'all':
				$this->notification_manager->mark_notifications(self::NOTIFICATION_TYPE, false, $user_id, $time);
			break;

			case 'topics':
				$topic_ids = [];
				$sql = 'SELECT topic_id
					FROM ' . TOPICS_TABLE . '
					WHERE ' . $this->db->sql_in_set('forum_id', array_map('intval', (array) $event['forum_id']));
				$result = $this->db->sql_query($sql);
				while ($row = $this->db->sql_fetchrow($result))
				{
					$topic_ids[] = (int) $row['topic_id'];
				}
				$this->db->sql_freeresult($result);

				if ($topic_ids)
				{
					$this->notification_manager->mark_notifications_by_parent(self::NOTIFICATION_TYPE, $topic_ids, $user_id, $time);
				}
			break;

			case 'topic':
				if ($event['topic_id'])
				{
					$this->notification_manager->mark_notifications_by_parent(self::NOTIFICATION_TYPE, $event['topic_id'], $user_id, $time);
				}
			break;
		}
	}

	public function set_up_full_editor($event)
	{
		// Private messages share the editor template but have no mention notifications.
		if (!empty($event['post_data']) && isset($event['forum_id']))
		{
			$this->template->assign_vars($this->editor_vars((int) $event['topic_id']));
		}
	}

	public function set_up_quick_reply($event)
	{
		$event['tpl_ary'] = array_merge($event['tpl_ary'], $this->editor_vars((int) $event['topic_data']['topic_id']));
	}

	/**
	 * @param int $topic_id The topic being replied to, 0 for a new topic
	 * @return array Template variables that switch the suggestion editor on
	 */
	protected function editor_vars($topic_id)
	{
		if (!$this->config['wolfsblvt.mentions.autocomplete_enabled'] || !$this->user->data['is_registered'] || $this->user->data['is_bot'])
		{
			return [];
		}

		$settings = [
			'url'		=> $this->helper->route('wolfsblvt_mentions_suggest', [], false),
			'topicId'	=> $topic_id,
			'maxLength'	=> (int) $this->config['max_name_chars'],
			// Without recognition of a typed "@Name", the editor has to write the BBCode.
			'plain'		=> (bool) $this->config['wolfsblvt.mentions.active_at'],
			'lang'		=> [
				'inTopic'	=> $this->language->lang('MENTIONS_SUGGEST_IN_TOPIC'),
				'listLabel'	=> $this->language->lang('MENTIONS_SUGGEST_LIST_LABEL'),
				'hint'		=> $this->language->lang('MENTIONS_SUGGEST_HINT'),
				'noMatch'	=> $this->language->lang('MENTIONS_SUGGEST_NO_MATCH'),
			],
		];

		return [
			'S_MENTIONS_EDITOR'		=> true,
			'MENTIONS_SETTINGS'		=> htmlspecialchars(json_encode($settings), ENT_QUOTES, 'UTF-8'),
		];
	}
}
