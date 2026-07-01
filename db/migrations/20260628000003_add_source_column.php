<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddSourceColumn extends AbstractMigration
{
    public function change(): void
    {
        $this->table('parse_runs')
            ->addColumn('source', 'string', ['limit' => 20, 'default' => 'olx', 'after' => 'version'])
            ->addIndex(['source'])
            ->update();

        $this->table('listings')
            ->addColumn('source', 'string', ['limit' => 20, 'default' => 'olx', 'after' => 'run_id'])
            ->addIndex(['source'])
            ->update();
    }
}
