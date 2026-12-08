<?php
/**
 *
 * @Mention System. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2015, 2026 Wolfsblvt
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace wolfsblvt\mentions\notification;

/**
 * Notifies a member who was mentioned in a post.
 *
 * It behaves like phpBB's own "someone quotes you" notification: one notification per post and
 * member, only for members who may read the forum, switchable in the member's preferences.
 */
class mention extends \phpbb\notification\type\post
{
	/** @var \wolfsblvt\mentions\core\text */
	protected $text;

	/** @var string */
	protected $language_key = 'NOTIFICATION_MENTION';

	/** @var array */
	static public $notification_option = [
		'lang'	=> 'NOTIFICATION_TYPE_MENTION',
		'group'	=> 'NOTIFICATION_GROUP_POSTING',
	];

	public function set_text(\wolfsblvt\mentions\core\text $text)
	{
		$this->text = $text;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_type()
	{
		return 'wolfsblvt.mentions.notification.type.mention';
	}

	/**
	 * {@inheritdoc}
	 */
	public function is_available()
	{
		return true;
	}

	/**
	 * {@inheritdoc}
	 */
	public function find_users_for_notification($post, $options = [])
	{
		$options = array_merge(['ignore_users' => []], $options);

		$user_ids = array_diff($this->text->get_mentioned_user_ids($post['post_text']), [(int) $post['poster_id']]);

		return $this->get_authorised_recipients($user_ids, $post['forum_id'], $options, true);
	}

	/**
	 * A post was edited: notify the members it mentions now but did not mention before, and take
	 * the notification back from members it no longer mentions. Everybody else is left alone.
	 *
	 * {@inheritdoc}
	 */
	public function update_notifications($post)
	{
		$item_id = static::get_item_id($post);
		$already_notified = $this->notification_manager->get_notified_users($this->get_type(), ['item_id' => $item_id]);
		$mentioned = $this->find_users_for_notification($post);

		$newly_mentioned = array_diff_key($mentioned, $already_notified);
		$this->notification_manager->add_notifications_for_users($this->get_type(), $post, $newly_mentioned);

		$no_longer_mentioned = array_keys(array_diff_key($already_notified, $mentioned));
		if ($no_longer_mentioned)
		{
			$this->notification_manager->delete_notifications($this->get_type(), $item_id, false, $no_longer_mentioned);
		}

		// Let the manager update the stored data (title, subject) of the notifications that stay.
		return true;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_redirect_url()
	{
		return $this->get_url();
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_email_template()
	{
		return '@wolfsblvt_mentions/mention';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_email_template_variables()
	{
		$author = $this->user_loader->get_user($this->get_data('poster_id'));

		return array_merge(parent::get_email_template_variables(), [
			'AUTHOR_NAME'	=> html_entity_decode($author['username'], ENT_COMPAT),
		]);
	}
}
