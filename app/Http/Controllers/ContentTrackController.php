<?php

namespace App\Http\Controllers;

use App\Support\ContentTracker;
use Illuminate\Http\Request;

class ContentTrackController extends Controller
{
    public function redirect(Request $request, string $type, int $id)
    {
        $contactId = $request->integer('c') ?: null;
        $campaignId = $request->integer('k') ?: null;
        if (! ContentTracker::valid($type, $id, $contactId, $campaignId, $request->query('s'))) {
            abort(403);
        }

        $destination = ContentTracker::destination($type, $id) ?: url('/');
        ContentTracker::record($type, $id, $contactId, $campaignId);

        return redirect()->away($destination);
    }
}
