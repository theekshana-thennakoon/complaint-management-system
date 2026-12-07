<?php
class Complaint {
    private $db;

    public function __construct(){
        $this->db = new Database;
    }

    public function addComplaint($data, $details = []){
        $this->db->query('INSERT INTO complaints (complaint_no, date, applicant_name, nic, address, mobile, email, subject, category_id, letter_type, description, letter_intro, letter_body, signatory_id, signatory_name, signatory_title, status, current_role_id, created_by, forward_department_id, person, province, district) VALUES (:complaint_no, :date, :applicant_name, :nic, :address, :mobile, :email, :subject, :category_id, :letter_type, :description, :letter_intro, :letter_body, :signatory_id, :signatory_name, :signatory_title, :status, :current_role_id, :created_by, :forward_department_id, :person, :province, :district)');

        // Bind values
        $this->db->bind(':complaint_no', $data['complaint_no']);
        $this->db->bind(':date', $data['date']);
        $this->db->bind(':applicant_name', $data['applicant_name']);
        $this->db->bind(':nic', $data['nic']);
        $this->db->bind(':address', $data['address']);
        $this->db->bind(':mobile', $data['mobile']);
        $this->db->bind(':email', $data['email']);
        $this->db->bind(':subject', $data['subject']);
        $this->db->bind(':category_id', $data['category_id']);
        $this->db->bind(':letter_type', isset($data['letter_type']) ? $data['letter_type'] : null);
        $this->db->bind(':description', isset($data['description']) ? $data['description'] : null);
        $this->db->bind(':letter_intro', isset($data['letter_intro']) ? $data['letter_intro'] : null);
        $this->db->bind(':letter_body', isset($data['letter_body']) ? $data['letter_body'] : null);
        $this->db->bind(':signatory_id',    $data['signatory_id']    ?? NULL);
        $this->db->bind(':signatory_name',  $data['signatory_name']  ?? NULL);
        $this->db->bind(':signatory_title', $data['signatory_title'] ?? NULL);
        $this->db->bind(':status', $data['status'] ?? 'Draft');
        
        $this->db->bind(':current_role_id', $data['current_role_id'] ?? 6);
        $this->db->bind(':created_by', $data['created_by'] ?? NULL);
        $this->db->bind(':forward_department_id', $data['forward_department_id'] ?? NULL);
        $this->db->bind(':person', $data['person'] ?? NULL);
        $this->db->bind(':province', $data['province'] ?? NULL);
        $this->db->bind(':district', $data['district'] ?? NULL);

        if($this->db->execute()){
            $complaint_id = $this->db->lastInsertId();

            // Insert dynamic details if any
            if(!empty($details) && is_array($details)){
                foreach($details as $detail){
                    $this->db->query('INSERT INTO complaint_details (complaint_id, letter_no, name, subject) VALUES (:complaint_id, :letter_no, :name, :subject)');
                    $this->db->bind(':complaint_id', $complaint_id);
                    $this->db->bind(':letter_no', $detail['letter_no']);
                    $this->db->bind(':name', $detail['name']);
                    $this->db->bind(':subject', $detail['subject']);
                    $this->db->execute();
                }
            }

            return $complaint_id;
        } else {
            return false;
        }
    }

    public function getCategories(){
        $this->db->query('SELECT * FROM complaint_categories');
        return $this->db->resultSet();
    }

    public function getDepartments(){
        $this->db->query('SELECT * FROM departments');
        return $this->db->resultSet();
    }

