<?php
class ApiController extends CController
{
    public function init()
    {
        parent::init();
        header('Content-Type: application/json');

        // ── Stop Yii from redirecting to login page ──
        // Override login URL to a fake JSON endpoint
        Yii::app()->user->loginUrl = null;

        Yii::app()->clientScript->scriptMap['*.js'] = false;
    }

    protected function isServiceCall()
    {
        $headerKey = isset($_SERVER['HTTP_X_API_KEY'])
            ? $_SERVER['HTTP_X_API_KEY']
            : null;

        $paramKey = Yii::app()->request->getParam('api_key');

        $validKey = isset(Yii::app()->params['internalApiKey'])
            ? Yii::app()->params['internalApiKey']
            : 'hr_internal_key_2024';

        return ($headerKey === $validKey || $paramKey === $validKey);
    }

    protected function sendSuccess($data = [], $message = 'Success', $code = 200)
    {
        http_response_code($code);
        echo json_encode([
            'status'  => 'success',
            'message' => $message,
            'data'    => $data,
        ]);
        Yii::app()->end();
    }

    protected function sendError($message = 'Error', $code = 400, $errors = [])
    {
        http_response_code($code);
        echo json_encode([
            'status'  => 'error',
            'message' => $message,
            'errors'  => $errors,
        ]);
        Yii::app()->end();
    }

    protected function requireAuth()
    {
        if ($this->isServiceCall()) return;

        if (Yii::app()->user->isGuest) {
            $this->sendError('Unauthorized.', 401);
        }
    }

    protected function requireAdmin()
    {
        if ($this->isServiceCall()) return;

        $this->requireAuth();
        $user = User::model()->findByPk(Yii::app()->user->id);
        if (!$user || !$user->isAdmin()) {
            $this->sendError('Forbidden. Admin access required.', 403);
        }
    }

    protected function requireAdminOrHR()
    {
        if ($this->isServiceCall()) return;

        $this->requireAuth();
        $user = User::model()->findByPk(Yii::app()->user->id);
        if (!$user || (!$user->isAdmin() && !$user->isHR())) {
            $this->sendError('Forbidden. Insufficient permissions.', 403);
        }
    }

    protected function getCurrentUser()
    {
        return User::model()->findByPk(Yii::app()->user->id);
    }

    protected function getJsonInput()
    {
        $raw = Yii::app()->request->rawBody;
        return json_decode($raw, true) ?? [];
    }

    protected function requireMethod($method)
    {
        if (strtoupper(Yii::app()->request->requestType) !== strtoupper($method)) {
            $this->sendError("Method Not Allowed. Expected: {$method}", 405);
        }
    }
}

http://localhost:8000/index.php/dashboard/stats?api_key=hr_internal_key_2024