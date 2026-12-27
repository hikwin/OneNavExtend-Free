<?php include_once('header.php'); ?>
<?php include_once('left.php'); ?>
<?php
$rewrite = (string)getconfig('rewrite', 'off');
if ($rewrite !== 'on') { $rewrite = 'off'; }
$rules = get_rewrite_rules();
$curRule = (string)getconfig('rewrite_rule', 'site_slash');
if (!isset($rules[$curRule])) { $curRule = 'site_slash'; }
$curUrlz = (string)getconfig('urlz', 'on');
$urlzMap = [
    'on' => '直连模式',
    '302' => '重定向',
    'Privacy' => '隐私保护',
    'Transition' => '过度页面',
    'Detail' => '详情页面'
];
$curUrlzName = $urlzMap[$curUrlz] ?? $curUrlz;
$needUrlzTip = ($curUrlz !== 'Transition' && $curUrlz !== 'Detail');
?>
<div class="layui-body">
  <div class="layui-row content-body" style="padding: 15px 20px;">
    <div class="layui-col-lg8 layui-col-md10">
      <fieldset class="layui-elem-field layui-field-title" style="margin-top: 10px;">
        <legend>伪静态设置</legend>
      </fieldset>

      <blockquote class="layui-elem-quote" id="rewriteWarn" style="border-left-color: #FFB800; <?php echo ($rewrite === 'on' && $needUrlzTip) ? '' : 'display:none;'; ?>">
        <strong>温馨提醒：</strong>您当前的跳转方式为 <strong>「<?php echo htmlspecialchars($curUrlzName, ENT_QUOTES, 'UTF-8'); ?>」</strong>。开启伪静态后，请前往
        <a href="./index.php?c=admin&page=edit_homepage&u=<?php echo urlencode($u); ?>#tab=2" style="color:#1E9FFF;text-decoration:underline;">站点设置 → 功能配置</a>
        将跳转方式改为 <strong>「过度页面」</strong> 或 <strong>「详情页面」</strong>，以正常展示 <code>.html</code> 跳转页面。
      </blockquote>

      <form class="layui-form layui-form-pane" action="">
        <div class="layui-form-item">
          <label class="layui-form-label">伪静态开关</label>
          <div class="layui-input-inline">
            <select id="rewrite" name="rewrite" lay-filter="rewriteSwitch">
              <option value="off" <?php echo $rewrite === 'off' ? 'selected' : ''; ?>>关闭</option>
              <option value="on" <?php echo $rewrite === 'on' ? 'selected' : ''; ?>>开启</option>
            </select>
          </div>
          <div class="layui-form-mid layui-word-aux">开启前请先确认 Web 服务器（Nginx / Apache）已配置下方伪静态规则</div>
        </div>

        <div class="layui-form-item">
          <label class="layui-form-label">URL 规则</label>
          <div class="layui-input-inline" style="width: 240px;">
            <select id="rewrite_rule" name="rewrite_rule" lay-filter="rewriteRule">
              <?php foreach ($rules as $key => $item) { ?>
              <option value="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $curRule === $key ? 'selected' : ''; ?>><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></option>
              <?php } ?>
            </select>
          </div>
          <div class="layui-form-mid layui-word-aux" id="rulePreview">多用户格式：<code>/<?php echo htmlspecialchars($rules[$curRule]['multi'], ENT_QUOTES, 'UTF-8'); ?></code></div>
        </div>

        <div class="layui-form-item">
          <label class="layui-form-label">当前跳转</label>
          <div class="layui-input-inline" id="curUrlzWrap">
            <input type="text" value="<?php echo htmlspecialchars($curUrlzName, ENT_QUOTES, 'UTF-8'); ?>" readonly class="layui-input" style="background:#f9f9f9;cursor:<?php echo $needUrlzTip ? 'help' : 'default'; ?>;color:<?php echo $needUrlzTip ? '#FF5722' : '#009688'; ?>;<?php echo $needUrlzTip ? 'border-color:#FF5722;' : ''; ?>">
          </div>
          <div class="layui-form-mid layui-word-aux">
            <a href="./index.php?c=admin&page=edit_homepage&u=<?php echo urlencode($u); ?>#tab=2" style="color:#1E9FFF;">前往修改跳转方式</a>
          </div>
        </div>

        <div class="layui-form-item">
          <button class="layui-btn" lay-submit lay-filter="save_rewrite">保存设置</button>
        </div>
      </form>

      <fieldset class="layui-elem-field layui-field-title" style="margin-top: 28px;">
        <legend>服务器伪静态规则（随上方 URL 规则自动联动）</legend>
      </fieldset>

      <div class="layui-card" style="border:1px solid #eee;">
        <div class="layui-card-header" style="display:flex;justify-content:space-between;align-items:center;">
          <span>Nginx 伪静态规则（宝塔面板可直接粘贴到“伪静态”中）</span>
          <button type="button" class="layui-btn layui-btn-xs layui-btn-normal copy-rule" data-target="nginxRule">复制规则</button>
        </div>
        <div class="layui-card-body">
          <pre id="nginxRule" style="background:#f8f8f8;padding:12px;border-radius:4px;overflow:auto;margin:0;font-family:Consolas,Menlo,monospace;"><?php echo htmlspecialchars($rules[$curRule]['nginx'], ENT_QUOTES, 'UTF-8'); ?></pre>
        </div>
      </div>

      <div class="layui-card" style="border:1px solid #eee;margin-top:15px;">
        <div class="layui-card-header" style="display:flex;justify-content:space-between;align-items:center;">
          <span>Apache 伪静态规则（已全部预置在根目录 <code>.htaccess</code>，切换即生效）</span>
          <button type="button" class="layui-btn layui-btn-xs layui-btn-normal copy-rule" data-target="apacheRule">复制规则</button>
        </div>
        <div class="layui-card-body">
          <pre id="apacheRule" style="background:#f8f8f8;padding:12px;border-radius:4px;overflow:auto;margin:0;font-family:Consolas,Menlo,monospace;"><?php echo htmlspecialchars($rules[$curRule]['apache'], ENT_QUOTES, 'UTF-8'); ?></pre>
        </div>
      </div>

      <blockquote class="layui-elem-quote layui-quote-nm" style="margin-top:15px;color:#666;">
        提示：开启或修改伪静态规则后，若使用了站点地图，建议前往「站点设置 → 功能配置」重新生成 <code>sitemap.xml</code>，站点地图将自动切换为最新的 <code>.html</code> 地址。
      </blockquote>
    </div>
  </div>
