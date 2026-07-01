<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateParseRunsTable extends AbstractMigration
{
    public function change(): void
    {
        $table = $this->table('parse_runs');
        $table
            ->addColumn('version', 'integer', ['null' => false])
            ->addColumn('category_url', 'text', ['null' => false])
            ->addColumn('params', 'json', ['null' => true])
            ->addColumn('status', 'string', ['limit' => 20, 'default' => 'running'])
            ->addColumn('total_count', 'integer', ['default' => 0])
            ->addColumn('error_count', 'integer', ['default' => 0])
            ->addColumn('started_at', 'timestamp', ['null' => true, 'timezone' => true])
            ->addColumn('finished_at', 'timestamp', ['null' => true, 'timezone' => true])
            ->addColumn('created_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP', 'timezone' => true])
            ->addColumn('updated_at', 'timestamp', ['null' => true, 'timezone' => true])
            ->addIndex(['version'], ['unique' => true])
            ->create();
    }
}
