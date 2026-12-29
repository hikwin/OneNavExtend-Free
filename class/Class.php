<?php

//获取Base64的文件大小
function GetFileSize($Base64){
    $img_len = strlen($Base64);
    $file_size = $img_len - ($img_len/8)*2;
    $file_size = number_format(($file_size/1024),2);
    return $file_size;
}

//检查目录是否存在,不存在则创建!失败返回假
function Check_Path($Path){
    if(!is_dir($Path)){
        return mkdir($Path,0755,true);
    }else{
        return true;
    }
}


//循环目录下的所有文件
function delFileUnderDir( $Path ){
    if ( $handle = opendir( "$Path" ) ) {
        while ( false !== ( $item = readdir( $handle ) ) ) {
            if ( $item != "." && $item != ".." ) {
                if(is_dir( "$Path/$item")) {
                    delFileUnderDir( "$Path/$item");
                }else{
                    unlink("$Path/$item");
                }
            }
        }
    closedir( $handle );
    }
}

//插入分类(导入db3)
function insert_categorys($name,$data,$all){
    global $db;
    $id = $db->get('on_categorys','id',[ 'name' =>  $name ]);
    if(!empty($id)){ return $id; } //存在则直接返回
    if(!empty($db->get('on_categorys','id',[ 'id' =>  $data['id'] ]))){
        unset($data['id']); //id冲突是导入分类使用新id
    }
    
    //不保留属性
    if(!$all){  
        $data['add_time'] = time();
        $data['up_time'] = null;
        $data['weight'] = 0;
    }
    //图标处理
    if(!empty($data['Icon'])){
        //扩展版
    }elseif(!empty($data['font_icon'])){ //小z新版
        $data['Icon'] = str_replace("fa ","",$data['font_icon']); 
    }elseif(preg_match('/<i class="fa (.+)"><\/i>/i',$data['name'],$matches) != 0){
        $data['Icon'] = $matches[1]; //古老的..
    }
    
    //防XSS处理
    $data['name'] = htmlspecialchars($data['name'],ENT_QUOTES);
    $data['description'] = htmlspecialchars($data['description'],ENT_QUOTES);
    $data['Icon'] = htmlspecialchars($data['Icon'],ENT_QUOTES);
    
    //父分类处理(兼容没有二级分类前的版本)
    $data['fid'] = empty($data['fid']) ? 0 : intval($data['fid']);
    
    //插入数据库
    $db->insert("on_categorys",$data);
    $id = $db->id();
    if(!empty($id)){ return $id; }else{ return 0;}
}

//获取URL状态码
function get_http_code($url) { 
        $curl = curl_init(); 
        curl_setopt($curl, CURLOPT_URL, $url); //设置URL 
        curl_setopt($curl, CURLOPT_HEADER, 1); //获取Header 
        curl_setopt($curl, CURLOPT_NOBODY, true); //Body就不要了吧，我们只是需要Head 
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1); //数据存到成字符串吧，别给我直接输出到屏幕了 
        curl_setopt($curl, CURLOPT_TIMEOUT, 10);
        curl_setopt($curl, CURLOPT_FOLLOWLOCATION, true); // 跟随重定向
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false); // 忽略SSL验证
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false); // 忽略SSL验证
        // 使用更真实的User-Agent，模拟真实浏览器
        $userAgents = [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/119.0.0.0 Safari/537.36',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:109.0) Gecko/20100101 Firefox/121.0',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Safari/605.1.15'
        ];
        $randomUA = $userAgents[array_rand($userAgents)];
        curl_setopt($curl, CURLOPT_USERAGENT, $randomUA);
        
        // 添加更多浏览器特征
        curl_setopt($curl, CURLOPT_HTTPHEADER, [
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8',
            'Accept-Language: zh-CN,zh;q=0.9,en;q=0.8',
            'Accept-Encoding: gzip, deflate, br',
            'Cache-Control: no-cache',
            'Pragma: no-cache',
            'Sec-Ch-Ua: "Not_A Brand";v="8", "Chromium";v="120", "Google Chrome";v="120"',
            'Sec-Ch-Ua-Mobile: ?0',
            'Sec-Ch-Ua-Platform: "Windows"',
            'Sec-Fetch-Dest: document',
            'Sec-Fetch-Mode: navigate',
            'Sec-Fetch-Site: none',
            'Sec-Fetch-User: ?1',
            'Upgrade-Insecure-Requests: 1'
        ]);
        
        curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 5); // 连接超时
        curl_setopt($curl, CURLOPT_MAXREDIRS, 5); // 最大重定向次数
        
        $data = curl_exec($curl); //开始执行啦～ 
        $return = curl_getinfo($curl, CURLINFO_HTTP_CODE); //我知道HTTPSTAT码哦～ 
        
        // 如果curl执行失败，返回0
        if ($data === false) {
            $return = 0;
        }

        curl_close($curl); //用完记得关掉他 
        return $return; 
    }

//取主表配置
function UGet($Name){ global $udb; return $udb->get("config","Value",["Name"=>$Name]); }
//订阅验证
function is_subscribe($Bool = false){
    // 为了支持检测功能，暂时总是返回true
    // 如果需要恢复订阅验证，请取消下面的注释并注释掉return true
    return true;
    
    /*
    global $udb;$msg = '';
    $subscribe = unserialize($udb->get("config","Value",["Name"=>'s_subscribe']));
    $data['host'] = $_SERVER['HTTP_HOST']; //当前域名
    if ( preg_match('/(.+)\.(.+\..+)/i',$_SERVER["HTTP_HOST"],$HOST) ){$data['host'] = $HOST[2];} //取根域名
    if ( empty( $subscribe['order_id']) ){ //单号为空
        $msg ='您未订阅,请先订阅在使用';
    }elseif(!strstr( $subscribe['domain'] , $data['host'] ) && !strstr( $subscribe['host'] , $data['host'] ) ){
        $msg = "您的订阅不支持当前域名 >> ".$_SERVER['HTTP_HOST'];
    }elseif(time() > intval($subscribe['end_time'])){
        $msg ='您的订阅已过期'.$subscribe['end_time'];
    }
    if ($Bool){
        return empty($msg);
    }else{
        if(empty($msg)){
            return true;
        }else{
            msg(-1255,$msg);
        }
    }
    */
}

