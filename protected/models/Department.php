<?php
class Department extends CActiveRecord
{
    public static function model($className = __CLASS__)
    {
        return parent::model($className);
    }

    public function tableName()
    {
        return 'departments';
    }

    public function rules()
    {
        return [
            ['name', 'required'],
            ['name', 'unique'],
            ['name', 'length', 'max' => 150],
            ['code', 'length', 'max' => 20],
            ['status', 'in', 'range' => ['active','inactive']],
            ['description', 'safe'],
        ];
    }

    public function relations()
    {
        return [
            'employees' => [self::HAS_MANY, 'Employee', 'department_id'],
            // Quick count without loading all employees

        ];
    }

    public function scopes()
    {
        return [
            'active' => ['condition' => "status = 'active'"],
        ];
    }

    // ─────────────────────────────────────────
    // HELPER: Dropdown list for forms
    // ─────────────────────────────────────────
    public static function getDropdownList()
    {
        return CHtml::listData(
            self::model()->active()->findAll(['order' => 'name ASC']),
            'id',
            'name'
        );
    }
}