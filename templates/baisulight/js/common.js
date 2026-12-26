/**
 * baisulight 主题交互脚本
 */

// ==================== 供 admin.js 调用的通用方法 ====================
function deleteUrl(id) {
	$.post("./index.php?c=api&method=del_link&u=" + u, {
		id: id
	}, function(data) {
		if (data.code == 0) {
			layer.msg('删除成功！', { icon: 6, time: 600 });
			$("#id_" + id).remove();
		} else {
			layer.msg('删除失败，请重试！', { icon: 5 });
		}
	});
}

function copyUrl(url) {
	var clipboard = new ClipboardJS('.copybtn', {
		text: function() { return url; }
	});
	clipboard.on('success', function(e) {
		layer.msg('复制成功！', { icon: 6, time: 600 });
		e.clearSelection();
	});
	clipboard.on('error', function() {
		layer.msg('复制失败！', { icon: 5, time: 600 });
	});
}

function addUrl(data) {
	$.post("./index.php?c=api&method=add_link&u=" + u, {
		url: data.url,
		url_standby: data.url_standby,
		title: data.title,
		fid: data.fid,
		weight: data.weight,
		property: data.property,
		description: data.description
	}, function(res) {
		if (res.code == 0) {
			layer.msg('添加成功！', {
				icon: 6,
				time: 600,
				end: function() { window.location.reload(); }
			});
		} else {
			layer.msg('添加失败，请重试！', { icon: 5 });
		}
	});
}

function getUrlinfo(url) {
	$.post('./index.php?c=api&method=get_link_info&u=' + u, {
		url: url
	}, function(data) {
		layer.close(layer.index);
		if (data.code == 0) {
			if (data.data.title == null) {
				layer.msg('标题获取失败，请手动输入！', { icon: 5, time: 1000 });
			}
			$("input#title").val(data.data.title);
			$("textarea#description").val(data.data.description);
		} else {
			layer.msg(data.msg, { icon: 5, time: 1000 });
		}
	});
}