function ccurl($url,$overtime = 3){
    try {
        $curl  =  curl_init ( $url ) ; //初始化
        curl_setopt($curl, CURLOPT_TIMEOUT, $overtime ); //超时
        curl_setopt($curl, CURLOPT_FAILONERROR, true);
        curl_setopt($curl, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
        $Res["content"] = curl_exec   ( $curl ) ;
        $Res["code"] = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close  ( $curl ) ;
        
    } catch (\Throwable $th) {
        return false; 
    }
    return $Res;
}
//删除指定目录下N分钟前的文件!
function delfile($dir,$minute){
    
    //如果目录为空则返回!
    if(!is_dir($dir) || empty($minute) ){return;}
    //查找扩展名为html和db3的文件!
    $files = glob($dir.'/'.'*.{html,db3}',GLOB_BRACE);
    $time  = time();
    //var_dump($files);
    
    foreach ($files as $file){
        if (is_file($file) && basename($file) != 'index.html'){
          if ($time - filemtime($file) >= $minute * 60) {
            unlink($file);
          }
        }
    }
}
//验证邮箱
function checkEmail($email){
    $pregEmail = "/([a-z0-9]*[-_\.]?[a-z0-9]+)*@([a-z0-9]*[-_]?[a-z0-9]+)+[\.][a-z]{2,3}([\.][a-z]{2})?/i";
    return preg_match($pregEmail, $email);
}
//写入登陆日志
function WriteloginLog($name,$pass,$ip,$date,$dbname,$value){
$db = new Medoo\Medoo([
    'database_type' => 'sqlite',
    'database_file' => './data/login.log.db3'
]);
$data = $db->query("select * from sqlite_master where name = 'loginlog'")->fetchAll();
    if (count($data)==0){ 
    $db->query('CREATE TABLE "main"."loginlog" ("name" TEXT,"pass" TEXT,"ip" TEXT,"date" TEXT,"db" TEXT,"value" TEXT);');
    }
$db->insert('loginlog',['name'=> $name ,'pass'=> $pass,'ip'=> $ip,'date'=> $date,'db'=> $dbname.'.db3','value'=>$value]);
}
//获取首页地址
function getindexurl(){
    $http_type = ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] == 'https')) ? 'https://' :'http://';
    $HOST = $http_type.$_SERVER['HTTP_HOST'].$_SERVER['PHP_SELF'];
    return($HOST);
}
//写入登陆限制
function Writeloginlimit($name,$value){
$db = new Medoo\Medoo([
    'database_type' => 'sqlite',
    'database_file' => './data/login.log.db3'
]);
$data = $db->query("select * from sqlite_master where name = 'loginlimit'")->fetchAll();
if (count($data)==0){ $db->query('CREATE TABLE "main"."loginlog" ("name" TEXT,"value" TEXT);');}

$count = $db->count('loginlimit',[ 'name' => $name]);
if ($count){
    $db->update('loginlimit',['value' => $value],['name' => $name]);
}else{
    $db->insert('loginlimit',['name'=> $name ,'value'=> $value]);
}
}
//获取当前站点主机名、端口与根域名（用于安全链接直连判定）
function get_site_host_info(){
    static $cached = null;
    if($cached !== null){ return $cached; }
    $isHttps = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
    $defaultPort = $isHttps ? 443 : 80;
    $rawHost = strtolower(trim((string)($_SERVER['HTTP_HOST'] ?? '')));
    $host = $rawHost;
    $port = $defaultPort;
    if(strpos($host, '[') === 0){
        // IPv6 host, e.g. [::1]:8088
        if(preg_match('#^\[([^\]]+)\](?::(\d+))?$#', $rawHost, $m)){
            $host = $m[1];
            if(!empty($m[2])){ $port = intval($m[2]); }
        }else{
            $host = trim($host, '[]');
        }
    }elseif(strpos($host, ':') !== false){
        list($hPart, $pPart) = explode(':', $host, 2);
        $host = $hPart;
        if(ctype_digit($pPart) && intval($pPart) > 0 && intval($pPart) <= 65535){
            $port = intval($pPart);
        }
    }
    $host = rtrim($host, '.');
    if($host !== '' && !filter_var($host, FILTER_VALIDATE_IP) && !preg_match('/^[a-z0-9.-]{1,253}$/', $host)){
        $host = '';
    }
    $rootDomain = '';
    if($host !== '' && $host !== 'localhost' && !filter_var($host, FILTER_VALIDATE_IP) && strpos($host, '.') !== false){
        $parts = explode('.', $host);
        $cnt = count($parts);
        if($cnt >= 2){
            $lastTwo = $parts[$cnt - 2] . '.' . $parts[$cnt - 1];
            $multiTlds = [
                'com.cn','net.cn','org.cn','gov.cn','edu.cn','ac.cn',
                'co.uk','org.uk','ac.uk','gov.uk',
                'com.hk','edu.hk','org.hk','com.tw','edu.tw','org.tw',
                'co.jp','ne.jp','or.jp','com.au','net.au','org.au',
                'co.kr','com.sg','com.my','com.br','com.mx','co.nz','co.in'
            ];
            if($cnt >= 3 && in_array($lastTwo, $multiTlds, true)){
                $rootDomain = $parts[$cnt - 3] . '.' . $lastTwo;
            }else{
                $rootDomain = $lastTwo;
            }
        }
    }
    $cached = ['host' => $host, 'port' => $port, 'root_domain' => $rootDomain];
    return $cached;
}

// 将通配符规则（* / ?）安全转换为正则（防 ReDoS + 可限制主机边界）
function safe_wildcard_to_regex($pattern, $hostOnly = false){
    $pattern = preg_replace('/\*+/', '*', (string)$pattern);
    if(strlen($pattern) > 512 || substr_count($pattern, '*') > 10){
        return null;
    }
    $quoted = preg_quote($pattern, '#');
    if($hostOnly){
        // 主机名通配符禁止跨越 / ? # @ : 边界，防止 https://*.hik.win/* 误匹配 https://evil.com/?a=.hik.win/b
        $regex = str_replace(['\\*', '\\?'], ['[^/?#@:]*', '[^/?#@:]'], $quoted);
    }else{
        $regex = str_replace(['\\*', '\\?'], ['.*', '.'], $quoted);
    }
    return '#^' . $regex . '$#i';
}