</div>
<?php include_once('footer.php'); ?>
<script>
layui.use(['form', 'layer'], function(){
    var form = layui.form,
        layer = layui.layer,
        $ = layui.$;
    var needUrlzTip = <?php echo $needUrlzTip ? 'true' : 'false'; ?>;
    var curUrlzName = <?php echo json_encode($curUrlzName, JSON_UNESCAPED_UNICODE); ?>;
    var rulesMap = <?php echo json_encode($rules, JSON_UNESCAPED_UNICODE); ?>;

    form.on('select(rewriteSwitch)', function(data){
        $('#rewriteWarn').toggle(data.value === 'on' && needUrlzTip);
    });

    form.on('select(rewriteRule)', function(data){
        var r = rulesMap[data.value];
        if(r){
            $('#nginxRule').text(r.nginx);
            $('#apacheRule').text(r.apache);
            $('#rulePreview').html('多用户格式：<code>/' + r.multi + '</code>');
        }
    });

    var tipIdx = null;
    $('#curUrlzWrap').on('mouseenter', function(){
        if(!needUrlzTip){ return; }
        tipIdx = layer.tips('当前为「' + curUrlzName + '」，开启伪静态建议改为「过度页面」或「详情页面」，否则无法展示 .html 跳转页', this, {
            tips: [1, '#FF5722'],
            time: 0
        });
    }).on('mouseleave', function(){
        if(tipIdx !== null){
            layer.close(tipIdx);
            tipIdx = null;
        }
    });

    form.on('submit(save_rewrite)', function(data){
        var loadIdx = layer.load(2);
        $.post('./index.php?c=api&method=edit_rewrite&u=' + u, data.field, function(res){
            layer.close(loadIdx);
            if(res.code == 0){
                if(data.field.rewrite === 'on' && needUrlzTip){
                    $('#rewriteWarn').show();
                    layer.alert('伪静态已开启！<br><br>检测到当前跳转方式为「' + curUrlzName + '」，建议前往「站点设置 → 功能配置」将跳转方式修改为 <b>过度页面</b> 或 <b>详情页面</b>。', {
                        icon: 0,
                        title: '保存成功 - 温馨提醒',
                        btn: ['前往站点设置', '我知道了']
                    }, function(idx){
                        layer.close(idx);
                        window.location.href = './index.php?c=admin&page=edit_homepage&u=' + u + '#tab=2';
                    });
                }else{
                    layer.msg('保存成功', {icon: 1});
                }
            }else{
                layer.msg(res.msg || '保存失败', {icon: 5});
            }
        }).fail(function(){
            layer.close(loadIdx);
            layer.msg('请求失败，请重试', {icon: 5});
        });
        return false;
    });

    $('.copy-rule').on('click', function(){
        var text = document.getElementById($(this).data('target')).textContent;
        if(navigator.clipboard && navigator.clipboard.writeText){
            navigator.clipboard.writeText(text).then(function(){
                layer.msg('已复制到剪贴板', {icon: 1, time: 1200});
            });
        }else{
            var ta = document.createElement('textarea');
            ta.value = text;
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            document.body.removeChild(ta);
            layer.msg('已复制到剪贴板', {icon: 1, time: 1200});
        }
    });
});
</script>
