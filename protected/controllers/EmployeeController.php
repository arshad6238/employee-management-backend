<?php
class EmployeeController extends ApiController
{
    // ─────────────────────────────────────────
    // FILTERS — run before actions
    // ─────────────────────────────────────────
    public function filters()
    {
        return [
//            'accessControl',
        ];
    }

    public function accessRules()
    {
        return [
//            ['allow', 'users' => ['@']], // All logged-in users
//            ['deny',  'users' => ['*']],
        ];
    }

    // ─────────────────────────────────────────
    // GET /employee/index
    // List all employees with filters + pagination
    // Access: Admin, HR
    // ─────────────────────────────────────────
    public function actionIndex()
    {
        $this->requireAdminOrHR();

        $page     = (int) Yii::app()->request->getParam('page', 1);
        $limit    = (int) Yii::app()->request->getParam('limit', 20);
        $search   = Yii::app()->request->getParam('search', '');
        $status   = Yii::app()->request->getParam('status', 'active');
        $deptId   = Yii::app()->request->getParam('department_id', '');
        $offset   = ($page - 1) * $limit;

        $criteria = new CDbCriteria;
        $criteria->with   = ['department'];
        $criteria->together = true;
        $criteria->order  = 't.created_at DESC';
        $criteria->limit  = $limit;
        $criteria->offset = $offset;

        // Status filter
        if ($status === 'active') {
            $criteria->addCondition("t.status = 'active' AND t.deleted_at IS NULL");
        } elseif ($status === 'inactive') {
            $criteria->addCondition("t.status = 'inactive'");
        }
//        var_dump($search);
        // Search filter
        if (!empty($search)) {
            $searchCriteria = new CDbCriteria();

            $searchCriteria->addSearchCondition('t.first_name',    $search, true, 'OR');
            $searchCriteria->addSearchCondition('t.last_name',     $search, true, 'OR');
            $searchCriteria->addSearchCondition('t.email',         $search, true, 'OR');
            $searchCriteria->addSearchCondition('t.employee_code', $search, true, 'OR');
            $searchCriteria->addSearchCondition('t.designation',   $search, true, 'OR');

            $criteria->mergeWith($searchCriteria);
        }

        // Department filter
        if (!empty($deptId)) {
            $criteria->addCondition('t.department_id = :deptId');
            $criteria->params[':deptId'] = $deptId;
        }

        $total     = Employee::model()->count($criteria);
        $employees = Employee::model()->findAll($criteria);

        $data = [];
        foreach ($employees as $emp) {
            $data[] = $this->formatEmployee($emp);
        }

        $this->sendSuccess([
            'employees'  => $data,
            'pagination' => [
                'total'        => (int) $total,
                'current_page' => $page,
                'per_page'     => $limit,
                'total_pages'  => ceil($total / $limit),
            ],
        ]);
    }

    // ─────────────────────────────────────────
    // GET /employee/view?id=1
    // Single employee with documents
    // Access: Admin, HR
    // ─────────────────────────────────────────
    public function actionView()
    {
        $this->requireAdminOrHR();

        $id  = Yii::app()->request->getParam('id');
        $emp = $this->loadEmployee($id);

        $documents = [];
        foreach ($emp->documents as $doc) {
            $documents[] = $this->formatDocument($doc);
        }

        $result             = $this->formatEmployee($emp);
        $result['documents'] = $documents;

        $this->sendSuccess($result);
    }

    // ─────────────────────────────────────────
    // POST /employee/create
    // Create new employee
    // Access: Admin, HR
    // ─────────────────────────────────────────
    public function actionCreate()
    {
        $this->requireMethod('POST');
        $this->requireAdminOrHR();

        $input = $this->getJsonInput();
        $performedBy = isset($input['performed_by']) ? (int)$input['performed_by'] : null;

        // ── DEBUG: See what's coming in ──
        Yii::log('CREATE INPUT: ' . json_encode($input), 'info');

        $emp = new Employee;

        $fields = [
            'first_name','last_name','email','phone','dob',
            'gender','nationality','country','department_id',
            'designation','date_of_joining','employment_type',
        ];

        foreach ($fields as $field) {
            if (isset($input[$field])) {
                $emp->$field = $input[$field];
            }
        }

        if (!$emp->validate()) {
            $this->sendError('Validation failed.', 422, $emp->getErrors());
        }

        // ── DEBUG: Try save and catch exact error ──
        try {
            if (!$emp->save(false)) {  // false = skip revalidation
                $this->sendError('Save failed. Errors: ' . json_encode($emp->getErrors()), 500);
            }
        } catch (Exception $e) {
            $this->sendError('DB Error: ' . $e->getMessage(), 500);
        }

        EmployeeAuditLog::log($emp->id, 'created', null, $emp->attributes,$performedBy);

        $this->sendSuccess(
            $this->formatEmployee($emp),
            'Employee created successfully.',
            201
        );
    }

