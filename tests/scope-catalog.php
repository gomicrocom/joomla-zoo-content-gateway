<?php
// SPDX-License-Identifier: GPL-3.0-or-later
declare(strict_types=1);

foreach (['ProfileDraft','MediaDestination','ScopeDraft','ScopeCatalog'] as $class) {
    require __DIR__ . '/../extension/administrator/src/Profile/' . $class . '.php';
}
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ProfileDraft;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\MediaDestination;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ScopeDraft;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ScopeCatalog;
function check(bool $test, string $message): void { if (!$test) throw new RuntimeException($message); }
function rejects(callable $fn, string $message): void {
    try { $fn(); } catch (InvalidArgumentException | UnexpectedValueException $e) { return; }
    throw new RuntimeException($message);
}
function field(string $id, string $kind, string $class = 'content', ?array $relation = null): array {
    return ['id'=>$id,'label'=>$id,'kind'=>$kind,'classification'=>$class,'metadata_status'=>'partial',
        'relation'=>$relation,'media'=>null,'children'=>null,'options'=>null];
}
function category(int $id, ?int $parent = null): array {
    return ['id'=>$id,'label'=>'Category '.$id,'parent_id'=>$parent,'published'=>true,'alias'=>'cat-'.$id];
}
$relation = ['kind'=>'item','target_application_id'=>2,'target_status'=>'configured','selectable_types'=>['target']];
$categoryRelation = ['kind'=>'category','target_application_id'=>1,'target_status'=>'context_default','selectable_types'=>null];
$document = ['schema_version'=>'0.1.0','applications'=>[
    ['id'=>1,'alias'=>'source','label'=>'Source','definition_group'=>'source','categories'=>[category(10),category(11,10)],
        'types'=>[['alias'=>'entry','label'=>'Entry','fields'=>[
            field('title','itemname','system'),field('state','itemstate','system'),field('body','textarea'),
            field('photo','image'),field('pdf','download'),field('group','group'),field('custom','custom','unknown'),
            field('related','relateditems','content',$relation),field('catrel','relatedcategories','content',$categoryRelation),
            field('unresolved','relateditems','content',array_replace($relation,['target_status'=>'unresolved','target_application_id'=>null])),
        ]]]],
    ['id'=>2,'alias'=>'targets','label'=>'Targets','definition_group'=>'target','categories'=>[category(20)],
        'types'=>[['alias'=>'target','label'=>'Target','fields'=>[field('title','itemname','system')]],
            ['alias'=>'other','label'=>'Other','fields'=>[field('title','itemname','system')]]]],
]];
$root = sys_get_temp_dir() . '/zcg-test-' . bin2hex(random_bytes(8));
mkdir($root . '/images/approved', 0700, true);
mkdir($root . '/outside');
symlink($root . '/outside', $root . '/images/link');
try {
    $catalog = new ScopeCatalog($document);
    $key = '1:entry';
    $choices = $catalog->choices($key);
    check(array_keys($choices['fields'])===['body','photo','title'], 'Field classification');
    check(isset($choices['relations']['related:2:item:target']) && !isset($choices['relations']['related:2:item:other']), 'Native relation restrictions');
    check(isset($choices['relations']['catrel:1:category:11']) && !isset($choices['relations']['catrel:2:category:20']), 'Category relation app scope');
    $build = static fn($cats,$fields,$relations,$media) => $catalog->create($key,$choices,$cats,$fields,$relations,$media,$root);
    $empty = $build([],[],[],[]);
    check($empty->categories===[] && $empty->fields===[] && $empty->relations===[] && $empty->media===[], 'Deny-by-default scope');
    $scope = $build(['10'],['photo','title'],['related:2:item:target','catrel:1:category:11'],['photo'=>'images/approved']);
    check($scope->categories===[10] && !in_array(11,$scope->categories,true), 'No child category grant');
    check($scope->fields===['photo','title'], 'Explicit fields');
    check(count($scope->media)===1 && $scope->media[0]['destination_id']===MediaDestination::id($key,'photo','images/approved'), 'Destination identity');
    check($catalog->matches($scope,$root), 'Fresh scope matches');
    foreach ([
        [['20'],[],[],[]], [['10','10'],[],[],[]], [[],['state'],[],[]], [[],['custom'],[],[]],
        [[],['pdf'],[],[]], [[],['*'],[],[]], [[],[],['related:2:item:other'],[]],
        [[],[],['related:1:item:entry'],[]], [[],[],['catrel:2:category:20'],[]],
        [[],[],['unresolved:2:item:target'],[]], [[],[],[],['photo'=>'images/approved']],
        [[],['photo'],[],['photo'=>'images/../outside']], [[],['photo'],[],['photo'=>'/etc']],
        [[],['photo'],[],['photo'=>'images/link']], [[],['photo'],[],['photo'=>'images/missing']],
        [[],['photo'],[],['unknown'=>'images/approved']],
    ] as $args) rejects(static fn()=>$build(...$args), 'Accepted invalid scope '.json_encode($args));
    rejects(static fn()=>$catalog->choices('3:entry'), 'Unknown app');
    rejects(static fn()=>$catalog->choices('1:other'), 'Cross-app type');
    rejects(static fn()=>$catalog->create($key,array_replace($choices,['catalog_fingerprint'=>str_repeat('0',64)]),[],[],[],[],$root),'Forged catalog');

    // Newly discovered unselected fields/categories do not expand or invalidate existing choices.
    $added = $document;
    $added['applications'][0]['categories'][] = category(12,10);
    $added['applications'][0]['types'][0]['fields'][] = field('new','text');
    $expanded = new ScopeCatalog($added);
    check($expanded->matches($scope,$root), 'Unselected additions do not change scope');
    check($expanded->choices($key)['catalog_fingerprint']!==$choices['catalog_fingerprint'], 'Rendered catalog detects additions');
    check(!in_array('new',$scope->fields,true) && !in_array(12,$scope->categories,true), 'No implicit expansion');
    $changed = $document;
    $changed['applications'][0]['types'][0]['fields'][3]['kind']='gallery';
    check(!(new ScopeCatalog($changed))->matches($scope,$root), 'Selected field change requires review');
    $changed = $document;
    $changed['applications'][0]['categories'][0]['alias']='changed';
    check(!(new ScopeCatalog($changed))->matches($scope,$root), 'Selected category change requires review');
    $changed = $document;
    $changed['applications'][0]['types'][0]['fields'][7]['relation']['selectable_types']=['other'];
    check(!(new ScopeCatalog($changed))->matches($scope,$root), 'Changed native relation target requires review');

    $profile = ProfileDraft::fromForm(['id'=>'1','revision'=>'4','name'=>'Profile','description'=>'']);
    $profile = $profile->replaceScope($key,$scope);
    $row = ['id'=>'1','revision'=>'4','name'=>'Profile','description'=>'','policy_json'=>$profile->policyJson()];
    $loaded = ProfileDraft::fromRow($row);
    check($loaded->scope($key)?->toArray()===$scope->toArray(), 'Policy v2 round trip');
    check($loaded->replaceScope($key,null)->scopes===[], 'Remove scope only');
    rejects(static fn()=>$loaded->withScopes([$scope,$scope]), 'Duplicate scope');
    $invalid = json_decode($profile->policyJson());
    $invalid->scopes[0]->media[0]->destination_id = str_repeat('a',64);
    rejects(static fn()=>ProfileDraft::fromRow(array_replace($row,['policy_json'=>json_encode($invalid)])), 'Reject forged destination');
    rmdir($root . '/images/approved');
    check(!$catalog->matches($scope,$root), 'Missing directory requires review');
} finally {
    if (is_dir($root . '/images/approved')) rmdir($root . '/images/approved');
    unlink($root . '/images/link');
    rmdir($root . '/images'); rmdir($root . '/outside'); rmdir($root);
}
echo "Scope catalog tests passed\n";
