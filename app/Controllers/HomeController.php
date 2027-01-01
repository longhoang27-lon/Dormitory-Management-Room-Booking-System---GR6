<?php
class HomeController extends Controller
{
    // GET /  -> dashboard. Admin sees totals, a student sees his/her profile.
    public function index(): void
    {
        Auth::requireRole(); // any logged-in user

        if (Auth::isAdmin()) {
            $db = Database::getInstance()->getConnection();
            $stats = [
                'Students'        => $db->query('SELECT COUNT(*) FROM students')->fetchColumn(),
                'Rooms'           => $db->query('SELECT COUNT(*) FROM rooms')->fetchColumn(),
                'Available beds'  => $db->query("SELECT COUNT(*) FROM beds WHERE status = 'AVAILABLE'")->fetchColumn(),
                'Active contracts'=> $db->query("SELECT COUNT(*) FROM contracts WHERE status = 'active'")->fetchColumn(),
                'Unpaid invoices' => $db->query("SELECT COUNT(*) FROM invoices WHERE status <> 'paid'")->fetchColumn(),
            ];
            $this->view('home/admin', ['stats' => $stats]);
            return;
        }

        // Student: own profile + read-only view of own contract, invoices, violations, applications.
        // The student id comes from the logged-in account, so nobody can ask for another student.
        $model = new Student();
        $student = $model->findByUserId(Auth::user()['id']);
        $data = ['student' => $student, 'contract' => null, 'invoices' => [], 'violations' => [], 'applications' => []];
        if ($student !== null) {
            $id = (int) $student['id'];
            $data['contract']     = $model->currentContract($id);
            $data['invoices']     = $model->invoices($id);
            $data['violations']   = $model->violations($id);
            $data['applications'] = $model->applications($id);
        }
        $this->view('home/student', $data);
    }
}