// 预解析并预编译安全链接规则（含纯域名 O(1) 哈希表、相对路径规则表、分段 URL 规则表）
function compile_safe_link_rules($rulesRaw){
    $compiled = [
        'exact_hosts' => [],
        'rel_rules'   => [],
        'url_rules'   => []
    ];
    $rulesRaw = (string)$rulesRaw;
    if($rulesRaw === ''){ return $compiled; }

    $count = 0;
    foreach(preg_split('/\r\n|\r|\n/', $rulesRaw) as $line){
        $rule = trim($line);
        if($rule === '' || strpos($rule, '#') === 0){ continue; }
        $count++;
        if($count > 200){ break; }
        if(strlen($rule) > 512 || preg_match('/[\x00-\x1f\x7f\\\\]/', $rule)){ continue; }

        // A. 站内相对路径规则（/static/* 或 ./static/*）
        if((strpos($rule, '/') === 0 && strpos($rule, '//') !== 0) || strpos($rule, './') === 0){
            $normRule = strpos($rule, './') === 0 ? substr($rule, 1) : $rule;
            $re = safe_wildcard_to_regex($normRule, false);
            if($re !== null){
                $compiled['rel_rules'][] = ['raw' => $rule, 're' => $re];
            }
            continue;
        }

        // B. 完整 URL 或无协议地址/纯域名规则
        $ruleScheme = '';
        $rest = $rule;
        if(preg_match('#^(https?)://(.*)$#i', $rule, $m)){
            $ruleScheme = strtolower($m[1]);
            $rest = $m[2];
        }elseif(strpos($rule, '//') === 0){
            $rest = substr($rule, 2);
        }
        if($rest === '' || strpos($rest, '@') !== false){ continue; }

        // 拆分 host(:port) 与 /path?query（支持无斜杠直接带 ? 的写法，同时忽略 #fragment）
        $hashPos = strpos($rest, '#');
        if($hashPos !== false){
            $rest = substr($rest, 0, $hashPos);
        }
        $slashPos = strpos($rest, '/');
        $queryPos = strpos($rest, '?');
        // 仅当 ? 后含 = 时才视为无斜杠的查询串（避免把主机单字符通配符如 s?.hik.win 误拆成查询串）
        $isQuerySep = ($queryPos !== false && ($slashPos === false || $queryPos < $slashPos) && strpos($rest, '=', $queryPos) !== false);
        if($slashPos === false && !$isQuerySep){
            $ruleAuthority = $rest;
            $rulePath = '';
        }elseif($slashPos !== false && !$isQuerySep){
            $ruleAuthority = substr($rest, 0, $slashPos);
            $rulePath = substr($rest, $slashPos);
        }else{
            $ruleAuthority = substr($rest, 0, $queryPos);
            $rulePath = '/' . substr($rest, $queryPos);
        }
        if($ruleAuthority === ''){ continue; }

        $ruleHost = $ruleAuthority;
        $rulePort = '';
        if(strpos($ruleAuthority, '[') === 0){
            if(preg_match('#^\[([^\]]+)\](?::([0-9*?]+))?$#', $ruleAuthority, $pm)){
                $ruleHost = strtolower($pm[1]);
                $rulePort = isset($pm[2]) ? $pm[2] : '';
            }else{
                continue;
            }
        }elseif(substr_count($ruleAuthority, ':') === 1){
            list($rh, $rp) = explode(':', $ruleAuthority, 2);
            $ruleHost = strtolower($rh);
            $rulePort = $rp;
        }else{
            $ruleHost = strtolower($ruleHost);
        }
        $ruleHost = rtrim($ruleHost, '.');

        // 禁止纯通配符主机（如 * 或 *.*）放行全网
        if(trim($ruleHost, '*.?') === ''){ continue; }

        $hostHasWild = (strpos($ruleHost, '*') !== false || strpos($ruleHost, '?') !== false);

        // 纯精确域名规则（无协议、无端口、无路径、无通配符）直接进 O(1) 哈希表
        if($ruleScheme === '' && $rulePort === '' && $rulePath === '' && !$hostHasWild){
            if(!isset($compiled['exact_hosts'][$ruleHost])){
                $compiled['exact_hosts'][$ruleHost] = $rule;
            }
            continue;
        }

        $hostRe = null;
        if($hostHasWild){
            $hostRe = safe_wildcard_to_regex($ruleHost, true);
            if($hostRe === null){ continue; }
        }

        $portExact = '';
        $portRe = null;
        if($rulePort !== ''){
            if(strpos($rulePort, '*') !== false || strpos($rulePort, '?') !== false){
                $portRe = safe_wildcard_to_regex($rulePort, true);
                if($portRe === null){ continue; }
            }else{
                $portExact = $rulePort;
            }
        }

        $pathRe = null;
        if($rulePath !== ''){
            $pathRe = safe_wildcard_to_regex($rulePath, false);
            if($pathRe === null){ continue; }
        }

        $compiled['url_rules'][] = [
            'raw'        => $rule,
            'scheme'     => $ruleScheme,
            'host_exact' => $hostHasWild ? '' : $ruleHost,
            'host_re'    => $hostRe,
            'port_exact' => $portExact,
            'port_re'    => $portRe,
            'path_re'    => $pathRe
        ];
    }

    return $compiled;
}

// 读取安全链接配置与预编译规则（请求内静态缓存，支持覆盖值或重置缓存）
function get_safe_link_config($override = null, $reset = false){
    static $cached = null;
    if($reset){ $cached = null; }
    if(is_array($override)){
        $rawRules = (string)($override['safe_url_rules'] ?? '');
        return [
            'safe_same_host'  => (($override['safe_same_host'] ?? 'on') === 'on') ? 'on' : 'off',
            'safe_subdomains' => (($override['safe_subdomains'] ?? 'off') === 'on') ? 'on' : 'off',
            'safe_url_rules'  => $rawRules,
            'compiled'        => compile_safe_link_rules($rawRules)
        ];
    }
    if($cached === null){
        $rawRules = (string)getconfig('safe_url_rules', '');
        $cached = [
            'safe_same_host'  => (string)getconfig('safe_same_host', 'on') === 'off' ? 'off' : 'on',
            'safe_subdomains' => (string)getconfig('safe_subdomains', 'off') === 'on' ? 'on' : 'off',
            'safe_url_rules'  => $rawRules,
            'compiled'        => compile_safe_link_rules($rawRules)
        ];
    }
    return $cached;
}

