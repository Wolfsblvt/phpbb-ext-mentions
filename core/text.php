<?php
/**
 *
 * @Mention System. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2015, 2026 Wolfsblvt
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace wolfsblvt\mentions\core;

/**
 * Everything that happens to mentions inside a text.
 *
 * A mention is the MENTION element of phpBB's stored (s9e) XML. When a text is parsed, every way of
 * writing a mention is resolved to that element with a `user_id` attribute; a mention that points at
 * nobody is turned back into ordinary text. When a text is displayed, the member's current name,
 * colour, profile link and avatar are added to the element, so a rename shows up in old posts.
 * When a text is opened for editing, the names in it are brought up to date for the same reason.
 */
class text
{
	/** Elements whose text is never searched for a plain "@Name" */
	const NO_PLAIN_MENTION_INSIDE = ['MENTION', 'CODE', 'URL', 'EMAIL', 's', 'e', 'i'];

	/** How many "@" signs of one text are looked at for a plain "@Name" */
	const MAX_PLAIN_CANDIDATES = 200;

	/** @var users */
	protected $users;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\user */
	protected $user;

	public function __construct(users $users, \phpbb\config\config $config, \phpbb\user $user)
	{
		$this->users = $users;
		$this->config = $config;
		$this->user = $user;
	}

	/**
	 * Register the [mention] BBCode with the formatter.
	 *
	 * Writers use `[mention u=ID]Name[/mention]`, `[mention]Name[/mention]` or
	 * `[mention="Name"]Other text[/mention]`. The remaining attributes can only be set by this
	 * class (their filter rejects every typed value); declaring them with a type is what lets the
	 * template use them in href, src and style.
	 *
	 * @param \s9e\TextFormatter\Configurator $configurator
	 */
	public function configure($configurator)
	{
		$usage = '[MENTION={TEXT1;optional} u={UINT;optional}'
			. ' user_id={UINT;optional;postFilter=#false}'
			. ' alias={UINT;optional;postFilter=#false}'
			. ' self={UINT;optional;postFilter=#false}'
			. ' username={TEXT2;optional;postFilter=#false}'
			. ' colour={COLOR;optional;postFilter=#false}'
			. ' profile_url={URL1;optional;postFilter=#false}'
			. ' avatar={URL2;optional;postFilter=#false}'
			. ']{TEXT3}[/MENTION]';

		$inner = '<xsl:if test="@avatar"><img class="mention-avatar" src="{@avatar}" alt=""/></xsl:if>'
			. '<xsl:choose>'
			. '<xsl:when test="@alias or not(@username)"><xsl:apply-templates/></xsl:when>'
			. '<xsl:otherwise>@<xsl:value-of select="@username"/></xsl:otherwise>'
			. '</xsl:choose>';

		$attributes = '<xsl:attribute name="class">mention'
			. '<xsl:if test="@colour"> username-coloured</xsl:if>'
			. '<xsl:if test="@self"> mention-self</xsl:if>'
			. '</xsl:attribute>'
			. '<xsl:if test="@colour"><xsl:attribute name="style">color:<xsl:value-of select="@colour"/></xsl:attribute></xsl:if>'
			. '<xsl:if test="@alias and @username"><xsl:attribute name="title">@<xsl:value-of select="@username"/></xsl:attribute></xsl:if>';

		$template = '<xsl:choose>'
			. '<xsl:when test="@profile_url"><a href="{@profile_url}">' . $attributes . $inner . '</a></xsl:when>'
			. '<xsl:otherwise><span>' . $attributes . $inner . '</span></xsl:otherwise>'
			. '</xsl:choose>';

		$configurator->BBCodes->addCustom($usage, $template);
	}

	/**
	 * Resolve the mentions of a freshly parsed text.
	 *
	 * @param string $xml Parsed text
	 * @return string Parsed text in which every MENTION element has a user_id
	 */
	public function resolve($xml)
	{
		$has_bbcode = strpos($xml, '<MENTION') !== false;
		$has_plain = $this->config['wolfsblvt.mentions.active_at'] && strpos($xml, '@') !== false;
		if (!$has_bbcode && !$has_plain)
		{
			return $xml;
		}

		$dom = $this->load($xml);
		if (!$dom)
		{
			return $xml;
		}

		$xpath = new \DOMXPath($dom);
		$limit = (int) $this->config['wolfsblvt.mentions.maximum_at_mentions_per_post'];
		$budget = $limit > 0 ? $limit : PHP_INT_MAX;

		$changed = $has_bbcode && $this->resolve_bbcodes($xpath, $budget);
		if ($has_plain && $budget > 0 && $this->resolve_plain($dom, $xpath, $budget))
		{
			$changed = true;
		}

		return $changed ? $this->save($dom) : $xml;
	}

