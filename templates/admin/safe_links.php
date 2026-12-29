<?php
if(empty($libs) || empty($udb)){ exit('<h3>非法请求</h3>'); }
if($udb->get("user","Level",["User"=>$u]) != 999){
    $msg = '<p>您没有权限访问安全链接设置（仅管理员可用）。</p>';
    require('./templates/admin/403.php');
    exit();
}
include_once('header.php'); ?>
<?php include_once('left.php'); ?>
<?php
$safeCfg = get_safe_link_config();
$safeSameHost  = $safeCfg['safe_same_host'];
$safeSubdomain = $safeCfg['safe_subdomains'];
$safeUrlRules  = $safeCfg['safe_url_rules'];
$hostInfo      = get_site_host_info();
$curHost       = $hostInfo['host'] ?: ($_SERVER['HTTP_HOST'] ?? 'localhost');
$curRootDomain = $hostInfo['root_domain'];
$curUrlz       = (string)getconfig('urlz', 'on');
$urlzMap = [
    'on'         => '直连模式',
    '302'        => '重定向',
    'Privacy'    => '隐私保护',
    'Transition' => '过度页面',
    'Detail'     => '详情页面'
];
$curUrlzName = $urlzMap[$curUrlz] ?? $curUrlz;
?>
<div class="layui-body">
  <div class="layui-row content-body" style="padding: 15px 20px;">
    <div class="layui-col-lg8 layui-col-md10">
      <fieldset class="layui-elem-field layui-field-title" style="margin-top: 10px;">
        <legend>安全链接设置（免过渡页直连白名单）</legend>
      </fieldset>

      <blockquote class="layui-elem-quote" style="border-left-color: #1E9FFF;">
        命中以下规则的导航链接将<strong>直接跳转访问</strong>，跳过过渡页面、详情页或中转重定向（若链接配置了备用链接则仍按原方式展示备用入口）。
        <div style="margin-top:6px;color:#666;font-size:13px;">
          当前站点跳转方式：<strong><?php echo htmlspecialchars($curUrlzName, ENT_QUOTES, 'UTF-8'); ?></strong>
          &nbsp;|&nbsp; 当前识别主网址：<code><?php echo htmlspecialchars($curHost, ENT_QUOTES, 'UTF-8'); ?></code>
          <?php if($curRootDomain !== ''){ ?>
          &nbsp;|&nbsp; 识别主域：<code>*.<?php echo htmlspecialchars($curRootDomain, ENT_QUOTES, 'UTF-8'); ?></code>
          <?php } ?>
        </div>
      </blockquote>

      <blockquote class="layui-elem-quote" style="border-left-color: #FFB800; background: #fffbf2; margin-bottom: 18px;">
        <strong>安全提示：</strong>命中安全链接规则的网址将<strong>直接跳转并跳过过渡页、详情页与隐私保护页（Referrer 隔离）</strong>。<strong>规则越宽泛，隐私保护越弱</strong>——请仅对您完全信任的本站、子域名或内部地址放行，避免添加过于宽泛的第三方域名通配符。
      </blockquote>

      <form class="layui-form layui-form-pane" action="" id="safeLinksForm">
        <div class="layui-form-item" pane>
          <label class="layui-form-label" style="width:140px;">本站地址直连</label>
          <div class="layui-input-block" style="margin-left:140px;padding-left:10px;">
            <input type="checkbox" name="safe_same_host" value="on" lay-skin="switch" lay-text="开启|关闭" <?php echo $safeSameHost === 'on' ? 'checked' : ''; ?>>
            <span class="layui-word-aux" style="margin-left:10px;">与当前导航主网址同域名（如 <code>https://<?php echo htmlspecialchars($curHost, ENT_QUOTES, 'UTF-8'); ?>/static/tools/</code>）及站内相对路径直接访问</span>
          </div>
        </div>

        <div class="layui-form-item" pane>
          <label class="layui-form-label" style="width:140px;">本站子域名直连</label>
          <div class="layui-input-block" style="margin-left:140px;padding-left:10px;">
            <input type="checkbox" name="safe_subdomains" value="on" lay-skin="switch" lay-text="开启|关闭" <?php echo $safeSubdomain === 'on' ? 'checked' : ''; ?>>
            <span class="layui-word-aux" style="margin-left:10px;">
              <?php if($curRootDomain !== ''){ ?>
                允许主域下所有子域名（<code>*.<?php echo htmlspecialchars($curRootDomain, ENT_QUOTES, 'UTF-8'); ?></code> 及 <code><?php echo htmlspecialchars($curRootDomain, ENT_QUOTES, 'UTF-8'); ?></code>）直接访问
              <?php }else{ ?>
                当前为 IP 或本地地址，部署到正式域名后将自动识别主域子域名
              <?php } ?>
            </span>
          </div>
        </div>

        <div class="layui-form-item layui-form-text">
          <label class="layui-form-label">自定义安全地址（每行一条，支持通配符 <code>*</code> 与 <code>?</code>）</label>
          <div class="layui-input-block">
            <textarea name="safe_url_rules" id="safe_url_rules" rows="9" placeholder="示例（每行一条，以 # 开头为注释）：&#10;https://hik.win/static/*&#10;https://*.hik.win/*&#10;*.github.com&#10;docs.example.com/guide/*&#10;/static/*" class="layui-textarea" style="font-family:Consolas,Menlo,monospace;line-height:1.6;"><?php echo htmlspecialchars($safeUrlRules, ENT_QUOTES, 'UTF-8'); ?></textarea>
          </div>
        </div>

        <div class="layui-form-item">
          <button class="layui-btn" lay-submit lay-filter="save_safe_links">保存设置</button>
          <a href="./index.php?c=admin&page=edit_homepage&u=<?php echo urlencode($u); ?>#tab=2" class="layui-btn layui-btn-primary">前往跳转方式设置</a>
        </div>
      </form>

      <fieldset class="layui-elem-field layui-field-title" style="margin-top: 28px;">
        <legend>规则在线测试（无需先保存，实时按当前表单配置检测）</legend>
      </fieldset>

      <div class="layui-card" style="border:1px solid #eee;">
        <div class="layui-card-body">
          <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
            <input type="text" id="testSafeUrl" class="layui-input" style="flex:1;min-width:240px;" placeholder="输入完整链接测试，例如：https://<?php echo htmlspecialchars($curHost, ENT_QUOTES, 'UTF-8'); ?>/static/tools/">
            <button type="button" class="layui-btn layui-btn-normal" id="btnTestSafeUrl">立即测试</button>
          </div>
          <div id="testSafeResult" style="margin-top:12px;display:none;padding:10px 14px;border-radius:4px;font-size:13px;"></div>
        </div>
      </div>

      <fieldset class="layui-elem-field layui-field-title" style="margin-top: 28px;">
        <legend>通配符规则写法说明</legend>
      </fieldset>

      <div class="layui-card" style="border:1px solid #eee;">
        <div class="layui-card-body" style="color:#555;line-height:1.85;font-size:13px;">
          <p><strong>1. 完整 URL 规则</strong>：如 <code>https://hik.win/static/*</code>、<code>https://*.hik.win/*</code>，严格匹配协议、域名与路径。</p>
          <p><strong>2. 无协议地址规则</strong>：如 <code>hik.win/static/*</code>、<code>*.example.com/docs/*</code>，同时匹配 <code>http://</code> 与 <code>https://</code>。</p>
          <p><strong>3. 纯域名规则</strong>：如 <code>*.hik.win</code>、<code>github.com</code>，匹配该域名下的任意路径。</p>
          <p><strong>4. 站内路径规则</strong>：如 <code>/static/*</code>、<code>/txt/*</code>，匹配本站对应路径。</p>
          <p style="margin-bottom:0;color:#888;">提示：<code>*</code> 匹配任意数量字符（含 0 个），<code>?</code> 匹配单个任意字符；以 <code>#</code> 开头的行为注释，最多支持 200 条规则。</p>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include_once('footer.php'); ?>
<script>
layui.use(['form', 'layer'], function(){
    var form = layui.form,
        layer = layui.layer,
        $ = layui.$;

    function getFormPayload(){
        return {
            safe_same_host: $('input[name="safe_same_host"]').is(':checked') ? 'on' : 'off',
            safe_subdomains: $('input[name="safe_subdomains"]').is(':checked') ? 'on' : 'off',
            safe_url_rules: $('#safe_url_rules').val()
        };
    }

    form.on('submit(save_safe_links)', function(){
        var loadIdx = layer.load(2);
        $.post('./index.php?c=api&method=edit_safe_links&u=' + u, getFormPayload(), function(res){
            layer.close(loadIdx);
            if(res.code == 0){
                layer.msg(res.msg || '保存成功', {icon: 1});
            }else{
                layer.msg(res.msg || '保存失败', {icon: 5});
            }
        }).fail(function(){
            layer.close(loadIdx);
            layer.msg('请求失败，请重试', {icon: 5});
        });
        return false;
    });

    function runSafeTest(){
        var url = $.trim($('#testSafeUrl').val());
        if(!url){
            layer.msg('请先输入要测试的链接地址', {icon: 0});
            return;
        }
        var payload = getFormPayload();
        payload.test_url = url;
        var loadIdx = layer.load(2);
        $.post('./index.php?c=api&method=test_safe_link&u=' + u, payload, function(res){
            layer.close(loadIdx);
            var $box = $('#testSafeResult');
            if(res.code == 0){
                if(res.safe){
                    $box.css({background:'#f0f9eb', border:'1px solid #c2e7b0', color:'#2e7d32'})
                        .html('<strong>✅ 安全链接（直接跳转）</strong>：' + $('<div>').text(res.reason).html() + (res.rule ? ' &nbsp;[匹配项：<code>' + $('<div>').text(res.rule).html() + '</code>]' : ''))
                        .show();
                }else{
                    $box.css({background:'#fdf6ec', border:'1px solid #f5dab1', color:'#b26a00'})
                        .html('<strong>ℹ️ 普通链接（按跳转方式处理）</strong>：' + $('<div>').text(res.reason).html())
                        .show();
                }
            }else{
                layer.msg(res.msg || '测试失败', {icon: 5});
            }
        }).fail(function(){
            layer.close(loadIdx);
            layer.msg('测试请求失败', {icon: 5});
        });
    }

    $('#btnTestSafeUrl').on('click', runSafeTest);
    $('#testSafeUrl').on('keydown', function(e){
        if(e.key === 'Enter'){
            e.preventDefault();
            runSafeTest();
        }
    });
});
</script>
