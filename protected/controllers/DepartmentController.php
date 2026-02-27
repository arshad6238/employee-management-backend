<?php
class DepartmentController extends ApiController
{
    public function filters()
    {
        return [];
    }

    public function accessRules()
    {
        return [

        ];
    }

    // ─────────────────────────────────────────
    // GET /department/index
    // ─────────────────────────────────────────
    public function actionIndex()
    {
        $this->requireAdminOrHR();

        $search = Yii::app()->request->getParam('search', '');
        $status = Yii::app()->request->getParam('status', 'active');

        $criteria = new CDbCriteria;
        $criteria->order = 'created_at DESC';

        if (!empty($search)) {
            $criteria->addSearchCondition('name', $search, true);
        }

        if ($status !== '') {
            $criteria->addCondition("status = :status");
            $criteria->params[':status'] = $status;
        }

        $departments = Department::model()->findAll($criteria);

        $data = [];
        foreach ($departments as $dept) {
            $data[] = $this->formatDepartment($dept);
        }

        $this->sendSuccess(['departments' => $data]);
    }

    // ─────────────────────────────────────────
    // GET /department/view?id=1
    // ─────────────────────────────────────────
    public function actionView()
    {
        $this->requireAdminOrHR();

        $id   = Yii::app()->request->getParam('id');
        $dept = $this->loadDepartment($id);

        $result                = $this->formatDepartment($dept);
        $result['employees']   = [];

        // Load employees in this department
        $employees = Employee::model()->findAll([
            'condition' => "department_id = :did AND status = 'active' AND deleted_at IS NULL",
            'params'    => [':did' => $dept->id],
            'order'     => 'first_name ASC',
            'limit'     => 10,
        ]);

        foreach ($employees as $emp) {
            $result['employees'][] = [
                'id'           => $emp->id,
                'employee_code'=> $emp->employee_code,
                'full_name'    => $emp->getFullName(),
                'designation'  => $emp->designation,
                'email'        => $emp->email,
            ];
        }

        $this->sendSuccess($result);
    }

    // ─────────────────────────────────────────
    // POST /department/create
    // Admin only
    // ─────────────────────────────────────────
    public function actionCreate()
    {
        $this->requireMethod('POST');
        $this->requireAdmin();

        $input = $this->getJsonInput();
        $dept  = new Department;

        $dept->name        = isset($input['name'])        ? trim($input['name'])        : '';
        $dept->code        = isset($input['code'])        ? trim($input['code'])        : null;
        $dept->description = isset($input['description']) ? trim($input['description']) : null;
        $dept->status      = 'active';

        if (!$dept->validate()) {
            $this->sendError('Validation failed.', 422, $dept->getErrors());
        }

        if (!$dept->save()) {
            $this->sendError('Failed to create department.', 500);
        }

        $this->sendSuccess(
            $this->formatDepartment($dept),
            'Department created successfully.',
            201
        );
    }

    // ─────────────────────────────────────────
    // PUT /department/update?id=1
    // Admin only
    // ─────────────────────────────────────────
    public function actionUpdate()
    {
        $this->requireMethod('PUT');
        $this->requireAdmin();

        $id   = Yii::app()->request->getParam('id');
        $dept = $this->loadDepartment($id);

        $input = $this->getJsonInput();

        if (isset($input['name']))        $dept->name        = trim($input['name']);
        if (isset($input['code']))        $dept->code        = trim($input['code']);
        if (isset($input['description'])) $dept->description = trim($input['description']);

        if (!$dept->validate()) {
            $this->sendError('Validation failed.', 422, $dept->getErrors());
        }

        if (!$dept->save()) {
            $this->sendError('Failed to update department.', 500);
        }

        $this->sendSuccess(
            $this->formatDepartment($dept),
            'Department updated successfully.'
        );
    }

    // ─────────────────────────────────────────
    // PATCH /department/deactivate?id=1
    // Admin only
    // ─────────────────────────────────────────
    public function actionDeactivate()
    {
        $this->requireMethod('PATCH');
        $this->requireAdmin();

        $id   = Yii::app()->request->getParam('id');
        $dept = $this->loadDepartment($id);

        if ($dept->status === 'inactive') {
            $this->sendError('Department is already inactive.', 400);
        }

        // Check if department has active employees
        $empCount = Employee::model()->count(
            "department_id = :did AND status = 'active' AND deleted_at IS NULL",
            [':did' => $dept->id]
        );

        if ($empCount > 0) {
            $this->sendError(
                "Cannot deactivate. {$empCount} active employee(s) are in this department.",
                400
            );
        }

        $dept->status = 'inactive';
        $dept->save(false);

        $this->sendSuccess([], 'Department deactivated successfully.');
    }

    // ─────────────────────────────────────────
    // PATCH /department/restore?id=1
    // Admin only
    // ─────────────────────────────────────────
    public function actionRestore()
    {
        $this->requireMethod('PATCH');
        $this->requireAdmin();

        $id   = Yii::app()->request->getParam('id');
        $dept = Department::model()->findByPk($id);

        if (!$dept) {
            $this->sendError('Department not found.', 404);
        }

        $dept->status = 'active';
        $dept->save(false);

        $this->sendSuccess([], 'Department restored successfully.');
    }

    // ─────────────────────────────────────────
    // PRIVATE: Load or 404
    // ─────────────────────────────────────────
    private function loadDepartment($id)
    {
        if (empty($id)) {
            $this->sendError('Department ID is required.', 400);
        }

        $dept = Department::model()->findByPk($id);

        if (!$dept) {
            $this->sendError('Department not found.', 404);
        }

        return $dept;
    }

    // ─────────────────────────────────────────
    // PRIVATE: Format output
    // ─────────────────────────────────────────
    private function formatDepartment(Department $dept)
    {
        // ── Safe employee count via direct query ──
        $empCount = Yii::app()->db->createCommand("
        SELECT COUNT(*) FROM employees
        WHERE department_id = :did
        AND status = 'active'
        AND deleted_at IS NULL
    ")->queryScalar([':did' => $dept->id]);

        return [
            'id'             => (int) $dept->id,
            'name'           => $dept->name,
            'code'           => $dept->code,
            'description'    => $dept->description,
            'status'         => $dept->status,
            'employee_count' => (int) $empCount,
            'created_at'     => $dept->created_at,
            'updated_at'     => $dept->updated_at,
        ];
    }
}