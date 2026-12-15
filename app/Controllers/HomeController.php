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

        $student = (new Student())->findByUserId(Auth::user()['id']);
        $this->view('home/student', ['student' => $student]);
    }
}
