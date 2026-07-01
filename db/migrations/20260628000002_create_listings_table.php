<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateListingsTable extends AbstractMigration
{
    public function change(): void
    {
        $table = $this->table('listings');
        $table
            ->addColumn('run_id', 'biginteger', ['null' => false, 'signed' => false])
            ->addColumn('external_id', 'string', ['limit' => 64, 'null' => false])
            ->addColumn('title', 'string', ['limit' => 500, 'null' => false])
            ->addColumn('price', 'decimal', ['precision' => 14, 'scale' => 2, 'null' => true])
            ->addColumn('currency', 'string', ['limit' => 8, 'null' => true])
            ->addColumn('url', 'text', ['null' => false])
            ->addColumn('location', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('posted_at', 'string', ['limit' => 100, 'null' => true])
            ->addColumn('description', 'text', ['null' => true])
            ->addColumn('main_image_url', 'text', ['null' => true])
            ->addColumn('images', 'json', ['null' => true])
            ->addColumn('seller_external_id', 'string', ['limit' => 64, 'null' => true])
            ->addColumn('seller_name', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('seller_profile_url', 'text', ['null' => true])
            ->addColumn('seller_active_count', 'integer', ['null' => true])
            ->addColumn('parsed_at', 'timestamp', ['null' => true, 'timezone' => true])
            ->addColumn('created_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP', 'timezone' => true])
            ->addColumn('updated_at', 'timestamp', ['null' => true, 'timezone' => true])
            ->addForeignKey('run_id', 'parse_runs', 'id', ['delete' => 'CASCADE', 'update' => 'NO_ACTION'])
            ->addIndex(['run_id', 'external_id'], ['unique' => true])
            ->addIndex(['title'])
            ->addIndex(['price'])
            ->addIndex(['location'])
            ->addIndex(['posted_at'])
            ->create();
    }
}
