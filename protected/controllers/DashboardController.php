<?php
class DashboardController extends ApiController
{
    public function filters()
    {
        return [];
    }

    public function accessRules()
    {
        return [];
    }

    public function actionStats()
    {
        $this->requireAdminOrHR();   // ← This now works because isServiceCall() returns true

        $db = Yii::app()->db;

        $totalEmployees = $db->createCommand("
            SELECT COUNT(*) FROM employees

        ")->queryScalar();

        $activeEmployees = $db->createCommand("
            SELECT COUNT(*) FROM employees
            WHERE status = 'active' AND deleted_at IS NULL
        ")->queryScalar();

        $inactiveEmployees = $db->createCommand("
            SELECT COUNT(*) FROM employees
            WHERE status = 'inactive'
        ")->queryScalar();

        $newThisMonth = $db->createCommand("
            SELECT COUNT(*) FROM employees
            WHERE MONTH(date_of_joining) = MONTH(NOW())
            AND YEAR(date_of_joining) = YEAR(NOW())
            AND deleted_at IS NULL
        ")->queryScalar();

        $deptStats = $db->createCommand("
            SELECT
                d.name AS department,
                COUNT(e.id) AS total
            FROM departments d
            LEFT JOIN employees e
                ON e.department_id = d.id
                AND e.status = 'active'
                AND e.deleted_at IS NULL
            WHERE d.status = 'active'
            GROUP BY d.id, d.name
            ORDER BY total DESC
        ")->queryAll();

        $recentEmployees = $db->createCommand("
            SELECT
                e.id,
                e.employee_code,
                e.first_name,
                e.last_name,
                e.email,
                e.designation,
                e.date_of_joining,
                e.status,
                d.name AS department_name
            FROM employees e
            LEFT JOIN departments d ON d.id = e.department_id
            WHERE e.deleted_at IS NULL
            ORDER BY e.created_at DESC
            LIMIT 5
        ")->queryAll();

        $expiringDocs = $db->createCommand("
            SELECT
                ed.id,
                ed.title,
                ed.document_type,
                ed.expiry_date,
                e.first_name,
                e.last_name,
                e.employee_code
            FROM employee_documents ed
            JOIN employees e ON e.id = ed.employee_id
            WHERE ed.expiry_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 30 DAY)
            AND e.status = 'active'
            ORDER BY ed.expiry_date ASC
            LIMIT 10
        ")->queryAll();

        $this->sendSuccess([
            'stats' => [
                'total_employees'    => (int) $totalEmployees,
                'active_employees'   => (int) $activeEmployees,
                'inactive_employees' => (int) $inactiveEmployees,
                'new_this_month'     => (int) $newThisMonth,
            ],
            'department_stats'   => $deptStats,
            'recent_employees'   => $recentEmployees,
            'expiring_documents' => $expiringDocs,
        ]);
    }
}