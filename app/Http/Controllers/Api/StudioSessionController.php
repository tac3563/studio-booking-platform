<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListStudioSessionsRequest;
use App\Http\Resources\PublicClassSessionResource;
use App\Models\Studio;
use App\Queries\Timetable\PublishedSessions;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StudioSessionController extends Controller
{
    public function index(ListStudioSessionsRequest $request, Studio $studio, PublishedSessions $publishedSessions): AnonymousResourceCollection
    {
        $from = $request->from();
        $to = $request->to();

        $sessions = $publishedSessions->between(
            $studio,
            $from,
            $to->addDay(),
            $request->classTypeId(),
            $request->instructorId(),
        );

        return PublicClassSessionResource::collection($sessions)->additional([
            'meta' => [
                'studio' => ['name' => $studio->name, 'slug' => $studio->slug, 'timezone' => $studio->timezone],
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],
        ]);
    }
}
