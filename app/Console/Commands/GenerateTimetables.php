<?php

namespace App\Console\Commands;

use App\Jobs\Timetable\GenerateClassSessions;
use App\Models\Studio;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('timetable:generate')]
#[Description('Queue a job per studio to fill its timetable four weeks ahead')]
class GenerateTimetables extends Command
{
    public function handle(): int
    {
        Studio::query()->select('id')->chunkById(500, function ($studios): void {
            foreach ($studios as $studio) {
                GenerateClassSessions::dispatch($studio->id);
            }
        });

        return self::SUCCESS;
    }
}
