<?php

namespace App\Actions\Reports;

use App\Jobs\ExportTickets;
use App\Models\Export;
use App\Models\Ticket;
use App\Models\User;
use App\Support\DateRange;
use Illuminate\Support\Facades\Gate;

final class RequestTicketExport
{
    public function handle(User $user, DateRange $range): Export
    {
        Gate::forUser($user)->authorize('viewReports', Ticket::class);

        $export = new Export;
        $export->forceFill([
            'user_id' => $user->id,
            'from_date' => $range->from,
            'to_date' => $range->to,
        ])->save();

        ExportTickets::dispatch($export);

        return $export;
    }
}
