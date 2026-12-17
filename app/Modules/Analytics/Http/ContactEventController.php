<?php

namespace App\Modules\Analytics\Http;

use App\Modules\Analytics\Actions\RecordEvent;
use Illuminate\Http\Response;

final class ContactEventController
{
    public function __invoke(RecordEvent $events): Response
    {
        $events->record('supplier_contact_clicked');

        return response()->noContent();
    }
}
