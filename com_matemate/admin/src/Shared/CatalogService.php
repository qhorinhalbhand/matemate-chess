<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use DomainException;

require_once __DIR__.'/CatalogParser.php';
require_once __DIR__.'/CatalogClubs.php';
require_once __DIR__.'/CatalogReview.php';

final class CatalogService
{
    use CatalogClubs, CatalogReview;

    private static function transaction(callable $work): mixed
    {
        $db = MateMateService::db();
        $db->transactionStart();
        try {
            $result = $work($db);
            $db->transactionCommit();
            return $result;
        } catch (\Throwable $e) {
            $db->transactionRollback();
            throw $e;
        }
    }

    private static function source(string $source): string
    {
        if (!isset(CatalogParser::LIMITS[$source])) throw new DomainException('COM_MATEMATE_CATALOG_INVALID');
        return MateMateService::db()->quote($source);
    }

    /** Serialize each feed independently. DML only, so validation/duplicate failures roll back. */
    public static function replace(string $source, string $file, string $country = '', ?int &$skipped = null): int
    {
        $quoted = self::source($source);
        try {
            return self::transaction(static function ($db) use ($quoted, $source, $file, $country, &$skipped) {
                self::clearRows($db, $quoted);
                $insert = 'INSERT INTO #__matemate_catalog (source,external_id,name,dwz,elo,rapid_elo,blitz_elo,first_name,last_name,birth_year,gender,birth_date,club,club_id,fide_id) VALUES ';
                $batch = [];
                $memberships = [];
                $seen = [];
                $count = 0;
                foreach (CatalogParser::rows($source, $file, $country, $skipped) as $row) {
                    [$id,$name,$dwz,$elo,$rapid,$blitz,$first,$last,$year,$gender,$date,$club] = $row;
                    $clubId = $row[12] ?? '';
                    $fide = $row[13] ?? '';
                    if ($source === 'dsb') {
                        // Each club membership can repeat the same person in the export.
                        $fingerprint = hash('sha256', serialize([...array_slice($row,0,11),$fide]), true);
                        if (isset($seen[$id])) {
                            if ($seen[$id] !== $fingerprint) throw new DomainException('COM_MATEMATE_CATALOG_STAGE_ID');
                            if ($clubId !== '' || $club !== '') {
                                $memberships[] = '('.$quoted.','.$db->quote($id).','.$db->quote($clubId).','.$db->quote($club).')';
                                if (count($memberships) === 500) self::flushMemberships($db,$memberships);
                            }
                            continue;
                        }
                        $seen[$id] = $fingerprint;
                    }
                    $batch[] = '('.$quoted.','.$db->quote($id).','.$db->quote($name).",$dwz,$elo,$rapid,$blitz,"
                        .$db->quote($first).','.$db->quote($last).','.$year.','.$db->quote($gender).','
                        .($date ? $db->quote($date) : 'NULL').','.$db->quote($club).','.$db->quote($clubId).','.$db->quote($fide).')';
                    ++$count;
                    if (count($batch) === 500) {
                        $db->setQuery($insert.implode(',', $batch))->execute();
                        $batch = [];
                    }
                }
                if ($memberships) self::flushMemberships($db,$memberships);
                if ($batch) $db->setQuery($insert.implode(',', $batch))->execute();
                $db->setQuery('UPDATE #__matemate_catalog_status SET entries='.$count.', country='.$db->quote($country).', skipped='.$skipped.', imported=UTC_TIMESTAMP() WHERE source='.$quoted)->execute();
                return $count;
            });
        } catch (DomainException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new DomainException('COM_MATEMATE_CATALOG_STAGE_STORE', 0, $e);
        }
    }

    private static function flushMemberships(object $db, array &$memberships): void
    {
        $db->setQuery('INSERT INTO #__matemate_catalog_clubs (source,external_id,club_id,club) VALUES '
            .implode(',', $memberships).' ON DUPLICATE KEY UPDATE club=VALUES(club)')->execute();
        $memberships = [];
    }

    private static function clearRows(object $db, string $quoted): void
    {
        $db->setQuery('INSERT INTO #__matemate_catalog_status (source) VALUES ('.$quoted.')'
            .' ON DUPLICATE KEY UPDATE source=VALUES(source)')->execute();
        $db->setQuery('DELETE FROM #__matemate_catalog_clubs WHERE source='.$quoted)->execute();
        $db->setQuery('DELETE FROM #__matemate_catalog WHERE source='.$quoted)->execute();
    }

