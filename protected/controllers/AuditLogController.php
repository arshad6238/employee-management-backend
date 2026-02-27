<?php
class AuditLogController extends ApiController
{
    public function filters() { return []; }
    public function accessRules() { return []; }

    // ─────────────────────────────────────────
    // GET /auditlog/index
    // ─────────────────────────────────────────
    public function actionIndex()
    {
        $this->requireAdmin();

        $page       = (int) Yii::app()->request->getParam('page', 1);
        $limit      = 20;
        $offset     = ($page - 1) * $limit;
        $action     = Yii::app()->request->getParam('action', '');
        $employeeId = Yii::app()->request->getParam('employee_id', '');

        $criteria = new CDbCriteria;
        $criteria->with   = ['employee', 'performedBy'];
        $criteria->together = true;
        $criteria->order  = 't.created_at DESC';
        $criteria->limit  = $limit;
        $criteria->offset = $offset;

        if (!empty($employeeId)) {
            $criteria->addSearchCondition(
                'employee.employee_code',
                $employeeId,
                true // enables LIKE %value%
            );
        }

        if (!empty($employeeId)) {
            $criteria->addCondition("employee.employee_code = :ecode");
            $criteria->params[':ecode'] = $employeeId;
        }

        $total = EmployeeAuditLog::model()->count($criteria);
        $logs  = EmployeeAuditLog::model()->findAll($criteria);

        $data = [];
        foreach ($logs as $log) {
            $data[] = [
                'id'            => (int) $log->id,
                'action'        => $log->action,
                'employee_code' => $log->employee ? $log->employee->employee_code : '—',
                'employee_name' => $log->employee
                    ? $log->employee->first_name . ' ' . $log->employee->last_name
                    : '—',
                'performed_by'  => $log->performedBy ? $log->performedBy->name : 'System',
                'ip_address'    => $log->ip_address,
                'created_at'    => $log->created_at,
            ];
        }

        $this->sendSuccess([
            'logs'       => $data,
            'pagination' => [
                'total'        => (int) $total,
                'current_page' => $page,
                'per_page'     => $limit,
                'total_pages'  => (int) ceil($total / $limit),
            ],
        ]);
    }
}