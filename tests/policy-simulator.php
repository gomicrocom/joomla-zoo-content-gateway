<?php
// SPDX-License-Identifier: GPL-3.0-or-later
declare(strict_types=1);

foreach (['ProfileDraft','MediaDestination','ScopeDraft','ScopeCatalog'] as $class) {
    require __DIR__ . '/../extension/administrator/src/Profile/' . $class . '.php';
}
foreach (['SimulationRequest','SimulationReport','PolicySimulator','SimulationDetails'] as $class) {
    require __DIR__ . '/../extension/administrator/src/Simulation/' . $class . '.php';
}
require __DIR__ . '/../extension/administrator/src/Connection/ClientSchemaPreview.php';
use Gomicrocom\Component\Zoocontentgateway\Administrator\Connection\ClientSchemaPreview;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Simulation\SimulationDetails;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ProfileDraft;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ScopeCatalog;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Simulation\SimulationRequest;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Simulation\SimulationReport;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Simulation\PolicySimulator;

function check(bool $value,string $message): void { if (!$value) throw new RuntimeException($message); }
function rejects(callable $fn): void {
    try { $fn(); } catch (InvalidArgumentException $e) { return; }
    throw new RuntimeException('Accepted invalid request');
}
function category(int $id): array {
    return ['id'=>$id,'label'=>'Category '.$id,'alias'=>'cat-'.$id,'parent_id'=>null,'published'=>true];
}
function field(string $id,string $kind,string $class='content',?array $relation=null): array {
    return ['id'=>$id,'label'=>$id,'kind'=>$kind,'classification'=>$class,'metadata_status'=>'partial',
        'relation'=>$relation,'media'=>null,'children'=>null,'options'=>null];
}
$doc = ['schema_version'=>'0.1.0','applications'=>[
    ['id'=>1,'alias'=>'source','label'=>'Source','definition_group'=>'source',
        'categories'=>[category(10),category(11),category(12)],
        'types'=>[['alias'=>'entry','label'=>'Entry','fields'=>[
            field('title','itemname','system'),field('body','textarea'),field('other','text'),
            field('photo','image'),field('photo2','image'),
            field('related','relateditems','content',['kind'=>'item','target_application_id'=>2,
                'target_status'=>'configured','selectable_types'=>['target','other']]),
            field('catrel','relatedcategories','content',['kind'=>'category','target_application_id'=>1,
                'target_status'=>'context_default','selectable_types'=>null]),
        ]]]],
    ['id'=>2,'alias'=>'targetapp','label'=>'Targets','definition_group'=>'targets',
        'categories'=>[category(20),category(21)],
        'types'=>[['alias'=>'target','label'=>'Target','fields'=>[field('title','itemname','system')]],
            ['alias'=>'other','label'=>'Other','fields'=>[field('title','itemname','system')]]]],
]];
$root = sys_get_temp_dir() . '/zcg-sim-' . bin2hex(random_bytes(8));
mkdir($root . '/images/local',0700,true);
try {
    $catalog = new ScopeCatalog($doc);
    $key = '1:entry';
    $source = $catalog->create($key,$catalog->choices($key),['10','11'],['title','body','photo','photo2'],
        ['related:2:item:target','related:2:item:other','catrel:1:category:10','catrel:1:category:12'],
        ['photo'=>'images/local'],$root);
    $target = $catalog->create('2:target',$catalog->choices('2:target'),['20'],['title'],[],[],$root);
    $pform = ['id'=>'1','revision'=>'6','name'=>'Synthetic','description'=>'',
        'operations'=>['structure.read','content.read','content.create','content.update','media.upload']];
    $profile = ProfileDraft::fromForm($pform)->withScopes([$source,$target]);
    $base = ['operation'=>'content.create','target'=>$key,'revision'=>'6','catalog'=>$catalog->choices($key)['catalog_fingerprint'],
        'categories'=>['10'],'fields'=>['title','body'],'complete'=>'1'];
    $sim = new PolicySimulator();
    $evaluate = static function(array $changes=[],?ProfileDraft $p=null,?ScopeCatalog $cat=null) use($sim,$profile,$catalog,$base,$root): SimulationReport {
        $request = SimulationRequest::fromForm(array_replace($base,$changes));
        $result = $sim->evaluate($p ?? $profile,$cat ?? $catalog,$request,$root);
        check($result->effectiveAccess === false,'Simulation must never grant access');
        return $result;
    };
    $allow = static function(array $changes=[],?ProfileDraft $p=null,?ScopeCatalog $cat=null) use($evaluate): void {
        $report=$evaluate($changes,$p,$cat);
        check($report->draftMatch,'Expected draft match: '.json_encode($report->checks));
    };
    $deny = static function(array $changes,string $reason,?ProfileDraft $p=null,?ScopeCatalog $cat=null) use($evaluate): void {
        $report=$evaluate($changes,$p,$cat);
        check(!$report->draftMatch && ($report->checks[$reason] ?? null)===false,'Expected refusal '.$reason.': '.json_encode($report->checks));
    };
    $allow();
    $allow(['operation'=>'structure.read','categories'=>[],'fields'=>['title']]);
    $allow(['operation'=>'content.read']);
    $deny(['operation'=>'content.publish','fields'=>[]],'operation_planned');
    $publish = ProfileDraft::fromForm(array_replace($pform,['operations'=>[...$pform['operations'],'content.publish']]))->withScopes([$source,$target]);
    $allow(['operation'=>'content.publish','fields'=>[]],$publish);
    $deny(['operation'=>'content.publish','fields'=>['title']],'request_shape',$publish);
    $deny(['operation'=>'content.delete','fields'=>[]],'operation_supported');
    $deny(['operation'=>'shell.run'],'operation_supported');
    $deny(['revision'=>'5'],'profile_revision');
    $deny(['catalog'=>str_repeat('0',64)],'catalog_current');
    $deny(['target'=>'3:missing'],'target_discovered');
    $deny(['target'=>'2:other','catalog'=>$catalog->choices('2:other')['catalog_fingerprint']],'scope_configured');
    $deny(['categories'=>['12']],'categories');
    $deny(['categories'=>['10','12']],'categories');
    $deny(['categories'=>['20']],'categories');
    $deny(['fields'=>['title','other']],'fields');
    $deny(['fields'=>['missing-field']],'fields');
    $deny(['categories'=>[]],'request_shape');
    $deny(['fields'=>[]],'request_shape');
    $deny(['operation'=>'structure.read','categories'=>[],'fields'=>[]],'request_shape');
    $allow(['operation'=>'content.update','previous_categories'=>['10'],'categories'=>['11'],'fields'=>[]]);
    $deny(['operation'=>'content.update','previous_categories'=>['12']],'previous_categories');
    $deny(['operation'=>'content.update','previous_categories'=>[]],'request_shape');

    // A relation token alone cannot grant access to an item or a category.
    $allow(['relation'=>'related:2:item:target','relation_categories'=>['2:20']]);
    $deny(['relation'=>'related:2:item:target','relation_categories'=>['2:20','2:21']],'relation_target_categories');
    $deny(['relation'=>'related:2:item:target','relation_categories'=>['1:20']],'relation_target_categories');
    $deny(['relation'=>'related:2:item:target'],'relation_target_categories');
    $deny(['relation'=>'related:2:item:other','relation_categories'=>['2:20']],'relation_target_scope');
    $deny(['relation'=>'related:1:item:entry','relation_categories'=>['1:10']],'relation_selected');
    $deny(['relation_categories'=>['2:20']],'relation_target_categories');
    $noRead=ProfileDraft::fromForm(array_replace($pform,['operations'=>['content.create']]))->withScopes([$source,$target]);
    $deny(['relation'=>'related:2:item:target','relation_categories'=>['2:20']],'relation_target_read',$noRead);
    $allow(['relation'=>'catrel:1:category:10']);
    $deny(['relation'=>'catrel:1:category:12'],'relation_target_categories');
    $allow(['operation'=>'structure.read','categories'=>[],'fields'=>[],'relation'=>'related:2:item:target']);
    $deny(['operation'=>'structure.read','categories'=>[],'fields'=>[],'relation'=>'related:2:item:other'],'relation_target_scope');

    // Upload intent, selected field and exact approved destination must all match.
    $dest=$source->media[0]['destination_id'];
    $upload=['operation'=>'media.upload','fields'=>[],'media_field'=>'photo','destination'=>$dest];
    $allow($upload);
    $deny(array_replace($upload,['media_field'=>'photo2']),'media_destination');
    $deny(array_replace($upload,['destination'=>str_repeat('0',64)]),'media_destination');
    $deny(array_replace($upload,['media_field'=>'missing-field']),'media_field');
    $deny(array_replace($upload,['destination'=>'']),'request_shape');
    $deny($upload,'operation_planned',$noRead);
    $deny(['media_field'=>'photo','destination'=>$dest],'request_shape');

    $changed=$doc;
    $changed['applications'][0]['types'][0]['fields'][1]['label']='Changed';
    $deny([],'scope_current',null,new ScopeCatalog($changed));
    $added=$doc;
    $added['applications'][0]['types'][0]['fields'][]=field('newfield','text');
    $expanded=new ScopeCatalog($added);
    $deny([],'catalog_current',null,$expanded);
    $allow(['catalog'=>$expanded->choices($key)['catalog_fingerprint']],null,$expanded);
    $deny(['catalog'=>$expanded->choices($key)['catalog_fingerprint'],'fields'=>['newfield']],'fields',null,$expanded);
    $changedTarget=$doc;
    $changedTarget['applications'][1]['categories'][0]['label']='Changed target category';
    $deny(['relation'=>'related:2:item:target','relation_categories'=>['2:20']],'relation_target_scope',null,new ScopeCatalog($changedTarget));

    foreach ([
        ['complete'=>'0'],['operation'=>[]],['target'=>'*'],['revision'=>'0'],['catalog'=>'invalid'],
        ['fields'=>['title','title']],['fields'=>['unknown']],['media_field'=>'unknown'],['categories'=>['10','10']],['categories'=>null],
        ['relation'=>['x']],['relation_categories'=>['1:10','1:10']],['relation_categories'=>['x']],
        ['destination'=>'images/local'],['active'=>'1'],['effective_access'=>true],
    ] as $invalid) rejects(static fn()=>SimulationRequest::fromForm(array_replace($base,$invalid)));
    check(!(new SimulationReport(['unknown'=>null]))->draftMatch,'Unknown check cannot pass');
    // The preview is an independently whitelisted document, not a filtered full discovery dump.
    $preview = new ClientSchemaPreview();
    $result = $preview->build($profile, $catalog, $root);
    check($result['preview'] === true && $result['effective_access'] === false
        && $result['operation'] === 'structure.read', 'Preview cannot express an effective grant');
    check(count($result['scopes']) === 2, 'Only explicit scope pairs');
    $src = $result['scopes'][0];
    check(array_column($src['categories'],'id') === [10,11], 'Only selected categories');
    check(array_column($src['fields'],'id') === ['body','photo','photo2','title'], 'Only selected fields');
    check(count($src['relations']) === 2, 'Only independently scoped and selected relation targets');
    check(array_column($src['relations'],'target_category_id') === [10], 'Only selected category relation');
    $serialized = json_encode($result, JSON_THROW_ON_ERROR);
    foreach (['images/local','destination_id','fingerprint','definition_group','Category 12','Category 21',
        'content.create','content.update','media.upload','"other"','"options"'] as $forbidden) {
        check(!str_contains($serialized,$forbidden), 'Preview leaks ' . $forbidden);
    }
    rejects(static fn()=> $preview->build($noRead,$catalog,$root));
    try { $preview->build($profile,new ScopeCatalog($changed),$root); throw new RuntimeException('Stale preview granted'); }
    catch (UnexpectedValueException $e) {}
    // Child can be selected without disclosing the unselected ancestor.
    $nested = $doc;
    $nested['applications'][0]['categories'][0]['parent_id'] = 12;
    $nestedCat = new ScopeCatalog($nested);
    $nestedScope = $nestedCat->create($key,$nestedCat->choices($key),['10'],['title'],[],[],$root);
    $nestedPreview = $preview->build($profile->withScopes([$nestedScope]),$nestedCat,$root);
    check($nestedPreview['scopes'][0]['categories'][0]['parent_id'] === null
        && !str_contains(json_encode($nestedPreview),'Category 12'), 'Unselected ancestor leaked');
    $badReq = SimulationRequest::fromForm(array_replace($base,['categories'=>['12'],'fields'=>['other']]));
    $badReport = $sim->evaluate($profile,$catalog,$badReq,$root);
    $diagnostics = (new SimulationDetails())->describe($badReq,$badReport,$profile,$catalog,$catalog->choices($key));
    check(($diagnostics['categories'] ?? []) === ['Category 12'] && ($diagnostics['fields'] ?? []) === ['other'],
        'Concrete denial diagnostics missing');
    $badRel = SimulationRequest::fromForm(array_replace($base,['relation'=>'related:2:item:target','relation_categories'=>['2:21']]));
    $badRelReport = $sim->evaluate($profile,$catalog,$badRel,$root);
    check((new SimulationDetails())->describe($badRel,$badRelReport,$profile,$catalog,$catalog->choices($key))['relation_target_categories'] === ['Category 21'],
        'Target category diagnostic missing');
    rmdir($root . '/images/local');
    $deny($upload,'scope_current');
} finally {
    if (is_dir($root . '/images/local')) rmdir($root . '/images/local');
    rmdir($root . '/images');
    rmdir($root);
}
echo "Policy simulation, diagnosis and client structure preview tests passed\n";