    public static function clear(string $source): void
    {
        $quoted = self::source($source);
        self::transaction(static function ($db) use ($quoted) {
            self::clearRows($db, $quoted);
            $db->setQuery('DELETE FROM #__matemate_catalog_status WHERE source='.$quoted)->execute();
        });
    }

    public static function search(string $query): array
    {
        $db = MateMateService::db();
        if (trim($query) === '' || mb_strlen($query) > 190) return [];
        $prefix = strtr($query, ['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
        return $db->setQuery('SELECT c.*,l.player_id FROM #__matemate_catalog c LEFT JOIN #__matemate_catalog_links l'
            .' ON l.source=c.source AND l.external_id=c.external_id WHERE c.external_id='.$db->quote($query)
            .' OR name LIKE '.$db->quote($prefix)." ESCAPE '!' ORDER BY (c.external_id=".$db->quote($query)
            .') DESC,c.name,c.source,c.external_id', 0, 25)->loadObjectList();
    }

    public static function links(int $player): array
    {
        return MateMateService::db()->setQuery('SELECT l.source,l.external_id,c.fide_id,c.name,c.dwz,c.elo,c.rapid_elo,c.blitz_elo,c.first_name,c.last_name,c.birth_year,c.gender,c.birth_date,c.club'
            .' FROM #__matemate_catalog_links l LEFT JOIN #__matemate_catalog c'
            .' ON c.source=l.source AND c.external_id=l.external_id WHERE l.player_id='.$player)->loadObjectList();
    }

    public static function digest(object $row, ?object $player = null): string
    {
        $values = [$row->source,$row->external_id,$row->name,$row->dwz,$row->elo,$row->rapid_elo,$row->blitz_elo,
            $row->first_name,$row->last_name,$row->birth_year,$row->gender,$row->birth_date,$row->club];
        if ($player) {
            foreach ([...self::ratingFields($row->source),'birth_date','birth_year','club'] as $field) $values[] = $player->$field;
        }
        return hash('sha256', json_encode(array_map('strval', $values), JSON_THROW_ON_ERROR));
    }

    public static function ratingFields(string $source): array
    {
        return $source === 'dsb' ? ['dwz'] : ['elo','rapid_elo','blitz_elo'];
    }

    public static function personalId(string $source, string $id): bool
    {
        return $source === 'fide' || (bool)preg_match('/^(?:NU)?[1-9][0-9]{0,15}$/D', $id);
    }

    private static function lockedRow(object $db, string $quoted, string $id): object
    {
        $row = $db->setQuery('SELECT * FROM #__matemate_catalog WHERE source='.$quoted.' AND external_id='.$db->quote($id).' FOR UPDATE')->loadObject();
        if (!$row || !self::personalId($row->source, $row->external_id)) throw new DomainException('COM_MATEMATE_CATALOG_INVALID');
        return $row;
    }

    private static function owner(object $db, string $quoted, string $id): int
    {
        return (int)$db->setQuery('SELECT player_id FROM #__matemate_catalog_links WHERE source='.$quoted
            .' AND external_id='.$db->quote($id).' FOR UPDATE')->loadResult();
    }

    /** Registration runs under the caller's tournament transaction. Never update a linked profile. */
    public static function onsite(object $db,array $choice): int
    {
        $fail=static fn()=>throw new DomainException('COM_MATEMATE_REG_REVIEW');
        $db->setQuery('SELECT source FROM #__matemate_catalog_status ORDER BY source FOR UPDATE')->loadObjectList();
        $row=self::lockedRow($db,self::source($choice['source']),$choice['key']);
        $ids=self::memberIdentities($db,$row);
        if (!$ids) $fail();
        $rows=[$row->source=>$row];
        if (isset($ids['fide'])) {
            $fide=$db->quote($ids['fide']);
            $matches=$db->setQuery("SELECT * FROM #__matemate_catalog WHERE (source='dsb' AND fide_id=$fide)"
                ." OR (source='fide' AND external_id=$fide) ORDER BY source LIMIT 3 FOR UPDATE")->loadObjectList();
            foreach ($matches as $peer) {
                if (!self::personalId($peer->source,$peer->external_id)
                    || (isset($ids[$peer->source]) && $ids[$peer->source]!==$peer->external_id)) $fail();
                $rows[$peer->source]=$peer;
                $ids[$peer->source]=$peer->external_id;
            }
        }
        ksort($rows);
        if (!hash_equals(RegistrationDesk::revision(...array_values($rows)),$choice['revision'])) $fail();
        $owner=0;
        foreach ($ids as $source=>$id) {
            $other=self::owner($db,self::source($source),$id);
            if ($other && $owner && $owner!==$other) $fail();
            $owner=$other ?: $owner;
        }
        if ($owner) {
            $profile=$db->setQuery('SELECT * FROM #__matemate_players WHERE id='.$owner.' FOR UPDATE')->loadObject();
            if (!$profile || !$profile->active) $fail();
            foreach (self::links($owner) as $link) {
                if (isset($ids[$link->source]) && $ids[$link->source]!==$link->external_id) $fail();
            }
            // Existing profiles and their other links require separate review by a player manager.
            return $owner;
        }
        $data=['active'=>1,'membership_status'=>'guest','public_visibility'=>'hidden'];
        foreach ($rows as $item) {
            foreach (['first_name','last_name'] as $name) {
                if (!trim($item->$name) || mb_strlen($item->$name)>120 || strip_tags($item->$name)!==$item->$name) $fail();
            }
            if (self::nameKey($item)!==self::nameKey($row)) $fail();
            if (!empty($data['birth_year']) && $item->birth_year && $data['birth_year']!=$item->birth_year) $fail();
            foreach (['first_name','last_name','club','birth_year','dwz','elo','rapid_elo','blitz_elo'] as $field) {
                if ($item->$field && (empty($data[$field]) || in_array($field,self::ratingFields($item->source),true))) {
                    $data[$field]=$item->$field;
                }
            }
        }
        $same=$db->setQuery('SELECT id FROM #__matemate_players WHERE first_name='.$db->quote($data['first_name'])
            .' AND last_name='.$db->quote($data['last_name']).' LIMIT 1 FOR UPDATE')->loadResult();
        if ($same) $fail();
        $player=MateMateService::savePlayerRecord($data,0,$row->source);
        foreach ($ids as $source=>$id) {
            $db->setQuery('INSERT INTO #__matemate_catalog_links (player_id,source,external_id) VALUES ('
                .$player.','.self::source($source).','.$db->quote($id).')')->execute();
        }
        return $player;
    }

    public static function create(string $source, string $id, string $digest, string $first, string $last): int
    {
        $quoted = self::source($source);
        return self::transaction(static function ($db) use ($quoted,$id,$digest,$first,$last) {
            $row = self::lockedRow($db, $quoted, $id);
            if ($existing = self::owner($db, $quoted, $id)) return $existing;
            $identities = self::memberIdentities($db,$row);
            if (!$identities) throw new DomainException('COM_MATEMATE_CATALOG_CONFLICT');
            foreach ($identities as $feed=>$external) {
                if ($feed !== $row->source && self::owner($db,self::source($feed),$external)) {
                    throw new DomainException('COM_MATEMATE_CATALOG_CONFLICT');
                }
            }
            if (!hash_equals(self::digest($row), $digest) || mb_strlen($first) > 120 || mb_strlen($last) > 120) {
                throw new DomainException('COM_MATEMATE_CATALOG_INVALID');
            }
            $player = MateMateService::savePlayerRecord(['first_name'=>$first, 'last_name'=>$last, 'active'=>1] + (array)$row, 0, $row->source);
            $db->setQuery('INSERT INTO #__matemate_catalog_links (player_id,source,external_id) VALUES ('
                .$player.','.$quoted.','.$db->quote($id).')')->execute();
            return $player;
        });
    }

    public static function link(int $player, string $source, string $id, bool $apply, ?string $digest = null): void
    {
        $quoted = self::source($source);
        self::transaction(static function ($db) use ($player,$source,$quoted,$id,$apply,$digest) {
            $row = self::lockedRow($db, $quoted, $id);
            $profile = $db->setQuery('SELECT * FROM #__matemate_players WHERE id='.$player.' FOR UPDATE')->loadObject();
            if (!$profile || ($digest !== null && !hash_equals(self::digest($row, $profile), $digest))) {
                throw new DomainException('COM_MATEMATE_CATALOG_INVALID');
            }
            $ids=self::memberIdentities($db,$row);
            if (!$ids) throw new DomainException('COM_MATEMATE_CATALOG_CONFLICT');
            foreach ($ids as $feed=>$external) {
                $other=self::owner($db,self::source($feed),$external);
                if ($other && $other!==$player) throw new DomainException('COM_MATEMATE_CATALOG_CONFLICT');
            }
            foreach (self::links($player) as $link) {
                if (isset($ids[$link->source]) && $ids[$link->source]!==$link->external_id) {
                    throw new DomainException('COM_MATEMATE_CATALOG_CONFLICT');
                }
                if ($source==='fide' && $link->source==='dsb' && !empty($link->fide_id) && $link->fide_id!==$id) {
                    throw new DomainException('COM_MATEMATE_CATALOG_CONFLICT');
                }
            }
            $owner = self::owner($db, $quoted, $id);
            if ($owner && $owner !== $player) throw new DomainException('COM_MATEMATE_CATALOG_CONFLICT');
            $existing = $db->setQuery('SELECT external_id FROM #__matemate_catalog_links WHERE player_id='.$player
                .' AND source='.$quoted.' FOR UPDATE')->loadResult();
            if ($existing === null) {
                $db->setQuery('INSERT INTO #__matemate_catalog_links (player_id,source,external_id) VALUES ('
                    .$player.','.$quoted.','.$db->quote($row->external_id).')')->execute();
            } elseif ((string)$existing !== $row->external_id) {
                throw new DomainException('COM_MATEMATE_CATALOG_CONFLICT');
            }
            if ($apply) self::updateProfile($db, $profile, [$row]);
        });
    }

    /** Rows are in source order. A full date always takes precedence over a year. */
    private static function updateProfile(object $db, object $profile, array $rows): bool
    {
        $values = [];
        foreach ($rows as $row) {
            foreach (self::ratingFields($row->source) as $field) {
                if ((int)$row->$field > 0) $values[$field] = (int)$row->$field;
            }
            if ($row->club !== '') $values['club'] ??= $row->club;
            if ($row->birth_date && !isset($values['birth_date'])) {
                $values['birth_date'] = $row->birth_date;
                $values['birth_year'] = (int)$row->birth_year;
            } elseif (!$profile->birth_date && $row->birth_year) {
                $values['birth_year'] ??= (int)$row->birth_year;
            }
        }
        $updates = [];
        foreach ($values as $field=>$value) {
            if ((string)$profile->$field !== (string)$value) $updates[] = $field.'='.$db->quote((string)$value);
        }
        if (!$updates) return false;
        foreach ($rows as $row) {
            $ratings=array_intersect_key($values,array_flip(self::ratingFields($row->source)));
            PlayerProfile::log($db,(int)$profile->id,$profile,(object)$ratings,$row->source);
        }
        $db->setQuery('UPDATE #__matemate_players SET '.implode(',', $updates)
            .', modified=UTC_TIMESTAMP() WHERE id='.(int)$profile->id)->execute();
        return true;
    }

    /** Lock linked identities, current catalog values and profiles for the whole refresh. */
    public static function refreshAll(): int
    {
        return self::transaction(static function ($db) {
            $count = $after = 0;
            do {
                $profiles = $db->setQuery('SELECT p.* FROM #__matemate_players p WHERE p.id>'.$after
                    .' AND EXISTS (SELECT 1 FROM #__matemate_catalog_links l WHERE l.player_id=p.id)'
                    .' ORDER BY p.id LIMIT 250 FOR UPDATE')->loadObjectList();
                if (!$profiles) break;
                $last = (int)end($profiles)->id;
                $linked = [];
                $rows = $db->setQuery('SELECT l.player_id,c.* FROM #__matemate_catalog_links l'
                    .' INNER JOIN #__matemate_catalog c ON c.source=l.source AND c.external_id=l.external_id'
                    .' WHERE l.player_id>'.$after.' AND l.player_id<='.$last.' ORDER BY l.player_id,l.source FOR UPDATE')->loadObjectList();
                foreach ($rows as $row) {
                    if (self::personalId($row->source,$row->external_id)) $linked[$row->player_id][] = $row;
                }
                foreach ($profiles as $profile) {
                    if (self::updateProfile($db,$profile,$linked[$profile->id] ?? [])) ++$count;
                }
                $after = $last;
            } while (count($profiles) === 250);
            return $count;
        });
    }

    public static function unlink(int $player, string $source, string $id): void
    {
        $db = MateMateService::db();
        $db->setQuery('DELETE FROM #__matemate_catalog_links WHERE player_id='.$player.' AND source='.self::source($source)
            .' AND external_id='.$db->quote($id))->execute();
    }
}
