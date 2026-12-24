<?php
/**
 * RoomApplicationController (Module 3 - Viet).
 * Full CRUD for room_applications plus core business workflow:
 * "Approve Application & Assign Available Bed" -> auto-create contract in a PDO transaction.
 */
class RoomApplicationController extends Controller
{
    private RoomApplication $applications;

    public function __construct()
    {
        Auth::requireRole('admin');
        $this->applications = new RoomApplication();
    }

    public function index(): void
    {
        $keyword  = trim($_GET['q'] ?? '');
        $status   = trim($_GET['status'] ?? '');
        $periodId = (int) ($_GET['period_id'] ?? 0);

        $this->view('room_applications/index', [
            'title'        => 'Room Applications',
            'applications' => $this->applications->allWithDetails($keyword, $status, $periodId),
            'periods'      => $this->applications->getPeriods(),
            'keyword'      => $keyword,
            'status'       => $status,
            'periodId'     => $periodId,
        ]);
    }

    public function create(): void
    {
        $data = [
            'application_code' => $this->applications->suggestNextCode(),
            'status'           => 'pending',
            'applied_at'       => date('Y-m-d H:i:s'),
        ];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data   = $this->formData();
            $errors = $this->applications->validate($data);

            if (empty($errors)) {
                try {
                    $this->applications->create($data);
                    flash('success', 'Room application created.');
                    $this->redirect('/room-applications');
                } catch (PDOException $e) {
                    if (($e->errorInfo[1] ?? 0) == 1062) {
                        $errors['application_code'] = 'Duplicate application code or student already applied in this period.';
                    } else {
                        throw $e;
                    }
                }
            }
        }

