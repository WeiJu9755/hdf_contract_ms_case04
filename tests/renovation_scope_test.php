<?php
// Run with: php tests/renovation_scope_test.php
// Exercise the real save handlers without the external /website runtime or a database.
error_reporting(E_ALL);
set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

class xajaxResponse {
    public $scripts = array();
    public function script($script) { $this->scripts[] = $script; }
}
class MywebDB {
    public static $queries = array();
    public function query($query) { self::$queries[] = $query; }
    public function remove() {}
}
$xajax = new class {
    public function registerFunction($name) {}
};
$source = file_get_contents(__DIR__ . '/../contract_ms/contract_modify.php');
$start = strpos($source, 'function getRenovationScopeError(');
$end = strpos($source, '$xajax->processRequest();', $start);
if ($start === false || $end === false) {
    throw new RuntimeException('Cannot locate save handlers.');
}
eval(substr($source, $start, $end - $start));

function check($condition, $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

// Supply every legacy form field so warnings cannot hide a regression.
preg_match_all('/\$aFormValues\[\'([^\']+)\'\]/', $source, $matches);
$form = array_fill_keys($matches[1], '');
$form['auto_seq'] = '123';
$form['status1'] = '已簽約';
$form['status2'] = '已簽回';
$form['renovation_scope'] = str_repeat("翻修範圍（門框950*2000）\n引號'\"、反斜線\\、罕見字𠮷\n", 200);
check(getRenovationScopeError($form) === '', 'Long UTF-8 text should be accepted.');
$response = processform($form);
check(MywebDB::$queries[0] === 'SET NAMES utf8mb4', 'Save connection must use utf8mb4.');
$update = MywebDB::$queries[1];
check(preg_match("/renovation_scope\s*= CONVERT\(UNHEX\('([0-9a-f]*)'\) USING utf8mb4\)/", $update, $match) === 1,
    'Save SQL must explicitly decode UTF-8 bytes.');
check(hex2bin($match[1]) === trim($form['renovation_scope']), 'Saved bytes must preserve all text and line breaks.');
check(in_array('setSave();', $response->scripts, true), 'Valid form should complete.');

$form['renovation_scope'] = str_repeat('中', 21845);
check(strlen($form['renovation_scope']) === 65535 && getRenovationScopeError($form) === '',
    'TEXT must accept exactly 65,535 bytes.');
$invalidValues = array($form['renovation_scope'] . '中', str_repeat('𠮷', 16384), "invalid\xFF", array('中'));
foreach ($invalidValues as $value) {
    $form['renovation_scope'] = $value;
    foreach (array('processform', 'SaveValue') as $handler) {
        MywebDB::$queries = array();
        $response = $handler($form);
        check(count(MywebDB::$queries) === 0, $handler . ' must not write rejected input.');
        check(count($response->scripts) === 1 && strpos($response->scripts[0], 'alert(') === 0,
            $handler . ' must report the error and keep the editor open.');
    }
}
unset($form['renovation_scope']);
check(getRenovationScopeError($form) === '', 'Older forms without this optional field should be accepted.');
MywebDB::$queries = array();
SaveValue($form);
check(strpos(MywebDB::$queries[1], "CONVERT(UNHEX('') USING utf8mb4)") !== false, 'Empty input must be supported.');
echo "PASS: long UTF-8 text, exact byte limit, oversized/invalid input, both save handlers, and empty input.\n";
