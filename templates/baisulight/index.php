<?php
$Descr = intval( getconfig($config.'Descr','1') );
$LogoType = (string)getconfig($config.'LogoType', 'default');
$LogoUrl = trim((string)getconfig($config.'Logo', ''));
$LogoText = trim((string)getconfig($config.'LogoText', ''));
if(!in_array($LogoType, ['default', 'image', 'text'], true)){
	$LogoType = 'default';
}
$Logo = ($LogoType === 'image' && !empty($LogoUrl)) ? $LogoUrl : $Theme.'/images/logo.png';
$LogoTextShow = !empty($LogoText) ? $LogoText : (!empty($site['logo']) ? $site['logo'] : $site['title']);
$SBimg = getconfig($config.'SBimg');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
	<meta charset="utf-8" />
	<meta name="renderer" content="webkit|ie-comp|ie-stand">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, minimum-scale=1, user-scalable=no">
	<meta http-equiv="Cache-Control" content="no-transform">
	<meta name="applicable-device" content="pc,mobile">
	<meta name="MobileOptimized" content="width">
	<meta name="HandheldFriendly" content="true">
	<meta name="author" content="baisulight" />
	<title><?php echo $site['Title'];?></title>
	<?php if($site['keywords'] !=''){echo '<meta name="keywords" content="'.$site['keywords'].'"/>'."\n";}?>
	<?php if($site['description'] !=''){echo '<meta name="description" content="'.$site['description'].'"/>'."\n";}?>
	<link rel="stylesheet" href="<?php echo $libs?>/Font-awesome/4.7.0/css/font-awesome.css">
	<link rel="stylesheet" type="text/css" href="<?php echo $libs?>/Layui/v2.6.8/css/layui.css" />
	<link rel="stylesheet" type="text/css" href="//at.alicdn.com/t/font_3000268_oov6h4vru0h.css" />
	<?php if($LogoType === 'text'){ ?><link rel="preload" href="./templates/baisu/static/youshe.ttf" as="font" type="font/ttf" crossorigin><?php } ?>
	<link rel="stylesheet" type="text/css" href="<?php echo $Theme?>/css/style.css?v=<?php echo $version; ?>.7" />
	<style type="text/css">
		/*链接描述是否显示*/
		.site-main .site-list .url-card .url-desc {
			display: <?php echo $Descr == '1' ? "block" : "none" ; ?>;
		}
		<?php if(!empty($SBimg)){ ?>
		.search-banner {
			background-image: url("<?php echo $SBimg; ?>");
			background-size: cover;
			background-position: center;
		}
		.search-banner::before {
			content: "";
			position: absolute;
			inset: 0;
			background: rgba(255, 255, 255, 0.72);
			backdrop-filter: blur(2px);
		}
		body.io-dark .search-banner::before {
			background: rgba(27, 29, 31, 0.78);
		}
		<?php } ?>
	</style>
	<?php echo $site['custom_header']; ?>
</head>