// 判断链接是否命中安全链接直连规则，返回详细匹配信息
function match_safe_direct_url($url, $overrideConfig = null){
    $url = trim((string)$url);
    if($url === ''){
        return ['safe' => false, 'reason' => '链接为空', 'rule' => ''];
    }
    // 拦截控制字符（防 CRLF 响应头注入）及反斜杠（防 PHP parse_url 与浏览器解析差异绕过如 https://evil.com\@hik.win）
    if(preg_match('/[\x00-\x1f\x7f\\\\]/', $url)){
        return ['safe' => false, 'reason' => '链接包含非法控制字符或反斜杠', 'rule' => ''];
    }
    if(preg_match('/^(javascript|data|vbscript):/i', $url)){
        return ['safe' => false, 'reason' => '不支持的协议', 'rule' => ''];
    }

    $cfg = get_safe_link_config($overrideConfig);
    $compiled = $cfg['compiled'];
    $site = get_site_host_info();

    // 1. 相对路径（如 /static/tools/ 或 ./static/tools/）
    $isRelative = (strpos($url, '/') === 0 && strpos($url, '//') !== 0)
        || strpos($url, './') === 0
        || strpos($url, '../') === 0;
    if($isRelative){
        if(preg_match('#(^|/)\.\.(/|$)#', $url)){
            return ['safe' => false, 'reason' => '相对路径包含上级目录跳转', 'rule' => ''];
        }
        if($cfg['safe_same_host'] === 'on'){
            return ['safe' => true, 'reason' => '命中本站地址（相对路径）', 'rule' => '本站地址直连'];
        }
        $normRel = strpos($url, './') === 0 ? substr($url, 1) : $url;
        foreach($compiled['rel_rules'] as $rr){
            if(preg_match($rr['re'], $normRel)){
                return ['safe' => true, 'reason' => '命中自定义通配符规则', 'rule' => $rr['raw']];
            }
        }
        return ['safe' => false, 'reason' => '未命中安全链接规则', 'rule' => ''];
    }

    // 2. 协议相对 URL（//example.com/...）补全协议
    $parseTarget = strpos($url, '//') === 0 ? 'https:' . $url : $url;
    $parts = @parse_url($parseTarget);
    if(!is_array($parts) || empty($parts['host'])){
        return ['safe' => false, 'reason' => '无法解析的网址格式', 'rule' => ''];
    }
    // 拦截带 user:pass@ 的 URL（防 https://hik.win@evil.com 类权威部分混淆）
    if(isset($parts['user']) || isset($parts['pass'])){
        return ['safe' => false, 'reason' => '包含认证信息的链接不自动视为安全直连', 'rule' => ''];
    }
    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    if($scheme !== 'http' && $scheme !== 'https'){
        return ['safe' => false, 'reason' => '非 HTTP/HTTPS 链接', 'rule' => ''];
    }

    $host = rtrim(strtolower((string)$parts['host']), '.');
    $hostCheck = trim($host, '[]');
    if($host === '' || (!filter_var($hostCheck, FILTER_VALIDATE_IP) && !preg_match('/^[a-z0-9.-]{1,253}$/', $host))){
        return ['safe' => false, 'reason' => '无效的主机名格式', 'rule' => ''];
    }
    $portNum = isset($parts['port']) ? intval($parts['port']) : 0;
    $effectivePort = $portNum > 0 ? $portNum : ($scheme === 'https' ? 443 : 80);
    $actualPortStr = (string)$effectivePort;
    $path = isset($parts['path']) && $parts['path'] !== '' ? $parts['path'] : '/';
    $query = (isset($parts['query']) && $parts['query'] !== '') ? '?' . $parts['query'] : '';
    $pathQuery = $path . $query;

    // 2.1 本站主地址直连（严格校验主机名与端口，避免非常规端口如 :8443 被误判为同主机）
    $samePort = ($effectivePort === intval($site['port']))
        || (in_array($effectivePort, [80, 443], true) && in_array(intval($site['port']), [80, 443], true));
    $isSameSite = ($site['host'] !== '' && $hostCheck === $site['host'] && $samePort);
    if($cfg['safe_same_host'] === 'on' && $isSameSite){
        return ['safe' => true, 'reason' => '命中本站地址（' . $site['host'] . '）', 'rule' => '本站地址直连'];
    }

    // 2.2 本站子域名直连（同样遵循端口隔离，非常规端口需在自定义规则中显式放行）
    if($cfg['safe_subdomains'] === 'on' && $samePort && $site['root_domain'] !== ''){
        $root = $site['root_domain'];
        $suffix = '.' . $root;
        if($hostCheck === $root || (strlen($hostCheck) > strlen($suffix) && substr($hostCheck, -strlen($suffix)) === $suffix)){
            return ['safe' => true, 'reason' => '命中本站子域名（*.' . $root . '）', 'rule' => '本站子域名直连'];
        }
    }

    // 2.3 精确域名规则 O(1) 哈希表命中
    if(isset($compiled['exact_hosts'][$hostCheck])){
        return ['safe' => true, 'reason' => '命中自定义安全域名规则', 'rule' => $compiled['exact_hosts'][$hostCheck]];
    }

    // 2.4 站内路径规则（仅同主机同端口时检查）
    if($isSameSite && !empty($compiled['rel_rules'])){
        foreach($compiled['rel_rules'] as $rr){
            if(preg_match($rr['re'], $pathQuery)){
                return ['safe' => true, 'reason' => '命中本站路径规则', 'rule' => $rr['raw']];
            }
        }
    }

    // 2.5 预编译 URL/通配符规则匹配
    foreach($compiled['url_rules'] as $ur){
        if($ur['scheme'] !== '' && $ur['scheme'] !== $scheme){ continue; }
        if($ur['host_exact'] !== ''){
            if($ur['host_exact'] !== $hostCheck){ continue; }
        }elseif(!preg_match($ur['host_re'], $hostCheck)){
            continue;
        }
        if($ur['port_exact'] !== ''){
            if($ur['port_exact'] !== $actualPortStr){ continue; }
        }elseif($ur['port_re'] !== null && !preg_match($ur['port_re'], $actualPortStr)){
            continue;
        }
        if($ur['path_re'] === null || preg_match($ur['path_re'], $pathQuery)){
            return ['safe' => true, 'reason' => '命中自定义安全地址规则', 'rule' => $ur['raw']];
        }
    }

    return ['safe' => false, 'reason' => '未命中安全链接规则，将按站点跳转方式处理', 'rule' => ''];
}

// 简化判断：是否为安全直连 URL
function is_safe_direct_url($url){
    $res = match_safe_direct_url($url);
    return !empty($res['safe']);
}

//获取URL（请求内缓存 urlz 避免首页渲染 N 条链接触发 N 次 SQLite 查询）
function geturl($link){
    global $u;
    static $urlzCached = null;
    if($urlzCached === null){
        $urlzCached = (string)getconfig('urlz');
    }
    if (empty($link['url_standby']) && ($urlzCached === 'on' || is_safe_direct_url($link['url'] ?? ''))){
        return $link['url'];
    }else{
        return get_click_url($link['id'], $u);
    }
}

//写入配置(如果不存在则创建)
function Writeconfig($name,$value){
global $db;
$count = $db->count('on_config',[ 'name' => $name]);
if ($count){
    $db->update('on_config',['value' => $value],['name' => $name]);
}else{
    $db->insert('on_config',['name'=> $name ,'value'=> $value]);
}}

