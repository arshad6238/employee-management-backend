<?php
class Employee extends CActiveRecord
{
    // ─── Virtual attribute for file upload (not a DB column) ───
    public $document_file;

    public static function model($className = __CLASS__)
    {
        return parent::model($className);
    }

    public function tableName()
    {
        return 'employees';
    }

    // ─────────────────────────────────────────
    // RULES
    // ─────────────────────────────────────────
    public function rules()
    {
        return [
            // Required fields
            ['first_name, last_name, email, date_of_joining', 'required'],

            // Email
            ['email', 'email'],
            ['email', 'unique', 'className' => 'Employee', 'attributeName' => 'email'],
            ['email', 'length', 'max' => 150],

            // String lengths
            ['first_name, last_name', 'length', 'max' => 100],
            ['phone',                 'length', 'max' => 20],
            ['designation',           'length', 'max' => 150],
            ['nationality, country',  'length', 'max' => 100],
            ['postal_code',           'length', 'max' => 20],
            ['bank_account_no',       'length', 'max' => 50],
            ['bank_ifsc',             'length', 'max' => 30],
            ['bank_name, bank_branch','length', 'max' => 150],

            // Enums
            ['gender',          'in', 'range' => ['male','female','other']],
            ['employment_type', 'in', 'range' => ['full_time','part_time','contract']],
            ['account_type',    'in', 'range' => ['savings','current']],
            ['status',          'in', 'range' => ['active','inactive']],

            // Dates
            ['dob, date_of_joining', 'date', 'format' => 'yyyy-MM-dd'],

            // Integer FK
            ['department_id, created_by, updated_by', 'numerical', 'integerOnly' => true],

            // Safe for search
            ['first_name, last_name, email, phone, designation,
              department_id, status, employee_code', 'safe', 'on' => 'search'],
        ];
    }

    // ─────────────────────────────────────────
    // RELATIONS
    // ─────────────────────────────────────────
    public function relations()
    {
        return [
            'department'  => [self::BELONGS_TO, 'Department', 'department_id'],
            'createdBy'   => [self::BELONGS_TO, 'User', 'created_by'],
            'updatedBy'   => [self::BELONGS_TO, 'User', 'updated_by'],
            'documents'   => [self::HAS_MANY,   'EmployeeDocument', 'employee_id'],
            'auditLogs'   => [self::HAS_MANY,   'EmployeeAuditLog', 'employee_id'],
            // Count of documents (efficient — no full load)
            'documentCount' => [
                self::STAT, 'EmployeeDocument', 'employee_id'
            ],
        ];
    }

    // ─────────────────────────────────────────
    // ATTRIBUTE LABELS
    // ─────────────────────────────────────────
    public function attributeLabels()
    {
        return [
            'id'              => 'ID',
            'employee_code'   => 'Employee Code',
            'first_name'      => 'First Name',
            'last_name'       => 'Last Name',
            'email'           => 'Email Address',
            'phone'           => 'Phone Number',
            'dob'             => 'Date of Birth',
            'gender'          => 'Gender',
            'nationality'     => 'Nationality',
            'country'         => 'Country',
            'department_id'   => 'Department',
            'designation'     => 'Designation',
            'date_of_joining' => 'Date of Joining',
            'employment_type' => 'Employment Type',
            'address_line1'   => 'Address Line 1',
            'address_line2'   => 'Address Line 2',
            'city'            => 'City',
            'state'           => 'State',
            'postal_code'     => 'Postal Code',
            'address_country' => 'Country (Address)',
            'bank_name'       => 'Bank Name',
            'bank_account_no' => 'Account Number',
            'bank_ifsc'       => 'IFSC / SWIFT Code',
            'bank_branch'     => 'Branch Name',
            'account_type'    => 'Account Type',
            'status'          => 'Status',
            'created_at'      => 'Created At',
            'updated_at'      => 'Updated At',
        ];
    }

    // ─────────────────────────────────────────
    // SCOPES
    // ─────────────────────────────────────────
    public function scopes()
    {
        return [
            'active' => [
                'condition' => "t.status = 'active' AND t.deleted_at IS NULL",
            ],
            'inactive' => [
                'condition' => "t.status = 'inactive'",
            ],
            'withDepartment' => [
                'with' => ['department'],
            ],
        ];
    }

    // ─────────────────────────────────────────
    // BEFORE SAVE — Auto-generate employee code
    // ─────────────────────────────────────────
    // protected/models/Employee.php

    protected function beforeSave()
    {
        if ($this->isNewRecord) {
            $this->employee_code = $this->generateEmployeeCode();
            $this->created_by    = Yii::app()->user->isGuest
                ? null
                : Yii::app()->user->id;
        }

        $this->updated_by = Yii::app()->user->isGuest
            ? null
            : Yii::app()->user->id;

        return parent::beforeSave();
    }

    private function generateEmployeeCode()
    {
        try {
            $result = Yii::app()->db->createCommand("
            SELECT LPAD(
                IFNULL(MAX(CAST(SUBSTRING(employee_code, 5) AS UNSIGNED)), 0) + 1,
                4, '0'
            ) AS next_num FROM employees
        ")->queryScalar();

            return 'EMP-' . $result;
        } catch (Exception $e) {
            // Fallback to timestamp-based code
            return 'EMP-' . time();
        }
    }

    // ─────────────────────────────────────────
    // HELPER: Full name
    // ─────────────────────────────────────────
    public function getFullName()
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    // ─────────────────────────────────────────
    // HELPER: Soft delete
    // ─────────────────────────────────────────
    public function softDelete()
    {
        $this->status     = 'inactive';
        $this->deleted_at = new CDbExpression('NOW()');
        return $this->save(false);
    }

    // ─────────────────────────────────────────
    // HELPER: Restore
    // ─────────────────────────────────────────
    public function restore()
    {
        $this->status     = 'active';
        $this->deleted_at = null;
        return $this->save(false);
    }

    // ─────────────────────────────────────────
    // SEARCH (for list with filters)
    // ─────────────────────────────────────────
    public function search()
    {
        $criteria = new CDbCriteria;
        $criteria->with = ['department'];
        $criteria->together = true;

        $criteria->compare('t.employee_code', $this->employee_code, true);
        $criteria->compare('t.first_name',    $this->first_name,    true);
        $criteria->compare('t.last_name',     $this->last_name,     true);
        $criteria->compare('t.email',         $this->email,         true);
        $criteria->compare('t.phone',         $this->phone,         true);
        $criteria->compare('t.designation',   $this->designation,   true);
        $criteria->compare('t.department_id', $this->department_id);
        $criteria->compare('t.status',        $this->status);

        // Always exclude hard-deleted (paranoid filter)
        $criteria->addCondition("t.deleted_at IS NULL OR t.status = 'inactive'");

        $criteria->order = 't.created_at DESC';

        return new CActiveDataProvider($this, [
            'criteria'   => $criteria,
            'pagination' => ['pageSize' => 20],
        ]);
    }
}