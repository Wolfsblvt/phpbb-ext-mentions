/*
 * @Mention System: member suggestions for the post editor.
 * (c) 2015, 2026 Wolfsblvt, GPL-2.0-only
 *
 * Typing "@" in the message opens a list of members under the cursor. Arrow keys move, Enter or
 * Tab picks, Escape closes; a click or tap picks as well. Picking writes "@Name"; the server
 * finds the member by that name when the post is saved. Where the board has switched off the
 * recognition of a typed "@Name", picking writes [mention u=ID]Name[/mention] instead.
 */
(function () {
	'use strict';

	var holder = document.getElementById('wolfsblvt-mentions-settings');
	var textarea = document.querySelector('textarea#message, textarea[name="message"]');
	if (!holder || !textarea) {
		return;
	}

	var settings = JSON.parse(holder.getAttribute('data-settings'));
	var NARROW_SCREEN = 700;
	var FETCH_DELAY = 120;
	var BEFORE_AT = /[\s(\[{"'>]/;

	var list = document.createElement('div');
	list.className = 'mentions-suggest';
	list.id = 'wolfsblvt-mentions-suggest';
	list.setAttribute('role', 'listbox');
	list.setAttribute('aria-label', settings.lang.listLabel);
	list.hidden = true;
	document.body.appendChild(list);

	textarea.setAttribute('aria-autocomplete', 'list');
	textarea.setAttribute('aria-controls', list.id);

	var state = {
		trigger: null,		// {start, query} of the "@" being typed, or null
		users: [],
		active: 0,
		dismissedAt: -1,	// position of an "@" the writer closed with Escape
		request: 0,
		timer: null
	};
	var cache = {};

	/**
	 * The "@" the cursor is in, if any: it starts a word, and the text up to the cursor could
	 * still be (the beginning of) a username.
	 */
	function findTrigger() {
		if (textarea.selectionStart !== textarea.selectionEnd) {
			return null;
		}

		var caret = textarea.selectionStart;
		var text = textarea.value;
		var earliest = Math.max(0, caret - settings.maxLength - 1);

		for (var i = caret - 1; i >= earliest; i--) {
			var character = text.charAt(i);
			if (character === '\n' || character === '[' || character === ']') {
				return null;
			}
			if (character === '@' && (i === 0 || BEFORE_AT.test(text.charAt(i - 1)))) {
				var query = text.slice(i + 1, caret);
				return /^\s/.test(query) ? null : {start: i, query: query};
			}
		}

		return null;
	}

	function update() {
		var trigger = findTrigger();

		if (!trigger || trigger.start === state.dismissedAt) {
			if (!trigger) {
				state.dismissedAt = -1;
			}
			close();
			return;
		}

		state.trigger = trigger;
		clearTimeout(state.timer);

		if (cache[trigger.query]) {
			show(cache[trigger.query]);
		} else {
			state.timer = setTimeout(function () {
				load(trigger.query);
			}, FETCH_DELAY);
		}
	}

	function load(query) {
		var request = ++state.request;
		var url = settings.url + (settings.url.indexOf('?') === -1 ? '?' : '&') +
			'q=' + encodeURIComponent(query) + '&t=' + settings.topicId;

		fetch(url, {credentials: 'same-origin', headers: {'X-Requested-With': 'XMLHttpRequest'}})
			.then(function (response) {
				return response.ok ? response.json() : {users: []};
			})
			.then(function (data) {
				cache[query] = data.users || [];
				// Only the answer to the latest question is shown.
				if (request === state.request && state.trigger && state.trigger.query === query) {
					show(cache[query]);
				}
			})
			.catch(function () {
				close();
			});
	}

	function show(users) {
		var query = state.trigger.query;
		state.users = users;
		state.active = 0;
		list.textContent = '';

		if (!users.length) {
			// Once a space was typed without any match, the "@" was most likely not a mention.
			if (/\s/.test(query)) {
				close();
				return;
			}
			list.appendChild(note(query === '' ? settings.lang.hint : settings.lang.noMatch));
		}

		users.forEach(function (user, index) {
			list.appendChild(item(user, index, query));
		});

		list.hidden = false;
		textarea.setAttribute('aria-expanded', 'true');
		markActive();
		place();
	}

	function close() {
		clearTimeout(state.timer);
		state.request++;
		state.trigger = null;
		state.users = [];
		list.hidden = true;
		textarea.setAttribute('aria-expanded', 'false');
		textarea.removeAttribute('aria-activedescendant');
	}

	function note(text) {
		var element = document.createElement('div');
		element.className = 'mentions-suggest-note';
		element.textContent = text;
		return element;
	}

	function item(user, index, query) {
		var element = document.createElement('div');
		element.className = 'mentions-suggest-item';
		element.id = list.id + '-' + index;
		element.setAttribute('role', 'option');
		element.setAttribute('data-index', index);

		var avatar = document.createElement('span');
		avatar.className = 'mentions-suggest-avatar';
		avatar.setAttribute('aria-hidden', 'true');
		if (user.avatar) {
			var image = document.createElement('img');
			image.src = user.avatar;
			image.alt = '';
			avatar.appendChild(image);
		} else {
			avatar.textContent = user.name.charAt(0);
		}
		element.appendChild(avatar);

		var name = document.createElement('span');
		name.className = 'mentions-suggest-name';
		if (user.colour) {
			name.style.color = user.colour;
		}
		var found = query ? user.name.toLowerCase().indexOf(query.toLowerCase()) : -1;
		if (found === -1) {
			name.textContent = user.name;
		} else {
			var mark = document.createElement('mark');
			mark.textContent = user.name.slice(found, found + query.length);
			name.appendChild(document.createTextNode(user.name.slice(0, found)));
			name.appendChild(mark);
			name.appendChild(document.createTextNode(user.name.slice(found + query.length)));
		}
		element.appendChild(name);

		if (user.inTopic) {
			var tag = document.createElement('span');
			tag.className = 'mentions-suggest-tag';
			tag.textContent = settings.lang.inTopic;
			element.appendChild(tag);
		}

		return element;
	}

	function markActive() {
		var options = list.querySelectorAll('.mentions-suggest-item');
		for (var i = 0; i < options.length; i++) {
			options[i].setAttribute('aria-selected', i === state.active ? 'true' : 'false');
		}
		if (options[state.active]) {
			textarea.setAttribute('aria-activedescendant', options[state.active].id);
			if (options[state.active].scrollIntoView) {
				options[state.active].scrollIntoView({block: 'nearest'});
			}
		}
	}

	function choose(index) {
		var user = state.users[index];
		var trigger = state.trigger;
		if (!user || !trigger) {
			return;
		}

		var text = (settings.plain ? '@' + user.name : '[mention u=' + user.id + ']' + user.name + '[/mention]') + ' ';
		textarea.focus();
		textarea.setSelectionRange(trigger.start, textarea.selectionStart);

		// insertText keeps the browser's undo history; setRangeText is the fallback.
		if (!document.execCommand || !document.execCommand('insertText', false, text)) {
			textarea.setRangeText(text, trigger.start, textarea.selectionEnd, 'end');
			textarea.dispatchEvent(new Event('input', {bubbles: true}));
		}

		close();
	}

	/**
	 * Where a character of the textarea is on the screen. The textarea is rebuilt as an invisible
	 * block with the same text and typography, and a marker at the character is measured.
	 */
	function characterPosition(index) {
		var style = window.getComputedStyle(textarea);
		var mirror = document.createElement('div');
		var copied = ['boxSizing', 'fontFamily', 'fontSize', 'fontWeight', 'fontStyle', 'fontVariant', 'letterSpacing',
			'lineHeight', 'textTransform', 'textIndent', 'wordSpacing', 'tabSize', 'paddingTop', 'paddingRight',
			'paddingBottom', 'paddingLeft', 'borderTopWidth', 'borderRightWidth', 'borderBottomWidth', 'borderLeftWidth'];

		copied.forEach(function (property) {
			mirror.style[property] = style[property];
		});
		mirror.style.position = 'absolute';
		mirror.style.top = '0';
		mirror.style.left = '-9999px';
		mirror.style.visibility = 'hidden';
		mirror.style.borderStyle = 'solid';
		mirror.style.whiteSpace = 'pre-wrap';
		mirror.style.overflowWrap = 'break-word';
		mirror.style.width = textarea.offsetWidth + 'px';
		mirror.style.overflowY = textarea.scrollHeight > textarea.clientHeight ? 'scroll' : 'hidden';

		var marker = document.createElement('span');
		marker.textContent = textarea.value.slice(index) || '.';
		mirror.textContent = textarea.value.slice(0, index);
		mirror.appendChild(marker);
		document.body.appendChild(mirror);

		var box = textarea.getBoundingClientRect();
		var position = {
			left: box.left + textarea.clientLeft + marker.offsetLeft - textarea.scrollLeft,
			top: box.top + textarea.clientTop + marker.offsetTop - textarea.scrollTop,
			height: parseFloat(style.lineHeight) || parseFloat(style.fontSize) * 1.2
		};
		document.body.removeChild(mirror);

		return position;
	}

	/**
	 * Put the list under the "@". On a narrow screen it spans the editor's width; when there is
	 * no room below (an on-screen keyboard, the end of the window) it goes above the line.
	 */
	function place() {
		if (list.hidden || !state.trigger) {
			return;
		}

		var at = characterPosition(state.trigger.start);
		var box = textarea.getBoundingClientRect();
		var viewport = window.visualViewport;
		var viewTop = viewport ? viewport.offsetTop : 0;
		var viewHeight = viewport ? viewport.height : window.innerHeight;
		var viewWidth = document.documentElement.clientWidth;
		var narrow = viewWidth <= NARROW_SCREEN;
		var gap = 4;

		list.classList.toggle('mentions-suggest-wide', narrow);
		list.style.width = narrow ? box.width + 'px' : '';

		// The line of the "@" can be scrolled out of the textarea; stay at its edge then.
		var lineTop = Math.min(Math.max(at.top, box.top), box.bottom - at.height);
		var left = narrow ? box.left : Math.max(8, Math.min(at.left, viewWidth - list.offsetWidth - 8));
		var top = lineTop + at.height + gap;
		var roomBelow = viewTop + viewHeight - top;
		var roomAbove = lineTop - gap - viewTop;

		if (list.offsetHeight > roomBelow && roomAbove > roomBelow) {
			top = lineTop - gap - Math.min(list.offsetHeight, roomAbove);
		}

		list.style.left = (left + window.pageXOffset) + 'px';
		list.style.top = (top + window.pageYOffset) + 'px';
	}

	textarea.addEventListener('input', update);
	textarea.addEventListener('click', update);
	textarea.addEventListener('focus', update);
	textarea.addEventListener('scroll', place);
	window.addEventListener('resize', place);
	if (window.visualViewport) {
		window.visualViewport.addEventListener('resize', place);
	}

	textarea.addEventListener('keyup', function (event) {
		if (['ArrowLeft', 'ArrowRight', 'Home', 'End'].indexOf(event.key) !== -1) {
			update();
		}
	});

	textarea.addEventListener('keydown', function (event) {
		if (list.hidden || event.isComposing) {
			return;
		}

		if (event.key === 'Escape') {
			state.dismissedAt = state.trigger.start;
			close();
			event.preventDefault();
			event.stopPropagation();
			return;
		}

		if (!state.users.length) {
			return;
		}

		if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
			var step = event.key === 'ArrowDown' ? 1 : -1;
			state.active = (state.active + step + state.users.length) % state.users.length;
			markActive();
			event.preventDefault();
		} else if (event.key === 'Enter' || event.key === 'Tab') {
			choose(state.active);
			event.preventDefault();
		}
	});

	textarea.addEventListener('blur', function () {
		// A click on the list takes the focus for a moment; picking gives it back.
		setTimeout(function () {
			if (document.activeElement !== textarea) {
				close();
			}
		}, 200);
	});

	// Keep the focus in the textarea while the list is clicked or tapped.
	list.addEventListener('mousedown', function (event) {
		event.preventDefault();
	});

	list.addEventListener('click', function (event) {
		var option = event.target.closest('.mentions-suggest-item');
		if (option) {
			choose(parseInt(option.getAttribute('data-index'), 10));
		}
	});

	list.addEventListener('mousemove', function (event) {
		var option = event.target.closest('.mentions-suggest-item');
		var index = option ? parseInt(option.getAttribute('data-index'), 10) : -1;
		if (index !== -1 && index !== state.active) {
			state.active = index;
			markActive();
		}
	});

	// The "@" button of the full editor starts a mention at the cursor.
	var buttons = document.querySelectorAll('[data-mentions-insert]');
	for (var i = 0; i < buttons.length; i++) {
		buttons[i].addEventListener('click', function () {
			var before = textarea.value.charAt(textarea.selectionStart - 1);
			var text = (before && !BEFORE_AT.test(before) ? ' ' : '') + '@';
			textarea.focus();
			if (!document.execCommand || !document.execCommand('insertText', false, text)) {
				textarea.setRangeText(text, textarea.selectionStart, textarea.selectionEnd, 'end');
			}
			update();
		});
	}
}());
