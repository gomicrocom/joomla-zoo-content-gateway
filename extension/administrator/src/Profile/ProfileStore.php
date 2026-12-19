<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace Gomicrocom\Component\Zoocontentgateway\Administrator\Profile;

defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/** Storage is restricted to the component's own table. No ZOO data access. */
final class ProfileStore
{
    private const TABLE = '#__zoocontentgateway_profiles';

    public function __construct(private readonly DatabaseInterface $db) {}

    public function all(): array
    {
        $query = $this->db->createQuery()
            ->select($this->db->quoteName(['id', 'revision', 'name', 'description', 'policy_json']))
            ->from($this->db->quoteName(self::TABLE))
            ->order($this->db->quoteName('name') . ' ASC, ' . $this->db->quoteName('id') . ' ASC');
        $this->db->setQuery($query);
        return array_map([ProfileDraft::class, 'fromRow'], $this->db->loadAssocList());
    }

    public function find(int $id): ?ProfileDraft
    {
        $query = $this->db->createQuery()
            ->select($this->db->quoteName(['id', 'revision', 'name', 'description', 'policy_json']))
            ->from($this->db->quoteName(self::TABLE))
            ->where($this->db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $this->db->setQuery($query);
        $row = $this->db->loadAssoc();
        return $row === null ? null : ProfileDraft::fromRow($row);
    }

    /** General profile edits can never replace the independently configured scopes. */
    public function save(ProfileDraft $draft, int $actor): bool
    {
        return $this->persist($draft, $actor, false);
    }

    /** Called only with an existing profile and a freshly validated local scope edit. */
    public function saveScopes(ProfileDraft $draft, int $actor): bool
    {
        if ($draft->id === 0) {
            throw new \InvalidArgumentException('Scope requires existing profile');
        }
        return $this->persist($draft, $actor, true);
    }

    /** Returns false for a stale revision or a missing record, without overwriting anything. */
    private function persist(ProfileDraft $draft, int $actor, bool $scopeEdit): bool
    {
        if ($actor <= 0 || $draft->name === '' || $draft->revision >= 2147483647) {
            throw new \InvalidArgumentException('Invalid profile save');
        }
        if ($draft->id !== 0) {
            $stored = $this->find($draft->id);
            if ($stored === null || $stored->revision !== $draft->revision) {
                return false;
            }
            if (!$scopeEdit) {
                $draft = $draft->withScopes($stored->scopes);
            } elseif ($stored->name !== $draft->name || $stored->description !== $draft->description
                || $stored->operations !== $draft->operations) {
                throw new \InvalidArgumentException('Scope edit cannot change profile metadata');
            }
        } elseif ($draft->scopes !== []) {
            throw new \InvalidArgumentException('New profile cannot contain scopes');
        }
        $name = $draft->name;
        $description = $draft->description;
        $json = $draft->policyJson();
        $time = gmdate('Y-m-d H:i:s');
        $nextRevision = $draft->revision + 1;
        $q = $this->db->createQuery();
        if ($draft->id === 0) {
            $q->insert($this->db->quoteName(self::TABLE))
                ->columns($this->db->quoteName(['name', 'description', 'policy_json', 'revision', 'updated_by', 'updated_at']))
                ->values(':name, :description, :policy, :nextRevision, :actor, :time');
        } else {
            $id = $draft->id;
            $expectedRevision = $draft->revision;
            $q->update($this->db->quoteName(self::TABLE))
                ->set([
                    $this->db->quoteName('name') . ' = :name',
                    $this->db->quoteName('description') . ' = :description',
                    $this->db->quoteName('policy_json') . ' = :policy',
                    $this->db->quoteName('revision') . ' = :nextRevision',
                    $this->db->quoteName('updated_by') . ' = :actor',
                    $this->db->quoteName('updated_at') . ' = :time',
                ])
                ->where($this->db->quoteName('id') . ' = :id')
                ->where($this->db->quoteName('revision') . ' = :expectedRevision')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->bind(':expectedRevision', $expectedRevision, ParameterType::INTEGER);
        }
        $q->bind(':name', $name)
            ->bind(':description', $description)
            ->bind(':policy', $json)
            ->bind(':nextRevision', $nextRevision, ParameterType::INTEGER)
            ->bind(':actor', $actor, ParameterType::INTEGER)
            ->bind(':time', $time);
        $this->db->setQuery($q);
        $this->db->execute();
        return $this->db->getAffectedRows() === 1;
    }
}
