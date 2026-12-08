<?php
/**
 *
 * @Mention System. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2015, 2026 Wolfsblvt
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace wolfsblvt\mentions\acp;

class mentions_module
{
	const FORM_KEY = 'acp_mentions';

	/** @var string */
	public $u_action;

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $page_title;

	public function main($id, $mode)
	{
		global $phpbb_container;

		$config = $phpbb_container->get('config');
		$language = $phpbb_container->get('language');
		$request = $phpbb_container->get('request');
		$template = $phpbb_container->get('template');

		$switch = ['validate' => 'bool', 'type' => 'radio:enabled_disabled', 'explain' => true];
		$number = ['validate' => 'int:0', 'type' => 'number:0', 'explain' => true];

		$settings = [
			'legend1'											=> 'MENTIONS_SETTINGS_WRITING',
			'wolfsblvt.mentions.active_at'						=> ['lang' => 'MENTIONS_ACTIVE_AT'] + $switch,
			'wolfsblvt.mentions.active_bbcode_text'				=> ['lang' => 'MENTIONS_ACTIVE_BBCODE_TEXT'] + $switch,
			'wolfsblvt.mentions.maximum_at_mentions_per_post'	=> ['lang' => 'MENTIONS_MAXIMUM_PER_POST'] + $number,

			'legend2'											=> 'MENTIONS_SETTINGS_DISPLAY',
			'wolfsblvt.mentions.replace_in_text'				=> ['lang' => 'MENTIONS_REPLACE_IN_TEXT'] + $switch,
			'wolfsblvt.mentions.image_inline'					=> ['lang' => 'MENTIONS_IMAGE_INLINE'] + $switch,

			'legend3'											=> 'MENTIONS_SETTINGS_AUTOCOMPLETE',
			'wolfsblvt.mentions.autocomplete_enabled'			=> ['lang' => 'MENTIONS_AUTOCOMPLETE_ENABLED'] + $switch,
			'wolfsblvt.mentions.autocomplete_topic_posters'		=> ['lang' => 'MENTIONS_AUTOCOMPLETE_TOPIC_POSTERS'] + $switch,
			'wolfsblvt.mentions.min_posts_suggest'				=> ['lang' => 'MENTIONS_MIN_POSTS_SUGGEST'] + $number,
		];

		add_form_key(self::FORM_KEY);

		$values = $request->is_set_post('submit') ? $request->variable('config', ['' => ''], true) : [];
		$errors = [];

		if ($request->is_set_post('submit'))
		{
			validate_config_vars($settings, $values, $errors);

			if (!check_form_key(self::FORM_KEY))
			{
				$errors[] = $language->lang('FORM_INVALID');
			}

			if (!$errors)
			{
				foreach ($settings as $name => $setting)
				{
					if (is_array($setting) && isset($values[$name]))
					{
						$config->set($name, $values[$name]);
					}
				}

				trigger_error($language->lang('CONFIG_UPDATED') . adm_back_link($this->u_action));
			}
		}

		foreach ($settings as $name => $setting)
		{
			if (!is_array($setting))
			{
				$template->assign_block_vars('options', ['S_LEGEND' => true, 'LEGEND' => $language->lang($setting)]);
				continue;
			}

			$current = [$name => $values[$name] ?? $config[$name]];

			$template->assign_block_vars('options', [
				'KEY'			=> $name,
				'TITLE'			=> $language->lang($setting['lang']),
				'TITLE_EXPLAIN'	=> $language->lang($setting['lang'] . '_EXPLAIN'),
				'CONTENT'		=> build_cfg_template(explode(':', $setting['type']), $name, $current, $name, $setting),
			]);
		}

		$template->assign_vars([
			'S_ERROR'	=> (bool) $errors,
			'ERROR_MSG'	=> implode('<br />', $errors),
			'U_ACTION'	=> $this->u_action,
		]);

		$this->tpl_name = 'acp_mentions';
		$this->page_title = $language->lang('MENTIONS_TITLE_ACP');
	}
}
