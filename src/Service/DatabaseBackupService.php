<?php

namespace App\Service;

use Doctrine\DBAL\Connection;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\KernelInterface;

class DatabaseBackupService
{
    private Connection $connection;
    private string $backupDir;
    private Filesystem $filesystem;

    public function __construct(Connection $connection, KernelInterface $kernel)
    {
        $this->connection = $connection;
        $this->backupDir = $kernel->getProjectDir() . '/var/backups';
        $this->filesystem = new Filesystem();
    }

    public function createBackup(): string
    {
        if (!$this->filesystem->exists($this->backupDir)) {
            $this->filesystem->mkdir($this->backupDir);
        }

        $filename = 'backup_' . date('Y-m-d_His') . '.sql';
        $filePath = $this->backupDir . '/' . $filename;

        $sql = "-- ISISM Database Backup\n";
        $sql .= "-- Date: " . date('Y-m-d H:i:s') . "\n\n";

        // Get all tables
        $tables = $this->connection->createSchemaManager()->listTableNames();

        foreach ($tables as $table) {
            $sql .= "DROP TABLE IF EXISTS `$table`;\n";
            
            // Create table statement
            // Note: DBAL doesn't have a direct "SHOW CREATE TABLE" but we can execute it
            $createTable = $this->connection->fetchAssociative("SHOW CREATE TABLE `$table`")['Create Table'];
            $sql .= $createTable . ";\n\n";

            // Get data
            $rows = $this->connection->fetchAllAssociative("SELECT * FROM `$table`");
            foreach ($rows as $row) {
                $columns = array_keys($row);
                $values = array_map(function($val) {
                    if ($val === null) return 'NULL';
                    return $this->connection->quote($val);
                }, array_values($row));

                $sql .= "INSERT INTO `$table` (`" . implode("`, `", $columns) . "`) VALUES (" . implode(", ", $values) . ");\n";
            }
            $sql .= "\n";
        }

        $this->filesystem->dumpFile($filePath, $sql);

        return $filename;
    }

    public function listBackups(): array
    {
        if (!$this->filesystem->exists($this->backupDir)) {
            return [];
        }

        $files = scandir($this->backupDir, SCANDIR_SORT_DESCENDING);
        return array_filter($files, fn($f) => str_ends_with($f, '.sql'));
    }

    public function getBackupPath(string $filename): string
    {
        return $this->backupDir . '/' . $filename;
    }
}
