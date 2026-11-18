<?php
final class AuthController
{
    public function showLogin(array $p): void
    {
        if ($u = current_user()) $this->redirectAfterLogin($u['role']);
        view('auth/login', ['extraCss' => ['/assets/css/auth.css']]);
    }

    public function showRegister(array $p): void
    {
        if ($u = current_user()) $this->redirectAfterLogin($u['role']);
        view('auth/register', ['extraCss' => ['/assets/css/auth.css']]);
    }

    public function login(array $p): void
    {
        $errors = validate($_POST, ['email' => 'required|email', 'password' => 'required']);
        if ($errors) {
            flash('error', implode(' ', $errors));
            redirect('/login');
        }

        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([trim($_POST['email'])]);
        $user = $stmt->fetch();

        if (
            !$user || !$user['password'] || strlen((string) $_POST['password']) > 72 || !(int) $user['is_active']
            || !password_verify((string) $_POST['password'], $user['password'])
        ) {
            flash('old_email', trim((string) $_POST['email']));
            flash('error', 'Email atau password salah.');
            redirect('/login');
        }
        login_user($user);
        $this->redirectAfterLogin($user['role']);
    }

    public function register(array $p): void
    {
        $password = $_POST['password'] ?? null;
        $confirmation = $_POST['password_confirmation'] ?? null;

        [$name, $nameError] = check_person_name($_POST['name'] ?? null);
        $errors = validate($_POST, ['email' => 'required|email|max:255']);
        [$phone, $phoneError] = check_phone($_POST['phone'] ?? null);

        if ($nameError)  $errors['name']  = $nameError;
        if ($phoneError) $errors['phone'] = $phoneError;
        if ($errors) {
            $this->failRegister(implode(' ', $errors));
        }
        if ($passwordError = check_password($password, $confirmation)) {
            $this->failRegister($passwordError);
        }

        $email = mb_strtolower(trim((string) $_POST['email']));
        $hash = password_hash($password, PASSWORD_BCRYPT);
        if ($hash === false) throw new RuntimeException('Password could not be hashed.');

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $existing = $pdo->prepare('SELECT id, role, password, is_active FROM users WHERE email = ? FOR UPDATE');
            $existing->execute([$email]);
            $account = $existing->fetch();
            if ($account) {
                if ($account['role'] !== 'tenant' || $account['password'] !== null || !(int) $account['is_active']) {
                    $pdo->rollBack();
                    $this->failRegister('Email sudah digunakan. Silakan masuk dengan akun tersebut.');
                }
                $stmt = $pdo->prepare(
                    "UPDATE users SET name = ?, phone = ?, password = ?
                     WHERE id = ? AND role = 'tenant' AND password IS NULL AND is_active = 1"
                );
                $stmt->execute([$name, $phone, $hash, (int) $account['id']]);
                if ($stmt->rowCount() !== 1) {
                    throw new RuntimeException('Walk-in tenant account could not be claimed.');
                }
                $userId = (int) $account['id'];
            } else {
                $stmt = $pdo->prepare(
                    "INSERT INTO users (name, email, phone, password, role, is_active) VALUES (?, ?, ?, ?, 'tenant', 1)"
                );
                $stmt->execute([$name, $email, $phone, $hash]);
                $userId = (int) $pdo->lastInsertId();
            }
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($e->getCode() !== '23000') throw $e;
            error_log('Tenant registration rejected by a database constraint: ' . $e->getMessage());
            $this->failRegister('Email sudah digunakan atau data pendaftaran tidak valid.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }

        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        if (!$user) throw new RuntimeException('New tenant account could not be loaded after registration.');

        login_user($user);
        $this->redirectAfterLogin($user['role']);
    }

    /** Gagal mendaftar: ingat isian (kecuali password), tampilkan pesan, kembali ke form. */
    private function failRegister(string $message): never
    {
        flash('reg_name', trim((string) ($_POST['name'] ?? '')));
        flash('reg_email', trim((string) ($_POST['email'] ?? '')));
        flash('reg_phone', trim((string) ($_POST['phone'] ?? '')));
        flash('error', $message);
        redirect('/register');
    }

    private function redirectAfterLogin(string $role): never
    {
        $unitId = filter_var($_SESSION['booking_intent'] ?? null, FILTER_VALIDATE_INT);
        unset($_SESSION['booking_intent']);
        if ($role === 'tenant' && $unitId !== false && $unitId !== null && $unitId > 0) {
            redirect('/booking/checkout/' . $unitId);
        }
        redirect(home_for_role($role));
    }

    public function logout(array $p): void
    {
        logout_user();
        redirect('/login');
    }
}