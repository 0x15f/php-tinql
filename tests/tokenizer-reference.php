<?php

declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
use TinQL\Document;

$dsn = getenv('TINQL_REFERENCE_DSN');
if (!$dsn) {
    fwrite(STDERR, "Set TINQL_REFERENCE_DSN to a Lead/TIN test database.\n");
    exit(2);
}
$pdo = new PDO($dsn, getenv('TINQL_REFERENCE_USER') ?: 'postgres', getenv('TINQL_REFERENCE_PASSWORD') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$statement = $pdo->prepare('SELECT * FROM tin.tokenize(?)');
$examples = [
    "wi-fi C++ o'reilly 47,000 v2.0", '日本語中文测试你好', '🍺 🍻 test👨‍👩‍👧‍👦hello',
    'foo_bar a@b.com https://x.com/a', 'Straße CAFÉ æther œuf Łódź Ångström İstanbul', str_repeat('a', 260) . ' end',
    'a & @ . * b', 'カタカナ ひらがな 한글 ภาษาไทย မြန်မာ ខ្មែរ',
    'a.b 1.2 a:b a:b:c 12:34 1,000 abc,def a’b', 'ø đ ß ﬁ ﬃ K ① Ａ café é', '☀️ ☂ ❤ 🇺🇸 #️⃣ 1️⃣ © ™ 🙂', str_repeat('é', 260),
];
mt_srand(1515);
$pieces = ['tea', 'cake', '日', '本', 'café', 'ß', '🍺', '👨‍👩‍👧‍👦', "o'reilly", '47,000', '한글', 'カタカナ', 'foo_bar', 'a.b', 'a:b'];
$separators = [' ', '-', '/', '.', ',', ':', '_', ''];
for ($i = 0; $i < 500; ++$i) {
    $text = '';
    for ($j = mt_rand(1, 8); $j > 0; --$j) {
        $text .= $pieces[array_rand($pieces)] . $separators[array_rand($separators)];
    }
    $examples[] = $text;
}
$failures = [];
foreach ($examples as $text) {
    $statement->execute([$text]);
    $reference = $statement->fetchAll(PDO::FETCH_COLUMN);
    $actual = array_column(Document::analyze($text)->tokens, 'term');
    if ($reference !== $actual) {
        $failures[] = compact('text', 'reference', 'actual');
    }
}
if ($failures) {
    echo json_encode($failures, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
}
echo count($examples) . ' tokenizer comparisons, ' . count($failures) . " disagreements.\n";
exit($failures ? 1 : 0);