    // ─────────────────────────────────────────
    // PUT /employee/update?id=1
    // Update employee — tab-wise sections
    // Access: Admin, HR
    // ─────────────────────────────────────────
    public function actionUpdate()
    {
        $this->requireMethod('PUT');
        $this->requireAdminOrHR();

        $input   = $this->getJsonInput();
        $emp = $this->loadEmployee($input['id']);
        $performedBy = isset($input['performed_by']) ? (int)$input['performed_by'] : null;

        $section = isset($input['section']) ? $input['section'] : 'general';

        // Snapshot before update for audit
        $oldData = $emp->attributes;

        // Update only the fields for the active tab/section
        switch ($section) {

            case 'general':
                $fields = [
                    'first_name','last_name','email','phone','dob',
                    'gender','nationality','country','department_id',
                    'designation','date_of_joining','employment_type',
                ];
                break;

            case 'address':
                $fields = [
                    'address_line1','address_line2','city',
                    'state','postal_code','address_country',
                ];
                break;

            case 'bank':
                $fields = [
                    'bank_name','bank_account_no',
                    'bank_ifsc','bank_branch','account_type',
                ];
                break;

            default:
                $this->sendError('Invalid section provided.', 400);
        }

        foreach ($fields as $field) {
            if (array_key_exists($field, $input)) {
                $emp->$field = $input[$field];
            }
        }

        if (!$emp->validate()) {
            $this->sendError('Validation failed.', 422, $emp->getErrors());
        }

        if (!$emp->save()) {
            $this->sendError('Failed to update employee.', 500);
        }

        // Audit log with diff
        EmployeeAuditLog::log($emp->id, 'updated', $oldData, $emp->attributes,$performedBy);

        $this->sendSuccess(
            $this->formatEmployee($emp),
            'Employee updated successfully.'
        );
    }
    public function actionUploadPhoto()
    {
        $this->requireMethod('POST');
        $this->requireAdminOrHR();

        $employeeId = Yii::app()->request->getPost('employee_id');
        if (!$employeeId) {
            $this->sendError('employee_id is required.', 400);
        }

        $emp = Employee::model()->findByPk($employeeId);
        if (!$emp) {
            $this->sendError('Employee not found.', 404);
        }

        $file = CUploadedFile::getInstanceByName('profile_photo');
        if (!$file) {
            $this->sendError('No file uploaded.', 400);
        }

        // Validate MIME
        $allowed = ['image/jpeg', 'image/png'];
        if (!in_array($file->type, $allowed)) {
            $this->sendError('Only JPG and PNG allowed.', 422);
        }

        // Max 2MB
        if ($file->size > 2 * 1024 * 1024) {
            $this->sendError('Image too large (max 2MB).', 422);
        }

        $uploadDir = Yii::getPathOfAlias('webroot') . '/uploads/employees/' . $employeeId . '/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $ext = strtolower($file->extensionName);
        $filename = 'profile_' . time() . '.' . $ext;
        $fullPath = $uploadDir . $filename;

        if (!$file->saveAs($fullPath)) {
            $this->sendError('Failed to save image.', 500);
        }

        // Delete old photo
        if ($emp->profile_photo) {
            @unlink(Yii::getPathOfAlias('webroot') . $emp->profile_photo);
        }

        $emp->profile_photo = '/uploads/employees/' . $employeeId . '/' . $filename;
        $emp->save(false);

        $this->sendSuccess([
            'profile_photo' => $emp->profile_photo,
        ], 'Profile photo uploaded successfully.', 201);
    }

    // ─────────────────────────────────────────
    // PATCH /employee/deactivate?id=1
    // Soft delete — Admin only
    // ─────────────────────────────────────────
    public function actionDeactivate()
    {
        $this->requireMethod('PATCH');
        $this->requireAdmin();

        $input   = $this->getJsonInput();
        $performedBy = isset($input['performed_by']) ? (int)$input['performed_by'] : null;
        $emp = $this->loadEmployee($input['id']);

        if ($emp->status === 'inactive') {
            $this->sendError('Employee is already inactive.', 400);
        }

        $oldData = $emp->attributes;
        $emp->softDelete();

        EmployeeAuditLog::log($emp->id, 'deactivated', $oldData, $emp->attributes,$performedBy);

        $this->sendSuccess([], 'Employee deactivated successfully.');
    }

