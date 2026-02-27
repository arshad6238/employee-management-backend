<?php
class EmployeeDocument extends CActiveRecord
{
    // Virtual — holds the uploaded CUploadedFile object
    public $uploaded_file;

    // Allowed MIME types
    const ALLOWED_MIME = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/jpg',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    const MAX_FILE_SIZE = 5242880; // 5MB in bytes

    public static function model($className = __CLASS__)
    {
        return parent::model($className);
    }

    public function tableName()
    {
        return 'employee_documents';
    }

    public function rules()
    {
        return [
            ['employee_id, title, document_type', 'required'],

            ['title',    'length', 'max' => 200],
            ['comments', 'safe'],

            ['document_type', 'in', 'range' => [
               'photo', 'passport', 'visa', 'national_id',
                'contract', 'certificate', 'offer_letter', 'other'
            ]],

            ['issue_date, expiry_date', 'date', 'format' => 'yyyy-MM-dd'],

            // Expiry must be after issue date
            ['expiry_date', 'validateExpiryDate'],

            ['employee_id, uploaded_by', 'numerical', 'integerOnly' => true],

            // File upload validation
            ['uploaded_file', 'file',
                'types'     => 'pdf, jpg, jpeg, png, doc, docx',
                'maxSize'   => self::MAX_FILE_SIZE,
                'allowEmpty'=> true,
                'message'   => 'Invalid file type. Allowed: PDF, JPG, PNG, DOC, DOCX',
            ],
        ];
    }

    public function validateExpiryDate($attribute)
    {
        if (!empty($this->issue_date) && !empty($this->expiry_date)) {
            if ($this->expiry_date <= $this->issue_date) {
                $this->addError($attribute, 'Expiry date must be after issue date.');
            }
        }
    }

    public function relations()
    {
        return [
            'employee'   => [self::BELONGS_TO, 'Employee',  'employee_id'],
            'uploadedBy' => [self::BELONGS_TO, 'User',      'uploaded_by'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id'            => 'ID',
            'employee_id'   => 'Employee',
            'title'         => 'Document Title',
            'document_type' => 'Document Type',
            'file_path'     => 'File',
            'file_name'     => 'File Name',
            'comments'      => 'Comments',
            'issue_date'    => 'Issue Date',
            'expiry_date'   => 'Expiry Date',
            'created_at'    => 'Uploaded At',
        ];
    }

    // ─────────────────────────────────────────
    // BEFORE SAVE — set uploaded_by
    // ─────────────────────────────────────────
    protected function beforeSave()
    {
        if ($this->isNewRecord) {
            $this->uploaded_by = Yii::app()->user->id;
        }
        return parent::beforeSave();
    }

    // ─────────────────────────────────────────
    // BEFORE DELETE — remove physical file
    // ─────────────────────────────────────────
    protected function beforeDelete()
    {
        if (!empty($this->file_path) && file_exists(Yii::getPathOfAlias('webroot') . $this->file_path)) {
            unlink(Yii::getPathOfAlias('webroot') . $this->file_path);
        }
        return parent::beforeDelete();
    }

    // ─────────────────────────────────────────
    // HELPER: Check if document is expired
    // ─────────────────────────────────────────
    public function isExpired()
    {
        if (empty($this->expiry_date)) return false;
        return strtotime($this->expiry_date) < time();
    }

    // ─────────────────────────────────────────
    // HELPER: Get public download URL
    // ─────────────────────────────────────────
    public function getDownloadUrl()
    {
        return Yii::app()->baseUrl . $this->file_path;
    }
}