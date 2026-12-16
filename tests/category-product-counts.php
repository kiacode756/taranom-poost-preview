<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/helpers.php';

$rows = [
    ['id'=>1, 'name'=>'مراقبت از پوست', 'slug'=>'skin-care', 'parent_id'=>null],
    ['id'=>2, 'name'=>'سرم', 'slug'=>'serum', 'parent_id'=>1],
    ['id'=>3, 'name'=>'سرم ویتامین C', 'slug'=>'vitamin-c-serum', 'parent_id'=>2],
    ['id'=>4, 'name'=>'ضدآفتاب', 'slug'=>'sunscreen', 'parent_id'=>1],
    ['id'=>5, 'name'=>'مراقبت از مو', 'slug'=>'hair-care', 'parent_id'=>null],
];
$tree = buildCategoryTree($rows);
$withCounts = categoryTreeWithProductCounts($tree, [1=>2, 2=>3, 3=>4, 4=>1, 5=>0]);

$find = static function(array $nodes, int $id) use (&$find): ?array {
    foreach ($nodes as $node) {
        if ((int)$node['id'] === $id) return $node;
        $found = $find($node['children'] ?? [], $id);
        if ($found !== null) return $found;
    }
    return null;
};

$expected = [1=>10, 2=>7, 3=>4, 4=>1, 5=>0];
foreach ($expected as $id => $count) {
    $node = $find($withCounts, $id);
    if ($node === null || (int)($node['product_count'] ?? -1) !== $count) {
        fwrite(STDERR, "FAIL: category {$id} count mismatch\n");
        exit(1);
    }
}

echo "PASS: direct and descendant product counts are aggregated correctly.\n";