//写入配置(如果不存在则创建)
function Writeconfigd($db,$table,$name,$value){
$count = $db->count($table,[ 'Name' => $name]);
if ($count){
    $db->update($table,['Value' => $value],['Name' => $name]);
}else{
    $db->insert($table,['Name'=> $name ,'Value'=> $value]);
}}
//获取图标URL
function geticourl($icon,$link){
    if(!empty( $link['iconurl'])){
        if(substr ($link['iconurl'], 0,4) == '<svg'){
            return('data:image/svg+xml;base64,'.base64_encode($link['iconurl']));
        } 
        return($link['iconurl']);
    }elseif (getconfig('LoadIcon') != 'on'){
        global $libs;
        return($libs.'/Other/default.ico');
    }elseif ($icon ==1){
        return('./favicon/index2.php?url='.$link['url']);
    }elseif($icon ==2){
        return('//favicon.rss.ink/v1/'.base64($link['url']));
    }elseif($icon ==4){
        return('//api.15777.cn/get.php?url='.$link['url']);
    }elseif($icon ==5){
        return('//favicon.cccyun.cc/'.$link['url']);
    }elseif($icon ==6){
        return('//api.iowen.cn/favicon/'.parse_url($link['url'])['host'].'.png');
    }elseif($icon ==0){
        return('./index.php?c=ico&text='.$link['title']);
    }else{
        return('./favicon/index2.php?url='.$link['url']);
    }//如果参数错误则使用本地服务器
}
//读取配置 (22/3/2新增一个默认值参数,没找到记录时使用默认值写入并返回默认值)
function getconfig($name,$default =''){
global $db;
$value = $db->get("on_config","value",["name"=>$name]);
if($value =='' && $default !=''){
    $count = $db->count("on_config","value",["name"=>$name]);
    if ($count == 0){
        $value =$default;
        $db->insert('on_config',['name'=> $name ,'value'=> $value]);
    }
}
return ($value);
}
//生成用户登陆接口(22/2/27改为随机生成,不可逆)
function getloginC($user){
return (substr(md5($user.'6Uc2vFoU'.time().rand(5, 15)),0, 6).'_login');
}
//生成图标代码
function geticon($name){
if (substr($name,0, 3) =='lay')
{return('<i class="layui-icon '.$name.'"></i>');}
elseif (substr($name,0, 3) =='fa-')
{return('<i class="fa '.$name.'"></i>');}
else{return($name);}
}
//生成图标代码2
function geticon2($name){
if (substr($name,0, 3) =='lay')
{return('class="layui-icon '.$name.'"');}
elseif (substr($name,0, 3) =='fa-')
{return('class="fa '.$name.'"');}
else{return($name);}
}

//生成图标代码3 刘桐序专用
function geticon3($name){
if (substr($name,0, 3) =='lay')
{return('<i class="layui-icon '.$name.' icon-fw icon-lg mr-2"></i>');}
elseif (substr($name,0, 3) =='fa-')
{return('<i class="fa '.$name.' icon-fw icon-lg mr-2"></i>');}
else{return($name);}
}
//访问控制
function Visit(){
    global $Visit,$udb,$u;
    if($Visit==0 ){
        if($udb->get("user","Level",["User"=>$u]) == 999 && is_login2()){
            //允许管理员账号在登录的情况下正常使用!
            return;
        }
        $msg = "<h3>网站正在进行维护,请稍后再试!</h3>";
        require('./templates/admin/403.php' );
        exit;}
}

//用户名限制
function check_user($value){
if(!preg_match("/^[a-zA-Z0-9]+$/",$value)){
    return false;
}
    return true;
}
//取Get参数并过滤
function Get($str){
return inject_check (strip_tags(@$_GET[$str]));;}
//关键字过滤
function inject_check($str){
$tmp=preg_match('/select|insert|and|or|update|delete|\'|\/\*|\*|\.\.\/|\.\/|union|into|load_file|outfile|dump/i', $str); // 进行过滤

if($tmp){msg(-1000,'您的请求带有不合法参数，已被拦截！');}else{return $str;}}
//获取访客IP
function getIP() { 
    if (getenv('HTTP_CLIENT_IP')) { 
    $ip = getenv('HTTP_CLIENT_IP'); 
  } 
  elseif (getenv('HTTP_X_FORWARDED_FOR')) { 
      $ip = getenv('HTTP_X_FORWARDED_FOR'); 
  } 
      elseif (getenv('HTTP_X_FORWARDED')) { 
      $ip = getenv('HTTP_X_FORWARDED'); 
  } 
    elseif (getenv('HTTP_FORWARDED_FOR')) { 
    $ip = getenv('HTTP_FORWARDED_FOR'); 
  } 
    elseif (getenv('HTTP_FORWARDED')) { 
    $ip = getenv('HTTP_FORWARDED'); 
  } 
  else { 
      $ip = $_SERVER['REMOTE_ADDR']; 
  } 
      return $ip; 
  }
//获取版本号
function get_version(){
    if( file_exists('./initial/version.txt') ) {
        $version = @file_get_contents('./initial/version.txt');
        return $version;
    }
    else{
        $version = 'null';
        return $version;
    }
}

//计算Key2
function Getkey2($user,$pass,$Expire,$Skey,$time){
    $txt = $user.'-'.$pass.'|'.$Expire;
    if($Skey == 1){
        $txt = $txt.'|'.$_SERVER['HTTP_USER_AGENT'];
    }elseif($Skey == 2){
        $txt = $txt.'|'.$_SERVER['HTTP_USER_AGENT'];
        $txt = $txt.'|'.getIP();
    }
    $txt = $txt.'|'.'9VKT9Kwh'.$time;
    $key = md5($txt);
    return $key;
}


//获取到期时间戳,默认30天
function GetExpire2($day =30){
    return time()+($day * 24 * 60 * 60);
}

//为了兼容原版主题..
function is_login(){
    return is_login2();
}

//判断用户是否已经登录2
function is_login2(){
    global $username,$password,$Skey;
    $Ckey= $_COOKIE[$username.'_key2'];
    preg_match('/(.{32})\.(\d+)\.(\d+)/i',$Ckey,$matches);
    $Expire = $matches[2];
    $Ckey = $matches[1];
    $time = $matches[3];
    $keyOK = Getkey2($username,$password,$Expire,$Skey,$time);
    //如果已经成功登录
    if($keyOK === $Ckey ) {
        //Key验证成功,验证到期时间,如果为0说明会话级,直接返回真,否则判断是否到期
        if($Expire !='0'){
            if($Expire>time()){
                return true;
            }else{
                return false;
            }
        }
        return true;
    }else{
        return false;
    }
}