	/**
	 * The members a parsed text mentions. Mentions inside a quote belong to the quoted post and
	 * are left out.
	 *
	 * @param string $xml Parsed text
	 * @return int[] User ids
	 */
	public function get_mentioned_user_ids($xml)
	{
		if (strpos($xml, '<MENTION') === false || !($dom = $this->load($xml)))
		{
			return [];
		}

		$user_ids = [];
		$xpath = new \DOMXPath($dom);
		foreach ($xpath->query('//MENTION[@user_id][not(ancestor::QUOTE)]') as $mention)
		{
			$user_ids[] = (int) $mention->getAttribute('user_id');
		}

		return array_values(array_unique($user_ids));
	}

	/**
	 * Add what the template needs to show a mention: current name, colour, profile link, avatar.
	 *
	 * @param string $xml Parsed text
	 * @return string
	 */
	public function add_display_data($xml)
	{
		if (strpos($xml, '<MENTION ') === false || !preg_match_all('/<MENTION [^>]*?\buser_id="(\d+)"/', $xml, $matches))
		{
			return $xml;
		}

		$rows = $this->users->get_by_ids($matches[1]);

		return preg_replace_callback('/<MENTION [^>]*?\buser_id="(\d+)"/', function ($match) use ($rows) {
			$user_id = (int) $match[1];

			return isset($rows[$user_id]) ? $match[0] . $this->display_attributes($rows[$user_id]) : $match[0];
		}, $xml);
	}

	/**
	 * Bring the names in a stored text up to date before it is turned back into what the writer
	 * edits. A mention is written with the member's name; without this, editing a post after a
	 * rename would look the old name up again and lose the member.
	 *
	 * A mention with a display text of the writer's own keeps that text and is pinned to the id.
	 *
	 * @param string $xml Parsed text
	 * @return string
	 */
	public function refresh_names($xml)
	{
		if (strpos($xml, '<MENTION ') === false || !($dom = $this->load($xml)))
		{
			return $xml;
		}

		$xpath = new \DOMXPath($dom);
		$elements = [];
		$user_ids = [];
		foreach ($xpath->query('//MENTION[@user_id]') as $element)
		{
			$elements[] = $element;
			$user_ids[] = (int) $element->getAttribute('user_id');
		}

		$rows = $this->users->get_by_ids($user_ids);
		$changed = false;

		foreach ($elements as $element)
		{
			$user_id = (int) $element->getAttribute('user_id');
			if (!isset($rows[$user_id]))
			{
				continue;
			}

			$start_tag = $xpath->query('s', $element)->item(0);

			if ($element->hasAttribute('alias'))
			{
				if ($start_tag && $start_tag->textContent !== '[mention u=' . $user_id . ']')
				{
					$start_tag->nodeValue = '';
					$start_tag->appendChild($dom->createTextNode('[mention u=' . $user_id . ']'));
					$changed = true;
				}
				continue;
			}

			if ($this->users->clean(ltrim($this->content_text($element), '@')) === $rows[$user_id]['username_clean'])
			{
				continue;
			}

			$name = htmlspecialchars_decode($rows[$user_id]['username'], ENT_COMPAT);
			$name_node = $dom->createTextNode(($start_tag ? '' : '@') . $name);

			foreach (iterator_to_array($element->childNodes) as $child)
			{
				if (!in_array($child->nodeName, ['s', 'e'], true))
				{
					$element->removeChild($child);
				}
			}

			$end_tag = $xpath->query('e', $element)->item(0);
			$end_tag ? $element->insertBefore($name_node, $end_tag) : $element->appendChild($name_node);
			$changed = true;
		}

		return $changed ? $this->save($dom) : $xml;
	}

	/**
	 * @param array $row User row
	 * @return string XML attributes, with a leading space
	 */
	protected function display_attributes(array $row)
	{
		// phpBB stores usernames HTML-escaped, which is valid inside an XML attribute as it is.
		$attributes = ' username="' . $row['username'] . '"';

		if ((int) $row['user_id'] === (int) $this->user->data['user_id'])
		{
			$attributes .= ' self="1"';
		}

		if (!$this->config['wolfsblvt.mentions.replace_in_text'])
		{
			return $attributes;
		}

		if (preg_match('/^[0-9a-f]{6}$/i', $row['user_colour']))
		{
			$attributes .= ' colour="#' . $row['user_colour'] . '"';
		}

		$profile_url = get_username_string('profile', $row['user_id'], $row['username'], $row['user_colour']);
		if ($profile_url)
		{
			$attributes .= ' profile_url="' . $this->escape($profile_url) . '"';
		}

		if ($this->config['wolfsblvt.mentions.image_inline'] && ($avatar = $this->users->avatar_src($row)))
		{
			$attributes .= ' avatar="' . $this->escape($avatar) . '"';
		}

		return $attributes;
	}

