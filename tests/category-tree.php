<?php
declare(strict_types=1);
require __DIR__ . '/../app/helpers.php';

$rows = [
    ['id'=>1,'name'=>'محصولات بهداشتی','slug'=>'health','parent_id'=>null],
    ['id'=>2,'name'=>'مراقبت پوست','slug'=>'skin','parent_id'=>1],
    ['id'=>3,'name'=>'شوینده صورت','slug'=>'cleanser','parent_id'=>2],
    ['id'=>4,'name'=>'مراقبت مو','slug'=>'hair','parent_id'=>1],
    ['id'=>5,'name'=>'شامپو','slug'=>'shampoo','parent_id'=>4],
];
$tree = buildCategoryTree($rows);
$flat = flattenCategoryTree($tree);
$depths = array_column($flat, '_depth', 'id');
if (($depths[1] ?? null) !== 0 || ($depths[2] ?? null) !== 1 || ($depths[3] ?? null) !== 2) {
    fwrite(STDERR, "Category depth flattening failed\n"); exit(1);
}
$ids = categoryDescendantIds($rows, 2);
sort($ids);
if ($ids !== [2,3]) { fwrite(STDERR, "Descendant filtering failed\n"); exit(1); }
if (categoryDepth($flat, 4) !== 1) { fwrite(STDERR, "Category parent depth lookup failed\n"); exit(1); }
echo "Category tree tests passed (tree, depth, descendant filters).\n";
