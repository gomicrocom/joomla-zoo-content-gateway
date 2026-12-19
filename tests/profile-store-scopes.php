<?php
// SPDX-License-Identifier: GPL-3.0-or-later

// Query/row stubs to exercise persistence control flow, not Joomla or SQL execution.
namespace Joomla\Database {
    interface DatabaseInterface {}
    final class ParameterType { public const INTEGER = 'integer'; }
}
namespace {
    define('_JEXEC', 1);
    foreach (['ProfileDraft','MediaDestination','ScopeDraft','ProfileStore'] as $class) {
        require __DIR__ . '/../extension/administrator/src/Profile/' . $class . '.php';
    }
    use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ProfileDraft;
    use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ScopeDraft;
    use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ProfileStore;
    function check(bool $value, string $reason): void { if (!$value) throw new RuntimeException($reason); }
    final class FakeQuery {
        public array $binds = [];
        public string $operation = '';
        public array $where = [];
        public function select($what): self { $this->operation='select'; return $this; }
        public function from($table): self { check($table==='#__zoocontentgateway_profiles','Wrong table'); return $this; }
        public function update($table): self { check($table==='#__zoocontentgateway_profiles','Wrong table'); $this->operation='update'; return $this; }
        public function set($value): self { return $this; }
        public function where($predicate): self { $this->where[]=$predicate; return $this; }
        public function bind($name, $value, $type=null): self { $this->binds[$name]=$value; return $this; }
    }
    final class FakeDb implements \Joomla\Database\DatabaseInterface {
        public ?FakeQuery $q = null;
        public int $affected = 0;
        public int $writes = 0;
        public bool $race = false;
        public function __construct(public array $row) {}
        public function createQuery(): FakeQuery { return new FakeQuery(); }
        public function quoteName($value) { return $value; }
        public function setQuery($query): void { $this->q=$query; }
        public function loadAssoc(): ?array { return $this->q->binds[':id']===$this->row['id'] ? $this->row : null; }
        public function execute(): void {
            check($this->q->operation==='update','Expected update');
            check(in_array('id = :id',$this->q->where,true) && in_array('revision = :expectedRevision',$this->q->where,true),'Missing optimistic SQL condition');
            $this->affected=0;
            if ($this->race) $this->row['revision']++;
            $b=$this->q->binds;
            if ($b[':id']!==$this->row['id'] || $b[':expectedRevision']!==$this->row['revision']) return;
            $this->row['name']=$b[':name'];
            $this->row['description']=$b[':description'];
            $this->row['policy_json']=$b[':policy'];
            $this->row['revision']=$b[':nextRevision'];
            $this->affected=1;
            $this->writes++;
        }
        public function getAffectedRows(): int { return $this->affected; }
    }
    $scope=ScopeDraft::fromStored((object)['application_id'=>1,'type_alias'=>'entry','categories'=>[2],
        'fields'=>['title'],'relations'=>[],'media'=>[],'fingerprint'=>str_repeat('a',64)]);
    $draft=ProfileDraft::fromForm(['id'=>'7','revision'=>'1','name'=>'P','description'=>'before'])->replaceScope('1:entry',$scope);
    $db=new FakeDb(['id'=>7,'revision'=>1,'name'=>'P','description'=>'before','policy_json'=>$draft->policyJson()]);
    $store=new ProfileStore($db);
    $edit=ProfileDraft::fromForm(['id'=>'7','revision'=>'1','name'=>'P','description'=>'after']);
    check($store->save($edit,5),'Ordinary profile save');
    $fresh=$store->find(7);
    check($fresh->description==='after' && $fresh->revision===2 && $fresh->scope('1:entry')?->toArray()===$scope->toArray(),'General edit preserves scope');
    check(!$store->saveScopes($draft->replaceScope('1:entry',null),5) && $db->writes===1,'Stale scope edit rejected');
    $db->race=true;
    check(!$store->saveScopes($fresh->replaceScope('1:entry',null),5) && $db->writes===1,'Concurrent change after read rejected by SQL revision');
    $db->race=false;
    $fresh=$store->find(7);
    check($store->saveScopes($fresh->replaceScope('1:entry',null),5),'Scope removal saved');
    $fresh=$store->find(7);
    check($fresh->scopes===[] && $fresh->description==='after','Scope removal preserves metadata');
    echo "Profile store scope preservation tests passed\n";
}
