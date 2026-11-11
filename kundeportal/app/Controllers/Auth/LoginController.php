<?php
declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Core\{Auth, Request, Response, Session, View};
use App\Models\{LoginAttempt, User};

final class LoginController
{
    public function show(Request $request): void
    {
        if ($user = Auth::user()) {
            Response::redirect($user['role'] === 'admin' && !Auth::isPreviewing() ? '/admin' : '/');
        }
        View::render('auth/login', ['title' => 'Velkommen tilbage']);
    }

    public function login(Request $request): void
    {
        $email = strtolower(trim($request->input('email')));
        if (strlen($email) > 254) {
            $email = '';
        }
        $password = $request->input('password');
        $attempts = new LoginAttempt();
        $locks = $attempts->lock($email, $request->ip());
        $user = null;
        $limited = false;
        try {
            $limited = $attempts->limited($email, $request->ip());
            if (!$limited) {
                $candidate = (new User())->byEmail($email);
                // Samme dyre hashkontrol, også når kontoen ikke findes.
                $hash = $candidate['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
                $verified = password_verify($password, $hash);
                if ($candidate && $verified && Auth::canLogin($candidate)) {
                    $user = $candidate;
                } else {
                    $attempts->record($email, $request->ip());
                }
            }
        } finally {
            $attempts->unlock($locks);
        }
        if ($limited) {
            Session::flash('Der har været for mange loginforsøg. Vent 15 minutter, og prøv igen.', 'error');
            Response::redirect('/login');
        }
        if (!$user) {
            Session::flash('E-mail eller adgangskode er forkert. Prøv igen.', 'error');
            Response::redirect('/login');
        }
        Auth::login($user);
        (new User())->loggedIn((int) $user['id']);
        Response::redirect($user['must_change_password'] ? '/konto' : ($user['role'] === 'admin' ? '/admin' : '/'));
    }

    public function logout(Request $request): void
    {
        Session::clear();
        Session::flash('Du er nu logget ud.');
        Response::redirect('/login');
    }
}
