<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require __DIR__ . '/../extension/administrator/src/Profile/ProfileDraft.php';
require __DIR__ . '/../extension/administrator/src/Profile/ScopeDraft.php';
require __DIR__ . '/../extension/administrator/src/Profile/MediaDestination.php';

use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ProfileDraft;

function check(bool $condition, string $message): void {
    if (!$condition) { throw new RuntimeException($message); }
}
function rejects(callable $call, string $message): void {
    try { $call(); } catch (InvalidArgumentException | UnexpectedValueException | JsonException $e) { return; }
    throw new RuntimeException($message);
}

$form = ['id'=>'0', 'revision'=>'0', 'name'=>' Redaktion – Beispiel ', 'description'=>'Entwurf'];
$draft = ProfileDraft::fromForm($form);
check($draft->name === 'Redaktion – Beispiel' && $draft->operations === [], 'Empty default');
check(json_decode($draft->policyJson(), true) === [
    'schema_version'=>2,'state'=>'draft','operation_intents'=>[],'scopes'=>[],
], 'Draft must have no active scope');
$draft = ProfileDraft::fromForm($form + ['operations'=>['content.create','structure.read']]);
check($draft->operations === ['structure.read','content.create'], 'Canonical operation order');
$existing = ProfileDraft::fromForm(array_replace($form, ['id'=>'23','revision'=>'2']));
check($existing->id === 23 && $existing->revision === 2, 'Existing identity');

foreach ([
    ['id'=>'-1'], ['id'=>'01'], ['id'=>'1e3'], ['id'=>['1']], ['id'=>'2147483648'],
    ['id'=>'2'], ['revision'=>'1'], ['id'=>'1','revision'=>'2147483648'],
    ['name'=>''], ['name'=>[]], ['name'=>str_repeat('ä',121)], ['name'=>'<script>'],
    ['name'=>"a\x00b"], ['name'=>"\xff"], ['description'=>str_repeat('x',501)],
    ['operations'=>'content.read'], ['operations'=>null], ['operations'=>['*']],
    ['operations'=>['content.delete']], ['operations'=>['content.read','content.read']],
    ['operations'=>['content.read'=>true]], ['operations'=>[false]], ['enabled'=>'1'],
    ['scopes'=>['all']], ['state'=>'active'],
] as $invalid) {
    rejects(static fn()=>ProfileDraft::fromForm(array_replace($form,$invalid)), 'Accepted malformed input: '.var_export($invalid,true));
}
rejects(static fn()=>ProfileDraft::fromForm('not an array'), 'Accepted non-form');
$policy = $draft->policyJson();
$row = ['id'=>'7','revision'=>'1','name'=>'Test','description'=>'','policy_json'=>$policy];
$stored = ProfileDraft::fromRow($row);
check($stored->id===7 && $stored->operations===$draft->operations, 'Storage round trip');
foreach ([
  '{}',
  '{"schema_version":3,"state":"draft","operation_intents":[],"scopes":[]}',
  '{"schema_version":1,"state":"active","operation_intents":[],"scopes":[]}',
  '{"schema_version":1,"state":"draft","operation_intents":[],"scopes":[1]}',
  '{"schema_version":1,"state":"draft","operation_intents":{},"scopes":[]}',
  '{"schema_version":1,"state":"draft","operation_intents":[],"scopes":{}}',
  '{"schema_version":1,"state":"draft","operation_intents":["content.delete"],"scopes":[]}',
  'invalid json',
] as $invalidPolicy) {
  rejects(static fn()=>ProfileDraft::fromRow(array_replace($row,['policy_json'=>$invalidPolicy])), 'Accepted invalid stored policy');
}
$old = ProfileDraft::fromRow(array_replace($row, ['policy_json'=>'{"schema_version":1,"state":"draft","operation_intents":["content.read"],"scopes":[]}']));
check($old->scopes === [] && $old->operations === ['content.read'], 'Read legacy version-one draft');
check(json_decode($old->policyJson(), true)['schema_version'] === 2, 'Upgrade policy lazily');
echo "Profile draft tests passed\n";