    // ─────────────────────────────────────────
    // PATCH /employee/restore?id=1
    // Restore soft-deleted — Admin only
    // ─────────────────────────────────────────
    public function actionRestore()
    {
        $this->requireMethod('PATCH');
        $this->requireAdmin();

        $input   = $this->getJsonInput();
        $performedBy = isset($input['performed_by']) ? (int)$input['performed_by'] : null;

        // Must find even inactive employees
        $emp = Employee::model()->findByPk($input['id']);
        if (!$emp) {
            $this->sendError('Employee not found.', 404);
        }

        if ($emp->status === 'active') {
            $this->sendError('Employee is already active.', 400);
        }

        $oldData = $emp->attributes;
        $emp->restore();

        EmployeeAuditLog::log($emp->id, 'restored', $oldData, $emp->attributes,$performedBy);

        $this->sendSuccess([], 'Employee restored successfully.');
    }

    // ─────────────────────────────────────────
    // GET /employee/auditlog?id=1
    // Get audit trail for an employee
    // Access: Admin only
    // ─────────────────────────────────────────
    public function actionAuditlog()
    {
        $this->requireAdmin();

        $id  = Yii::app()->request->getParam('id');
        $emp = $this->loadEmployee($id);

        $logs   = EmployeeAuditLog::model()->with('performedBy')->findAll([
            'condition' => 'employee_id = :eid',
            'params'    => [':eid' => $emp->id],
            'order'     => 'created_at DESC',
        ]);

        $data = [];
        foreach ($logs as $log) {
            $data[] = [
                'action'       => $log->action,
                'performed_by' => $log->performedBy ? $log->performedBy->name : 'System',
                'ip_address'   => $log->ip_address,
                'old_data'     => $log->old_data ? json_decode($log->old_data, true) : null,
                'new_data'     => $log->new_data ? json_decode($log->new_data, true) : null,
                'created_at'   => $log->created_at,
            ];
        }

        $this->sendSuccess(['logs' => $data]);
    }

    // ─────────────────────────────────────────
    // GET /employee/departments
    // Dropdown list for forms
    // Access: Admin, HR
    // ─────────────────────────────────────────
    public function actionDepartments()
    {
//        $this->requireAdminOrHR();
        $departments = Department::model()->active()->findAll(['order' => 'name ASC']);
        $data = [];
        foreach ($departments as $dept) {
            $data[] = ['id' => $dept->id, 'name' => $dept->name];
        }

        $this->sendSuccess(['departments' => $data]);
    }

    // ─────────────────────────────────────────
    // PRIVATE: Load employee or 404
    // ─────────────────────────────────────────
    private function loadEmployee($id)
    {
        if (empty($id)) {
            $this->sendError('Employee ID is required.', 400);
        }

        $emp = Employee::model()->with(['department', 'documents'])->findByPk($id);

        if (!$emp) {
            $this->sendError('Employee not found.', 404);
        }

        return $emp;
    }

    // ─────────────────────────────────────────
    // PRIVATE: Format employee for JSON output
    // ─────────────────────────────────────────
    private function formatEmployee(Employee $emp)
    {
        return [
            'id'              => $emp->id,
            'employee_code'   => $emp->employee_code,
            'first_name'      => $emp->first_name,
            'last_name'       => $emp->last_name,
            'full_name'       => $emp->getFullName(),
            'email'           => $emp->email,
            'phone'           => $emp->phone,
            'dob'             => $emp->dob,
            'gender'          => $emp->gender,
            'nationality'     => $emp->nationality,
            'country'         => $emp->country,
            'department_id'   => $emp->department_id,
            'department_name' => $emp->department ? $emp->department->name : null,
            'designation'     => $emp->designation,
            'date_of_joining' => $emp->date_of_joining,
            'employment_type' => $emp->employment_type,
            'address_line1'   => $emp->address_line1,
            'address_line2'   => $emp->address_line2,
            'city'            => $emp->city,
            'state'           => $emp->state,
            'postal_code'     => $emp->postal_code,
            'address_country' => $emp->address_country,
            'bank_name'       => $emp->bank_name,
            'bank_account_no' => $emp->bank_account_no,
            'bank_ifsc'       => $emp->bank_ifsc,
            'bank_branch'     => $emp->bank_branch,
            'account_type'    => $emp->account_type,
            'status'          => $emp->status,
            'deleted_at'      => $emp->deleted_at,
            'created_at'      => $emp->created_at,
            'updated_at'      => $emp->updated_at,
        ];
    }

    // ─────────────────────────────────────────
    // PRIVATE: Format document for JSON output
    // ─────────────────────────────────────────
    private function formatDocument(EmployeeDocument $doc)
    {
        return [
            'id'            => $doc->id,
            'employee_id'   => $doc->employee_id,
            'title'         => $doc->title,
            'document_type' => $doc->document_type,
            'file_name'     => $doc->file_name,
            'file_size'     => $doc->file_size,
            'mime_type'     => $doc->mime_type,
            'comments'      => $doc->comments,
            'issue_date'    => $doc->issue_date,
            'expiry_date'   => $doc->expiry_date,
            'is_expired'    => $doc->isExpired(),
            'download_url'  => $doc->getDownloadUrl(),
            'created_at'    => $doc->created_at,
        ];
    }
}