<body>
	<script>
		(function(){
			try {
				if (localStorage.getItem('baisulight_mode') === 'dark') document.body.classList.add('io-dark');
				if (window.innerWidth > 991 && localStorage.getItem('baisulight_mini') === '1') document.body.classList.add('mini-sidebar');
			} catch (e) {}
		})();
	</script>
	<!-- 移动端侧栏遮罩 -->
	<div class="sidebar-mask" id="sidebarMask"></div>

	<!-- 左侧导航栏 S -->
	<aside class="sidebar-nav" id="sidebarNav">
		<div class="sidebar-logo">
			<a href="./?u=<?php echo $u?>" class="logo-expanded" title="<?php echo $site['Title'];?>">
				<?php if($LogoType === 'text'){ ?>
				<span class="logo-text"><?php echo htmlspecialchars($LogoTextShow, ENT_QUOTES, 'UTF-8'); ?></span>
				<?php } else { ?>
				<img src="<?php echo htmlspecialchars($Logo, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo $site['title'];?>" />
				<?php } ?>
			</a>
			<a href="./?u=<?php echo $u?>" class="logo-collapsed" title="<?php echo $site['Title'];?>">
				<i class="fa fa-compass"></i>
			</a>
		</div>

		<div class="sidebar-menu">
			<?php foreach ($category_parent as $category) {
				$subs = get_category_sub($category['id']);
				$hasSub = !empty($subs);
			?>
			<div class="menu-group<?php echo $hasSub ? ' has-sub' : ''; ?>">
				<div class="menu-item">
					<a href="#category-<?php echo $category['id']; ?>" class="catlist" title="<?php echo $category['name']; ?>">
						<span class="menu-icon"><?php echo geticon($category['Icon']); ?></span>
						<span class="menu-text"><?php echo $category['name']; ?></span>
					</a>
					<?php if($is_login){ ?>
					<span class="editFid" data-fid="<?php echo $category['id']; ?>" title="编辑分类"><i class="iconfont icon-bianji"></i></span>
					<?php } ?>
					<?php if($hasSub){ ?>
					<span class="sub-toggle" title="展开/收起"><i class="fa fa-angle-right"></i></span>
					<?php } ?>
				</div>
				<?php if($hasSub){ ?>
				<div class="sub-menu">
					<?php foreach ($subs as $category_sub) { ?>
					<div class="menu-item sub-item">
						<a href="#category-<?php echo $category_sub['id']; ?>" class="catlist" title="<?php echo $category_sub['name']; ?>">
							<span class="menu-icon"><?php echo geticon($category_sub['Icon']); ?></span>
							<span class="menu-text"><?php echo $category_sub['name']; ?></span>
						</a>
						<?php if($is_login){ ?>
						<span class="editFid" data-fid="<?php echo $category_sub['id']; ?>" title="编辑分类"><i class="iconfont icon-bianji"></i></span>
						<?php } ?>
					</div>
					<?php } ?>
				</div>
				<?php } ?>
			</div>
			<?php } ?>

			<?php if($is_login){ ?>
			<div class="menu-group">
				<div class="menu-item add-cat-item" id="addCat">
					<a href="javascript:;" title="添加分类">
						<span class="menu-icon"><i class="fa fa-plus-circle"></i></span>
						<span class="menu-text">添加分类</span>
					</a>
				</div>
			</div>
			<?php } ?>
		</div>

		<div class="sidebar-bottom">
			<?php if( $is_login ) { ?>
			<a href="./index.php?c=admin&u=<?php echo $u?>" target="_blank" class="bottom-link" title="管理后台">
				<i class="fa fa-cog"></i><span>管理后台</span>
			</a>
			<a href="javascript:;" id="config" class="bottom-link" title="主题设置">
				<i class="fa fa-sliders"></i><span>主题设置</span>
			</a>
			<?php } elseif($site['GoAdmin']) { ?>
			<a href="./index.php?c=<?php if($login =='login'){echo $login;}else{echo $Elogin;}?>&u=<?php echo $u?>" target="_blank" class="bottom-link" title="登录管理">
				<i class="fa fa-user-circle-o"></i><span>管理登录</span>
			</a>
			<?php } ?>
		</div>
	</aside>
	<!-- 左侧导航栏 E -->

	<!-- 右侧主内容区 S -->
	<div class="main-content">
		<!-- 顶部栏 S -->
		<header class="top-header">
			<div class="header-left">
				<button type="button" class="icon-btn" id="sidebarToggle" title="展开/收起侧栏">
					<i class="fa fa-bars"></i>
				</button>
				<a href="./?u=<?php echo $u?>" class="mobile-logo">
					<?php if($LogoType === 'text'){ ?>
					<span class="logo-text"><?php echo htmlspecialchars($LogoTextShow, ENT_QUOTES, 'UTF-8'); ?></span>
					<?php } else { ?>
					<img src="<?php echo htmlspecialchars($Logo, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo $site['title'];?>" />
					<?php } ?>
				</a>
				<span class="header-subtitle"><?php echo !empty($site['subtitle']) ? $site['subtitle'] : $site['title']; ?></span>
			</div>
			<div class="header-right">
				<button type="button" class="icon-btn header-search-btn" title="定位到搜索框">
					<i class="fa fa-search"></i>
				</button>
				<button type="button" class="icon-btn theme-mode-btn" title="切换日间/夜间模式">
					<i class="fa fa-moon-o"></i>
				</button>
				<?php if( $is_login && $site['quickAdd'] ) { ?>
				<button type="button" class="icon-btn" id="addsiteTop" title="快速添加链接">
					<i class="fa fa-plus"></i>
				</button>
				<?php } ?>
				<?php if( $is_login ) { ?>
				<a href="./index.php?c=admin&u=<?php echo $u?>" target="_blank" class="icon-btn" title="管理后台">
					<i class="fa fa-user-circle-o"></i>
				</a>
				<?php } elseif($site['GoAdmin']) { ?>
				<a href="./index.php?c=<?php if($login =='login'){echo $login;}else{echo $Elogin;}?>&u=<?php echo $u?>" target="_blank" class="icon-btn" title="管理登录">
					<i class="fa fa-user-circle-o"></i>
				</a>
				<?php } ?>
			</div>
		</header>
		<!-- 顶部栏 E -->

		<!-- 搜索横幅 S (分组标签 + 输入框 + 引擎列表 + 搜索联想) -->
		<section class="search-banner">
			<div class="search-container">
				<div class="search-groups" id="searchGroups"></div>
				<div class="search-box-wrap">
					<div class="search-box">
						<input type="text" name="search" id="search" class="kw" value="" placeholder="百度一下" autocomplete="off" />
						<button type="button" class="search-clear" id="searchClear" title="清空"><i class="fa fa-times-circle"></i></button>
						<button type="button" class="search-submit" id="searchSubmit" title="搜索"><i class="fa fa-search"></i></button>
					</div>
					<ul class="search-suggest" id="searchSuggest"></ul>
				</div>
				<div class="search-engines" id="searchEngines"></div>
			</div>
		</section>
		<!-- 搜索横幅 E -->

		<!-- 站点卡片区 S -->
		<main class="site-main">
			<div class="local-empty" id="localEmpty">未搜索到匹配的书签！</div>
			<?php foreach ( $categorys as $category ) {
				$fid = $category['id'];
				$links = get_links($fid);
				$isSub = !empty($category['fid']);
				$property = $category['property'] == 1 ? '<span class="cat-private" title="私有分类"><i class="fa fa-lock"></i></span>' : '';
			?>
			<section class="category-section<?php echo $isSub ? ' is-sub' : ''; ?>" id="category-<?php echo $category['id']; ?>">
				<div class="site-name">
					<span class="cat-tag-icon"><?php echo geticon($category['Icon']); ?></span>
					<h4 class="cat-title"><?php echo $category['name']; ?></h4>
					<span class="cat-count"><?php echo count($links); ?></span>
					<?php echo $property; ?>
				</div>

				<div class="site-list">
					<?php foreach ($links as $link) {
						$link['description'] = empty($link['description']) ? '暂无站点描述' : $link['description'];
						$linkURL = $site['urlz'] == 'on' ? $link['url'] : './index.php?c=click&id='.$link['id'].'&u='.$u;
					?>
					<div class="url-card urllist" id="id_<?php echo $link['id']; ?>" data-id="<?php echo $link['id']; ?>" data-url="<?php echo $link['url']; ?>">
						<a href="<?php echo $linkURL; ?>" target="_blank" title="<?php echo $link['title'].' - '.$link['description']; ?>">
							<div class="url-ico">
								<img src="<?php echo geticourl($IconAPI,$link); ?>" loading="lazy" alt="<?php echo $link['title']; ?>" />
							</div>
							<div class="url-info">
								<p class="url-title"><?php echo $link['title']; ?></p>
								<p class="url-desc"><?php echo $link['description']; ?></p>
								<span class="url-raw" style="display:none;"><?php echo $link['url']; ?></span>
							</div>
							<span class="url-go"><i class="fa fa-angle-right"></i></span>
						</a>
						<?php if($link['property'] == 1 ) { ?>
						<span class="url-private" title="私有链接"><i class="fa fa-lock"></i></span>
						<?php } ?>
					</div>
					<?php } ?>
				</div>
			</section>
			<?php } ?>
		</main>
		<!-- 站点卡片区 E -->

		<!-- 底部版权 S -->
		<footer>
			<div class="footer-inner">
				<p>
					Powered by <a target="_blank" href="https://github.com/hikwin/OneNavExtend-Free" rel="nofollow">OneNav Extend</a>
					&nbsp;·&nbsp; Theme <strong>baisulight</strong> by <a target="_blank" href="https://hik.win" title="嗨客导航 - 纯净的浏览器主页" rel="nofollow">hik</a>
				</p>
				<?php if($ICP != '' || !empty($site['custom_footer']) || !empty($Ofooter)){ ?>
				<p class="footer-extra">
					<?php if($ICP != ''){echo '<a href="https://beian.miit.gov.cn" target="_blank">'.$ICP.'</a> ';} ?>
					<?php echo $site['custom_footer']; ?>
					<?php echo $Ofooter; ?>
				</p>
				<?php } ?>
			</div>
		</footer>
		<!-- 底部版权 E -->
	</div>
	<!-- 右侧主内容区 E -->

	<!-- 右下角悬浮工具栏 S -->
	<div class="tool-list">
		<?php
		$on = $site['quickAdd'] || $site['gotop'];
		if( $on && $site['gotop'] ){
			echo '<div class="tool-btn scroll_top" title="返回顶部"><i class="fa fa-arrow-up"></i></div>';
		}
		?>
		<div class="tool-btn theme-mode-btn" title="切换日间/夜间模式"><i class="fa fa-moon-o"></i></div>
		<?php if( $is_login && $on && $site['quickAdd'] ){ ?>
		<div class="tool-btn addsite" id="addsite" title="快速添加链接"><i class="fa fa-plus"></i></div>
		<?php } elseif(!$is_login && $site['GoAdmin']) { ?>
		<a href="./index.php?c=<?php if($login =='login'){echo $login;}else{echo $Elogin;}?>&u=<?php echo $u?>" class="tool-btn tool-login" title="管理登录">
			<i class="fa fa-user"></i>
		</a>
		<?php } ?>
	</div>
	<!-- 右下角悬浮工具栏 E -->

	<!--添加链接 S-->
	<div class="addsite-main" id="addsiteBox">
		<div class="title">添加链接</div>
		<form class="layui-form list-w">
			<div class="list">
				<span class="icon"><i class="iconfont icon-charulianjie"></i></span>
				<input type="text" class="text" name="url" id="url" required lay-verify="required|url" placeholder="请输入完整的网址链接" autocomplete="off">
			</div>
			<div class="list">
				<span class="icon"><i class="iconfont icon-charulianjie"></i></span>
				<input type="text" class="text" name="url_standby" id="url_standby" placeholder="请输入备用链接，如果没有，请留空" autocomplete="off">
			</div>
			<div class="list">
				<span class="icon"><i class="iconfont icon-bianji"></i></span>
				<input type="text" class="text" name="title" id="title" required lay-verify="required" placeholder="请输入标题" autocomplete="off">
			</div>
			<div class="list type">
				<input type="hidden" name="fid" id="fid" value="" required lay-verify="required" />
				<?php foreach ($categorys as $category) { ?>
				<span class="fid" data-fid="<?php echo $category['id'] ?>"><?php echo htmlspecialchars_decode($category['name']); ?></span>
				<?php } ?>
			</div>
			<div class="list list-2">
				<div class="li">
					<span>权重：</span>
					<input type="text" class="num" name="weight" min="0" max="999" value="0" required lay-verify="required|number" autocomplete="off">
				</div>
				<div class="li">
					私有：
					<input type="checkbox" lay-skin="switch" lay-text="是|否" name="property" value="1">
				</div>
			</div>
			<div class="list">
				<textarea name="description" id="description" placeholder="请输入站点描述（选填）"></textarea>
			</div>
			<div class="list">
				<button lay-submit lay-filter="add_link">添加</button>
			</div>
		</form>
	</div>
	<!--添加链接 E-->

	<!--修改链接 S-->
	<div class="addsite-main" id="editsiteBox">
		<div class="title">修改链接</div>
		<form class="layui-form list-w" lay-filter="editsite">
			<input type="hidden" name="id" id="id" value="" required lay-verify="required" />
			<div class="list">
				<span class="icon"><i class="iconfont icon-charulianjie"></i></span>
				<input type="text" class="text" name="url" id="url" required lay-verify="required|url" placeholder="请输入完整的网址链接" autocomplete="off">
			</div>
			<div class="list">
				<span class="icon"><i class="iconfont icon-charulianjie"></i></span>
				<input type="text" class="text" name="url_standby" id="url_standby" placeholder="请输入备用链接，如果没有，请留空" autocomplete="off">
			</div>
			<div class="list">
				<span class="icon"><i class="iconfont icon-bianji"></i></span>
				<input type="text" class="text" name="title" id="title" required lay-verify="required" placeholder="请输入标题" autocomplete="off">
			</div>
			<div class="list type">
				<input type="hidden" name="fid" id="fid" value="" required lay-verify="required" />
				<?php foreach ($categorys as $category) { ?>
				<span class="fid editfid-<?php echo $category['id'] ?>" data-fid="<?php echo $category['id'] ?>"><?php echo htmlspecialchars_decode($category['name']); ?></span>
				<?php } ?>
			</div>
			<div class="list list-2">
				<div class="li">
					<span>权重：</span>
					<input type="text" class="num" name="weight" min="0" max="999" value="0" required lay-verify="required|number" autocomplete="off">
				</div>
				<div class="li">
					私有：
					<input type="checkbox" lay-skin="switch" lay-text="是|否" name="property" value="1">
				</div>
			</div>
			<div class="list">
				<textarea name="description" id="description" placeholder="请输入站点描述（选填）"></textarea>
			</div>
			<div class="list">
				<button lay-submit lay-filter="edit_link">修改</button>
			</div>
		</form>
	</div>
	<!--修改链接 E-->

	<!--添加分类 S-->
	<div class="addsite-main" id="addFidBox">
		<div class="title">添加分类</div>
		<form class="layui-form list-w" lay-filter="addfid">
			<div class="list">
				<span class="icon"><i class="iconfont icon-bianji"></i></span>
				<input type="text" class="text" name="name" id="name" required lay-verify="required" placeholder="请输入分类名称" autocomplete="off">
			</div>
			<div class="list">
				<span class="icon"><i class="iconfont icon-shezhi1"></i></span>
				<input type="text" class="text" name="font_icon" id="font_icon" required placeholder="请输入或选择分类图标" autocomplete="off">
			</div>
			<div class="list list-2">
				<div class="li">
					<span>权重：</span>
					<input type="text" class="num" name="weight" min="0" max="999" value="0" required lay-verify="required|number" autocomplete="off">
				</div>
				<div class="li">
					私有：
					<input type="checkbox" lay-skin="switch" lay-text="是|否" name="property" value="1">
				</div>
			</div>
			<div class="list">
				<textarea name="description" id="description" placeholder="请输入分类描述（选填）"></textarea>
			</div>
			<div class="list">
				<button lay-submit lay-filter="add_fid">添加</button>
			</div>
		</form>
	</div>
	<!--添加分类 E-->

	<!--修改分类 S-->
	<div class="addsite-main" id="editFidBox">
		<div class="title">修改分类</div>
		<form class="layui-form list-w" lay-filter="editfid">
			<input type="hidden" name="id" id="id" value="" required lay-verify="required" />
			<div class="list">
				<span class="icon"><i class="iconfont icon-bianji"></i></span>
				<input type="text" class="text" name="name" id="name" required lay-verify="required" placeholder="请输入分类名称" autocomplete="off">
			</div>
			<div class="list">
				<span class="icon"><i class="iconfont icon-shezhi1"></i></span>
				<input type="text" class="text" name="font_icon" id="font_icon" required placeholder="请输入或选择分类图标" autocomplete="off">
			</div>
			<div class="list list-2">
				<div class="li">
					<span>权重：</span>
					<input type="text" class="num" name="weight" min="0" max="999" value="0" required lay-verify="required|number" autocomplete="off">
				</div>
				<div class="li">
					私有：
					<input type="checkbox" lay-skin="switch" lay-text="是|否" name="property" value="1">
				</div>
			</div>
			<div class="list">
				<textarea name="description" id="description" placeholder="请输入分类描述（选填）"></textarea>
			</div>
			<div class="list">
				<button lay-submit lay-filter="edit_fid">修改</button>
			</div>
		</form>
	</div>
	<!--修改分类 E-->

	<!--JS-->
	<script src="<?php echo $libs?>/jquery/jquery-3.6.0.min.js" type="text/javascript" charset="utf-8"></script>
	<script src="<?php echo $libs?>/Layui/v2.6.8/layui.js" type="text/javascript" charset="utf-8"></script>
	<script src="<?php echo $Theme?>/js/clipboard.min.js" type="text/javascript" charset="utf-8"></script>
	<script>
		var u = '<?php echo $u?>';
		var themeName = '<?php echo str_replace("./templates/", "", $Theme); ?>';
	</script>
	<script src="<?php echo $Theme?>/js/common.js?v=<?php echo $version; ?>.2" type="text/javascript" charset="utf-8"></script>
	<?php if( $is_login ) { ?>
	<script src="<?php echo $Theme?>/js/admin.js?v=<?php echo $version; ?>.1" type="text/javascript" charset="utf-8"></script>
	<?php } ?>
</body>
</html>
