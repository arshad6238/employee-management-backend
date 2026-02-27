<?php
class UserController extends ApiController
{
    public function filters() { return []; }
    public function accessRules() { return []; }

    // ─────────────────────────────────────────
    // GET /user/index
    // ─────────────────────────────────────────
    public function actionIndex()
    {

        $this->requireAdmin();

        $search = Yii::app()->request->getParam('search', '');
        $role   = Yii::app()->request->getParam('role', '');
        $status = Yii::app()->request->getParam('status', 'active');

        $criteria = new CDbCriteria;
        $criteria->order = 'created_at DESC';

        if (!empty($search)) {
            $criteria->addCondition(
                '(name LIKE :search OR email LIKE :search)'
            );
            $criteria->params[':search'] = '%' . $search . '%';
        }

        if (!empty($role)) {
            $criteria->addCondition("role = :role");
            $criteria->params[':role'] = $role;
        }

        if (!empty($status)) {
            $criteria->addCondition("status = :status");
            $criteria->params[':status'] = $status;
        }
        $users = User::model()->findAll($criteria);

        $data = [];
        foreach ($users as $user) {
            $data[] = $this->formatUser($user);
        }

        $this->sendSuccess(['users' => $data]);
    }

    // ─────────────────────────────────────────
    // GET /user/view?id=1
    // ─────────────────────────────────────────
    public function actionView()
    {
        $this->requireAdmin();

        $id   = Yii::app()->request->getParam('id');
        $user = $this->loadUser($id);

        $this->sendSuccess($this->formatUser($user));
    }

    // ─────────────────────────────────────────
    // POST /user/create
    // ─────────────────────────────────────────
    public function actionCreate()
    {
        $this->requireMethod('POST');
        $this->requireAdmin();

        $input = $this->getJsonInput();

        // Validate required
        if (empty($input['name']) || empty($input['email']) || empty($input['password'])) {
            $this->sendError('Name, email and password are required.', 422);
        }

        // Check duplicate email
        $existing = User::model()->find('email = :email', [':email' => $input['email']]);
        if ($existing) {
            $this->sendError('Email already exists.', 422);
        }

        $user           = new User;
        $user->name     = trim($input['name']);
        $user->email    = trim($input['email']);
        $user->password = CPasswordHelper::hashPassword($input['password']);
        $user->role     = isset($input['role']) ? $input['role'] : 'hr';
        $user->status   = 'active';

        if (!$user->validate()) {
            $this->sendError('Validation failed.', 422, $user->getErrors());
        }

        if (!$user->save()) {
            $this->sendError('Failed to create user.', 500);
        }

        $this->sendSuccess($this->formatUser($user), 'User created successfully.', 201);
    }

    // ─────────────────────────────────────────
    // PUT /user/update?id=1
    // ─────────────────────────────────────────
    public function actionUpdate()
    {
        $this->requireMethod('PUT');
        $this->requireAdmin();

        $input = $this->getJsonInput();
        $user = $this->loadUser($input['id']);



        if (isset($input['name']))  $user->name  = trim($input['name']);
        if (isset($input['email'])) $user->email = trim($input['email']);
        if (isset($input['role']))  $user->role  = $input['role'];

        // Update password only if provided
        if (!empty($input['password'])) {
            $user->password = CPasswordHelper::hashPassword($input['password']);
        }

        if (!$user->validate()) {
            $this->sendError('Validation failed.', 422, $user->getErrors());
        }

        if (!$user->save()) {
            $this->sendError('Failed to update user.', 500);
        }

        $this->sendSuccess($this->formatUser($user), 'User updated successfully.');
    }

    // ─────────────────────────────────────────
    // PATCH /user/deactivate?id=1
    // ─────────────────────────────────────────
    public function actionDeactivate()
    {
        $this->requireMethod('PATCH');
        $this->requireAdmin();

        $input   = $this->getJsonInput();
        $performedBy = isset($input['performed_by']) ? (int)$input['performed_by'] : null;

        $user = $this->loadUser($input['id']);


        $user->status     = 'inactive';
        $user->deleted_at = new CDbExpression('NOW()');
        $user->save(false);

        $this->sendSuccess([], 'User deactivated successfully.');
    }

    // ─────────────────────────────────────────
    // PATCH /user/restore?id=1
    // ─────────────────────────────────────────
    public function actionRestore()
    {
        $this->requireMethod('PATCH');
        $this->requireAdmin();

//        $id   = Yii::app()->request->getParam('id');
        $input = $this->getJsonInput();
        $user = User::model()->findByPk($input['id']);

        if (!$user) $this->sendError('User not found.', 404);

        $user->status     = 'active';
        $user->deleted_at = null;
        $user->save(false);

        $this->sendSuccess([], 'User restored successfully.');
    }

    // ─────────────────────────────────────────
    // PRIVATE helpers
    // ─────────────────────────────────────────
    private function loadUser($id)
    {
        if (empty($id)) $this->sendError('User ID required.', 400);
        $user = User::model()->findByPk($id);
        if (!$user) $this->sendError('User not found.', 404);
        return $user;
    }

    private function formatUser(User $user)
    {
        return [
            'id'            => (int) $user->id,
            'name'          => $user->name,
            'email'         => $user->email,
            'role'          => $user->role,
            'status'        => $user->status,
            'last_login_at' => $user->last_login_at,
            'created_at'    => $user->created_at,
            'updated_at'    => $user->updated_at,
        ];
    }
}