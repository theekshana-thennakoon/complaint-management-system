<?php
class GsController extends Controller {
    public function __construct() {
        if (!isLoggedIn()) {
            redirect('auth');
        }
        // Restrict to Government Secretary (role_id 3)
        if ($_SESSION['user_role_id'] != 3) {
            flash('auth_error', 'You do not have permission to access this page', 'alert alert-danger');
            redirect('dashboard');
        }
        $this->complaintModel = $this->model('Complaint');
    }

    public function index() {
        $date = isset($_GET['date']) ? trim($_GET['date']) : '';
        $month = isset($_GET['month']) ? trim($_GET['month']) : ($date ? '' : date('Y-m'));
        $category_id = isset($_GET['category_id']) ? trim($_GET['category_id']) : '';
        $complaints = $this->complaintModel->getComplaintsByRoleId(3, $month, $category_id, $date);
        $all_complaints = $this->complaintModel->getComplaints($month, $category_id, $date);

        $approved = 0;
        $rejected = 0;
        $approved_reports = [];
        $rejected_reports = [];

        foreach($all_complaints as $c) {
            if($this->complaintModel->hasRoleLoggedAction($c->id, 3, 'Approve')) {
                $approved++;
                $approved_reports[] = $c;
            }
            if($this->complaintModel->hasRoleLoggedAction($c->id, 3, 'Reject')) {
                $rejected++;
                $rejected_reports[] = $c;
            }
        }

        $data = [
            'title' => 'Government Secretary Dashboard',
            'complaints' => $complaints,
            'approved_reports' => $approved_reports,
            'rejected_reports' => $rejected_reports,
            'stats' => [
                'pending' => count($complaints),
                'approved' => $approved,
                'rejected' => $rejected
            ],
            'month' => $month,
            'date' => $date,
            'category_id' => $category_id,
            'categories' => $this->complaintModel->getCategories()
        ];

        $this->view('gs/index', $data);
    }

    public function show($id) {
        $complaint = $this->complaintModel->getComplaintById($id);
        
        $can_view = false;
        if ($complaint) {
            if ($complaint->current_role_id == 3) {
                $can_view = true;
            } elseif ($this->complaintModel->hasRoleActedOnComplaint($id, 3)) {
                $can_view = true;
            }
        }

        if (!$can_view) {
            redirect('gs/index');
        }

        $details = $this->complaintModel->getComplaintDetails($id);
        $rejections = $this->complaintModel->getRejectionLogs($id);
        $can_reject_after_approve = (
            $complaint->current_role_id != 3 &&
            strpos($complaint->status ?? '', 'Reject') === false &&
            ($complaint->status === 'Approved by GS' || $this->complaintModel->hasRoleLoggedAction($id, 3, 'Approve'))
        );

        $data = [
            'complaint' => $complaint,
            'details' => $details,
            'rejections' => $rejections,
            'attachments' => $this->complaintModel->getAttachments($id),
            'can_reject_after_approve' => $can_reject_after_approve,
            'remarks' => '',
            'remarks_err' => ''
        ];

        $this->view('gs/show', $data);
    }

    public function approve($id) {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_STRING);
            
            $remarks = trim($_POST['remarks']);
            
            $complaint = $this->complaintModel->getComplaintById($id);
            $can_reject = $complaint && (
                $complaint->current_role_id == 3 ||
                (strpos($complaint->status ?? '', 'Reject') === false &&
                    ($complaint->status === 'Approved by GS' || $this->complaintModel->hasRoleLoggedAction($id, 3, 'Approve')))
            );
            if (!$can_reject) {
                redirect('gs/index');
            }

            // Approve by GS: forward to Chief Clerk (5) for dispatch.
            // Governor (role_id=2) will see this automatically in their reports dashboard.
            $new_status = 'Approved by GS';
            $new_role_id = 5;
            
            if ($this->complaintModel->updateComplaintStatus($id, $new_status, $new_role_id)) {
                $this->complaintModel->logWorkflow($id, 3, $new_role_id, 'Approve', $remarks, $_SESSION['user_id']);
                flash('complaint_success', 'Complaint approved and forwarded to Chief Clerk. Governor has been notified.');
                redirect('gs/index');
            } else {
                die('Something went wrong');
            }
        } else {
            redirect('gs/show/'.$id);
        }
    }

    public function reject($id) {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_STRING);
            
            $remarks = trim($_POST['remarks']);
            
            if (empty($remarks)) {
                flash('complaint_error', 'Remarks are required when rejecting a complaint', 'alert alert-danger');
                redirect('gs/show/'.$id);
            }

            $complaint = $this->complaintModel->getComplaintById($id);
            $can_reject = $complaint && (
                $complaint->current_role_id == 3 ||
                (strpos($complaint->status ?? '', 'Reject') === false &&
                    ($complaint->status === 'Approved by GS' || $this->complaintModel->hasRoleLoggedAction($id, 3, 'Approve')))
            );
            if (!$can_reject) {
                redirect('gs/index');
            }

            // Send back to Administrative Officer (Role ID 4)
            $new_status = 'Rejected by GS';
            $new_role_id = 4;
            
            if ($this->complaintModel->updateComplaintStatus($id, $new_status, $new_role_id)) {
                $this->complaintModel->logWorkflow($id, 3, $new_role_id, 'Reject', $remarks, $_SESSION['user_id']);
                flash('complaint_success', 'Complaint rejected and returned to Administrative Officer for review.');
                redirect('gs/index');
            } else {
                die('Something went wrong');
            }
        } else {
            redirect('gs/show/'.$id);
        }
    }
}
