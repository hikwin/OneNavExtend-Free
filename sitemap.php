<?php
// 访问 /sitemap.php 自动生成根目录 /sitemap.xml 并输出 XML 内容
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);

if (!file_exists('./data/lm.user.db3')) {
    http_response_code(503);
    exit('Site not initialized.');
}

require('./class/Medoo.php');
require('./class/Class.php');

$udb = new Medoo\Medoo(['database_type' => 'sqlite', 'database_file' => './data/lm.user.db3']);
$Duser = UGet('DUser');
$Duser = !empty($Duser) ? $Duser : 'admin';
$u = $Duser; // 固定为默认站长用户，防止外部通过 ?u= 覆盖根目录 sitemap.xml

$userdb = $udb->get('user', '*', ['User' => $u]);
if (!isset($userdb['ID']) || empty($userdb['SQLite3']) || !file_exists('./data/' . $userdb['SQLite3'])) {
    http_response_code(404);
    exit('User database not found.');
}

$db = new Medoo\Medoo(['database_type' => 'sqlite', 'database_file' => './data/' . $userdb['SQLite3']]);
$res = generate_sitemap_xml($db, $u, $Duser);

header('Content-Type: application/xml; charset=utf-8');
echo $res['xml'];
