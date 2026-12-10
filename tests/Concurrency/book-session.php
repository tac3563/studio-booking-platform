<?php

/*
 * Books a class from a separate PHP process, so concurrency tests get a second database
 * connection. Usage: php book-session.php {sessionId} {userId} {startAtMicrotime}
 */

use App\Actions\Bookings\BookClassSession;
use App\Enums\StudioRole;
use App\Exceptions\BookingRefusedException;
use App\Models\ClassSession;
use App\Models\Studio;
use App\Models\User;
use App\Support\CurrentStudio;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $sessionId, $userId, $startAt] = $argv;

$session = ClassSession::withoutGlobalScopes()->findOrFail((int) $sessionId);
app(CurrentStudio::class)->set(Studio::findOrFail($session->studio_id), StudioRole::Member);

// Both processes wait for the same moment, so their transactions overlap.
if ((float) $startAt > microtime(true)) {
    time_sleep_until((float) $startAt);
}

try {
    app(BookClassSession::class)->handle($session, User::findOrFail((int) $userId));
    echo 'booked';
} catch (BookingRefusedException $refused) {
    echo 'refused: '.$refused->getMessage();
}
