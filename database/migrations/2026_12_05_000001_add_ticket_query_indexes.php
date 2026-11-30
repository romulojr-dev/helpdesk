<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for the listings and the dashboard, chosen from the query plans
 * recorded in docs/METRICS.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            // The inbox orders by the position of a status and a priority, not by
            // their spelling. Computed columns let an index hold that order.
            $table->unsignedTinyInteger('status_rank')->virtualAs("field(status, 'open', 'pending', 'resolved', 'closed')");
            $table->unsignedTinyInteger('priority_rank')->virtualAs("field(priority, 'low', 'medium', 'high', 'urgent')");

            $table->index('status');
            $table->index('created_at');
            $table->index('updated_at');
            // Holds every column the dashboard reads, so it never touches the rows.
            $table->index(['resolved_at', 'created_at', 'first_responded_at', 'priority'], 'tickets_dashboard_index');
        });

        // The schema builder cannot express a descending column.
        DB::statement('create index tickets_needs_reply_index on tickets (status_rank, priority_rank desc, created_at)');
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex('tickets_needs_reply_index');
            $table->dropIndex('tickets_dashboard_index');
            $table->dropIndex(['status']);
            $table->dropIndex(['created_at']);
            $table->dropIndex(['updated_at']);
            $table->dropColumn(['status_rank', 'priority_rank']);
        });
    }
};
