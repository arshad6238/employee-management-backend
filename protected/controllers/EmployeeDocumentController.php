<?php
class EmployeeDocumentController extends ApiController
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
    // GET /employeedocument/list?employee_id=1
    // All documents for an employee
    // Access: Admin, HR
    // ─────────────────────────────────────────
    public function actionList()
    {
        $this->requireAdminOrHR();

        $employeeId = Yii::app()->request->getParam('employee_id');
        if (empty($employeeId)) {
            $this->sendError('employee_id is required.', 400);
        }

        $docs = EmployeeDocument::model()->findAll([
            'condition' => 'employee_id = :eid',
            'params'    => [':eid' => $employeeId],
            'order'     => 'created_at DESC',
        ]);

        $data = [];
        foreach ($docs as $doc) {
            $data[] = $this->formatDocument($doc);
        }

        $this->sendSuccess(['documents' => $data]);
    }

    // ─────────────────────────────────────────
    // POST /employeedocument/upload
    // Upload a document for an employee
    // Access: Admin, HR
    // ─────────────────────────────────────────
    public function actionUpload()
    {
        $this->requireMethod('POST');
        $this->requireAdminOrHR();

        $employeeId = Yii::app()->request->getPost('employee_id');
        if (empty($employeeId)) {
            $this->sendError('employee_id is required.', 400);
        }

        // Verify employee exists
        $emp = Employee::model()->findByPk($employeeId);
        if (!$emp) {
            $this->sendError('Employee not found.', 404);
        }

        $doc                = new EmployeeDocument;
        $doc->employee_id   = $employeeId;
        $doc->title         = Yii::app()->request->getPost('title');
        $doc->document_type = Yii::app()->request->getPost('document_type', 'other');
        $doc->comments      = Yii::app()->request->getPost('comments');
        $doc->issue_date    = Yii::app()->request->getPost('issue_date') ?: null;
        $doc->expiry_date   = Yii::app()->request->getPost('expiry_date') ?: null;

        // Handle file upload
        $uploadedFile = CUploadedFile::getInstanceByName('document_file');

        if (!$uploadedFile) {
            $this->sendError('No file uploaded.', 400);
        }

        // Validate MIME type manually
        $allowedMimes = EmployeeDocument::ALLOWED_MIME;
        if (!in_array($uploadedFile->type, $allowedMimes)) {
            $this->sendError('Invalid file type. Allowed: PDF, JPG, PNG, DOC, DOCX.', 422);
        }

        // Check file size (5MB)
        if ($uploadedFile->size > EmployeeDocument::MAX_FILE_SIZE) {
            $this->sendError('File too large. Maximum size is 5MB.', 422);
        }

        // Build upload path
        $uploadDir  = Yii::getPathOfAlias('webroot') . '/uploads/documents/' . $employeeId . '/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Sanitize & unique filename
        $ext          = strtolower($uploadedFile->extensionName);
        $safeFileName = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($uploadedFile->name, PATHINFO_FILENAME));
        $newFileName  = $safeFileName . '_' . time() . '.' . $ext;
        $fullPath     = $uploadDir . $newFileName;

        if (!$uploadedFile->saveAs($fullPath)) {
            $this->sendError('Failed to save file. Check server permissions.', 500);
        }

        // Populate doc model
        $doc->file_path  = '/uploads/documents/' . $employeeId . '/' . $newFileName;
        $doc->file_name  = $uploadedFile->name;
        $doc->file_size  = $uploadedFile->size;
        $doc->mime_type  = $uploadedFile->type;

        if (!$doc->validate()) {
            // Cleanup uploaded file if validation fails
            @unlink($fullPath);
            $this->sendError('Validation failed.', 422, $doc->getErrors());
        }

        if (!$doc->save()) {
            @unlink($fullPath);
            $this->sendError('Failed to save document.', 500);
        }

        $this->sendSuccess(
            $this->formatDocument($doc),
            'Document uploaded successfully.',
            201
        );
    }

    // ─────────────────────────────────────────
    // DELETE /employeedocument/delete?id=1
    // Delete a document — Admin only
    // ─────────────────────────────────────────
    public function actionDelete()
    {
        $this->requireMethod('DELETE');
        $this->requireAdmin();

        $id  = Yii::app()->request->getParam('id');
        if (empty($id)) {
            $this->sendError('Document ID is required.', 400);
        }

        $doc = EmployeeDocument::model()->findByPk($id);
        if (!$doc) {
            $this->sendError('Document not found.', 404);
        }

        // beforeDelete() in model handles file removal
        if (!$doc->delete()) {
            $this->sendError('Failed to delete document.', 500);
        }

        $this->sendSuccess([], 'Document deleted successfully.');
    }

    // ─────────────────────────────────────────
    // GET /employeedocument/download?id=1
    // Secure file download
    // Access: Admin, HR
    // ─────────────────────────────────────────
    public function actionDownload()
    {
        $this->requireAdminOrHR();

        $id  = Yii::app()->request->getParam('id');

        $doc = EmployeeDocument::model()->findByPk($id);

        if (!$doc) {
            $this->sendError('Document not found.', 404);
        }

        $filePath = Yii::getPathOfAlias('webroot') . $doc->file_path;

        if (!file_exists($filePath)) {
            $this->sendError('File not found on server.', 404);
        }

        // Stream file securely
        header('Content-Description: File Transfer');
        header('Content-Type: ' . $doc->mime_type);
        header('Content-Disposition: attachment; filename="' . $doc->file_name . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: no-cache, must-revalidate');
        readfile($filePath);
        Yii::app()->end();
    }

    // ─────────────────────────────────────────
    // PRIVATE: Format document output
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
            'download_url'  => '/employeedocument/download?id=' . $doc->id,
            'created_at'    => $doc->created_at,
        ];
    }
}