//验证二级密码
function check_Pass2(){
    global $username,$password,$Skey;
    $Ckey= $_COOKIE[$username.'_P2'];
    preg_match('/(.{32})\.(\d+)\.(\d+)/i',$Ckey,$matches);
    $Expire = $matches[2];
    $Ckey = $matches[1];
    $time = $matches[3];
    $keyOK = Getkey2($username,getconfig('Pass2'),$Expire,2,$time);

    //如果已经成功登录
    if($keyOK === $Ckey ) {
        //Key验证成功,验证到期时间,如果为0说明会话级,直接返回真,否则判断是否到期
        if($Expire !='0'){
            if($Expire>time()){
                return true;
            }else{
                return false;
            }
        }
        return true;
    }else{
        return false;
    }
}
//返回JSON信息(常规信息统一规范)
function msg($code,$msg){
    $data = ['code'=>$code,'msg'=>$msg];
    header('Content-Type:application/json; charset=utf-8');
    exit(json_encode($data));
}
//返回JSON信息(自定义信息)
function msgA($data){
    header('Content-Type:application/json; charset=utf-8');
    exit(json_encode($data));
}
function de($t1,$version){
    $t2 = microtime(true);
    echo '<!--Powered by 落幕,QQ:271152681 执行耗时：'.round(($t2-$t1)*1000,3).'ms  '.$version.'-->';
}
//取文本左边 getSubstrRight('请用php取出这段字符串中左边文本','中');
function getSubstrRight($str, $rightStr)
{
    $right = strpos($str, $rightStr);
    return substr($str, 0, $right);
}
//将URL转换为base64编码
function base64($url){
    $urls = parse_url($url);

    //获取请求协议
    $scheme = empty( $urls['scheme'] ) ? 'http://' : $urls['scheme'].'://';
    //获取主机名
    $host = $urls['host'];
    //获取端口
    $port = empty( $urls['port'] ) ? '' : ':'.$urls['port'];

    $new_url = $scheme.$host.$port;
    return base64_encode($new_url);
}
//取文本右边
function getSubstrLeft($str, $leftStr){
    $left = strpos($str, $leftStr);
    return substr($str, $left + strlen($leftStr));
}


//处理时间 秒转天时分秒
function secondChanage($second = 0)
{
    $newtime = '';
    $d = floor($second / (3600*24));
    $h = floor(($second % (3600*24)) / 3600);
    $m = floor((($second % (3600*24)) % 3600) / 60);
    $s = $second - ($d*24*3600) - ($h*3600) - ($m*60);

    empty($d) ?  
    $newtime = (
            empty($h) ? (
                empty($m) ? $s . '秒' : ( 
                    empty($s) ? $m.'分' :  $m.'分'.$s.'秒'
                    )
                ) : (
                empty($m) && empty($s) ? $h . '时' : (
                    empty($m) ? $h . '时' . $s . '秒' : (
                        empty($s) ? $h . '时' . $m . '分' : $h . '时' . $m . '分' . $s . '秒'
                        )
                )
            )
    ) : $newtime = (
        empty($h) && empty($m) && empty($s) ? $d . '天' : (
            empty($h) && empty($m) ? $d . '天' . $s .'秒' : (
                empty($h) && empty($s) ? $d . '天' . $m .'分' : (
                    empty($m) && empty($s) ? $d . '天' .$h . '时' : (
                        empty($h) ? $d . '天' .$m . '分' . $s .'秒' : (
                            empty($m) ? $d . '天' .$h . '时' . $s .'秒' : (
                                empty($s) ? $d . '天' .$h . '时' . $m .'分' : $d . '天' .$h . '时' . $m .'分' . $s . '秒'
                            )
                        )
                    )
                )
            )
        )
    );
 
    return $newtime;
  
}

function initial($User,$PassMD5,$RegTime,$Email,$Elogin,$RegIP){
    Writeconfig('User',$User);
    Writeconfig('Pass',$PassMD5);
    Writeconfig('SQLite3',$User.'.db3');
    Writeconfig('RegIP',$RegIP);
    Writeconfig('RegTime',$RegTime);
    Writeconfig('LoginFailed',0);
    Writeconfig('Style','0');
    Writeconfig("urlz", 'on');
    Writeconfig('gotop','on');
    Writeconfig('quickAdd','on');
    Writeconfig('GoAdmin','on');
    Writeconfig('LoadIcon','on');
    Writeconfig('Email',$Email);
    Writeconfig('Login',$Elogin);
    Writeconfig('session','360');
    Writeconfig('Skey','1');
    Writeconfig('HttpOnly','1');
    Writeconfig('antiRed','off');
}

// 域名防红: 微信/QQ内置浏览器访问前台时提示使用外部浏览器打开
function check_antired(){
    $mode = (string)getconfig('antiRed', 'off');
    if($mode !== 'wx' && $mode !== 'on'){ return; }
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    if($ua === ''){ return; }
    $isWx = stripos($ua, 'MicroMessenger') !== false;
    $isQq = ($mode === 'on') && (preg_match('/\bQQ\/\d/i', $ua) === 1);
    if($isWx || $isQq){
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        $antired_app = $isWx ? '微信' : 'QQ';
        require('./templates/admin/antired.php');
        exit();
    }
}

// 可选的伪静态 URL 规则列表 (默认按链接 ID 生成 .html)
function get_rewrite_rules(){
    return [
        'site_slash' => [
            'label'  => '/site/{id}.html（默认）',
            'single' => 'site/{id}.html',
            'multi'  => 'site/{u}/{id}.html',
            'nginx'  => "rewrite ^/site/([0-9]+)\\.html$ /index.php?c=click&id=\$1 last;\nrewrite ^/site/([^/]+)/([0-9]+)\\.html$ /index.php?c=click&u=\$1&id=\$2 last;",
            'apache' => "RewriteEngine On\nRewriteRule '^site\\/([0-9]+)\\.html$' /index.php?c=click&id=\$1 [L,QSA]\nRewriteRule '^site\\/([^\\/]+)\\/([0-9]+)\\.html$' /index.php?c=click&u=\$1&id=\$2 [L,QSA]"
        ],
        'site_dash' => [
            'label'  => '/site-{id}.html',
            'single' => 'site-{id}.html',
            'multi'  => 'site-{u}-{id}.html',
            'nginx'  => "rewrite ^/site-([0-9]+)\\.html$ /index.php?c=click&id=\$1 last;\nrewrite ^/site-([^/-]+)-([0-9]+)\\.html$ /index.php?c=click&u=\$1&id=\$2 last;",
            'apache' => "RewriteEngine On\nRewriteRule '^site-([0-9]+)\\.html$' /index.php?c=click&id=\$1 [L,QSA]\nRewriteRule '^site-([^\\/-]+)-([0-9]+)\\.html$' /index.php?c=click&u=\$1&id=\$2 [L,QSA]"
        ],
        'site_under' => [
            'label'  => '/site_{id}.html',
            'single' => 'site_{id}.html',
            'multi'  => 'site_{u}_{id}.html',
            'nginx'  => "rewrite ^/site_([0-9]+)\\.html$ /index.php?c=click&id=\$1 last;\nrewrite ^/site_([^/_]+)_([0-9]+)\\.html$ /index.php?c=click&u=\$1&id=\$2 last;",
            'apache' => "RewriteEngine On\nRewriteRule '^site_([0-9]+)\\.html$' /index.php?c=click&id=\$1 [L,QSA]\nRewriteRule '^site_([^\\/_]+)_([0-9]+)\\.html$' /index.php?c=click&u=\$1&id=\$2 [L,QSA]"
        ],
        'id_root' => [
            'label'  => '/{id}.html',
            'single' => '{id}.html',
            'multi'  => '{u}/{id}.html',
            'nginx'  => "rewrite ^/([0-9]+)\\.html$ /index.php?c=click&id=\$1 last;\nrewrite ^/([^/]+)/([0-9]+)\\.html$ /index.php?c=click&u=\$1&id=\$2 last;",
            'apache' => "RewriteEngine On\nRewriteRule '^([0-9]+)\\.html$' /index.php?c=click&id=\$1 [L,QSA]\nRewriteRule '^([^\\/]+)\\/([0-9]+)\\.html$' /index.php?c=click&u=\$1&id=\$2 [L,QSA]"
        ]
    ];
}

