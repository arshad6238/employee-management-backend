<?php
class User extends CActiveRecord
{
    public static function model($className = __CLASS__)
    {
        return parent::model($className);
    }

    public function tableName()
    {
        return 'users';
    }

    public function rules()
    {
        return [
            ['name, email, password, role', 'required'],
            ['email', 'email'],
            ['email', 'unique'],
            ['role', 'in', 'range' => ['admin', 'hr']],
            ['status', 'in', 'range' => ['active', 'inactive']],
        ];
    }

    public function relations()
    {
        return [
            'createdEmployees' => [self::HAS_MANY, 'Employee', 'created_by'],
            'auditActions'     => [self::HAS_MANY, 'EmployeeAuditLog', 'performed_by'],
        ];
    }

    // ─────────────────────────────────────────
    // HELPER: Role checks
    // ─────────────────────────────────────────
    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    public function isHR()
    {
        return $this->role === 'hr';
    }
}