    public function addDepartment($name){
        $this->db->query('INSERT INTO departments (name) VALUES (:name)');
        $this->db->bind(':name', $name);
        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    public function getDepartmentById($id){
        $this->db->query('SELECT * FROM departments WHERE id = :id');
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    public function updateDepartment($id, $name){
        $this->db->query('UPDATE departments SET name = :name WHERE id = :id');
        $this->db->bind(':id', $id);
        $this->db->bind(':name', $name);
        return $this->db->execute();
    }

    public function getComplaintByNo($complaint_no){
        $this->db->query('
            SELECT c.*, cat.name as category_name, d.name as department_name 
            FROM complaints c 
            LEFT JOIN complaint_categories cat ON c.category_id = cat.id 
            LEFT JOIN departments d ON c.forward_department_id = d.id 
            WHERE c.complaint_no = :complaint_no
        ');
        $this->db->bind(':complaint_no', $complaint_no);
        return $this->db->single();
    }

    public function getComplaintsByNicOrMobile($nic_or_mobile){
        $this->db->query('
            SELECT c.*, cat.name as category_name, d.name as department_name 
            FROM complaints c 
            LEFT JOIN complaint_categories cat ON c.category_id = cat.id 
            LEFT JOIN departments d ON c.forward_department_id = d.id 
            WHERE c.nic = :val OR c.mobile = :val 
            ORDER BY c.created_at DESC
        ');
        $this->db->bind(':val', $nic_or_mobile);
        return $this->db->resultSet();
    }

    public function getComplaints($month = null, $category_id = null, $date = null, $status = null){
        $province = $_SESSION['user_province'] ?? '';
        $sql = '
            SELECT c.*, cat.name as category_name, d.name as department_name, r.name as current_role_name 
            FROM complaints c 
            LEFT JOIN complaint_categories cat ON c.category_id = cat.id 
            LEFT JOIN departments d ON c.forward_department_id = d.id
            LEFT JOIN roles r ON c.current_role_id = r.id
            WHERE (:province = "" OR c.province = :province)
        ';
        if ($date) {
            $sql .= ' AND (c.date = :date OR DATE(c.created_at) = :date) ';
        } elseif ($month) {
            $sql .= ' AND (DATE_FORMAT(c.created_at, "%Y-%m") = :month OR DATE_FORMAT(c.date, "%Y-%m") = :month) ';
        }
        if ($category_id) {
            $sql .= ' AND c.category_id = :category_id ';
        }
        if ($status) {
            $sl = strtolower($status);
            if ($sl === 'rejected' || strpos($sl, 'reject') !== false) {
                $sql .= ' AND c.status LIKE "%Reject%" ';
            } elseif ($sl === 'approved') {
                $sql .= ' AND (c.status LIKE "%Approve%" OR c.status LIKE "%Department%") ';
            } elseif ($sl === 'pending') {
                $sql .= ' AND (c.status LIKE "%Pending%" OR c.status = "Draft") ';
            } elseif (strpos($sl, 'department') !== false || strpos($sl, 'sent to dept') !== false) {
                $sql .= ' AND c.status LIKE "%Department%" ';
            } elseif (strpos($sl, 'reply received') !== false || $sl === 'replied') {
                $sql .= ' AND (c.status LIKE "%Reply Received%" OR c.status = "Replied") ';
            } elseif (strpos($sl, 'pending ao') !== false || strpos($sl, 'approved by cc') !== false || strpos($sl, 'approved cc') !== false) {
                $sql .= ' AND (c.status LIKE "%Approved by CC%" OR c.status LIKE "%Pending AO%") ';
            } elseif (strpos($sl, 'pending gs') !== false || strpos($sl, 'approved by ao') !== false || strpos($sl, 'approved ao') !== false) {
                $sql .= ' AND (c.status LIKE "%Approved by AO%" OR c.status LIKE "%Pending GS%") ';
            } elseif (strpos($sl, 'pending cc') !== false) {
                $sql .= ' AND c.status LIKE "%Pending CC%" ';
            } elseif (strpos($sl, 'approved by gs') !== false || strpos($sl, 'approved gs') !== false) {
                $sql .= ' AND c.status LIKE "%Approved by GS%" ';
            } elseif (strpos($sl, 'approved / sent') !== false || strpos($sl, 'approved/sent') !== false) {
                $sql .= ' AND (c.status LIKE "%Approve%" OR c.status LIKE "%Department%") ';
            } elseif (strpos($sl, 'pending review') !== false) {
                $sql .= ' AND (c.status LIKE "%Pending%" OR c.status = "Draft") ';
            } else {
                $sql .= ' AND c.status = :status ';
            }
        }
        $sql .= ' ORDER BY c.created_at ASC';

        $this->db->query($sql);
        $this->db->bind(':province', $province);
        if ($date) {
            $this->db->bind(':date', $date);
        } elseif ($month) {
            $this->db->bind(':month', $month);
        }
        if ($category_id) {
            $this->db->bind(':category_id', $category_id);
        }
        $handledStatuses = ['rejected', 'approved', 'pending', 'department', 'sent to dept', 'reply received', 'replied', 'pending ao', 'approved by cc', 'approved cc', 'pending gs', 'approved by ao', 'approved ao', 'pending cc', 'approved by gs', 'approved gs', 'approved / sent', 'approved/sent', 'pending review'];
        $isHandled = false;
        if ($status) {
            $sl = strtolower($status);
            foreach ($handledStatuses as $hs) {
                if (strpos($sl, $hs) !== false) {
                    $isHandled = true;
                    break;
                }
            }
        }
        if ($status && !$isHandled) {
            $this->db->bind(':status', $status);
        }
        return $this->db->resultSet();
    }

    public function getComplaintsByUser($user_id, $month = null, $category_id = null, $date = null, $status = null){
        return $this->getComplaintsByUserId($user_id, $month, $category_id, $date, $status);
    }

    public function getExternalComplaints($month = null, $category_id = null, $date = null, $status = null){
        $province = $_SESSION['user_province'] ?? '';
        $sql = '
            SELECT c.*, cat.name as category_name, d.name as department_name, r.name as current_role_name 
            FROM complaints c 
            LEFT JOIN complaint_categories cat ON c.category_id = cat.id 
            LEFT JOIN departments d ON c.forward_department_id = d.id
            LEFT JOIN roles r ON c.current_role_id = r.id
            WHERE c.created_by IS NULL AND (:province = "" OR c.province = :province)
        ';
        if ($date) {
            $sql .= ' AND (c.date = :date OR DATE(c.created_at) = :date) ';
        } elseif ($month) {
            $sql .= ' AND (DATE_FORMAT(c.created_at, "%Y-%m") = :month OR DATE_FORMAT(c.date, "%Y-%m") = :month) ';
        }
        if ($category_id) {
            $sql .= ' AND c.category_id = :category_id ';
        }
        if ($status) {
            $sl = strtolower($status);
            if ($sl === 'rejected' || strpos($sl, 'reject') !== false) {
                $sql .= ' AND c.status LIKE "%Reject%" ';
            } elseif ($sl === 'approved') {
                $sql .= ' AND (c.status LIKE "%Approve%" OR c.status LIKE "%Department%") ';
            } elseif ($sl === 'pending') {
                $sql .= ' AND (c.status LIKE "%Pending%" OR c.status = "Draft") ';
            } elseif (strpos($sl, 'department') !== false || strpos($sl, 'sent to dept') !== false) {
                $sql .= ' AND c.status LIKE "%Department%" ';
            } elseif (strpos($sl, 'reply received') !== false || $sl === 'replied') {
                $sql .= ' AND (c.status LIKE "%Reply Received%" OR c.status = "Replied") ';
            } elseif (strpos($sl, 'pending ao') !== false || strpos($sl, 'approved by cc') !== false || strpos($sl, 'approved cc') !== false) {
                $sql .= ' AND (c.status LIKE "%Approved by CC%" OR c.status LIKE "%Pending AO%") ';
            } elseif (strpos($sl, 'pending gs') !== false || strpos($sl, 'approved by ao') !== false || strpos($sl, 'approved ao') !== false) {
                $sql .= ' AND (c.status LIKE "%Approved by AO%" OR c.status LIKE "%Pending GS%") ';
            } elseif (strpos($sl, 'pending cc') !== false) {
                $sql .= ' AND c.status LIKE "%Pending CC%" ';
            } elseif (strpos($sl, 'approved by gs') !== false || strpos($sl, 'approved gs') !== false) {
                $sql .= ' AND c.status LIKE "%Approved by GS%" ';
            } elseif (strpos($sl, 'approved / sent') !== false || strpos($sl, 'approved/sent') !== false) {
                $sql .= ' AND (c.status LIKE "%Approve%" OR c.status LIKE "%Department%") ';
            } elseif (strpos($sl, 'pending review') !== false) {
                $sql .= ' AND (c.status LIKE "%Pending%" OR c.status = "Draft") ';
            } else {
                $sql .= ' AND c.status = :status ';
            }
        }
        $sql .= ' ORDER BY c.created_at ASC';

        $this->db->query($sql);
        $this->db->bind(':province', $province);
        if ($date) {
            $this->db->bind(':date', $date);
        } elseif ($month) {
            $this->db->bind(':month', $month);
        }
        if ($category_id) {
            $this->db->bind(':category_id', $category_id);
        }
        $handledStatuses = ['rejected', 'approved', 'pending', 'department', 'sent to dept', 'reply received', 'replied', 'pending ao', 'approved by cc', 'approved cc', 'pending gs', 'approved by ao', 'approved ao', 'pending cc', 'approved by gs', 'approved gs', 'approved / sent', 'approved/sent', 'pending review'];
        $isHandled = false;
        if ($status) {
            $sl = strtolower($status);
            foreach ($handledStatuses as $hs) {
                if (strpos($sl, $hs) !== false) {
                    $isHandled = true;
                    break;
                }
            }
        }
        if ($status && !$isHandled) {
            $this->db->bind(':status', $status);
        }
        return $this->db->resultSet();
    }

    public function getComplaintById($id){
        $province = $_SESSION['user_province'] ?? '';
        $this->db->query('
            SELECT c.*, 
                   cat.name as category_name, 
                   d.name as department_name, 
                   u.name as created_by_name
            FROM complaints c
            LEFT JOIN complaint_categories cat ON c.category_id = cat.id
            LEFT JOIN departments d ON c.forward_department_id = d.id
            LEFT JOIN users u ON c.created_by = u.id
            WHERE c.id = :id AND (:province = "" OR c.province = :province)
        ');
        $this->db->bind(':id', $id);
        $this->db->bind(':province', $province);
        return $this->db->single();
    }

    public function getComplaintDetails($complaint_id){
        $this->db->query('SELECT * FROM complaint_details WHERE complaint_id = :complaint_id');
        $this->db->bind(':complaint_id', $complaint_id);
        return $this->db->resultSet();
    }

    public function updateComplaintStatus($id, $status, $current_role_id) {
        $this->db->query('UPDATE complaints SET status = :status, current_role_id = :current_role_id WHERE id = :id');
        $this->db->bind(':status', $status);
        $this->db->bind(':current_role_id', $current_role_id);
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    public function getComplaintsByRoleId($role_id, $month = null, $category_id = null, $date = null, $status = null) {
        $province = $_SESSION['user_province'] ?? '';
        $sql = '
            SELECT c.*, cat.name as category_name, d.name as department_name, r.name as current_role_name 
            FROM complaints c 
            LEFT JOIN complaint_categories cat ON c.category_id = cat.id 
            LEFT JOIN departments d ON c.forward_department_id = d.id
            LEFT JOIN roles r ON c.current_role_id = r.id
            WHERE c.current_role_id = :role_id AND (:province = "" OR c.province = :province)
        ';
        if ($date) {
            $sql .= ' AND (c.date = :date OR DATE(c.created_at) = :date) ';
        } elseif ($month) {
            $sql .= ' AND (DATE_FORMAT(c.created_at, "%Y-%m") = :month OR DATE_FORMAT(c.date, "%Y-%m") = :month) ';
        }
        if ($category_id) {
            $sql .= ' AND c.category_id = :category_id ';
        }
        if ($status) {
            if ($status === 'Rejected') {
                $sql .= ' AND c.status LIKE "%Reject%" ';
            } elseif ($status === 'Approved') {
                $sql .= ' AND c.status LIKE "%Approve%" ';
            } elseif ($status === 'Pending') {
                $sql .= ' AND (c.status LIKE "%Pending%" OR c.status = "Draft") ';
            } else {
                $sql .= ' AND c.status = :status ';
            }
        }
        $sql .= ' ORDER BY c.created_at ASC';

        $this->db->query($sql);
        $this->db->bind(':role_id', $role_id);
        $this->db->bind(':province', $province);
        if ($date) {
            $this->db->bind(':date', $date);
        } elseif ($month) {
            $this->db->bind(':month', $month);
        }
        if ($category_id) {
            $this->db->bind(':category_id', $category_id);
        }
        if ($status && !in_array($status, ['Rejected', 'Approved', 'Pending'])) {
            $this->db->bind(':status', $status);
        }
        return $this->db->resultSet();
    }

    public function getComplaintsByUserId($user_id, $month = null, $category_id = null, $date = null, $status = null) {
        $province = $_SESSION['user_province'] ?? '';
        $sql = '
            SELECT c.*, cat.name as category_name, d.name as department_name, r.name as current_role_name 
            FROM complaints c 
            LEFT JOIN complaint_categories cat ON c.category_id = cat.id 
            LEFT JOIN departments d ON c.forward_department_id = d.id
            LEFT JOIN roles r ON c.current_role_id = r.id
            WHERE c.created_by = :user_id AND (:province = "" OR c.province = :province)
        ';
        if ($date) {
            $sql .= ' AND (c.date = :date OR DATE(c.created_at) = :date) ';
        } elseif ($month) {
            $sql .= ' AND (DATE_FORMAT(c.created_at, "%Y-%m") = :month OR DATE_FORMAT(c.date, "%Y-%m") = :month) ';
        }
        if ($category_id) {
            $sql .= ' AND c.category_id = :category_id ';
        }
        if ($status) {
            $sl = strtolower($status);
            if ($sl === 'rejected' || strpos($sl, 'reject') !== false) {
                $sql .= ' AND c.status LIKE "%Reject%" ';
            } elseif ($sl === 'approved') {
                $sql .= ' AND (c.status LIKE "%Approve%" OR c.status LIKE "%Department%") ';
            } elseif ($sl === 'pending') {
                $sql .= ' AND (c.status LIKE "%Pending%" OR c.status = "Draft") ';
            } elseif (strpos($sl, 'department') !== false || strpos($sl, 'sent to dept') !== false) {
                $sql .= ' AND c.status LIKE "%Department%" ';
            } elseif (strpos($sl, 'reply received') !== false || $sl === 'replied') {
                $sql .= ' AND (c.status LIKE "%Reply Received%" OR c.status = "Replied") ';
            } elseif (strpos($sl, 'pending ao') !== false || strpos($sl, 'approved by cc') !== false || strpos($sl, 'approved cc') !== false) {
                $sql .= ' AND (c.status LIKE "%Approved by CC%" OR c.status LIKE "%Pending AO%") ';
            } elseif (strpos($sl, 'pending gs') !== false || strpos($sl, 'approved by ao') !== false || strpos($sl, 'approved ao') !== false) {
                $sql .= ' AND (c.status LIKE "%Approved by AO%" OR c.status LIKE "%Pending GS%") ';
            } elseif (strpos($sl, 'pending cc') !== false) {
                $sql .= ' AND c.status LIKE "%Pending CC%" ';
            } elseif (strpos($sl, 'approved by gs') !== false || strpos($sl, 'approved gs') !== false) {
                $sql .= ' AND c.status LIKE "%Approved by GS%" ';
            } elseif (strpos($sl, 'approved / sent') !== false || strpos($sl, 'approved/sent') !== false) {
                $sql .= ' AND (c.status LIKE "%Approve%" OR c.status LIKE "%Department%") ';
            } elseif (strpos($sl, 'pending review') !== false) {
                $sql .= ' AND (c.status LIKE "%Pending%" OR c.status = "Draft") ';
            } else {
                $sql .= ' AND c.status = :status ';
            }
        }
        $sql .= ' ORDER BY c.created_at ASC';

        $this->db->query($sql);
        $this->db->bind(':user_id', $user_id);
        $this->db->bind(':province', $province);
        if ($date) {
            $this->db->bind(':date', $date);
        } elseif ($month) {
            $this->db->bind(':month', $month);
        }
        if ($category_id) {
            $this->db->bind(':category_id', $category_id);
        }
        $handledStatuses = ['rejected', 'approved', 'pending', 'department', 'sent to dept', 'reply received', 'replied', 'pending ao', 'approved by cc', 'approved cc', 'pending gs', 'approved by ao', 'approved ao', 'pending cc', 'approved by gs', 'approved gs', 'approved / sent', 'approved/sent', 'pending review'];
        $isHandled = false;
        if ($status) {
            $sl = strtolower($status);
            foreach ($handledStatuses as $hs) {
                if (strpos($sl, $hs) !== false) {
                    $isHandled = true;
                    break;
                }
            }
        }
        if ($status && !$isHandled) {
            $this->db->bind(':status', $status);
        }
        return $this->db->resultSet();
    }

    public function getDispatchedComplaintsByUserId($user_id, $month = null, $date = null) {
        $province = $_SESSION['user_province'] ?? '';
        $sql = '
            SELECT c.*, cat.name as category_name, d.name as department_name, r.name as current_role_name 
            FROM complaints c 
            JOIN complaint_dispatches cd ON c.id = cd.complaint_id
            LEFT JOIN complaint_categories cat ON c.category_id = cat.id 
            LEFT JOIN departments d ON c.forward_department_id = d.id
            LEFT JOIN roles r ON c.current_role_id = r.id
            WHERE c.created_by = :user_id AND (:province = "" OR c.province = :province)
        ';
        if ($date) {
            $sql .= ' AND (c.date = :date OR DATE(c.created_at) = :date) ';
        } elseif ($month) {
            $sql .= ' AND (DATE_FORMAT(c.created_at, "%Y-%m") = :month OR DATE_FORMAT(c.date, "%Y-%m") = :month) ';
        }
        $sql .= ' GROUP BY c.id ORDER BY c.created_at ASC';

        $this->db->query($sql);
        $this->db->bind(':user_id', $user_id);
        $this->db->bind(':province', $province);
        if ($date) {
            $this->db->bind(':date', $date);
        } elseif ($month) {
            $this->db->bind(':month', $month);
        }
        return $this->db->resultSet();
    }

    public function getStatusSummary($user_id = null, $month = null, $category_id = null, $date = null) {
        $complaints = ($user_id !== null) 
            ? $this->getComplaintsByUserId($user_id, $month, $category_id, $date)
            : $this->getComplaints($month, $category_id, $date);

        $summary = [
            'total'          => count($complaints),
            'draft'          => 0,
            'pending_cc'     => 0,
            'approved_cc'    => 0,
            'rejected_cc'    => 0,
            'approved_ao'    => 0,
            'rejected_ao'    => 0,
            'approved_gs'    => 0,
            'rejected_gs'    => 0,
            'pending_total'  => 0,
            'approved_total' => 0,
            'rejected_total' => 0,
            'dispatched'     => 0,
            'reply_received' => 0,
            'handed_over'    => 0,
            'completed'      => 0,
        ];

        foreach ($complaints as $c) {
            $status = $c->status;
            $statusLower = strtolower($status);

            if ($status === 'Draft') {
                $summary['draft']++;
            }
            if ($status === 'Reply Received' || strpos($statusLower, 'reply received') !== false) {
                $summary['reply_received']++;
            }
            if ($status === 'Handed Over') {
                $summary['handed_over']++;
            }
            if ($status === 'Completed') {
                $summary['completed']++;
            }
            if (strpos($status, 'Pending CC') !== false) {
                $summary['pending_cc']++;
            }
            if (strpos($status, 'Approved by CC') !== false) {
                $summary['approved_cc']++;
            }
            if (strpos($status, 'Rejected by CC') !== false) {
                $summary['rejected_cc']++;
            }
            if (strpos($status, 'Approved by AO') !== false) {
                $summary['approved_ao']++;
            }
            if (strpos($status, 'Rejected by AO') !== false) {
                $summary['rejected_ao']++;
            }
            if ($status === 'Approved by GS') {
                $summary['approved_gs']++;
            }
            if ($status === 'Rejected by GS') {
                $summary['rejected_gs']++;
            }

            // High-level grouping
            if (strpos($statusLower, 'pending') !== false || $status === 'Draft') {
                $summary['pending_total']++;
            }
            if (strpos($statusLower, 'approve') !== false || strpos($statusLower, 'department') !== false) {
                $summary['approved_total']++;
            }
            if (strpos($statusLower, 'reject') !== false) {
                $summary['rejected_total']++;
            }

            if (strpos($statusLower, 'department') !== false) {
                $summary['dispatched']++;
            }
        }

        return $summary;
    }

    public function getCategoryStats($month = null, $date = null, $user_id = null) {
        $province = $_SESSION['user_province'] ?? '';
        $sql = '
            SELECT COALESCE(cat.name, "Uncategorized") as category_name, COUNT(c.id) as total
            FROM complaints c
            LEFT JOIN complaint_categories cat ON c.category_id = cat.id
            WHERE (:province = "" OR c.province = :province)
        ';
        if ($user_id !== null) {
            $sql .= ' AND c.created_by = :user_id ';
        }
        if ($date) {
            $sql .= ' AND (c.date = :date OR DATE(c.created_at) = :date) ';
        } elseif ($month) {
            $sql .= ' AND (DATE_FORMAT(c.created_at, "%Y-%m") = :month OR DATE_FORMAT(c.date, "%Y-%m") = :month) ';
        }
        $sql .= ' GROUP BY category_name ORDER BY total DESC LIMIT 8';

        $this->db->query($sql);
        $this->db->bind(':province', $province);
        if ($user_id !== null) {
            $this->db->bind(':user_id', $user_id);
        }
        if ($date) {
            $this->db->bind(':date', $date);
        } elseif ($month) {
            $this->db->bind(':month', $month);
        }
        return $this->db->resultSet();
    }

    public function getMonthlyTrends($months = 6, $user_id = null) {
        $province = $_SESSION['user_province'] ?? '';
        $sql = '
            SELECT 
                DATE_FORMAT(c.created_at, "%Y-%m") as month_key,
                DATE_FORMAT(c.created_at, "%b %Y") as month_label,
                COUNT(*) as total,
                SUM(CASE WHEN c.status LIKE "%Approve%" OR c.status LIKE "%Department%" THEN 1 ELSE 0 END) as approved_count,
                SUM(CASE WHEN c.status LIKE "%Pending%" OR c.status = "Draft" THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN c.status LIKE "%Reject%" THEN 1 ELSE 0 END) as rejected_count
            FROM complaints c
            WHERE (:province = "" OR c.province = :province)
              AND c.created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        ';
        if ($user_id !== null) {
            $sql .= ' AND c.created_by = :user_id ';
        }
        $sql .= ' GROUP BY month_key, month_label ORDER BY month_key ASC';

        $this->db->query($sql);
        $this->db->bind(':province', $province);
        if ($user_id !== null) {
            $this->db->bind(':user_id', $user_id);
        }
        return $this->db->resultSet();
    }

    public function getDepartmentDispatchStats($month = null) {
        $sql = '
            SELECT d.name as dept_name, COUNT(cd.id) as total_dispatched,
                   SUM(CASE WHEN c.status = "Reply Received" THEN 1 ELSE 0 END) as replies_count
            FROM complaint_dispatches cd
            JOIN departments d ON cd.department_id = d.id
            JOIN complaints c ON cd.complaint_id = c.id
        ';
        if ($month) {
            $sql .= ' WHERE DATE_FORMAT(cd.dispatched_at, "%Y-%m") = :month ';
        }
        $sql .= ' GROUP BY d.id, d.name ORDER BY total_dispatched DESC LIMIT 6';

        $this->db->query($sql);
        if ($month) {
            $this->db->bind(':month', $month);
        }
        return $this->db->resultSet();
    }

    public function logWorkflow($complaint_id, $from_role_id, $to_role_id, $action, $remarks, $action_by) {
        $this->db->query('INSERT INTO workflow_logs (complaint_id, from_role_id, to_role_id, action, remarks, action_by) VALUES (:complaint_id, :from_role_id, :to_role_id, :action, :remarks, :action_by)');
        $this->db->bind(':complaint_id', $complaint_id);
        $this->db->bind(':from_role_id', $from_role_id);
        $this->db->bind(':to_role_id', $to_role_id);
        $this->db->bind(':action', $action);
        $this->db->bind(':remarks', $remarks);
        $this->db->bind(':action_by', $action_by);
        return $this->db->execute();
    }

    public function hasRoleActedOnComplaint($complaint_id, $role_id) {
        $this->db->query('SELECT id FROM workflow_logs WHERE complaint_id = :complaint_id AND from_role_id = :role_id LIMIT 1');
        $this->db->bind(':complaint_id', $complaint_id);
        $this->db->bind(':role_id', $role_id);
        $this->db->single();
        return $this->db->rowCount() > 0;
    }

    public function hasRoleLoggedAction($complaint_id, $role_id, $action) {
        $this->db->query('SELECT id FROM workflow_logs WHERE complaint_id = :complaint_id AND from_role_id = :role_id AND action = :action LIMIT 1');
        $this->db->bind(':complaint_id', $complaint_id);
        $this->db->bind(':role_id', $role_id);
        $this->db->bind(':action', $action);
        $this->db->single();
        return $this->db->rowCount() > 0;
    }

    public function updateComplaint($id, $data, $details = []) {
        $sql = 'UPDATE complaints SET applicant_name = :applicant_name, nic = :nic, address = :address, mobile = :mobile, email = :email, subject = :subject, category_id = :category_id, letter_type = :letter_type, district = :district, description = :description, forward_department_id = :forward_department_id, person = :person';
        
        if (array_key_exists('letter_intro', $data)) {
            $sql .= ', letter_intro = :letter_intro';
        }
        if (array_key_exists('letter_body', $data)) {
            $sql .= ', letter_body = :letter_body';
        }
        if (array_key_exists('signatory_id', $data)) {
            $sql .= ', signatory_id = :signatory_id';
        }
        if (array_key_exists('signatory_name', $data)) {
            $sql .= ', signatory_name = :signatory_name';
        }
        if (array_key_exists('signatory_title', $data)) {
            $sql .= ', signatory_title = :signatory_title';
        }
        
        $sql .= ' WHERE id = :id';

        $this->db->query($sql);
        
        $this->db->bind(':applicant_name', $data['applicant_name']);
        $this->db->bind(':nic', $data['nic']);
        $this->db->bind(':address', $data['address']);
        $this->db->bind(':mobile', $data['mobile']);
        $this->db->bind(':email', $data['email']);
        $this->db->bind(':subject', $data['subject']);
        $this->db->bind(':category_id', $data['category_id']);
        $this->db->bind(':letter_type', $data['letter_type']);
        $this->db->bind(':district', $data['district']);
        $this->db->bind(':description', $data['description']);
        $this->db->bind(':forward_department_id', $data['forward_department_id']);
        $this->db->bind(':person', $data['person']);
        
        if (array_key_exists('letter_intro', $data)) {
            $this->db->bind(':letter_intro', $data['letter_intro']);
        }
        if (array_key_exists('letter_body', $data)) {
            $this->db->bind(':letter_body', $data['letter_body']);
        }
        if (array_key_exists('signatory_id', $data)) {
            $this->db->bind(':signatory_id', $data['signatory_id']);
        }
        if (array_key_exists('signatory_name', $data)) {
            $this->db->bind(':signatory_name', $data['signatory_name']);
        }
        if (array_key_exists('signatory_title', $data)) {
            $this->db->bind(':signatory_title', $data['signatory_title']);
        }

        $this->db->bind(':id', $id);

        if ($this->db->execute()) {
            // Delete old details
            $this->db->query('DELETE FROM complaint_details WHERE complaint_id = :id');
            $this->db->bind(':id', $id);
            $this->db->execute();

            // Insert dynamic details if any
            if(!empty($details) && is_array($details)){
                foreach($details as $detail){
                    $this->db->query('INSERT INTO complaint_details (complaint_id, letter_no, name, subject) VALUES (:complaint_id, :letter_no, :name, :subject)');
                    $this->db->bind(':complaint_id', $id);
                    $this->db->bind(':letter_no', $detail['letter_no']);
                    $this->db->bind(':name', $detail['name']);
                    $this->db->bind(':subject', $detail['subject']);
                    $this->db->execute();
                }
            }
            return true;
        }
        return false;
    }

    public function getLatestWorkflowLog($complaint_id, $action) {
        $this->db->query('SELECT * FROM workflow_logs WHERE complaint_id = :complaint_id AND action = :action ORDER BY created_at DESC LIMIT 1');
        $this->db->bind(':complaint_id', $complaint_id);
        $this->db->bind(':action', $action);
        return $this->db->single();
    }

    public function getRejectionLogs($complaint_id) {
        $this->db->query('SELECT * FROM workflow_logs WHERE complaint_id = :complaint_id AND action = "Reject" ORDER BY created_at DESC');
        $this->db->bind(':complaint_id', $complaint_id);
        return $this->db->resultSet();
    }

    public function dispatchToDepartments($complaint_id, $department_ids, $user_id) {
        // Remove old dispatches for this complaint first (re-dispatch replaces)
        $this->db->query('DELETE FROM complaint_dispatches WHERE complaint_id = :complaint_id');
        $this->db->bind(':complaint_id', $complaint_id);
        $this->db->execute();

        foreach ($department_ids as $dept_id) {
            $this->db->query('INSERT INTO complaint_dispatches (complaint_id, department_id, dispatched_by) VALUES (:complaint_id, :department_id, :dispatched_by)');
            $this->db->bind(':complaint_id', $complaint_id);
            $this->db->bind(':department_id', (int)$dept_id);
            $this->db->bind(':dispatched_by', $user_id);
            $this->db->execute();
        }

        // Update complaint status to 'Sent to Department'
        $this->db->query('UPDATE complaints SET status = "Sent to Department" WHERE id = :complaint_id');
        $this->db->bind(':complaint_id', $complaint_id);
        $this->db->execute();

        // Log workflow
        $role_id = $_SESSION['user_role_id'] ?? 5;
        $this->logWorkflow($complaint_id, $role_id, 7, 'Send to Department', 'Dispatched to department(s)', $user_id);

        return true;
    }

    public function getDispatchedDepartments($complaint_id) {
        $this->db->query('SELECT d.* FROM complaint_dispatches cd JOIN departments d ON cd.department_id = d.id WHERE cd.complaint_id = :complaint_id');
        $this->db->bind(':complaint_id', $complaint_id);
        return $this->db->resultSet();
    }

    public function getDispatchedComplaintsByDepartment($department_id, $month = null) {
        $province = $_SESSION['user_province'] ?? '';
        $sql = '
            SELECT c.*, cat.name as category_name, d.name as department_name, cd.created_at as dispatched_at
            FROM complaint_dispatches cd
            JOIN complaints c ON cd.complaint_id = c.id
            LEFT JOIN complaint_categories cat ON c.category_id = cat.id
            LEFT JOIN departments d ON c.forward_department_id = d.id
            WHERE cd.department_id = :department_id AND (:province = "" OR c.province = :province)
        ';
        if ($month) {
            $sql .= ' AND DATE_FORMAT(cd.created_at, "%Y-%m") = :month '; // Filter on dispatch date or created_at? Let's use c.created_at
        }
        
        // Actually, let's just replace the condition to correctly apply month
        $sql = str_replace('// Filter on dispatch date or created_at? Let\'s use c.created_at', '', $sql);
        
        $sql = '
            SELECT c.*, cat.name as category_name, d.name as department_name, cd.created_at as dispatched_at
            FROM complaint_dispatches cd
            JOIN complaints c ON cd.complaint_id = c.id
            LEFT JOIN complaint_categories cat ON c.category_id = cat.id
            LEFT JOIN departments d ON c.forward_department_id = d.id
            WHERE cd.department_id = :department_id AND (:province = "" OR c.province = :province)
        ';
        if ($month) {
            $sql .= ' AND DATE_FORMAT(c.created_at, "%Y-%m") = :month ';
        }
        $sql .= ' ORDER BY cd.created_at DESC';

        $this->db->query($sql);
        $this->db->bind(':department_id', $department_id);
        $this->db->bind(':province', $province);
        if ($month) {
            $this->db->bind(':month', $month);
        }
        return $this->db->resultSet();
    }

    public function isDispatched($complaint_id) {
        $this->db->query('SELECT id FROM complaint_dispatches WHERE complaint_id = :complaint_id LIMIT 1');
        $this->db->bind(':complaint_id', $complaint_id);
        $this->db->single();
        return $this->db->rowCount() > 0;
    }

    public function addAttachments($complaint_id, $attachments) {
        if (empty($attachments)) return true;

        foreach ($attachments as $attachment) {
            $this->db->query('INSERT INTO complaint_attachments (complaint_id, file_name, file_path) VALUES (:complaint_id, :file_name, :file_path)');
            $this->db->bind(':complaint_id', $complaint_id);
            $this->db->bind(':file_name', $attachment['file_name']);
            $this->db->bind(':file_path', $attachment['file_path']);
            $this->db->execute();
        }
        return true;
    }

    public function getAttachments($complaint_id) {
        $this->db->query('SELECT * FROM complaint_attachments WHERE complaint_id = :complaint_id');
        $this->db->bind(':complaint_id', $complaint_id);
        return $this->db->resultSet();
    }

    public function generateComplaintNo($district) {
        $districtLetterMap = [
            'කොළඹ' => 'C', 'ගම්පහ' => 'G', 'කළුතර' => 'K',
            'මහනුවර' => 'K', 'මාතලේ' => 'M', 'නුවරඑළිය' => 'N',
            'ගාල්ල' => 'G', 'මාතර' => 'M', 'හම්බන්තොට' => 'H',
            'යාපනය' => 'J', 'කිලිනොච්චි' => 'K', 'මන්නාරම' => 'M', 'වවුනියාව' => 'V', 'මුලතිව්' => 'M',
            'මඩකලපුව' => 'B', 'අම්පාර' => 'A', 'ත්‍රිකුණාමලය' => 'T',
            'කුරුණෑගල' => 'K', 'පුත්තලම' => 'P',
            'අනුරාධපුරය' => 'A', 'පොළොන්නරුව' => 'P',
            'බදුල්ල' => 'B', 'මොණරාගල' => 'M',
            'රත්නපුර' => 'R', 'කෑගල්ල' => 'K'
        ];
        
        $prefix = isset($districtLetterMap[$district]) ? $districtLetterMap[$district] : 'X';
        $dateStr = date('ymd');
        $today = date('Y-m-d');
        
        $this->db->query("SELECT COUNT(*) as count FROM complaints WHERE date = :today AND district = :district");
        $this->db->bind(':today', $today);
        $this->db->bind(':district', $district);
        $row = $this->db->single();
        
        $count = (isset($row->count) ? $row->count : 0) + 1;
        
        return sprintf("%s-%s-%02d", $prefix, $dateStr, $count);
    }

    public function updateComplaintSignatory($id, $signatory_id, $signatory_name = null, $signatory_title = null) {
        $this->db->query('UPDATE complaints SET signatory_id = :signatory_id, signatory_name = :signatory_name, signatory_title = :signatory_title WHERE id = :id');
        $this->db->bind(':signatory_id', $signatory_id);
        $this->db->bind(':signatory_name', $signatory_name);
        $this->db->bind(':signatory_title', $signatory_title);
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    /**
     * Log that a complaint email was sent to an external organisation.
     */
    public function logEmailSent(int $complaintId, int $userId, string $orgName, string $orgEmail): bool {
        $remarks = "Email sent to {$orgName} <{$orgEmail}>";
        $fromRoleId = isset($_SESSION['role_id']) ? (int)$_SESSION['role_id'] : null;
        try {
            return $this->logWorkflow($complaintId, $fromRoleId, 7, 'Email Sent', $remarks, $userId);
        } catch (\Throwable $e) {
            error_log('logEmailSent error: ' . $e->getMessage());
            return false;
        }
    }

    public function saveDepartmentReply($complaint_id, $department_id, $reply_text, $attachment = null, $user_id = null, $show_in_public = 0) {
        $attachment_name = $attachment['name'] ?? null;
        $attachment_path = $attachment['path'] ?? null;
        $show_in_public = $show_in_public ? 1 : 0;

        $this->db->query('INSERT INTO complaint_replies (complaint_id, department_id, reply_text, attachment_name, attachment_path, show_in_public, created_by) VALUES (:complaint_id, :department_id, :reply_text, :attachment_name, :attachment_path, :show_in_public, :created_by)');
        $this->db->bind(':complaint_id', $complaint_id);
        $this->db->bind(':department_id', $department_id);
        $this->db->bind(':reply_text', $reply_text);
        $this->db->bind(':attachment_name', $attachment_name);
        $this->db->bind(':attachment_path', $attachment_path);
        $this->db->bind(':show_in_public', $show_in_public);
        $this->db->bind(':created_by', $user_id);
        $executed = $this->db->execute();

        if ($executed) {
            // Update complaint status to 'Reply Received'
            $this->db->query('UPDATE complaints SET status = "Reply Received" WHERE id = :complaint_id');
            $this->db->bind(':complaint_id', $complaint_id);
            $this->db->execute();

            // Log workflow
            $this->logWorkflow($complaint_id, 7, 6, 'Reply Received', 'Department submitted reply: ' . mb_substr($reply_text, 0, 50), $user_id);
            return true;
        }
        return false;
    }

    public function updateReply($reply_id, $reply_text, $attachment = null, $user_id = null, $show_in_public = 0) {
        $show_in_public = $show_in_public ? 1 : 0;
        if ($attachment && !empty($attachment['path'])) {
            $this->db->query('UPDATE complaint_replies SET reply_text = :reply_text, attachment_name = :attachment_name, attachment_path = :attachment_path, show_in_public = :show_in_public, updated_by = :updated_by WHERE id = :id');
            $this->db->bind(':attachment_name', $attachment['name']);
            $this->db->bind(':attachment_path', $attachment['path']);
        } else {
            $this->db->query('UPDATE complaint_replies SET reply_text = :reply_text, show_in_public = :show_in_public, updated_by = :updated_by WHERE id = :id');
        }
        $this->db->bind(':reply_text', $reply_text);
        $this->db->bind(':show_in_public', $show_in_public);
        $this->db->bind(':updated_by', $user_id);
        $this->db->bind(':id', $reply_id);
        return $this->db->execute();
    }

    public function getComplaintReply($complaint_id) {
        $this->db->query('
            SELECT cr.*, d.name as department_name, u.name as replier_name
            FROM complaint_replies cr
            LEFT JOIN departments d ON cr.department_id = d.id
            LEFT JOIN users u ON cr.created_by = u.id
            WHERE cr.complaint_id = :complaint_id
            ORDER BY cr.created_at DESC
            LIMIT 1
        ');
        $this->db->bind(':complaint_id', $complaint_id);
        return $this->db->single();
    }

    public function getRepliesByComplaintId($complaint_id) {
        $this->db->query('
            SELECT cr.*, d.name as department_name, u.name as replier_name, uu.name as updater_name
            FROM complaint_replies cr
            LEFT JOIN departments d ON cr.department_id = d.id
            LEFT JOIN users u ON cr.created_by = u.id
            LEFT JOIN users uu ON cr.updated_by = uu.id
            WHERE cr.complaint_id = :complaint_id
            ORDER BY cr.created_at DESC
        ');
        $this->db->bind(':complaint_id', $complaint_id);
        return $this->db->resultSet();
    }

    public function getPublicRepliesByComplaintId($complaint_id) {
        $this->db->query('
            SELECT cr.*, d.name as department_name
            FROM complaint_replies cr
            LEFT JOIN departments d ON cr.department_id = d.id
            WHERE cr.complaint_id = :complaint_id AND cr.show_in_public = 1
            ORDER BY cr.created_at DESC
        ');
        $this->db->bind(':complaint_id', $complaint_id);
        return $this->db->resultSet();
    }
}