        $this->view('room_applications/form', [
            'title'          => 'Add Room Application',
            'action'         => url('/room-applications/create'),
            'data'           => $data,
            'errors'         => $errors,
            'existingStatus' => null,
            'students'       => $this->applications->getStudents(),
            'periods'        => $this->applications->getPeriods(),
            'roomTypes'      => $this->applications->getRoomTypes(),
            'criteriaList'   => $this->applications->getPriorityCriteria(),
            'documents'      => $this->applications->getStudentDocuments(),
        ]);
    }

    public function edit(): void
    {
        $id  = (int) ($_SERVER['REQUEST_METHOD'] === 'POST' ? $this->postId() : ($_GET['id'] ?? 0));
        $app = $this->applications->find($id);
        if ($app === null) {
            flash('error', 'Room application not found.');
            $this->redirect('/room-applications');
        }

        $data   = $app;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data   = $this->formData() + ['id' => $id];
            $errors = $this->applications->validate($data, $id);

            if (empty($errors)) {
                try {
                    $this->applications->update($id, $data);
                    flash('success', 'Room application updated.');
                    $this->redirect('/room-applications');
                } catch (PDOException $e) {
                    if (($e->errorInfo[1] ?? 0) == 1062) {
                        $errors['application_code'] = 'Duplicate application code or student already applied in this period.';
                    } else {
                        throw $e;
                    }
                }
            }
        }

        $selectedCriteriaId = !empty($app['priority_criteria_id']) ? (int) $app['priority_criteria_id'] : null;

        $this->view('room_applications/form', [
            'title'          => 'Edit Room Application',
            'action'         => url('/room-applications/edit'),
            'data'           => $data,
            'errors'         => $errors,
            'existingStatus' => $app['status'],
            'students'       => $this->applications->getStudents(),
            'periods'        => $this->applications->getPeriods(),
            'roomTypes'      => $this->applications->getRoomTypes(),
            'criteriaList'   => $this->applications->getPriorityCriteria($selectedCriteriaId),
            'documents'      => $this->applications->getStudentDocuments(),
        ]);
    }

    public function delete(): void
    {
        csrf_check();
        $id = $this->postId();

        try {
            if ($this->applications->delete($id)) {
                flash('success', 'Room application deleted.');
            } else {
                flash('error', 'Room application not found.');
            }
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) == 1451) {
                flash('error', 'Cannot delete: this room application is linked to other records.');
            } else {
                throw $e;
            }
        }
        $this->redirect('/room-applications');
    }

    // Core business workflow: approve pending application, pick an available bed, auto-create contract
    public function approve(): void
    {
        $id  = (int) ($_SERVER['REQUEST_METHOD'] === 'POST' ? $this->postId() : ($_GET['id'] ?? 0));
        $app = $this->applications->findWithDetails($id);
        if ($app === null) {
            flash('error', 'Room application not found.');
            $this->redirect('/room-applications');
        }
        if ($app['status'] !== 'pending') {
            flash('error', 'Only pending applications can be approved.');
            $this->redirect('/room-applications');
        }

        $availableBeds = $this->applications->getAvailableBedsForStudent(
            $app['student_gender'],
            $app['preferred_room_type_id'] !== null ? (int) $app['preferred_room_type_id'] : null
        );

        $defaultStart = date('Y-m-d');
        $defaultEnd   = date('Y-m-d', strtotime('+5 months'));
        $defaultFee   = !empty($availableBeds) ? $availableBeds[0]['monthly_fee'] : ($app['preferred_monthly_fee'] ?? '');

        $data = [
            'id'            => $id,
            'contract_code' => (new Contract())->suggestNextCode(),
            'bed_id'        => !empty($availableBeds) ? (int) $availableBeds[0]['bed_id'] : 0,
            'start_date'    => $defaultStart,
            'end_date'      => $defaultEnd,
            'monthly_fee'   => $defaultFee,
            'status'        => 'active',
        ];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data = [
                'id'            => $id,
                'contract_code' => trim($_POST['contract_code'] ?? ''),
                'bed_id'        => (int) ($_POST['bed_id'] ?? 0),
                'start_date'    => trim($_POST['start_date'] ?? ''),
                'end_date'      => trim($_POST['end_date'] ?? ''),
                'monthly_fee'   => trim((string) ($_POST['monthly_fee'] ?? '')),
                'status'        => $_POST['status'] ?? 'active',
            ];

            $result = $this->applications->approveAndCreateContract($id, $data);
            if ($result['ok']) {
                flash(
                    'success',
                    'Application ' . $app['application_code'] . ' approved and contract ' . $result['contract_code'] . ' created.'
                );
                $this->redirect('/contracts');
            }
            $errors = $result['errors'];
        }

        $this->view('room_applications/approve', [
            'title'         => 'Approve Application & Assign Bed',
            'app'           => $app,
            'availableBeds' => $availableBeds,
            'data'          => $data,
            'errors'        => $errors,
        ]);
    }

    public function reject(): void
    {
        csrf_check();
        $id = $this->postId();
        if ($this->applications->rejectPending($id)) {
            flash('success', 'Room application rejected.');
        } else {
            flash('error', 'Application not found or no longer pending.');
        }
        $this->redirect('/room-applications');
    }

    // GĐ4 Core Feature: Automatic Room Allocation (gender + study program + priority + capacity)
    public function autoAssign(): void
    {
        $periodId  = (int) ($_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['period_id'] ?? 0) : ($_GET['period_id'] ?? 0));
        $startDate = date('Y-m-d');
        $endDate   = date('Y-m-d', strtotime('+5 months'));
        $errors    = [];
        $result    = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $startDate = trim($_POST['start_date'] ?? '');
            $endDate   = trim($_POST['end_date'] ?? '');

            $outcome = $this->applications->autoAssignPendingApplications($periodId, $startDate, $endDate);
            if ($outcome['ok']) {
                $result = $outcome;
            } else {
                $errors = $outcome['errors'];
            }
        }

        $this->view('room_applications/auto_assign', [
            'title'      => 'Auto Room Allocation',
            'periods'    => $this->applications->getPeriods(),
            'periodId'   => $periodId,
            'startDate'  => $startDate,
            'endDate'    => $endDate,
            'pending'    => $this->applications->getPendingForAutoAssign($periodId),
            'bedSummary' => $this->applications->getAvailableBedSummary(),
            'errors'     => $errors,
            'result'     => $result,
        ]);
    }

    private function formData(): array
    {
        $prefRoomType = (int) ($_POST['preferred_room_type_id'] ?? 0);
        $criteriaId   = (int) ($_POST['priority_criteria_id'] ?? 0);
        $docId        = (int) ($_POST['proof_document_id'] ?? 0);
        $appliedRaw   = trim($_POST['applied_at'] ?? '');
        $note         = trim($_POST['note'] ?? '');

        return [
            'application_code'       => trim($_POST['application_code'] ?? ''),
            'student_id'             => (int) ($_POST['student_id'] ?? 0),
            'period_id'              => (int) ($_POST['period_id'] ?? 0),
            'preferred_room_type_id' => $prefRoomType > 0 ? $prefRoomType : null,
            'priority_criteria_id'   => $criteriaId > 0 ? $criteriaId : null,
            'proof_document_id'      => $docId > 0 ? $docId : null,
            'status'                 => $_POST['status'] ?? 'pending',
            'applied_at'             => $appliedRaw !== ''
                ? RegistrationPeriod::normalizeDateTime($appliedRaw)
                : date('Y-m-d H:i:s'),
            'note'                   => $note === '' ? null : $note,
        ];
    }
}
