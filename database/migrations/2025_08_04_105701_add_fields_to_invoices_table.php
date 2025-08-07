<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->date('issue_date')->nullable()->after('reference');
            $table->decimal('subtotal', 10, 2)->nullable()->after('due_date');
            $table->decimal('tax_rate', 5, 2)->default(0)->after('subtotal');
            $table->text('notes')->nullable()->after('total');
            $table->index(['reference', 'status', 'issue_date']);
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex(['reference', 'status', 'issue_date']);
            $table->dropColumn(['issue_date', 'subtotal', 'tax_rate', 'notes']);
        });
    }
};
