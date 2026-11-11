<?php
declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Core\{Auth, Database, Mailer, Request, Response, Session, View};
use App\Models\{LoginAttempt, PasswordReset, User};

final class PasswordController
{
    public function forgot(Request $request): void
    {
        View::render('auth/forgot', ['title' => 'Glemt adgangskode']);
    }

    public function sendReset(Request $request): void
    {
        $email = strtolower(trim($request->input('email')));
        if (strlen($email) > 254) {
            $email = '';
        }
        // Egen nøgle i forsøgstabellen, så glemt adgangskode ikke spærrer login.
        $limiter = new LoginAttempt();
        $key = 'reset:' . hash('sha256', $email);
        $ip = 'reset:' . substr(hash('sha256', $request->ip()), 0, 38);
        $locks = $limiter->lock($key, $ip);
        $token = null;
        $user = null;
        try {
            if (!$limiter->limited($key, $ip)) {
                $limiter->record($key, $ip);
                $user = (new User())->byEmail($email);
                if ($user && Auth::canLogin($user)) {
                    $token = (new PasswordReset())->issue((int) $user['id']);
                }
            }
        } finally {
            $limiter->unlock($locks);
        }
        if ($token && $user) {
            $link = url('/nulstil/' . $token);
            ob_start();
            require APP_ROOT . '/app/Views/emails/reset.php';
            $body = (string) ob_get_clean();
            (new Mailer())->send($user['email'], 'Vælg en ny adgangskode', $body);
        }
        Session::flash('Hvis e-mailadressen er tilknyttet en aktiv konto, får du en mail med et link. Tjek også din spammappe.');
        Response::redirect('/glemt-adgangskode');
    }

    public function reset(Request $request, string $token): void
    {
        if (!(new PasswordReset())->valid($token)) {
            Session::flash('Linket er udløbet eller allerede brugt. Bed om et nyt link.', 'error');
            Response::redirect('/glemt-adgangskode');
        }
        View::render('auth/reset', ['title' => 'Vælg en ny adgangskode', 'token' => $token]);
    }

    public function update(Request $request, string $token): void
    {
        $password = $request->input('password');
        if (!$this->validPassword($password, $request->input('password_confirmation'))) {
            Session::flash('Brug mindst 10 tegn og højst 72 bytes, og skriv den samme adgangskode i begge felter.', 'error');
            Response::redirect('/nulstil/' . rawurlencode($token));
        }
        if (!(new PasswordReset())->consume($token, $password)) {
            Session::flash('Linket er udløbet eller allerede brugt. Bed om et nyt link.', 'error');
            Response::redirect('/glemt-adgangskode');
        }
        Session::clear();
        Session::flash('Din adgangskode er ændret. Du kan nu logge ind.');
        Response::redirect('/login');
    }

    public function account(Request $request): void
    {
        if (Auth::isPreviewing()) {
            View::render('client/account-preview', [
                'title' => 'Din konto', 'user' => Auth::clientUser(),
                'company' => (new \App\Models\CompanyResource())->findOwned('companies', Auth::companyId()),
                'modules' => (new \App\Models\CompanyModule())->enabled(Auth::companyId()),
            ], 'client');
            return;
        }
        View::render('auth/account', ['title' => 'Din konto', 'user' => Auth::user()]);
    }

    public function change(Request $request): void
    {
        $user = Auth::user();
        $password = $request->input('password');
        if (!password_verify($request->input('current_password'), $user['password_hash'])) {
            Session::flash('Din nuværende adgangskode er forkert.', 'error');
            Response::redirect('/konto');
        }
        if (!$this->validPassword($password, $request->input('password_confirmation')) || password_verify($password, $user['password_hash'])) {
            Session::flash('Vælg en ny adgangskode med mindst 10 tegn og højst 72 bytes. De to felter skal være ens.', 'error');
            Response::redirect('/konto');
        }
        $db = Database::connection();
        $db->beginTransaction();
        try {
            (new User())->setPassword((int) $user['id'], $password);
            $statement = $db->prepare('UPDATE password_resets SET used_at = UTC_TIMESTAMP() WHERE user_id = :id AND used_at IS NULL');
            $statement->execute(['id' => $user['id']]);
            $db->commit();
        } catch (\Throwable $error) {
            $db->rollBack();
            throw $error;
        }
        // Kræv nyt login; alle tidligere sessioner er samtidig ugyldige.
        Session::clear();
        Session::flash('Din adgangskode er ændret. Log ind med din nye adgangskode.');
        Response::redirect('/login');
    }

    private function validPassword(string $password, string $confirmation): bool
    {
        $length = preg_match_all('/./us', $password);
        return $length !== false && $length >= 10 && strlen($password) <= 72 && $password === $confirmation;
    }
}
