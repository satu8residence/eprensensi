<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('hrd_hak_cuti') && !Schema::hasColumn('hrd_hak_cuti', 'cuti_terpakai_tambahan')) {
            Schema::table('hrd_hak_cuti', function (Blueprint $table) {
                $table->integer('cuti_terpakai_tambahan')->default(0)->after('jml_hari');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('hrd_hak_cuti') && Schema::hasColumn('hrd_hak_cuti', 'cuti_terpakai_tambahan')) {
            Schema::table('hrd_hak_cuti', function (Blueprint $table) {
                $table->dropColumn('cuti_terpakai_tambahan');
            });
        }
    }
};
