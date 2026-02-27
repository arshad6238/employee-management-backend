<?php
class EmployeeAuditLog extends CActiveRecord
{
    public static function model($className = __CLASS__)
    {
        return parent::model($className);
    }

    public function tableName()
    {
        return 'employee_audit_logs';
    }

    public function rules()
    {
        return [
            ['employee_id, action, performed_by', 'required'],
            ['action', 'in', 'range' => ['created','updated','deactivated','restored']],
            ['old_data, new_data, ip_address', 'safe'],
        ];
    }

    public function relations()
    {
        return [
            'employee'     => [self::BELONGS_TO, 'Employee', 'employee_id'],
            'performedBy'  => [self::BELONGS_TO, 'User',     'performed_by'],
        ];
    }

    // ─────────────────────────────────────────
    // STATIC: Quick log writer — call anywhere
    // ─────────────────────────────────────────
    public static function log($employeeId, $action, $oldData = null, $newData = null,$performedBy=null)
    {
        $log               = new EmployeeAuditLog;
        $log->employee_id  = $employeeId;
        $log->action       = $action;
        // API calls have no session user — fall back to null safely
        $log->performed_by = $performedBy;
        $log->old_data     = $oldData ? json_encode($oldData) : null;
        $log->new_data     = $newData ? json_encode($newData) : null;
        $log->ip_address   = Yii::app()->request->userHostAddress;
        $log->save(false);
    }
}