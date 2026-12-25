$(".bs-addUrl").click(function() {if( /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)){        layer.open({        type: 2,        title: '添加链接',        shadeClose: true, //点击遮罩关闭层        area : ['100%' , '100%'],        content: './index.php?c=admin&page=add_link_tpl_m&u='+u        });    }else{        layer.open({        type: 2,        title: '添加链接',        maxmin: true,        shadeClose: true, //点击遮罩关闭层        area : ['800px' , '520px'],        content: './index.php?c=admin&page=add_link_tpl&u='+u        });    }});// 主题设置$(".config").click(function(){        layer.open({        type: 2,        title: '主题配置',        shadeClose: true, //点击遮罩关闭层        area : ['600px' , '99%'],        anim: 5,        offset: 'rt',        content: './index.php?c=admin&page=config&u='+u+'&Theme='+t        });});$(".search-input").blur(function(data, status) {	var keywords = $(".search-input").val();	if(keywords == '') {		$(".site-type").removeClass("hidden");	}});//搜索引擎(百度/头条), 选择记录在 localStorage
var ENGINES = {
	baidu: { name: '百度搜索', home: 'https://www.baidu.com/', url: 'https://www.baidu.com/s?wd=' },
	toutiao: { name: '头条搜索', home: 'https://so.toutiao.com/', url: 'https://so.toutiao.com/search?dvpf=pc&source=input&keyword=' },
	google: { name: '谷歌搜索', home: 'https://www.google.com/', url: 'https://www.google.com/search?q=' }
};
var ENGINE_ORDER = ['baidu', 'toutiao', 'google'];
var curEngine = 'baidu';
try { if(ENGINES[localStorage.getItem('baisu_engine')]) { curEngine = localStorage.getItem('baisu_engine'); } } catch(e) {}
function setEngine(engine) {
	if(!ENGINES[engine]) { return; }
	curEngine = engine;
	try { localStorage.setItem('baisu_engine', engine); } catch(e) {}
	$('#baidu').text(ENGINES[engine].name);
	$('.engine-switch i').removeClass('active').filter('[data-engine="' + engine + '"]').addClass('active');
}
setEngine(curEngine);
$('#baidu').click(function() {
	var keywords = $.trim($(".search-input").val());
	var e = ENGINES[curEngine];
	window.open(keywords == '' ? e.home : e.url + encodeURIComponent(keywords));
});
//搜索框回车: 电脑端直接用当前引擎搜索; 手机端(无搜索按钮)仅收起键盘
$('.search-input').on('keydown', function(e) {
	if(e.keyCode !== 13 || e.originalEvent.isComposing) { return; } //输入法选词时的回车不触发
	e.preventDefault();
	if($('.search-btn-wrap').is(':visible')) {
		$('#baidu').click();
	} else {
		$(this).blur();
	}
});
//按钮右侧上下三个点: 点击其它点直接选中该引擎, 点击当前点则按 百度→头条→谷歌 顺序切换
$('.engine-switch').click(function(e) {
	var target = $(e.target).data('engine');
	if(target && target !== curEngine) { setEngine(target); return; }
	var idx = ENGINE_ORDER.indexOf(curEngine);
	setEngine(ENGINE_ORDER[(idx + 1) % ENGINE_ORDER.length]);
});

holmes({	input: '.search-input',	find: '.url-list',	placeholder: '<div class="empty">未搜索到匹配结果！</div>',	mark: false,	hiddenAttr: true,	class: {		visible: 'visible',			hidden: 'hidden'	},	instant: true,	onHidden(el) {},	onFound(el) {		$(".site-type").addClass("hidden");	},	onInput(el) {		$(".site-type").addClass("hidden");	},	onVisible(el) {		$(".site-type").removeClass("hidden");	},	onEmpty(el) {		$(".site-type").removeClass("hidden");	}});$('a').click(function() {	var target = $(this).attr('href');	console.log(target);	$('html, body').animate({		scrollTop: $(target).offset().top - 90 //65位设置的偏移值	}, 300);	return false;});$('.scroll_top').click(function(){$('html,body').animate({scrollTop: '0px'}, 500);});$(window).scroll(function() {	if($(window).scrollTop() >= 200) {		$(".scroll_top").fadeIn(1000);	} else {		$(".scroll_top").stop(true, true).fadeOut(1000);	}});//窄屏侧边栏开关$('body').append('<div class="nav-mask"></div>');function toggleNav(show) {	var isShow = (typeof show === 'boolean') ? show : !$('header').hasClass('show');	$('header').toggleClass('show', isShow);	$('.nav-mask').toggleClass('show', isShow);	$('.nav-bar i').toggleClass('fa-close', isShow).toggleClass('fa-bars', !isShow);}$('.nav-bar').click(function() { toggleNav(); });//点击侧栏外的空白遮罩关闭侧栏$(document).on('click', '.nav-mask', function() { toggleNav(false); });//点击空白处调出或关闭侧边栏// $('.site-main').click(function () {// 	$('.nav-bar').find('i').toggleClass('fa-close');// 	$('.nav-bar').find('i').toggleClass('fa-bars');//     $('header').toggleClass('show');// });//$('.theme').click(function() {//	$('body').addClass('dark')//	$.cookie('theme', 'dark', {//		expires: 7,//		path: '/'//	});//})var theme = $.cookie('theme');if(theme == 'dark') {	$('body').addClass('dark')} else {	$('body').removeClass('dark');}$('.theme').click(function() {	if($.cookie('theme') == "" || $.cookie('theme') == null) {		$('body').addClass('dark')		$.cookie('theme', 'dark', {			expires: 365,			path: '/'		});		console.log('切换至深色模式')	} else {		$('body').removeClass('dark')		$.removeCookie('theme', 'dark', {			path: '/'		});		console.log('切换至浅色模式')	}})


//侧边栏子分类折叠: 点击父分类整行(名称或箭头)均可展开/收起
function toggleCatGroup(el) {
	var group = $(el).closest('.cat-group');
	group.toggleClass('open');
	group.children('.sub-list').stop(true, true).slideToggle(200);
}
$('.typelist .sub-toggle').click(function(e) {
	e.preventDefault();
	e.stopPropagation();
	toggleCatGroup(this);
});
$('.typelist .cat-parent.has-sub > a').click(function() {
	toggleCatGroup(this);
});


//窄屏顶部搜索按钮: 点击弹出/收起搜索框(复用电脑版搜索框,搜索逻辑一致)
$('.nav-search').click(function() {
	var isOpen = !$('nav.main-top').hasClass('show');
	if(isOpen && $('header').hasClass('show')) { toggleNav(false); } //打开搜索时关闭侧栏
	$('nav.main-top').toggleClass('show', isOpen);
	$('body').toggleClass('search-open', isOpen);
	$(this).find('i').toggleClass('fa-search', !isOpen).toggleClass('fa-close', isOpen);
	if(isOpen) {
		$('.search-input').focus();
	} else {
		$('.search-input').val('').trigger('input'); //收起时清空搜索,恢复全部链接
	}
});