	/**
	 * Resolve [mention] BBCodes: by id, by the name in the attribute, or by the name in the content.
	 *
	 * @param \DOMXPath $xpath
	 * @param int $budget How many more mentions this text may hold
	 * @return bool Whether the document was changed (it always is when there is a MENTION element)
	 */
	protected function resolve_bbcodes(\DOMXPath $xpath, &$budget)
	{
		$mentions = [];
		$user_ids = [];
		$names = [];

		foreach ($xpath->query('//MENTION') as $element)
		{
			$content = $this->users->clean($this->content_text($element));
			$mention = ['element' => $element, 'content' => $content, 'user_id' => 0, 'name' => ''];

			if ($element->getAttribute('u') !== '')
			{
				$user_ids[] = $mention['user_id'] = (int) $element->getAttribute('u');
			}
			else
			{
				$name = $element->getAttribute('mention');
				$names[] = $mention['name'] = ($name !== '') ? $this->users->clean($name) : $content;
			}

			$mentions[] = $mention;
		}

		$by_id = $this->users->get_by_ids($user_ids);
		$by_name = $this->users->get_by_clean_names($names);
		$allow_alias = (bool) $this->config['wolfsblvt.mentions.active_bbcode_text'];

		foreach ($mentions as $mention)
		{
			$element = $mention['element'];
			$row = $mention['user_id'] ? ($by_id[$mention['user_id']] ?? null) : ($by_name[$mention['name']] ?? null);

			if (!$row || $budget <= 0)
			{
				$this->unwrap($element);
				continue;
			}

			$budget--;
			$element->removeAttribute('u');
			$element->removeAttribute('mention');
			$element->setAttribute('user_id', (int) $row['user_id']);

			if ($allow_alias && $mention['content'] !== '' && $mention['content'] !== $row['username_clean'])
			{
				$element->setAttribute('alias', 1);
			}
		}

		return (bool) $mentions;
	}

	/**
	 * Turn a plain "@Name" into a mention where Name is a member. Names may contain spaces, so the
	 * longest name that matches the text after the "@" wins.
	 *
	 * @param \DOMDocument $dom
	 * @param \DOMXPath $xpath
	 * @param int $budget How many more mentions this text may hold
	 * @return bool Whether the document was changed
	 */
	protected function resolve_plain(\DOMDocument $dom, \DOMXPath $xpath, &$budget)
	{
		$outside = implode(' or ', array_map(function ($name) {
			return 'ancestor::' . $name;
		}, self::NO_PLAIN_MENTION_INSIDE));

		$max_length = max(1, (int) $this->config['max_name_chars']);
		$candidates = [];
		$names = [];

		foreach ($xpath->query('//text()[contains(., "@")][not(' . $outside . ')]') as $node)
		{
			$text = $node->nodeValue;

			// An "@" that starts a word; "name@example.com" is not a mention.
			preg_match_all('/(?<![^\s(\[{"\'>])@(?=\S)/u', $text, $matches, PREG_OFFSET_CAPTURE);

			foreach ($matches[0] as $match)
			{
				if (count($candidates) >= self::MAX_PLAIN_CANDIDATES)
				{
					break 2;
				}

				$prefixes = $this->name_prefixes(substr($text, $match[1] + 1), $max_length);
				if ($prefixes)
				{
					$candidates[] = ['node' => $node, 'offset' => $match[1], 'prefixes' => $prefixes];
					$names = array_merge($names, array_keys($prefixes));
				}
			}
		}

		$rows = $this->users->get_by_clean_names($names);
		if (!$rows)
		{
			return false;
		}

		// Collect the replacements of each text node, then rebuild the nodes.
		$replacements = [];
		foreach ($candidates as $candidate)
		{
			if ($budget <= 0)
			{
				break;
			}

			$key = spl_object_id($candidate['node']);
			$previous_end = isset($replacements[$key]) ? end($replacements[$key]['parts'])['end'] : 0;
			if ($candidate['offset'] < $previous_end)
			{
				continue;
			}

			foreach ($candidate['prefixes'] as $clean_name => $byte_length)
			{
				if (isset($rows[$clean_name]))
				{
					$replacements[$key]['node'] = $candidate['node'];
					$replacements[$key]['parts'][] = [
						'start'		=> $candidate['offset'],
						'end'		=> $candidate['offset'] + 1 + $byte_length,
						'user_id'	=> (int) $rows[$clean_name]['user_id'],
					];
					$budget--;
					break;
				}
			}
		}

		foreach ($replacements as $replacement)
		{
			$node = $replacement['node'];
			$text = $node->nodeValue;
			$fragment = $dom->createDocumentFragment();
			$position = 0;

			foreach ($replacement['parts'] as $part)
			{
				$fragment->appendChild($dom->createTextNode(substr($text, $position, $part['start'] - $position)));

				$element = $dom->createElement('MENTION');
				$element->setAttribute('user_id', $part['user_id']);
				$element->appendChild($dom->createTextNode(substr($text, $part['start'], $part['end'] - $part['start'])));
				$fragment->appendChild($element);

				$position = $part['end'];
			}

			$fragment->appendChild($dom->createTextNode(substr($text, $position)));
			$node->parentNode->replaceChild($fragment, $node);
		}

		return (bool) $replacements;
	}

