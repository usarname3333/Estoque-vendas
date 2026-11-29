<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'supplier_name')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('supplier_name', 150)->nullable()->after('supplier_id');
            });
        }

        // Migrar dados existentes: copiar nome do fornecedor vinculado (compatível com SQLite)
        DB::statement('
            UPDATE products
            SET supplier_name = (
                SELECT suppliers.name
                FROM suppliers
                WHERE suppliers.id = products.supplier_id
            )
            WHERE products.supplier_id IS NOT NULL
        ');
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('supplier_name');
        });
    }
};
