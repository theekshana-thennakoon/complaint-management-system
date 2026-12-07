<?php
class ComplaintsController extends Controller {
    public function __construct(){
        if(!isLoggedIn()){
            redirect('auth');
        }
        $this->complaintModel = $this->model('Complaint');
        $this->signatoryModel = $this->model('Signatory');
    }

    public function index(){
        $date = isset($_GET['date']) ? trim($_GET['date']) : '';
        $month = isset($_GET['month']) ? trim($_GET['month']) : '';
        $category_id = isset($_GET['category_id']) ? trim($_GET['category_id']) : '';
        $status = isset($_GET['status']) ? trim($_GET['status']) : '';

        $complaints = $this->complaintModel->getComplaintsByUser($_SESSION['user_id'], $month, $category_id, $date, $status);
        $status_summary = $this->complaintModel->getStatusSummary($_SESSION['user_id'], $month, $category_id, $date);

        $data = [
            'title' => 'Complaints',
            'complaints' => $complaints,
            'date' => $date,
            'month' => $month,
            'category_id' => $category_id,
            'status_filter' => $status,
            'status_summary' => $status_summary,
            'categories' => $this->complaintModel->getCategories()
        ];
        $this->view('complaints/index', $data);
    }

    public function sent(){
        $date = isset($_GET['date']) ? trim($_GET['date']) : '';
        $month = isset($_GET['month']) ? trim($_GET['month']) : '';

        $complaints = $this->complaintModel->getDispatchedComplaintsByUserId($_SESSION['user_id'], $month, $date);

        foreach ($complaints as $complaint) {
            $complaint->dispatched_departments = $this->complaintModel->getDispatchedDepartments($complaint->id);
        }

        $data = [
            'title' => 'Sent to Departments',
            'complaints' => $complaints,
            'date' => $date,
            'month' => $month
        ];
        $this->view('complaints/sent', $data);
    }