// 按所选伪静态规则拼出相对路径 (不含前缀 ./)
function format_rewrite_path($id, $u = '', $Duser = 'admin', $ruleKey = ''){
    $rules = get_rewrite_rules();
    if($ruleKey === '' || !isset($rules[$ruleKey])){
        $ruleKey = (string)getconfig('rewrite_rule', 'site_slash');
    }
    if(!isset($rules[$ruleKey])){ $ruleKey = 'site_slash'; }
    $tpl = ($u !== '' && $u !== $Duser) ? $rules[$ruleKey]['multi'] : $rules[$ruleKey]['single'];
    return str_replace(['{id}', '{u}'], [intval($id), rawurlencode($u)], $tpl);
}

// 生成链接跳转/详情页 URL (开启伪静态后按所选规则生成 .html 地址)
function get_click_url($id, $u = ''){
    global $Duser;
    $id = intval($id);
    $defaultUser = !empty($Duser) ? $Duser : 'admin';
    $rewrite = (string)getconfig('rewrite', 'off');
    if($rewrite === 'on'){
        return './' . format_rewrite_path($id, $u, $defaultUser);
    }
    return './index.php?c=click&id=' . $id . ($u !== '' ? '&u=' . urlencode($u) : '');
}

// 生成站点地图 XML 并写入根目录 sitemap.xml (仅收录公开分类下的公开链接)
function generate_sitemap_xml($db, $u = 'admin', $Duser = 'admin'){
    $http_type = ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')) ? 'https://' : 'http://';
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    $baseUrl = $http_type . $host . ($scriptDir === '' ? '' : $scriptDir) . '/';

    // 筛选公开分类 (父分类为私有则其子分类也排除)
    $allCats = $db->select('on_categorys', ['id', 'fid', 'property']);
    $catMap = [];
    if(is_array($allCats)){
        foreach($allCats as $c){
            $catMap[intval($c['id'])] = $c;
        }
    }
    $publicCatIds = [];
    foreach($catMap as $cid => $c){
        if(intval($c['property']) !== 0){ continue; }
        $fid = intval($c['fid']);
        if($fid > 0 && isset($catMap[$fid]) && intval($catMap[$fid]['property']) !== 0){ continue; }
        $publicCatIds[] = $cid;
    }

    $links = [];
    if(!empty($publicCatIds)){
        $rows = $db->select('on_links', ['id', 'fid', 'add_time', 'up_time'], [
            'property' => 0,
            'fid' => $publicCatIds,
            'ORDER' => ['weight' => 'DESC', 'id' => 'DESC']
        ]);
        if(is_array($rows)){ $links = $rows; }
    }

    $today = date('Y-m-d');
    $rewrite = (string)getconfig('rewrite', 'off');
    $uParam = ($u !== '' && $u !== $Duser) ? '&u=' . urlencode($u) : '';
    $homeLoc = $baseUrl . ($uParam !== '' ? '?u=' . urlencode($u) : '');

    $lines = [];
    $lines[] = '<?xml version="1.0" encoding="UTF-8"?>';
    $lines[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    $lines[] = '  <url>';
    $lines[] = '    <loc>' . htmlspecialchars($homeLoc, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>';
    $lines[] = '    <lastmod>' . $today . '</lastmod>';
    $lines[] = '    <changefreq>daily</changefreq>';
    $lines[] = '    <priority>1.0</priority>';
    $lines[] = '  </url>';

    foreach($links as $link){
        $ts = !empty($link['up_time']) ? intval($link['up_time']) : (!empty($link['add_time']) ? intval($link['add_time']) : 0);
        $lastmod = $ts > 0 ? date('Y-m-d', $ts) : $today;
        if($rewrite === 'on'){
            $loc = $baseUrl . format_rewrite_path($link['id'], $u, $Duser);
        }else{
            $loc = $baseUrl . 'index.php?c=click&id=' . intval($link['id']) . $uParam;
        }
        $lines[] = '  <url>';
        $lines[] = '    <loc>' . htmlspecialchars($loc, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>';
        $lines[] = '    <lastmod>' . $lastmod . '</lastmod>';
        $lines[] = '    <changefreq>weekly</changefreq>';
        $lines[] = '    <priority>0.8</priority>';
        $lines[] = '  </url>';
    }
    $lines[] = '</urlset>';
    $xml = implode("\n", $lines) . "\n";

    $ok = @file_put_contents('./sitemap.xml', $xml, LOCK_EX) !== false;
    return [
        'ok' => $ok,
        'count' => count($links) + 1,
        'links' => count($links),
        'xml' => $xml,
        'url' => $baseUrl . 'sitemap.xml',
        'time' => date('Y-m-d H:i:s')
    ];
}

// 检测文本是否包含常见 Markdown 语法
function is_markdown_text($text){
    $text = str_replace(["\r\n", "\r"], "\n", (string)$text);
    if(trim($text) === ''){ return false; }
    $patterns = [
        '/^#{1,6}\s+\S/m',                                      // 标题
        '/```/',                                                 // 代码块
        '/^>\s+\S/m',                                            // 引用
        '/^(?:[-*+])\s+\S/m',                                    // 无序列表
        '/^\d+\.\s+\S/m',                                        // 有序列表
        '/^(?:---+|\*\*\*+|___+)\s*$/m',                         // 分割线
        '/!?\[[^\]]+\]\((?:https?:\/\/|\/)[^\s)]+\)/i',          // 链接或图片
        '/\*\*[^*\n]+\*\*|~~[^~\n]+~~|`[^`\n]+`/'                // 加粗/删除线/行内代码
    ];
    foreach($patterns as $p){
        if(preg_match($p, $text)){ return true; }
    }
    return false;
}

// 将 Markdown 转为纯文本摘要 (用于 meta description 与短摘要)
function markdown_to_plain($text){
    $t = str_replace(["\r\n", "\r"], "\n", (string)$text);
    $t = preg_replace('/```[\s\S]*?```/', ' ', $t);
    $t = preg_replace('/!\[([^\]]*)\]\([^)]+\)/', '$1', $t);
    $t = preg_replace('/\[([^\]]+)\]\([^)]+\)/', '$1', $t);
    $t = preg_replace('/^#{1,6}\s+/m', '', $t);
    $t = preg_replace('/^>\s?/m', '', $t);
    $t = preg_replace('/^(?:[-*+]|\d+\.)\s+/m', '', $t);
    $t = preg_replace('/^(?:---+|\*\*\*+|___+)\s*$/m', ' ', $t);
    $t = preg_replace('/(\*\*|__|~~|`|\*)/', '', $t);
    $t = preg_replace('/\s+/', ' ', $t);
    return trim($t);
}

// 行内 Markdown 安全解析 (先转义 HTML，再仅放行安全协议链接/图片)
function render_markdown_inline($line){
    $codes = [];
    // 先提取行内代码避免内部符号被二次解析
    $line = preg_replace_callback('/`([^`\n]+)`/', function($m) use (&$codes){
        $key = "\x02CODE" . count($codes) . "\x03";
        $codes[$key] = '<code>' . htmlspecialchars($m[1], ENT_QUOTES, 'UTF-8') . '</code>';
        return $key;
    }, $line);

    $safe = htmlspecialchars($line, ENT_QUOTES, 'UTF-8');

    // 图片 ![alt](url)
    $safe = preg_replace_callback('/!\[([^\]]*)\]\(((?:https?:\/\/|\/)[^\s)]+)\)/i', function($m){
        return '<img src="' . $m[2] . '" alt="' . $m[1] . '" loading="lazy" />';
    }, $safe);

    // 链接 [text](url)
    $safe = preg_replace_callback('/\[([^\]]+)\]\(((?:https?:\/\/|\/)[^\s)]+)\)/i', function($m){
        return '<a href="' . $m[2] . '" target="_blank" rel="noopener noreferrer nofollow">' . $m[1] . '</a>';
    }, $safe);

    // 加粗 / 删除线 / 斜体
    $safe = preg_replace('/\*\*([^*\n]+)\*\*/', '<strong>$1</strong>', $safe);
    $safe = preg_replace('/__([^_\n]+)__/', '<strong>$1</strong>', $safe);
    $safe = preg_replace('/~~([^~\n]+)~~/', '<del>$1</del>', $safe);
    $safe = preg_replace('/(?<!\*)\*([^*\n]+)\*(?!\*)/', '<em>$1</em>', $safe);

    if(!empty($codes)){
        $safe = strtr($safe, $codes);
    }
    return $safe;
}

// 块级 Markdown 安全解析 (纯 PHP、零依赖、防 XSS)
function render_markdown_safe($text){
    $text = str_replace(["\r\n", "\r"], "\n", (string)$text);
    $blocks = [];
    // 提取围栏代码块
    $text = preg_replace_callback('/```([a-zA-Z0-9_-]*)\n([\s\S]*?)```/', function($m) use (&$blocks){
        $key = "\x02BLOCK" . count($blocks) . "\x03";
        $code = htmlspecialchars(rtrim($m[2], "\n"), ENT_QUOTES, 'UTF-8');
        $blocks[$key] = '<pre><code>' . $code . '</code></pre>';
        return "\n" . $key . "\n";
    }, $text);

    $lines = explode("\n", $text);
    $html = [];
    $para = [];
    $listType = '';
    $quoteLines = [];

    $flushPara = function() use (&$para, &$html){
        if(!empty($para)){
            $html[] = '<p>' . implode('<br>', array_map('render_markdown_inline', $para)) . '</p>';
            $para = [];
        }
    };
    $flushList = function() use (&$listType, &$html){
        if($listType !== ''){
            $html[] = '</' . $listType . '>';
            $listType = '';
        }
    };
    $flushQuote = function() use (&$quoteLines, &$html){
        if(!empty($quoteLines)){
            $html[] = '<blockquote>' . implode('<br>', array_map('render_markdown_inline', $quoteLines)) . '</blockquote>';
            $quoteLines = [];
        }
    };

    foreach($lines as $line){
        $trim = trim($line);
        if($trim === ''){
            $flushPara(); $flushList(); $flushQuote();
            continue;
        }
        if(isset($blocks[$trim])){
            $flushPara(); $flushList(); $flushQuote();
            $html[] = $blocks[$trim];
            continue;
        }
        if(preg_match('/^(#{1,6})\s+(.+)$/', $line, $m)){
            $flushPara(); $flushList(); $flushQuote();
            $lvl = strlen($m[1]);
            $html[] = '<h' . $lvl . '>' . render_markdown_inline(trim($m[2])) . '</h' . $lvl . '>';
            continue;
        }
        if(preg_match('/^(?:---+|\*\*\*+|___+)\s*$/', $trim)){
            $flushPara(); $flushList(); $flushQuote();
            $html[] = '<hr />';
            continue;
        }
        if(preg_match('/^>\s?(.*)$/', $line, $m)){
            $flushPara(); $flushList();
            $quoteLines[] = $m[1];
            continue;
        }
        if(preg_match('/^[-*+]\s+(.+)$/', $line, $m)){
            $flushPara(); $flushQuote();
            if($listType !== 'ul'){ $flushList(); $html[] = '<ul>'; $listType = 'ul'; }
            $html[] = '<li>' . render_markdown_inline($m[1]) . '</li>';
            continue;
        }
        if(preg_match('/^\d+\.\s+(.+)$/', $line, $m)){
            $flushPara(); $flushQuote();
            if($listType !== 'ol'){ $flushList(); $html[] = '<ol>'; $listType = 'ol'; }
            $html[] = '<li>' . render_markdown_inline($m[1]) . '</li>';
            continue;
        }
        $flushList(); $flushQuote();
        $para[] = $line;
    }
    $flushPara(); $flushList(); $flushQuote();
    return implode("\n", $html);
}

// 自动识别并渲染链接描述 (Markdown 自动解析，普通文本保持原样换行)
function render_link_description($raw, $fallback = ''){
    $decoded = trim(htmlspecialchars_decode((string)$raw, ENT_QUOTES));
    if($decoded === ''){
        $safeFallback = htmlspecialchars($fallback, ENT_QUOTES, 'UTF-8');
        return ['is_md' => false, 'html' => $safeFallback, 'plain' => $fallback];
    }
    if(is_markdown_text($decoded)){
        return [
            'is_md' => true,
            'html'  => '<div class="md-body">' . render_markdown_safe($decoded) . '</div>',
            'plain' => markdown_to_plain($decoded)
        ];
    }
    return [
        'is_md' => false,
        'html'  => nl2br(htmlspecialchars($decoded, ENT_QUOTES, 'UTF-8')),
        'plain' => $decoded
    ];
}

// 卡片摘要安全输出: Markdown 自动转为纯文本，非 Markdown 原样安全输出
function format_card_description($raw, $fallback = ''){
    $decoded = trim(htmlspecialchars_decode((string)$raw, ENT_QUOTES));
    if($decoded === ''){
        return htmlspecialchars($fallback, ENT_QUOTES, 'UTF-8');
    }
    $plain = is_markdown_text($decoded) ? markdown_to_plain($decoded) : $decoded;
    return htmlspecialchars($plain, ENT_QUOTES, 'UTF-8');
}