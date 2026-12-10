<?php

namespace App\Http\Controllers\Demo;

use App\Enums\StudioRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\DemoAccounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DemoLoginController extends Controller
{
    public function store(Request $request, StudioRole $role): RedirectResponse
    {
        abort_unless(config('demo.logins'), 404);

        $user = User::where('email', DemoAccounts::email($role))->first();

        abort_if($user === null, 404);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->to(match ($role) {
            StudioRole::Owner => route('studios.overview.index', DemoAccounts::STUDIO_SLUG),
            StudioRole::Instructor => route('studios.teaching.index', DemoAccounts::STUDIO_SLUG),
            StudioRole::Member => route('timetable.show', DemoAccounts::STUDIO_SLUG),
        });
    }
}