	/**
	 * Every beginning of a text that could be a complete username, longest first.
	 *
	 * @param string $tail The text after an "@"
	 * @param int $max_length Longest possible username, in characters
	 * @return array Byte length of the beginning, by cleaned name
	 */
	protected function name_prefixes($tail, $max_length)
	{
		$line = preg_split('/\R/u', $tail, 2)[0];
		$line = mb_substr($line, 0, $max_length + 1);
		$prefixes = [];

		for ($length = min(mb_strlen($line), $max_length); $length >= 1; $length--)
		{
			$prefix = mb_substr($line, 0, $length);
			$next = mb_substr($line, $length, 1);

			// A name ends where the word ends: "@Anna" does not mention a member called "Ann".
			if (preg_match('/\s$/u', $prefix) || ($next !== '' && preg_match('/[\p{L}\p{N}_]/u', $next)))
			{
				continue;
			}

			$clean_name = $this->users->clean($prefix);
			if ($clean_name !== '' && !isset($prefixes[$clean_name]))
			{
				$prefixes[$clean_name] = strlen($prefix);
			}
		}

		return $prefixes;
	}

	/**
	 * The text a writer put between the BBCode tags.
	 *
	 * @param \DOMElement $element
	 * @return string
	 */
	protected function content_text(\DOMElement $element)
	{
		$text = '';
		foreach ($element->childNodes as $child)
		{
			if (!in_array($child->nodeName, ['s', 'e', 'i'], true))
			{
				$text .= $child->textContent;
			}
		}

		return $text;
	}

	/**
	 * Turn a MENTION element back into the text it was written as.
	 *
	 * @param \DOMElement $element
	 */
	protected function unwrap(\DOMElement $element)
	{
		$parent = $element->parentNode;
		while ($child = $element->firstChild)
		{
			if (in_array($child->nodeName, ['s', 'e'], true))
			{
				$parent->insertBefore($element->ownerDocument->createTextNode($child->textContent), $element);
				$element->removeChild($child);
			}
			else
			{
				$parent->insertBefore($child, $element);
			}
		}
		$parent->removeChild($element);
	}

	/**
	 * @param string $xml
	 * @return \DOMDocument|null
	 */
	protected function load($xml)
	{
		$dom = new \DOMDocument;

		return @$dom->loadXML($xml) ? $dom : null;
	}

	/**
	 * @param \DOMDocument $dom
	 * @return string Parsed text in the form the formatter itself writes
	 */
	protected function save(\DOMDocument $dom)
	{
		$root = $dom->documentElement;

		// A plain text ("t") that now contains an element is a rich text ("r").
		if ($root->nodeName === 't' && $root->getElementsByTagName('*')->length)
		{
			$rich = $dom->createElement('r');
			while ($root->firstChild)
			{
				$rich->appendChild($root->firstChild);
			}
			$dom->replaceChild($rich, $root);
			$root = $rich;
		}
		// And the other way round, when the only elements were mentions that pointed at nobody.
		else if ($root->nodeName === 'r' && !$root->getElementsByTagName('*')->length)
		{
			$plain = $dom->createElement('t');
			while ($root->firstChild)
			{
				$plain->appendChild($root->firstChild);
			}
			$dom->replaceChild($plain, $root);
			$root = $plain;
		}

		// The formatter stores characters outside the BMP as numeric entities, for databases
		// whose character set cannot hold them. Keep it that way.
		return preg_replace_callback('/[\x{10000}-\x{10FFFF}]/u', function ($match) {
			return '&#' . mb_ord($match[0], 'UTF-8') . ';';
		}, $dom->saveXML($root));
	}

	/**
	 * @param string $url An address that may or may not be HTML-escaped already
	 * @return string The address, escaped exactly once
	 */
	protected function escape($url)
	{
		return htmlspecialchars(htmlspecialchars_decode($url, ENT_COMPAT), ENT_COMPAT, 'UTF-8');
	}
}
