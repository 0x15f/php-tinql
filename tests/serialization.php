<?php

declare(strict_types=1);
require __DIR__.'/bootstrap.php';

use TinQL\{TinQL, ParserOptions};

foreach ([1, 63, 64, 127, 128] as $depth) {
    $options = new ParserOptions(maxDepth: max(64, $depth));
    $query = TinQL::parse(implode(' OR ', array_fill(0, $depth, 'word')), $options);
    $restored = TinQL::fromJson(json_encode($query, JSON_THROW_ON_ERROR), $options);
    same(true, $query->ast()->equals($restored->ast()), 'AST depth '.$depth);
    same($query->matches('word'), $restored->matches('word'));
    same(true, $query->ast()->equals(unserialize(serialize($query))->ast()));
}
$query = TinQL::parse('word', new ParserOptions(maxDepth: 1));
same(true, $query->ast()->equals(TinQL::fromJson(json_encode($query, JSON_THROW_ON_ERROR), new ParserOptions(maxDepth: 1))->ast()));
fails(fn () => TinQL::fromJson(str_repeat('[', 300).'0'.str_repeat(']', 300)), JsonException::class);
fails(fn () => TinQL::fromJson(str_repeat('[', 300).'0'.str_repeat(']', 300), new ParserOptions(maxDepth: 128)), JsonException::class);
$deep = TinQL::parse(implode(' OR ', array_fill(0, 65, 'word')), new ParserOptions(maxDepth: 65));
fails(fn () => TinQL::fromJson(json_encode($deep, JSON_THROW_ON_ERROR)), \TinQL\Exception\LimitException::class);
foreach (['AND', 'OR'] as $implicit) {
    $options = new ParserOptions(implicitOperator: $implicit);
    $source = implode(' ', array_fill(0, 64, str_repeat('a', 1023)));
    $query = TinQL::parse($source, $options);
    same($query->ast()->toString(), $query->toString(), 'plain text remains canonical');
    $canonicalOptions = new ParserOptions(maxQueryBytes: strlen($query->toString()));
    same(true, $query->ast()->equals(TinQL::parse($query->toString(), $canonicalOptions)->ast()));
    same(true, $query->ast()->equals(TinQL::fromJson(json_encode($query, JSON_THROW_ON_ERROR), $options)->ast()));
    same(true, $query->ast()->equals(unserialize(serialize($query))->ast()));
}
$small = TinQL::parse('red blue', new ParserOptions(implicitOperator: 'OR', maxQueryBytes: 8));
$payload = $small->__serialize();
same(false, array_key_exists('query', $payload), 'old readers must reject source-based payloads');
same('red blue', $payload['source']);
same(true, unserialize(serialize($small))->matches('red'));
$oldReader = static function (array $data): void {
    if (!isset($data['query']) || !is_string($data['query'])) {
        throw new InvalidArgumentException('Invalid serialized query.');
    }
    TinQL::parse($data['query']);
};
fails(fn () => $oldReader($payload), InvalidArgumentException::class);
$legacy = (new ReflectionClass(\TinQL\Query::class))->newInstanceWithoutConstructor();
$legacy->__unserialize(['query' => 'word']);
same('word', $legacy->toString());
echo "JSON AST depth tracks explicit parser limits and remains bounded.\n";
