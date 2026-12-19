<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require __DIR__ . '/../extension/administrator/src/Discovery/FieldNormalizer.php';
use Gomicrocom\Component\Zoocontentgateway\Administrator\Discovery\FieldNormalizer;
$n = new FieldNormalizer();
function check(bool $condition, string $message): void {
    if (!$condition) { throw new RuntimeException($message); }
}
$select = $n->normalize('x', ['type'=>'select','multiple'=>'0','option'=>[['name'=>'One','value'=>'1']],'secret'=>'hidden'], [1]);
check($select['multiple'] === false && $select['options'][0]['value'] === '1', 'Flag or option normalization');
check(!array_key_exists('secret',$select), 'Unknown parameter exposed');
$unknown = $n->normalize('y', ['type'=>'custom','default'=>'secret'], [1]);
check($unknown['metadata_status'] === 'unsupported' && !array_key_exists('default',$unknown), 'Unknown type handling');
$media = $n->normalize('m', ['type'=>'image','upload_directory'=>'/private/path','max_upload_size'=>'512'], [1]);
check($media['media']['destination_status'] === 'configured_hint' && $media['media']['max_bytes'] === null && !str_contains(json_encode($media), '/private/path'), 'Media hint handling');
$relation = $n->normalize('r',['type'=>'relateditems','app_id'=>'42','selectable_types'=>['private']], [1]);
check($relation['relation']['target_application_id'] === null && $relation['relation']['selectable_types'] === null, 'Unauthorized relation exposed');
$group = $n->normalize('g',['type'=>'group','element'=>[['name'=>'Part','type'=>'text']]], [1]);
check($group['children'][0]['id'] === '0', 'Group child identification');
check(FieldNormalizer::flag('false') === null, 'Unknown flag');
$same = $n->normalize('r',['type'=>'relateditems','app_id'=>'','selectable_types'=>['0'=>'author']], [2,3], sourceApp: 2);
check($same['relation']['target_application_id'] === 2 && $same['relation']['target_status'] === 'context_default' && $same['relation']['selectable_types'] === ['author'] && $same['multiple'] === true, 'Current application resolution');
$explicit = $n->normalize('r',['type'=>'relateditems','app_id'=>'3'], [2,3], sourceApp: 2);
check($explicit['relation']['target_application_id'] === 3 && $explicit['relation']['target_status'] === 'configured' && $explicit['relation']['selectable_types'] === [], 'Explicit target and unrestricted types');
$denied = $n->normalize('r',['type'=>'relateditems','app_id'=>'4','selectable_types'=>['private']], [2,3], sourceApp: 2);
check($denied['relation']['target_status'] === 'unresolved' && $denied['relation']['selectable_types'] === null, 'No fallback on denied explicit target');
$invalid = $n->normalize('r',['type'=>'relateditems','app_id'=>true], [1,2], sourceApp: 2);
check($invalid['relation']['target_status'] === 'unresolved', 'Malformed explicit target');
$missing = $n->normalize('r',['type'=>'relateditems'], [3], sourceApp: 2);
check($missing['relation']['target_application_id'] === null, 'Unauthorized source context');
$cat = $n->normalize('c',['type'=>'relatedcategories','multiselect'=>'1'], [2], sourceApp: 2);
check($cat['relation']['target_application_id'] === 2 && $cat['relation']['target_status'] === 'context_default' && $cat['relation']['selectable_types'] === null && $cat['multiple'] === true, 'Category context and cardinality');
$single = $n->normalize('c',['type'=>'relatedcategories'], [2], sourceApp: 2);
check($single['multiple'] === false, 'Category default cardinality');
$malformed = $n->normalize('r',['type'=>'relateditems','selectable_types'=>['author', 123]], [2], sourceApp: 2);
check($malformed['relation']['selectable_types'] === null, 'Malformed type list remains unknown');
$nested = $n->normalize('g',['type'=>'group','element'=>[['type'=>'relateditems']]], [2], sourceApp: 2);
check($nested['children'][0]['relation']['target_application_id'] === 2, 'Nested source context');
echo "Field normalizer tests passed\n";
