<?php

namespace App\Http\Controllers\Web;

use App\Filament\Pages\ValidationBoard;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Shared\Application\OperationalEventRecorder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class LoginController extends Controller
{
    public function __construct(
        private readonly OperationalEventRecorder $eventRecorder,
    ) {}

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = User::query()->where('email', $request->string('email')->toString())->first();

        if (! $user || ! Hash::check($request->string('password')->toString(), $user->password)) {
            throw ValidationException::withMessages([
                'email' => __('ui.auth.invalid_credentials'),
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => __('ui.auth.inactive_user'),
            ]);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        $context = [
            'user_id' => $user->id,
            'email' => $user->email,
            'ip' => $request->ip(),
        ];
        logger()->info('auth.login_succeeded', $context);
        $this->eventRecorder->record('auth.login_succeeded', $context);

        return redirect()->intended(ValidationBoard::getUrl(panel: 'admin'));
    }

    public function destroy(): RedirectResponse
    {
        $user = Auth::user();
        Auth::guard('web')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        if ($user instanceof User) {
            $context = [
                'user_id' => $user->id,
                'email' => $user->email,
                'ip' => request()->ip(),
            ];
            logger()->info('auth.logout_succeeded', $context);
            $this->eventRecorder->record('auth.logout_succeeded', $context);
        }

        return redirect()->route('login');
    }
}