// ==================== 页面交互初始化 ====================
(function() {
	var isMobile = function() { return window.innerWidth <= 991; };

	// 1. 日间/夜间模式切换
	function applyThemeMode(dark) {
		$('body').toggleClass('io-dark', dark);
		$('.theme-mode-btn i')
			.toggleClass('fa-sun-o', dark)
			.toggleClass('fa-moon-o', !dark);
	}
	var savedMode = '';
	try { savedMode = localStorage.getItem('baisulight_mode') || ''; } catch (e) {}
	applyThemeMode(savedMode === 'dark');

	$('.theme-mode-btn').click(function() {
		var nextDark = !$('body').hasClass('io-dark');
		applyThemeMode(nextDark);
		try { localStorage.setItem('baisulight_mode', nextDark ? 'dark' : 'light'); } catch (e) {}
	});

	// 2. 侧栏折叠 (桌面迷你侧栏 / 手机抽屉+遮罩)
	function closeMobileSidebar() {
		$('#sidebarNav').removeClass('mobile-open');
		$('#sidebarMask').removeClass('show');
	}
	try {
		if (!isMobile() && localStorage.getItem('baisulight_mini') === '1') {
			$('body').addClass('mini-sidebar');
		}
	} catch (e) {}

	$('#sidebarToggle').click(function() {
		if (isMobile()) {
			var open = !$('#sidebarNav').hasClass('mobile-open');
			$('#sidebarNav').toggleClass('mobile-open', open);
			$('#sidebarMask').toggleClass('show', open);
		} else {
			var mini = !$('body').hasClass('mini-sidebar');
			$('body').toggleClass('mini-sidebar', mini);
			try { localStorage.setItem('baisulight_mini', mini ? '1' : '0'); } catch (e) {}
		}
	});
	$('#sidebarMask').click(closeMobileSidebar);

	// 3. 侧栏子分类折叠 + 锚点平滑滚动
	function toggleSubMenu(group) {
		group.toggleClass('open');
		group.children('.sub-menu').stop(true, true).slideToggle(200);
	}

	$('.sidebar-menu .sub-toggle').click(function(e) {
		e.preventDefault();
		e.stopPropagation();
		toggleSubMenu($(this).closest('.menu-group'));
	});

	var scrollLockTimer = null;
	$('.sidebar-menu a.catlist').click(function(e) {
		var href = $(this).attr('href');
		var group = $(this).closest('.menu-group');
		var isParent = !$(this).closest('.menu-item').hasClass('sub-item');

		if (isParent && group.hasClass('has-sub') && (isMobile() || !$('body').hasClass('mini-sidebar'))) {
			toggleSubMenu(group);
		}

		$('.sidebar-menu .menu-item').removeClass('active');
		$(this).closest('.menu-item').addClass('active');

		var target = $(href);
		if (target.length) {
			e.preventDefault();
			clearTimeout(scrollLockTimer);
			scrollLockTimer = setTimeout(function() { scrollLockTimer = null; }, 450);
			$('html, body').stop(true).animate({
				scrollTop: target.offset().top - 78
			}, 350);
		}
		if (isMobile()) { closeMobileSidebar(); }
	});

	// 4. 多功能搜索 (分组 -> 引擎 -> 联想), url 中 %s 为关键词占位
	var SEARCH_GROUPS = [
		{ id: 'local', name: '站内', engines: [
			{ id: 'local', name: '站内', ph: '输入关键词实时筛选站内书签', local: true }
		]},
		{ id: 'common', name: '常用', engines: [
			{ id: 'baidu', name: '百度', ph: '百度一下', url: 'https://www.baidu.com/s?wd=%s' },
			{ id: 'google', name: 'Google', ph: '谷歌两下', url: 'https://www.google.com/search?q=%s' },
			{ id: 'local', name: '站内', ph: '输入关键词实时筛选站内书签', local: true },
			{ id: 'taobao', name: '淘宝', ph: '淘宝', url: 'https://s.taobao.com/search?q=%s' },
			{ id: 'bing', name: 'Bing', ph: '微软Bing搜索', url: 'https://cn.bing.com/search?q=%s' }
		]},
		{ id: 'search', name: '搜索', engines: [
			{ id: 'baidu', name: '百度', ph: '百度一下', url: 'https://www.baidu.com/s?wd=%s' },
			{ id: 'google', name: 'Google', ph: '谷歌两下', url: 'https://www.google.com/search?q=%s' },
			{ id: 'so360', name: '360', ph: '360好搜', url: 'https://www.so.com/s?q=%s' },
			{ id: 'sogou', name: '搜狗', ph: '搜狗搜索', url: 'https://www.sogou.com/web?query=%s' },
			{ id: 'bing', name: 'Bing', ph: '微软Bing搜索', url: 'https://cn.bing.com/search?q=%s' },
			{ id: 'toutiao', name: '头条', ph: '头条搜索', url: 'https://so.toutiao.com/search?dvpf=pc&source=input&keyword=%s' },
			{ id: 'sm', name: '神马', ph: 'UC移动端搜索', url: 'https://yz.m.sm.cn/s?q=%s' }
		]},
		{ id: 'video', name: '视频', engines: [
			{ id: 'bilibili', name: 'B站', ph: '哔哩哔哩 (゜-゜)つロ 干杯~', url: 'https://search.bilibili.com/all?keyword=%s' },
			{ id: 'douyin', name: '抖音', ph: '抖音搜索', url: 'https://www.douyin.com/search/%s' },
			{ id: 'kuaishou', name: '快手', ph: '快手搜索', url: 'https://www.kuaishou.com/search/video?searchKey=%s' },
			{ id: 'ixigua', name: '西瓜视频', ph: '西瓜视频搜索', url: 'https://www.ixigua.com/search/%s' },
			{ id: 'qqvideo', name: '腾讯视频', ph: '腾讯视频搜索', url: 'https://v.qq.com/x/search/?q=%s' },
			{ id: 'iqiyi', name: '爱奇艺', ph: '爱奇艺搜索', url: 'https://so.iqiyi.com/so/q_%s' },
			{ id: 'youku', name: '优酷', ph: '优酷搜索', url: 'https://so.youku.com/search_video/q_%s' },
			{ id: 'mgtv', name: '芒果TV', ph: '芒果TV搜索', url: 'https://so.mgtv.com/so?k=%s' },
			{ id: 'youtube', name: 'YouTube', ph: 'YouTube 搜索', url: 'https://www.youtube.com/results?search_query=%s' }
		]},
		{ id: 'tool', name: '工具', engines: [
			{ id: 'icp', name: '备案查询', ph: '请输入网址(不带http://)', url: 'https://icp.chinaz.com/%s' },
			{ id: 'seo', name: '权重查询', ph: '请输入网址(不带http://)', url: 'https://seo.chinaz.com/%s' },
			{ id: 'whois', name: 'Whois', ph: '请输入域名', url: 'https://whois.chinaz.com/%s' },
			{ id: 'ping', name: 'PING检测', ph: '请输入网址(不带http://)', url: 'https://ping.chinaz.com/%s' },
			{ id: 'ip', name: 'IP查询', ph: '请输入IP或域名', url: 'https://ip.tool.chinaz.com/%s' },
			{ id: 'fanyi', name: '百度翻译', ph: '输入要翻译的内容', url: 'https://fanyi.baidu.com/#auto/zh/%s' }
		]},
		{ id: 'community', name: '社区', engines: [
			{ id: 'zhihu', name: '知乎', ph: '知乎', url: 'https://www.zhihu.com/search?type=content&q=%s' },
			{ id: 'weixin', name: '微信', ph: '微信公众号文章', url: 'https://weixin.sogou.com/weixin?type=2&query=%s' },
			{ id: 'weibo', name: '微博', ph: '微博', url: 'https://s.weibo.com/weibo?q=%s' },
			{ id: 'douban', name: '豆瓣', ph: '豆瓣', url: 'https://www.douban.com/search?q=%s' },
			{ id: 'github', name: 'GitHub', ph: 'GitHub 开源项目', url: 'https://github.com/search?q=%s' },
			{ id: 'juejin', name: '掘金', ph: '掘金技术社区', url: 'https://juejin.cn/search?query=%s' }
		]},
		{ id: 'life', name: '生活', engines: [
			{ id: 'taobao', name: '淘宝', ph: '淘宝', url: 'https://s.taobao.com/search?q=%s' },
			{ id: 'jd', name: '京东', ph: '京东', url: 'https://search.jd.com/Search?keyword=%s' },
			{ id: 'smzdm', name: '什么值得买', ph: '什么值得买', url: 'https://search.smzdm.com/?s=%s' },
			{ id: 'xiachufang', name: '下厨房', ph: '下厨房菜谱', url: 'https://www.xiachufang.com/search/?keyword=%s' },
			{ id: 'amap', name: '高德地图', ph: '高德地图', url: 'https://ditu.amap.com/search?query=%s' }
		]},
		{ id: 'job', name: '求职', engines: [
			{ id: 'zhipin', name: 'BOSS直聘', ph: 'BOSS直聘', url: 'https://www.zhipin.com/web/geek/job?query=%s' },
			{ id: 'zhaopin', name: '智联招聘', ph: '智联招聘', url: 'https://sou.zhaopin.com/?kw=%s' },
			{ id: '51job', name: '前程无忧', ph: '前程无忧', url: 'https://we.51job.com/pc/search?keyword=%s' },
			{ id: 'liepin', name: '猎聘', ph: '猎聘', url: 'https://www.liepin.com/zhaopin/?key=%s' },
			{ id: 'lagou', name: '拉勾', ph: '拉勾', url: 'https://www.lagou.com/wn/jobs?kd=%s' }
		]}
	];

	var $searchInput = $('#search');
	var $searchClear = $('#searchClear');
	var $suggest = $('#searchSuggest');
	var STORE_KEY = 'baisulight_search';
	var state = { g: 'common', e: {} }; //当前分组 + 每个分组上次选中的引擎
	try {
		var saved = JSON.parse(localStorage.getItem(STORE_KEY));
		if (saved && saved.g) { state = saved; state.e = state.e || {}; }
	} catch (e) {}

	function findGroup(id) {
		for (var i = 0; i < SEARCH_GROUPS.length; i++) { if (SEARCH_GROUPS[i].id === id) { return SEARCH_GROUPS[i]; } }
		return SEARCH_GROUPS[1];
	}
	function curGroup() { return findGroup(state.g); }
	function curEngine() {
		var g = curGroup();
		for (var i = 0; i < g.engines.length; i++) { if (g.engines[i].id === state.e[g.id]) { return g.engines[i]; } }
		return g.engines[0];
	}
	function saveState() {
		try { localStorage.setItem(STORE_KEY, JSON.stringify(state)); } catch (e) {}
	}

	function renderSearch() {
		var g = curGroup(), eng = curEngine();
		state.g = g.id;
		state.e[g.id] = eng.id;
		var gh = '';
		$.each(SEARCH_GROUPS, function(i, item) {
			gh += '<span class="group-tab' + (item.id === g.id ? ' active' : '') + '" data-group="' + item.id + '">' + item.name + '</span>';
		});
		$('#searchGroups').html(gh);
		var eh = '';
		$.each(g.engines, function(i, item) {
			eh += '<span class="engine-item' + (item.id === eng.id ? ' active' : '') + '" data-engine="' + item.id + '">' + item.name + '</span>';
		});
		$('#searchEngines').html(eh);
		$searchInput.attr('placeholder', eng.ph);
		saveState();
		hideSuggest();
		filterLocal();
	}

	$('#searchGroups').on('click', '.group-tab', function() {
		state.g = $(this).data('group');
		renderSearch();
		$searchInput.focus();
	});
	$('#searchEngines').on('click', '.engine-item', function() {
		state.e[curGroup().id] = String($(this).data('engine'));
		renderSearch();
		$searchInput.focus();
	});

	// 站内实时筛选 (仅当前引擎为"站内"时生效)
	function filterLocal() {
		var kw = $.trim($searchInput.val()).toLowerCase();
		var active = curEngine().local && kw !== '';
		if (!active) {
			$('.url-card, .category-section').removeClass('hidden');
			$('#localEmpty').removeClass('show');
			return;
		}
		var total = 0;
		$('.category-section').each(function() {
			var n = 0;
			$(this).find('.url-card').each(function() {
				var text = ($(this).find('.url-title').text() + ' ' + $(this).find('.url-desc').text() + ' ' + $(this).data('url')).toLowerCase();
				var hit = text.indexOf(kw) > -1;
				$(this).toggleClass('hidden', !hit);
				if (hit) { n++; }
			});
			$(this).toggleClass('hidden', n === 0);
			total += n;
		});
		$('#localEmpty').toggleClass('show', total === 0);
	}

	// 搜索联想 (百度联想接口 JSONP)
	var sugTimer = null, sugIndex = -1;
	function hideSuggest() {
		$suggest.removeClass('show').empty();
		sugIndex = -1;
	}
	function fetchSuggest(kw) {
		$.ajax({
			url: 'https://suggestion.baidu.com/su',
			data: { wd: kw, p: 3 },
			dataType: 'jsonp',
			jsonp: 'cb',
			scriptCharset: 'gbk',
			timeout: 3000,
			success: function(res) {
				if ($.trim($searchInput.val()) !== kw || !res || !res.s || !res.s.length) { hideSuggest(); return; }
				var html = '';
				$.each(res.s.slice(0, 10), function(i, word) {
					var safe = $('<div>').text(word).html();
					html += '<li data-word="' + safe + '"><span class="sug-no">' + (i + 1) + '</span>' + safe + '</li>';
				});
				$suggest.html(html).addClass('show');
				sugIndex = -1;
			},
			error: hideSuggest
		});
	}
	$suggest.on('mousedown', 'li', function(e) {
		e.preventDefault();
		$searchInput.val($(this).data('word'));
		hideSuggest();
		doSearch();
	});

	function doSearch() {
		var kw = $.trim($searchInput.val());
		var eng = curEngine();
		hideSuggest();
		if (eng.local) {
			filterLocal();
			if (kw !== '') {
				var first = $('.category-section:not(.hidden)').first();
				if (first.length) { $('html, body').animate({ scrollTop: first.offset().top - 90 }, 300); }
			}
			return;
		}
		if (kw === '') {
			var m = eng.url.match(/^https?:\/\/[^\/]+/);
			window.open(m ? m[0] : eng.url.replace('%s', ''), '_blank');
			return;
		}
		window.open(eng.url.replace('%s', encodeURIComponent(kw)), '_blank');
	}

	$('#searchSubmit').click(doSearch);
	$searchInput.on('keydown', function(e) {
		var items = $suggest.find('li');
		if ((e.keyCode === 38 || e.keyCode === 40) && items.length) { //上下键选择联想词
			e.preventDefault();
			sugIndex = e.keyCode === 40 ? (sugIndex + 1) % items.length : (sugIndex <= 0 ? items.length - 1 : sugIndex - 1);
			items.removeClass('active').eq(sugIndex).addClass('active');
			$searchInput.val(items.eq(sugIndex).data('word'));
			return;
		}
		if (e.keyCode === 27) { hideSuggest(); return; }
		if (e.keyCode === 13 && !e.originalEvent.isComposing) {
			e.preventDefault();
			doSearch();
		}
	});
	$searchInput.on('input', function() {
		var raw = $(this).val();
		var kw = $.trim(raw);
		$searchClear.toggleClass('show', raw.length > 0);
		filterLocal();
		clearTimeout(sugTimer);
		if (kw === '' || curEngine().local) { hideSuggest(); return; }
		sugTimer = setTimeout(function() { fetchSuggest(kw); }, 200);
	});
	$searchInput.on('blur', function() { setTimeout(hideSuggest, 150); });
	$searchClear.click(function() {
		$searchInput.val('').trigger('input').focus();
	});
	$('.header-search-btn').click(function() {
		$('html, body').animate({ scrollTop: 0 }, 250, function() { $searchInput.focus(); });
	});

	// 快捷键 "/" 快速聚焦搜索框
	$(document).on('keydown', function(e) {
		if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) { return; }
		var tag = (e.target.tagName || '').toLowerCase();
		if (tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable) { return; }
		e.preventDefault();
		if ($(window).scrollTop() > 160) {
			$('html, body').stop(true).animate({ scrollTop: 0 }, 220, function() { $searchInput.focus(); });
		} else {
			$searchInput.focus();
		}
	});

	renderSearch();
	// 5. 返回顶部 + 顶部栏滚动阴影 + 侧栏滚动联动高亮
	$('.scroll_top').click(function() {
		$('html, body').animate({ scrollTop: 0 }, 350);
	});
	var scrollTicking = false;
	function onScrollUpdate() {
		scrollTicking = false;
		var st = $(window).scrollTop();
		$('body').toggleClass('is-scrolled', st > 10);
		$('.scroll_top').toggleClass('show', st >= 180);
		if (scrollLockTimer) { return; }
		var activeId = '';
		$('.category-section:not(.hidden)').each(function() {
			if (this.offsetTop - 120 <= st) {
				activeId = this.id;
			}
		});
		if (activeId) {
			var $link = $('.sidebar-menu a.catlist[href="#' + activeId + '"]');
			if ($link.length) {
				var $item = $link.closest('.menu-item');
				if (!$item.hasClass('active')) {
					$('.sidebar-menu .menu-item').removeClass('active');
					$item.addClass('active');
				}
			}
		}
	}
	$(window).on('scroll', function() {
		if (!scrollTicking) {
			scrollTicking = true;
			window.requestAnimationFrame(onScrollUpdate);
		}
	});
	onScrollUpdate();

	// 6. 图标加载失败时显示首字徽章兜底
	function replaceWithFallback(img) {
		var $img = $(img);
		if (!$img.parent().hasClass('url-ico')) { return; }
		var title = $.trim($img.closest('.url-card').find('.url-title').text());
		var ch = title ? title.charAt(0) : '?';
		if (/[a-z]/.test(ch)) { ch = ch.toUpperCase(); }
		var $badge = $('<span class="url-ico-fallback"></span>').text(ch);
		$img.replaceWith($badge);
	}
	$('.url-ico img').each(function() {
		$(this).one('error', function() { replaceWithFallback(this); });
		if (this.complete && this.naturalWidth === 0) {
			replaceWithFallback(this);
		}
	});

	// 7. 迷你侧栏悬浮提示 (挂载到 body 防止被滚动容器裁切)
	var $miniTip = $('<div class="mini-tooltip" id="miniTooltip"></div>').appendTo('body');
	function hideMiniTip() { $miniTip.removeClass('show'); }
	$('.sidebar-menu').on('mouseenter', '.menu-item > a[data-tooltip]', function() {
		if (!$('body').hasClass('mini-sidebar') || isMobile()) { return; }
		var text = $(this).attr('data-tooltip');
		if (!text) { return; }
		var rect = this.getBoundingClientRect();
		$miniTip.text(text).css({
			top: Math.round(rect.top + rect.height / 2) + 'px',
			left: Math.round(rect.right + 12) + 'px'
		}).addClass('show');
	}).on('mouseleave', '.menu-item > a[data-tooltip]', hideMiniTip)
	  .on('scroll', hideMiniTip);
	$('#sidebarToggle').on('click', hideMiniTip);

})();
