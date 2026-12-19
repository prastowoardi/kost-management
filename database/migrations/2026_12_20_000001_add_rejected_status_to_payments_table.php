<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE payments MODIFY COLUMN status ENUM('pending', 'paid', 'overdue', 'rejected') NOT NULL DEFAULT 'pending'");

            return;
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->enum('status', ['pending', 'paid', 'overdue', 'rejected'])->default('pending')->change();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::table('payments')->where('status', 'rejected')->update(['status' => 'overdue']);
            DB::statement("ALTER TABLE payments MODIFY COLUMN status ENUM('pending', 'paid', 'overdue') NOT NULL DEFAULT 'pending'");

            return;
        }

        DB::table('payments')->where('status', 'rejected')->update(['status' => 'overdue']);
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('status', ['pending', 'paid', 'overdue'])->default('pending')->change();
        });
    }
};
