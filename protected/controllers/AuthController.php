<?php
class AuthController extends ApiController
{
    // No auth required for these actions
    public function filters()
    {
        return [];
    }

    public function accessRules()
    {
        return [
//            ['allow', 'actions' => ['login', 'forgotpassword', 'resetpassword']],
//            ['allow', 'users'   => ['@']],
//            ['deny',  'users'   => ['*']],
        ];
    }

    // ─────────────────────────────────────────
    // POST /auth/login
    // ─────────────────────────────────────────
    public function actionLogin()
    {

        $this->requireMethod('POST');

        $input    = $this->getJsonInput();
        $email    = isset($input['email'])    ? trim($input['email'])    : '';
        $password = isset($input['password']) ? trim($input['password']) : '';

        if (empty($email) || empty($password)) {
            $this->sendError('Email and password are required.', 422);
        }

        // Find active user
        $user = User::model()->findByAttributes([
            'email' => $email,
        ]);
        if (!$user) {
            $this->sendError('Invalid email or password.', 401);
        }
//var_dump($password);
//        exit;
        // Verify password (bcrypt)
        if ($user->status != 'active') {
            $this->sendError('This user is blocked', 401);
        }
        if (!CPasswordHelper::verifyPassword($password, $user->password)) {
            $this->sendError('Invalid email or password.', 401);
        }

        // Update last login
        $user->last_login_at = new CDbExpression('NOW()');
        $user->save(false);

        // Return user data — NestJS will store this in session
        $this->sendSuccess([
            'user' => [
                'id'            => $user->id,
                'name'          => $user->name,
                'email'         => $user->email,
                'role'          => $user->role,
                'profile_photo' => $user->profile_photo,
                'last_login_at' => $user->last_login_at,
            ]
        ], 'Login successful.');
    }

    // ─────────────────────────────────────────
    // POST /auth/logout
    // ─────────────────────────────────────────
    public function actionLogout()
    {
        $this->requireMethod('POST');
        $this->requireAuth();

        // Yii session destroy
        Yii::app()->user->logout();

        $this->sendSuccess([], 'Logged out successfully.');
    }

    // ─────────────────────────────────────────
    // POST /auth/forgotpassword
    // ─────────────────────────────────────────
    public function actionForgotpassword()
    {
        $this->requireMethod('POST');

        $input = $this->getJsonInput();
        $email = isset($input['email']) ? trim($input['email']) : '';

        if (empty($email)) {
            $this->sendError('Email is required.', 422);
        }

        $user = User::model()->find([
            'condition' => "email = :email AND status = 'active'",
            'params'    => [':email' => $email],
        ]);

        // Always return success — prevent email enumeration
        if (!$user) {
            $this->sendSuccess([], 'If this email exists, a reset link has been sent.');
        }

        // Generate token
        $token            = bin2hex(openssl_random_pseudo_bytes(32));
        $user->password_reset_token = $token;
        $user->token_expires_at     = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $user->save(false);

        // Send email
        $resetLink = Yii::app()->params['frontendUrl'] . '/auth/reset-password?token=' . $token;
        $this->sendResetEmail($user->email, $user->name, $resetLink);

        $this->sendSuccess([], 'If this email exists, a reset link has been sent.');
    }

    // ─────────────────────────────────────────
    // POST /auth/resetpassword
    // ─────────────────────────────────────────
    public function actionResetpassword()
    {
        $this->requireMethod('POST');

        $input    = $this->getJsonInput();
        $token    = isset($input['token'])    ? trim($input['token'])    : '';
        $password = isset($input['password']) ? trim($input['password']) : '';
        $confirm  = isset($input['confirm'])  ? trim($input['confirm'])  : '';

        if (empty($token) || empty($password)) {
            $this->sendError('Token and new password are required.', 422);
        }

        if ($password !== $confirm) {
            $this->sendError('Passwords do not match.', 422);
        }

        if (strlen($password) < 8) {
            $this->sendError('Password must be at least 8 characters.', 422);
        }

        // Find user by valid token
        $user = User::model()->find([
            'condition' => 'password_reset_token = :token
                            AND token_expires_at > NOW()
                            AND status = :status',
            'params'    => [':token' => $token, ':status' => 'active'],
        ]);

        if (!$user) {
            $this->sendError('Invalid or expired reset token.', 400);
        }

        // Update password
        $user->password             = CPasswordHelper::hashPassword($password);
        $user->password_reset_token = null;
        $user->token_expires_at     = null;
        $user->save(false);

        $this->sendSuccess([], 'Password reset successful. Please login.');
    }

    // ─────────────────────────────────────────
    // GET /auth/me
    // Get current logged-in user info
    // ─────────────────────────────────────────
    public function actionMe()
    {
        $this->requireAuth();

        $user = User::model()->findByPk(Yii::app()->user->id);

        if (!$user) {
            $this->sendError('User not found.', 404);
        }

        $this->sendSuccess([
            'user' => [
                'id'            => $user->id,
                'name'          => $user->name,
                'email'         => $user->email,
                'role'          => $user->role,
                'profile_photo' => $user->profile_photo,
                'last_login_at' => $user->last_login_at,
            ]
        ]);
    }

    // ─────────────────────────────────────────
    // PRIVATE: Send reset email
    // ─────────────────────────────────────────
    private function sendResetEmail($email, $name, $link)
    {
        $mailer = Yii::app()->mailer;
        $mailer->send([
            'to'      => $email,
            'subject' => 'Password Reset Request',
            'body'    => "Hi {$name},\n\nClick the link below to reset your password:\n{$link}\n\nThis link expires in 1 hour.",
        ]);
    }
}