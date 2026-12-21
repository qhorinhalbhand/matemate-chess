<?php
namespace Joomla\CMS {
    class Factory {
        public static function getApplication(): object { return new self(); }
        public function get(string $name): string { return 'synthetic-only'; }
    }
}
namespace {
    define('_JEXEC',1);
    use MateMate\Component\MateMate\Administrator\Shared\Archive;
    require __DIR__.'/../com_matemate/admin/src/Shared/Archive.php';

    /** Narrow SQL adapter for failure injection. InnoDB tests live in integration/archive-cases.php. */
    final class SnapshotFixture {
        private PDO $db;
        private string $sql;
        public function __construct() {
            $this->db=new PDO('sqlite::memory:');
            foreach (Archive::TABLES as $table) {
                $fields=match ($table) {
                    'series_events'=>'series_id INT, tournament_id INT',
                    'series_archive'=>'series_id INT',
                    'catalog_links'=>'player_id INT, source TEXT',
                    'migrations'=>'migration_id TEXT',
                    default=>'id INTEGER PRIMARY KEY, uuid TEXT, title TEXT',
                };
                $this->db->exec("CREATE TABLE $table ($fields)");
            }
            $this->db->exec('CREATE TABLE archives (id INTEGER PRIMARY KEY,created TEXT,payload TEXT)');
            $this->db->exec('CREATE TABLE archive_policy (setting TEXT,amount INT)');
            $this->db->exec("INSERT INTO players VALUES(1,'abc','Alice'),(2,'xyz','Bert')");
        }
        public function getPrefix(): string {return 'test_';}
        public function replacePrefix(string $sql): string {return str_replace(['#__matemate_',' FOR UPDATE','UTC_TIMESTAMP()'],['','','CURRENT_TIMESTAMP'],$sql);}
        public function setQuery(string $sql): self {$this->sql=$this->replacePrefix($sql);return $this;}
        public function execute(): void {$this->db->exec($this->sql);}
        public function quote(string $value): string {return $this->db->quote($value);}
        public function insertid(): int {return (int)$this->db->lastInsertId();}
        public function loadAssocList(?string $key=null, ?string $column=null): array {
            $rows=$this->db->query($this->sql)->fetchAll(PDO::FETCH_ASSOC);
            return $key ? array_column($rows,$column,$key) : $rows;
        }
        public function loadResult(): mixed {return $this->db->query($this->sql)->fetchColumn();}
        public function getTableColumns(string $name): array {return array_column($this->db->query("PRAGMA table_info($name)")->fetchAll(PDO::FETCH_ASSOC),'type','name');}
        public function insertObject(string $table,object $row): bool {
            $fields=implode(',',array_keys((array)$row));
            $params=implode(',',array_fill(0,count((array)$row),'?'));
            return $this->db->prepare($this->replacePrefix("INSERT INTO $table ($fields) VALUES ($params)"))->execute(array_values((array)$row));
        }
        public function transactionStart(): void {$this->db->beginTransaction();}
        public function transactionCommit(): void {$this->db->commit();}
        public function transactionRollback(): void {$this->db->rollBack();}
    }

    $db=new SnapshotFixture();
    Archive::automatic($db,'round');
    if (Archive::history($db)) throw new Exception('Unexpected automatic snapshot');
    $db->setQuery("INSERT INTO archive_policy VALUES ('keep',2),('round',1)")->execute();
    Archive::automatic($db,'round');
    $before=Archive::rows($db);
    try { Archive::remove($db,1); throw new Exception('Removed last copy'); } catch (DomainException) {}
    $stored=Archive::inspect($db,Archive::load($db,1));
    if ($stored!==$before) throw new Exception('Snapshot mismatch');
    $db->setQuery("UPDATE players SET title='Changed' WHERE id=2")->execute();
    $state=static fn()=>hash('sha256',serialize(Archive::rows($db)));
    try {
        Archive::restore($db,$stored,hash('sha256',serialize($before)));
        throw new Exception('Stale preview accepted');
    } catch (DomainException) {}
    $changed=$state();
    $db->setQuery("CREATE TRIGGER interrupt BEFORE INSERT ON players WHEN NEW.id=2 BEGIN SELECT RAISE(ABORT,'interrupt'); END")->execute();
    try { Archive::restore($db,$stored,$changed); throw new Exception('Expected interrupted insert'); }
    catch (PDOException $e) { if (!str_contains($e->getMessage(),'interrupt')) throw $e; }
    if ($state()!==$changed) throw new Exception('Partial writes');
    $db->setQuery('DROP TRIGGER interrupt')->execute();
    Archive::restore($db,$stored,$changed);
    if (Archive::rows($db)!==$before || count(Archive::history($db))!==2) throw new Exception('Restore or retention mismatch');
    echo "Restore, rollback, stale state, retention and automation checked\n";
}
