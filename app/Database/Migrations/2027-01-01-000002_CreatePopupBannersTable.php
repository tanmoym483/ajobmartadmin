<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePopupBannersTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'title'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'image'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'link_url'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'frequency'  => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'day'],
            'sort_order' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'start_date' => ['type' => 'DATE', 'null' => true],
            'end_date'   => ['type' => 'DATE', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('popup_banners', true);
    }

    public function down()
    {
        $this->forge->dropTable('popup_banners', true);
    }
}