    public function create(){
        // Only Subject Officer (Level 10) can create official complaints usually, 
        // but we'll restrict if needed or let any logged in user see for now.
        
        if($_SERVER['REQUEST_METHOD'] == 'POST'){
            $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_STRING);
            $details = [];
            $status = 'Draft';
            $current_role = 6; // Draft role ID

            $categories = $this->complaintModel->getCategories();
            $departments = $this->complaintModel->getDepartments();
            
            $default_category_id = !empty($categories) ? $categories[0]->id : 1;
            $default_department_id = !empty($departments) ? $departments[0]->id : 1;

            $activeSignatory = $this->signatoryModel->getDefaultSignatory();

            $data = [
                'applicant_name'       => trim($_POST['applicant_name'] ?? ''),
                'nic'                  => trim($_POST['nic'] ?? ''),
                'address'              => trim($_POST['address'] ?? ''),
                'mobile'               => trim($_POST['mobile'] ?? ''),
                'email'                => trim($_POST['email'] ?? ''),
                'subject'              => trim($_POST['subject'] ?? ''),
                'category_id'          => trim($_POST['category_id'] ?? ''),
                'letter_type'          => trim($_POST['letter_type'] ?? ''),
                'forward_department_id'=> $default_department_id,
                'person'               => '',
                'description'          => '',
                'letter_intro'         => NULL,
                'letter_body'          => NULL,
                'signatory_id'         => $activeSignatory ? $activeSignatory->id : NULL,
                'signatory_name'       => $activeSignatory ? $activeSignatory->name : NULL,
                'signatory_title'      => $activeSignatory ? $activeSignatory->title : NULL,
                'complaint_no'         => $this->complaintModel->generateComplaintNo(trim($_POST['district'] ?? '')),
                'date'                 => date('Y-m-d'),
                'status'               => $status,
                'current_role_id'      => $current_role,
                'created_by'           => $_SESSION['user_id'],
                'province'             => $_SESSION['user_province'] ?? NULL,
                'district'             => isset($_POST['district']) ? trim($_POST['district']) : '',
                'categories'           => $categories,
                'departments'          => $departments,
                'signatories'          => $this->signatoryModel->getSignatories(),
                'err'                  => ''
            ];

            if(empty($data['applicant_name']) || empty($data['district']) || empty($data['subject']) || empty($data['category_id']) || empty($data['letter_type'])){
                $data['err'] = 'Please fill all required fields (Applicant Name, District, Subject, Category, and Letter Type)';
                $this->view('complaints/create', $data);
            } else {
                $complaint_id = $this->complaintModel->addComplaint($data, $details);
                if($complaint_id){
                    sendComplaintSms($data['mobile'] ?? '', buildComplaintRegistrationSms($data['complaint_no']));
                    $_SESSION['sweet_success'] = 'Complaint Created Successfully! Complaint No generated.';
                    $_SESSION['sweet_ref'] = $data['complaint_no'];
                    redirect('complaints/edit/' . $complaint_id);
                } else {
                    die('Something went wrong');
                }
            }
        } else {
            $data = [
                'applicant_name' => '',
                'nic' => '',
                'address' => '',
                'mobile' => '',
                'email' => '',
                'subject' => '',
                'category_id' => '',
                'letter_type' => 'මහජන දින ලිපි',
                'district' => 'අනුරාධපුරය',
                'forward_department_id' => '',
                'person' => '',
                'description' => '',
                'categories' => $this->complaintModel->getCategories(),
                'departments' => $this->complaintModel->getDepartments(),
                'err' => ''
            ];

            $this->view('complaints/create', $data);
        }
    }

    public function generateComplaintNoAjax() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $district = isset($_POST['district']) ? trim($_POST['district']) : '';
            if ($district) {
                $complaint_no = $this->complaintModel->generateComplaintNo($district);
                echo json_encode(['success' => true, 'complaint_no' => $complaint_no]);
            } else {
                echo json_encode(['success' => false, 'message' => 'No district provided']);
            }
        }
    }

    public function show($id){
        $complaint = $this->complaintModel->getComplaintById($id);
        if(!$complaint){
            redirect('complaints');
        }

        $details = $this->complaintModel->getComplaintDetails($id);
        
        $reject_log = null;
        if (strpos($complaint->status, 'Rejected') !== false) {
            $reject_log = $this->complaintModel->getLatestWorkflowLog($id, 'Reject');
        }

        $rejections = $this->complaintModel->getRejectionLogs($id);

        $data = [
            'complaint' => $complaint,
            'details' => $details,
            'reject_log' => $reject_log,
            'rejections' => $rejections,
            'departments' => $this->complaintModel->getDepartments(),
            'dispatched_departments' => $this->complaintModel->getDispatchedDepartments($id),
            'attachments' => $this->complaintModel->getAttachments($id),
            'reply' => $this->complaintModel->getComplaintReply($id),
            'replies' => $this->complaintModel->getRepliesByComplaintId($id)
        ];

        $this->view('complaints/show', $data);
    }

    public function generate_pdf($id){
        $complaint = $this->complaintModel->getComplaintById($id);
        if(!$complaint){
            redirect('complaints');
        }

        $details = $this->complaintModel->getComplaintDetails($id);

        // We will require composer autoloader here
        require_once APPROOT . '/../vendor/autoload.php';

        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        
        // Define writable directories for font generation
        $fontDir = APPROOT . '/../public/fonts';
        $options->set('fontDir', $fontDir);
        $options->set('fontCache', $fontDir);
        $options->set('chroot', realpath(APPROOT . '/../'));
        $options->set('defaultFont', 'Noto Sans Sinhala');

        $dompdf = new \Dompdf\Dompdf($options);

        // Fetch the HTML template (we will create a separate view file for this)
        ob_start();
        $data = [
            'complaint' => $complaint, 
            'details' => $details,
            'dispatched_departments' => $this->complaintModel->getDispatchedDepartments($id)
        ];
        require APPROOT . '/views/complaints/pdf_template.php';
        $html = ob_get_clean();

        if (isset($_GET['action']) && $_GET['action'] == 'print') {
            // Output raw HTML and trigger print instead of dompdf
            echo $html;
            echo "<script>window.onload = function() { window.print(); }</script>";
            exit;
        }

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $dompdf->stream('Letter_'.$complaint->complaint_no.'.pdf', array("Attachment" => true));
    }

    public function dispatch($id) {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $complaint = $this->complaintModel->getComplaintById($id);
            if (!$complaint || (strpos($complaint->status, 'Approved by GS') === false && strpos(strtolower($complaint->status), 'department') === false)) {
                flash('complaint_error', 'Invalid complaint or not eligible for dispatch.', 'alert alert-danger');
                redirect('dashboard');
            }

            $department_ids = isset($_POST['department_ids']) ? $_POST['department_ids'] : [];
            if (empty($department_ids)) {
                flash('complaint_error', 'Please select at least one department.', 'alert alert-danger');
                redirect('dashboard');
            }

            // Sanitize
            $department_ids = array_map('intval', $department_ids);

            // Get department names for alert
            $allDepartments = $this->complaintModel->getDepartments();
            $sentToNames = [];
            foreach ($allDepartments as $d) {
                if (in_array($d->id, $department_ids)) {
                    $sentToNames[] = $d->name;
                }
            }
            $deptHtml = '<div style="text-align:left; margin-top:10px;"><strong>Sent to:</strong><ul>';
            foreach($sentToNames as $name) {
                $deptHtml .= '<li>' . htmlspecialchars($name) . '</li>';
            }
            $deptHtml .= '</ul></div>';

            // Handle optional file attachments uploaded during dispatch
            $uploaded_files = [];
            if (!empty($_FILES['attachments']['name'][0])) {
                $upload_dir = APPROOT . '/../public/uploads/complaints/';
                if (!is_dir($upload_dir)) {
                    @mkdir($upload_dir, 0755, true);
                }
                foreach ($_FILES['attachments']['name'] as $key => $name) {
                    if (isset($_FILES['attachments']['error'][$key]) && $_FILES['attachments']['error'][$key] == UPLOAD_ERR_OK) {
                        $tmp_name = $_FILES['attachments']['tmp_name'][$key];
                        $ext = pathinfo($name, PATHINFO_EXTENSION);
                        $new_name = uniqid() . '_' . time() . '.' . $ext;
                        if (move_uploaded_file($tmp_name, $upload_dir . $new_name)) {
                            $uploaded_files[] = [
                                'file_name' => $name,
                                'file_path' => 'uploads/complaints/' . $new_name
                            ];
                        }
                    }
                }
                if (!empty($uploaded_files)) {
                    $this->complaintModel->addAttachments($id, $uploaded_files);
                }
            }

            if ($this->complaintModel->dispatchToDepartments($id, $department_ids, $_SESSION['user_id'])) {
                sendComplaintSms($complaint->mobile ?? '', "Your Complaint No is " . $complaint->complaint_no . ". It has been sent to the department.");
                $_SESSION['sweet_success'] = 'Complaint Dispatched Successfully!';
                $_SESSION['sweet_html'] = $deptHtml;
                // Redirect back to the show page if available, else dashboard
                $redirect = isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], '/complaints/show/') !== false
                    ? 'complaints/show/' . $id
                    : 'dashboard';
                redirect($redirect);
            } else {
                flash('complaint_error', 'Something went wrong. Please try again.', 'alert alert-danger');
                redirect('dashboard');
            }
        } else {
            redirect('dashboard');
        }
    }
    public function edit($id){
        $complaint = $this->complaintModel->getComplaintById($id);
        
        // Ensure complaint exists and is editable
        $can_edit = false;
        if ($complaint && $complaint->created_by == $_SESSION['user_id'] && strpos($complaint->status, 'Rejected') !== false) {
            $can_edit = true;
        } elseif ($complaint && $complaint->status == 'Draft') {
            $can_edit = true;
        }

        if(!$can_edit){
            redirect('dashboard');
        }

        // Get rejection log
        $reject_log = $this->complaintModel->getLatestWorkflowLog($id, 'Reject');

        if($_SERVER['REQUEST_METHOD'] == 'POST'){
            $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_STRING);

            $details = [];
            if (isset($_POST['detail_letter_no']) && isset($_POST['detail_name'])) {
                for ($i = 0; $i < count($_POST['detail_letter_no']); $i++) {
                    if (!empty(trim($_POST['detail_letter_no'][$i])) || !empty(trim($_POST['detail_name'][$i]))) {
                        $details[] = [
                            'letter_no' => trim($_POST['detail_letter_no'][$i]),
                            'name' => trim($_POST['detail_name'][$i]),
                            'subject' => ''
                        ];
                    }
                }
            }

            $selectedSigId = isset($_POST['signatory_id']) ? (int)$_POST['signatory_id'] : null;
            $sigObj = $selectedSigId ? $this->signatoryModel->getSignatoryById($selectedSigId) : null;

            $data = [
                'id' => $id,
                'complaint' => $complaint,
                'reject_log' => $reject_log,
                'applicant_name' => trim($_POST['applicant_name']),
                'nic' => trim($_POST['nic']),
                'address' => trim($_POST['address']),
                'mobile' => trim($_POST['mobile']),
                'email' => trim($_POST['email']),
                'subject' => trim($_POST['subject']),
                'category_id' => trim($_POST['category_id']),
                'letter_type' => isset($_POST['letter_type']) ? trim($_POST['letter_type']) : null,
                'district' => isset($_POST['district']) ? trim($_POST['district']) : null,
                'forward_department_id' => trim($_POST['forward_department_id']),
                'person' => isset($_POST['person']) ? trim($_POST['person']) : '',
                'description' => isset($_POST['description']) ? trim($_POST['description']) : '',
                'letter_intro' => isset($_POST['letter_intro']) ? trim($_POST['letter_intro']) : null,
                'letter_body' => isset($_POST['letter_body']) ? trim($_POST['letter_body']) : null,
                'signatory_id' => $selectedSigId ?: ($complaint->signatory_id ?? null),
                'signatory_name' => isset($_POST['signatory_name']) && trim($_POST['signatory_name']) !== '' ? trim($_POST['signatory_name']) : ($sigObj ? $sigObj->name : $complaint->signatory_name),
                'signatory_title' => isset($_POST['signatory_title']) && trim($_POST['signatory_title']) !== '' ? trim($_POST['signatory_title']) : ($sigObj ? $sigObj->title : $complaint->signatory_title),
                'categories' => $this->complaintModel->getCategories(),
                'departments' => $this->complaintModel->getDepartments(),
                'signatories' => $this->signatoryModel->getSignatories(),
                'err' => ''
            ];

            if(empty($data['applicant_name']) || empty($data['subject']) || empty($data['category_id']) || empty($data['forward_department_id']) || empty($data['person'])){
                $data['err'] = 'Please fill all required fields';
                $this->view('complaints/edit', $data);
            } else {
                if($this->complaintModel->updateComplaint($id, $data, $details)){
                    // Handle file uploads (append new attachments)
                    $uploaded_files = [];
                    if (!empty($_FILES['attachments']['name'][0])) {
                        $upload_dir = APPROOT . '/../public/uploads/complaints/';
                        if (!is_dir($upload_dir)) {
                            @mkdir($upload_dir, 0755, true);
                        }
                        foreach ($_FILES['attachments']['name'] as $key => $name) {
                            if ($_FILES['attachments']['error'][$key] == UPLOAD_ERR_OK) {
                                $tmp_name = $_FILES['attachments']['tmp_name'][$key];
                                $ext = pathinfo($name, PATHINFO_EXTENSION);
                                $new_name = uniqid() . '_' . time() . '.' . $ext;
                                if (move_uploaded_file($tmp_name, $upload_dir . $new_name)) {
                                    $uploaded_files[] = [
                                        'file_name' => $name,
                                        'file_path' => 'uploads/complaints/' . $new_name
                                    ];
                                }
                            }
                        }
                        $this->complaintModel->addAttachments($id, $uploaded_files);
                    }

                    $direct_forward = isset($_POST['direct_forward']) ? trim($_POST['direct_forward']) : '';
                    if ($direct_forward === 'ao') {
                        $status        = 'Forwarded to AO';
                        $current_role  = 4; // AO role ID
                        $log_msg       = ($complaint->status == 'Draft') ? 'Complaint forwarded directly to AO.' : 'Complaint forwarded directly to AO after correction.';
                        $flash_msg     = 'Complaint successfully forwarded to AO.';
                    } elseif ($direct_forward === 'gs') {
                        $status        = 'Forwarded to GS';
                        $current_role  = 3; // GS role ID
                        $log_msg       = ($complaint->status == 'Draft') ? 'Complaint forwarded directly to GS.' : 'Complaint forwarded directly to GS after correction.';
                        $flash_msg     = 'Complaint successfully forwarded to GS.';
                    } else {
                        $status        = ($complaint->status == 'Draft') ? 'Pending CC' : 'Resubmitted (Pending CC)';
                        $current_role  = 5; // CC role ID
                        $log_msg       = ($complaint->status == 'Draft') ? 'Complaint submitted to Chief Clerk.' : 'User corrected and resubmitted.';
                        $flash_msg     = 'Complaint successfully submitted to Chief Clerk.';
                    }

                    // Update status and log workflow
                    $this->complaintModel->updateComplaintStatus($id, $status, $current_role);
                    $this->complaintModel->logWorkflow($id, $complaint->current_role_id, $current_role, ($complaint->status == 'Draft') ? 'Submit' : 'Resubmit', $log_msg, $_SESSION['user_id']);
                    
                    flash('complaint_success', $flash_msg);
                    redirect('dashboard');
                } else {
                    die('Something went wrong');
                }
            }
        } else {
            $details = $this->complaintModel->getComplaintDetails($id);
            $data = [
                'id' => $id,
                'complaint' => $complaint,
                'reject_log' => $reject_log,
                'details' => $details,
                'applicant_name' => $complaint->applicant_name,
                'nic' => $complaint->nic,
                'address' => $complaint->address,
                'mobile' => $complaint->mobile,
                'email' => $complaint->email,
                'subject' => $complaint->subject,
                'category_id' => $complaint->category_id,
                'forward_department_id' => $complaint->forward_department_id,
                'person' => $complaint->person,
                'description' => $complaint->description,
                'categories' => $this->complaintModel->getCategories(),
                'departments' => $this->complaintModel->getDepartments(),
                'signatories' => $this->signatoryModel->getSignatories(),
                'attachments' => $this->complaintModel->getAttachments($id),
                'err' => ''
            ];

            $this->view('complaints/edit', $data);
        }
    }

    // AJAX: insert a new department and return its id+name as JSON
    public function addDepartmentAjax() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
            exit;
        }
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';
        if (empty($name)) {
            echo json_encode(['success' => false, 'message' => 'Department name is required']);
            exit;
        }
        $id = $this->complaintModel->addDepartment($name);
        if ($id) {
            echo json_encode(['success' => true, 'id' => (int)$id, 'name' => $name]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to add department']);
        }
        exit;
    }

    public function updateSignatory($id) {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $signatory_id = isset($_POST['signatory_id']) ? (int)$_POST['signatory_id'] : null;
            if ($signatory_id) {
                $sig = $this->signatoryModel->getSignatoryById($signatory_id);
                if ($sig) {
                    $this->complaintModel->updateComplaintSignatory($id, $sig->id, $sig->name, $sig->title);
                    flash('complaint_success', 'Signatory updated for this complaint letter.');
                }
            }
            redirect(isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'complaints/show/' . $id);
        } else {
            redirect('dashboard');
        }
    }

    /**
     * AJAX action: send complaint details via email to an external organisation.
     * Route: POST /complaints/sendEmail/{id}
     */
    public function sendEmail($id) {
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        // ── Auth & complaint lookup ──────────────────────────────────
        $complaint = $this->complaintModel->getComplaintById($id);
        $eligible = $complaint && (
            $complaint->status === 'Approved by GS' ||
            strpos(strtolower($complaint->status), 'department') !== false
        );
        if (!$eligible) {
            echo json_encode(['success' => false, 'message' => 'Complaint not found or not eligible for email dispatch.']);
            exit;
        }

        // ── Input validation ─────────────────────────────────────────
        $orgName  = isset($_POST['org_name'])  ? trim($_POST['org_name'])  : '';
        $orgEmail = isset($_POST['org_email']) ? trim($_POST['org_email']) : '';

        if (empty($orgName)) {
            echo json_encode(['success' => false, 'message' => 'Organisation name is required.']);
            exit;
        }
        if (empty($orgEmail) || !filter_var($orgEmail, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'A valid email address is required.']);
            exit;
        }

        // ── Load signatory ───────────────────────────────────────────
        require_once APPROOT . '/models/Signatory.php';
        $signatoryModel  = new Signatory();
        $activeSignatory = null;
        if (!empty($complaint->signatory_id)) {
            $activeSignatory = $signatoryModel->getSignatoryById($complaint->signatory_id);
        }
        if (!$activeSignatory) {
            $activeSignatory = $signatoryModel->getDefaultSignatory();
        }

        // ── Build email data ─────────────────────────────────────────
        $emailData = [
            'org_name'        => $orgName,
            'complaint_no'    => $complaint->complaint_no,
            'applicant_name'  => $complaint->applicant_name,
            'nic'             => $complaint->nic,
            'mobile'          => $complaint->mobile,
            'address'         => $complaint->address,
            'subject'         => $complaint->subject,
            'category_name'   => $complaint->category_name ?? '',
            'district'        => $complaint->district       ?? '',
            'date'            => $complaint->date,
            'description'     => $complaint->description    ?? '',
            'signatory_name'  => ($activeSignatory && !empty($activeSignatory->name))  ? $activeSignatory->name  : ($complaint->signatory_name  ?? 'නන්දන ගලබොඩ'),
            'signatory_title' => ($activeSignatory && !empty($activeSignatory->title)) ? $activeSignatory->title : ($complaint->signatory_title ?? ''),
            'sent_date'       => date('d F Y'),
        ];

        // ── Render email template to string ─────────────────────────
        ob_start();
        require APPROOT . '/views/complaints/email_template.php';
        $htmlBody = ob_get_clean();

        // ── Send email ───────────────────────────────────────────────
        require_once APPROOT . '/helpers/mailer_helper.php';
        $mailSubject = 'Complaint Reference: ' . $complaint->complaint_no . ' — ' . ($complaint->subject ?? 'Complaint Forwarding Notice');

        $emailAttachments = [];
        if (!empty($_FILES['attachments']['name'])) {
            $names = (array)$_FILES['attachments']['name'];
            $tmpNames = (array)$_FILES['attachments']['tmp_name'];
            $errors = (array)$_FILES['attachments']['error'];
            foreach ($names as $idx => $name) {
                if (($errors[$idx] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && !empty($tmpNames[$idx]) && is_uploaded_file($tmpNames[$idx])) {
                    $emailAttachments[] = [
                        'path' => $tmpNames[$idx],
                        'name' => basename($name),
                    ];
                }
            }
        }

        ob_start();
        try {
            $result = sendComplaintEmail($orgEmail, $orgName, $mailSubject, $htmlBody, $emailAttachments);
            if ($result['success']) {
                // Log to workflow_logs
                $this->complaintModel->logEmailSent((int)$id, (int)($_SESSION['user_id'] ?? 0), $orgName, $orgEmail);
                if (ob_get_length() !== false) {
                    ob_clean();
                }
                echo json_encode(['success' => true, 'message' => 'Email sent successfully to ' . htmlspecialchars($orgEmail) . '.']);
            } else {
                if (ob_get_length() !== false) {
                    ob_clean();
                }
                echo json_encode(['success' => false, 'message' => $result['message']]);
            }
        } catch (\Throwable $e) {
            if (ob_get_length() !== false) {
                ob_clean();
            }
            error_log('sendEmail error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Failed to send email: ' . $e->getMessage()]);
        }
        exit;
    }

    public function getReply($id) {
        $reply = $this->complaintModel->getComplaintReply($id);
        header('Content-Type: application/json');
        if ($reply) {
            echo json_encode(['success' => true, 'reply' => $reply]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No reply found.']);
        }
        exit;
    }

    public function updateReply($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('dashboard');
        }

        $complaint = $this->complaintModel->getComplaintById($id);
        if (!$complaint) {
            flash('complaint_error', 'Complaint not found.', 'alert alert-danger');
            redirect('dashboard');
        }

        $reply_text = isset($_POST['reply_text']) ? trim($_POST['reply_text']) : '';
        if (empty($reply_text)) {
            flash('complaint_error', 'Reply text cannot be empty.', 'alert alert-danger');
            redirect('dashboard');
        }

        $attachment = null;
        if (!empty($_FILES['attachment']['name'])) {
            $upload_dir = APPROOT . '/../public/uploads/replies/';
            if (!is_dir($upload_dir)) {
                @mkdir($upload_dir, 0755, true);
            }
            if ($_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
                $file_name = $_FILES['attachment']['name'];
                $tmp_name = $_FILES['attachment']['tmp_name'];
                $ext = pathinfo($file_name, PATHINFO_EXTENSION);
                $new_name = 'reply_' . $id . '_' . time() . '_' . uniqid() . '.' . $ext;
                $target_path = $upload_dir . $new_name;
                if (move_uploaded_file($tmp_name, $target_path)) {
                    $attachment = [
                        'name' => $file_name,
                        'path' => 'uploads/replies/' . $new_name
                    ];
                }
            }
        }

        $show_in_public = !empty($_POST['show_in_public']) ? 1 : 0;

        $existingReply = $this->complaintModel->getComplaintReply($id);
        if ($existingReply) {
            $this->complaintModel->updateReply($existingReply->id, $reply_text, $attachment, $_SESSION['user_id'], $show_in_public);
            $this->complaintModel->updateComplaintStatus($id, 'Reply Received', 6);
        } else {
            $this->complaintModel->saveDepartmentReply($id, $complaint->forward_department_id ?? null, $reply_text, $attachment, $_SESSION['user_id'], $show_in_public);
        }

        $_SESSION['sweet_success'] = 'Reply updated successfully!';
        $redirect = isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], '/complaints/show/') !== false
            ? 'complaints/show/' . $id
            : 'dashboard';
        redirect($redirect);
    }

    public function addManualReply($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('dashboard');
        }

        $complaint = $this->complaintModel->getComplaintById($id);
        if (!$complaint) {
            flash('complaint_error', 'Complaint not found.', 'alert alert-danger');
            redirect('dashboard');
        }

        $reply_text = isset($_POST['reply_text']) ? trim($_POST['reply_text']) : '';
        if (empty($reply_text)) {
            flash('complaint_error', 'Reply text cannot be empty.', 'alert alert-danger');
            $redirect = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'complaints/show/' . $id;
            header('Location: ' . $redirect);
            exit;
        }

        $attachment = null;
        if (!empty($_FILES['attachment']['name'])) {
            $upload_dir = APPROOT . '/../public/uploads/replies/';
            if (!is_dir($upload_dir)) {
                @mkdir($upload_dir, 0755, true);
            }
            if ($_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
                $file_name = $_FILES['attachment']['name'];
                $tmp_name = $_FILES['attachment']['tmp_name'];
                $ext = pathinfo($file_name, PATHINFO_EXTENSION);
                $new_name = 'reply_' . $id . '_' . time() . '_' . uniqid() . '.' . $ext;
                $target_path = $upload_dir . $new_name;
                if (move_uploaded_file($tmp_name, $target_path)) {
                    $attachment = [
                        'name' => $file_name,
                        'path' => 'uploads/replies/' . $new_name
                    ];
                }
            }
        }

        $department_id = !empty($_POST['department_id']) ? (int)$_POST['department_id'] : ($complaint->forward_department_id ?? null);
        if (!$department_id) {
            $dispatchedDepts = $this->complaintModel->getDispatchedDepartments($id);
            if (!empty($dispatchedDepts)) {
                $department_id = $dispatchedDepts[0]->id;
            }
        }

        $show_in_public = !empty($_POST['show_in_public']) ? 1 : 0;

        $existingReply = $this->complaintModel->getComplaintReply($id);
        if ($existingReply) {
            $this->complaintModel->updateReply($existingReply->id, $reply_text, $attachment, $_SESSION['user_id'], $show_in_public);
            $this->complaintModel->updateComplaintStatus($id, 'Reply Received', 6);
            $this->complaintModel->logWorkflow($id, 7, 6, 'Reply Received', 'Manual reply updated: ' . mb_substr($reply_text, 0, 50), $_SESSION['user_id']);
        } else {
            $this->complaintModel->saveDepartmentReply($id, $department_id, $reply_text, $attachment, $_SESSION['user_id'], $show_in_public);
            $this->complaintModel->updateComplaintStatus($id, 'Reply Received', 6);
        }

        $_SESSION['sweet_success'] = 'Reply added successfully! Complaint status updated to Reply Received.';
        $redirect = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'complaints/show/' . $id;
        header('Location: ' . $redirect);
        exit;
    }

    public function changeStatus($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('dashboard');
        }

        $complaint = $this->complaintModel->getComplaintById($id);
        if (!$complaint) {
            flash('complaint_error', 'Complaint not found.', 'alert alert-danger');
            redirect('dashboard');
        }

        $new_status = isset($_POST['status']) ? trim($_POST['status']) : '';
        $allowed_targets = ['Handed Over', 'Completed'];
        $allowed_sources = ['Draft', 'Reply Received', 'Handed Over'];

        if (!in_array($new_status, $allowed_targets, true) || !in_array($complaint->status, $allowed_sources, true)) {
            flash('complaint_error', 'Invalid status transition.', 'alert alert-danger');
            $redirect = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'complaints/show/' . $id;
            header('Location: ' . $redirect);
            exit;
        }

        if ($this->complaintModel->updateComplaintStatus($id, $new_status, $complaint->current_role_id)) {
            $this->complaintModel->logWorkflow(
                $id,
                $_SESSION['user_role_id'] ?? 6,
                $complaint->current_role_id,
                $new_status,
                'Status updated to ' . $new_status,
                $_SESSION['user_id']
            );
            $_SESSION['sweet_success'] = 'Complaint status updated to ' . $new_status . '!';
        } else {
            flash('complaint_error', 'Failed to update complaint status.', 'alert alert-danger');
        }

        $redirect = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'complaints/show/' . $id;
        header('Location: ' . $redirect);
        exit;
    }
}

