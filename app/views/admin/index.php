<?php require APPROOT . '/views/layout/header.php'; ?>

<div class="container mt-5">
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
            <h2 class="fw-bold" style="color: var(--primary-color);">
                <i class="fas fa-users-cog me-2"></i> Admin Dashboard<br>
                <?php if(!empty($_SESSION['user_province'])): ?>
                    <span class="fs-4 text-mute fw-bold ms-2"><?php echo htmlspecialchars($_SESSION['user_province']); ?></span>
                <?php endif; ?>
            </h2>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <?php require APPROOT . '/views/layout/print_complaints_widget.php'; ?>
                <button type="button" class="btn btn-outline-primary btn-lg rounded-pill shadow-sm px-4" data-bs-toggle="modal" data-bs-target="#addSignatoryModal"><i class="fas fa-file-signature me-2"></i> Add Sign Person</button>
                <button type="button" class="btn btn-primary btn-lg rounded-pill shadow-sm px-4" data-bs-toggle="modal" data-bs-target="#addUserModal"><i class="fas fa-plus me-2"></i> Add New User</button>
            </div>
        </div>
        
        <?php flash('admin_message'); ?>

        <!-- ── Filter Bar (Clean & User-Friendly) ── -->
        <div class="filter-bar mb-4">
            <form method="GET" action="" class="d-flex flex-wrap align-items-center gap-2 mb-0" id="adminFilterForm">
                <div class="d-flex align-items-center gap-2 me-1">
                    <span class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary rounded-circle" style="width: 32px; height: 32px;">
                        <i class="fas fa-sliders-h fa-sm"></i>
                    </span>
                    <span class="fw-bold text-dark small text-uppercase d-none d-sm-inline" style="letter-spacing: 0.5px;">Filter:</span>
                </div>

                <!-- Date Filter -->
                <div class="filter-pill-item" style="max-width: 195px;" title="Filter by specific day">
                    <i class="fas fa-calendar-day filter-icon me-1"></i>
                    <span class="filter-label">Date:</span>
                    <input type="date" name="date" id="adminDateFilter" class="form-control form-control-sm" value="<?php echo htmlspecialchars($_GET['date'] ?? ''); ?>" onchange="if(this.value){document.getElementById('adminMonthFilter').value='';}this.form.submit()">
                </div>

                <span class="text-muted small fw-bold d-none d-lg-inline text-uppercase" style="font-size:0.68rem; opacity:0.6;">or</span>

                <!-- Month Filter -->
                <div class="filter-pill-item" style="max-width: 195px;" title="Filter by month">
                    <i class="fas fa-calendar-alt filter-icon me-1"></i>
                    <span class="filter-label">Month:</span>
                    <input type="month" name="month" id="adminMonthFilter" class="form-control form-control-sm" value="<?php echo htmlspecialchars($_GET['month'] ?? ''); ?>" onchange="if(this.value){document.getElementById('adminDateFilter').value='';}this.form.submit()">
                </div>

                <!-- Clear Filter -->
                <?php if(!empty($_GET['date']) || !empty($_GET['month'])): ?>
                <a href="<?php echo URLROOT; ?>/admin" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-1 shadow-sm d-inline-flex align-items-center gap-1" title="Reset all filters">
                    <i class="fas fa-times"></i>
                    <span class="small fw-semibold">Reset</span>
                </a>
                <?php endif; ?>
            </form>
        </div>

        <div class="row mb-5">
            <div class="col-md-3 mb-3">
                <div class="card border-0 shadow-sm rounded-4 h-100" style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); color: white;">
                    <div class="card-body p-4 d-flex align-items-center justify-content-between">
                        <div>
                            <h6 class="text-white-50 text-uppercase fw-bold mb-1">Total Users</h6>
                            <h2 class="display-5 fw-bold mb-0 text-white"><?php echo $data['stats']['total']; ?></h2>
                        </div>
                        <div class="bg-white bg-opacity-25 rounded-circle p-3">
                            <i class="fas fa-users fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="card border-0 shadow-sm rounded-4 h-100" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); color: white;">
                    <div class="card-body p-4 d-flex align-items-center justify-content-between">
                        <div>
                            <h6 class="text-white-50 text-uppercase fw-bold mb-1">Active Users</h6>
                            <h2 class="display-5 fw-bold mb-0 text-white"><?php echo $data['stats']['active']; ?></h2>
                        </div>
                        <div class="bg-white bg-opacity-25 rounded-circle p-3">
                            <i class="fas fa-user-check fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 mb-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4">
                        <h6 class="text-muted text-uppercase fw-bold mb-3">Role Distribution</h6>
                        <div class="d-flex justify-content-around text-center">
                            <div>
                                <h3 class="fw-bold text-primary mb-0"><?php echo $data['stats']['gs']; ?></h3>
                                <span class="small text-muted fw-semibold">Gov. Secretary</span>
                            </div>
                            <div class="vr"></div>
                            <div>
                                <h3 class="fw-bold text-info mb-0"><?php echo $data['stats']['ao']; ?></h3>
                                <span class="small text-muted fw-semibold">Admin. Officer</span>
                            </div>
                            <div class="vr"></div>
                            <div>
                                <h3 class="fw-bold text-success mb-0"><?php echo $data['stats']['cc']; ?></h3>
                                <span class="small text-muted fw-semibold">Chief Clerk</span>
                            </div>
                            <div class="vr"></div>
                            <div>
                                <h3 class="fw-bold text-secondary mb-0"><?php echo $data['stats']['subject_officer']; ?></h3>
                                <span class="small text-muted fw-semibold">Subject Officers</span>
                            </div>
                            <div class="vr"></div>
                            <div>
                                <h3 class="fw-bold text-warning mb-0"><?php echo $data['stats']['dept_officer']; ?></h3>
                                <span class="small text-muted fw-semibold">Dept. Officers</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php
        $adminComplaints = $data['all_complaints'] ?? [];
        $adminPending = 0;
        $adminApproved = 0;
        $adminRejected = 0;
        $adminCatCount = [];
        $adminDeptBreakdown = [];
        $adminStatusCounts = [
            'Draft' => 0,
            'Pending CC' => 0,
            'Pending AO' => 0,
            'Pending GS' => 0,
            'Approved by GS' => 0,
            'Sent to Dept' => 0,
            'Reply Received' => 0,
            'Rejected' => 0
        ];

        foreach($adminComplaints as $c) {
            $st = $c->status ?? '';
            $stLower = strtolower($st);
            if (strpos($st, 'Pending') !== false || $st === 'Draft') {
                $adminPending++;
            } elseif (strpos($st, 'Approve') !== false || strpos($st, 'Department') !== false || $st === 'Replied' || strpos($stLower, 'reply received') !== false) {
                $adminApproved++;
            } elseif (strpos($stLower, 'reject') !== false) {
                $adminRejected++;
            }
            $cat = !empty($c->category_name) ? $c->category_name : 'General';
            $adminCatCount[$cat] = ($adminCatCount[$cat] ?? 0) + 1;

            // Department breakdown
            $dept = !empty($c->department_name) ? $c->department_name : 'General / Direct';
            if(!isset($adminDeptBreakdown[$dept])) {
                $adminDeptBreakdown[$dept] = [
                    'total' => 0,
                    'approved' => 0,
                    'pending' => 0,
                    'replied' => 0,
                    'rejected' => 0
                ];
            }
            $adminDeptBreakdown[$dept]['total']++;
            if(strpos($stLower, 'reply received') !== false || $st === 'Replied') {
                $adminDeptBreakdown[$dept]['replied']++;
            } elseif(strpos($stLower, 'approve') !== false || strpos($stLower, 'department') !== false) {
                $adminDeptBreakdown[$dept]['approved']++;
            } elseif(strpos($stLower, 'reject') !== false) {
                $adminDeptBreakdown[$dept]['rejected']++;
            } else {
                $adminDeptBreakdown[$dept]['pending']++;
            }

            // Status counts
            if($st === 'Draft') {
                $adminStatusCounts['Draft']++;
            } elseif(strpos($st, 'Pending CC') !== false) {
                $adminStatusCounts['Pending CC']++;
            } elseif(strpos($st, 'Approved by CC') !== false) {
                $adminStatusCounts['Pending AO']++;
            } elseif(strpos($st, 'Approved by AO') !== false) {
                $adminStatusCounts['Pending GS']++;
            } elseif($st === 'Approved by GS') {
                $adminStatusCounts['Approved by GS']++;
            } elseif($st === 'Sent to Department' || strpos($stLower, 'sent to dept') !== false) {
                $adminStatusCounts['Sent to Dept']++;
            } elseif(strpos($stLower, 'reply received') !== false || $st === 'Replied') {
                $adminStatusCounts['Reply Received']++;
            } elseif(strpos($stLower, 'reject') !== false) {
                $adminStatusCounts['Rejected']++;
            } else {
                $adminStatusCounts['Draft']++;
            }
        }
        arsort($adminCatCount);
        uasort($adminDeptBreakdown, function($a, $b) {
            return $b['total'] <=> $a['total'];
        });

        $adminDeptLabels = array_slice(array_keys($adminDeptBreakdown), 0, 7);
        $adminDeptReplied  = [];
        $adminDeptApproved = [];
        $adminDeptPending  = [];
        $adminDeptRejected = [];
        foreach($adminDeptLabels as $adl) {
            $adinfo = $adminDeptBreakdown[$adl] ?? ['replied'=>0,'approved'=>0,'pending'=>0,'rejected'=>0];
            $adminDeptReplied[]  = $adinfo['replied'];
            $adminDeptApproved[] = $adinfo['approved'];
            $adminDeptPending[]  = $adinfo['pending'];
            $adminDeptRejected[] = $adinfo['rejected'];
        }
        ?>

        <!-- Admin Visual Charts Row 1: Roles & Category -->
        <div class="row g-4 mb-4">
            <div class="col-lg-4 col-md-5">
                <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div>
                            <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-id-badge me-2 text-primary"></i>User Distribution</h6>
                            <small class="text-muted" style="font-size: 0.75rem;">Role ratio of managed staff</small>
                        </div>
                        <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-2.5 py-1 small"><?php echo $data['stats']['total']; ?> Total</span>
                    </div>
                    <div class="d-flex justify-content-center align-items-center flex-grow-1" style="min-height: 200px;">
                        <canvas id="adminRoleChart" style="max-height: 200px;"></canvas>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-8 col-md-7">
                <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                    <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap gap-2">
                        <div>
                            <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-chart-bar me-2 text-success"></i>System Complaints by Category</h6>
                            <small class="text-muted" style="font-size: 0.75rem;">Total workload distributed by category</small>
                        </div>
                        <div class="d-flex gap-2">
                            <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-2.5 py-1 small" onclick="applyStatusFilter('Approved')" style="cursor:pointer;" title="Click to view Approved complaints">
                                <i class="fas fa-check-circle me-1"></i><?php echo $adminApproved; ?> Approved
                            </span>
                            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning rounded-pill px-2.5 py-1 small" onclick="applyStatusFilter('Pending')" style="cursor:pointer;" title="Click to view Pending complaints">
                                <i class="fas fa-clock me-1"></i><?php echo $adminPending; ?> In Review
                            </span>
                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger rounded-pill px-2.5 py-1 small" onclick="applyStatusFilter('Rejected')" style="cursor:pointer;" title="Click to view Rejected complaints">
                                <i class="fas fa-times-circle me-1"></i><?php echo $adminRejected; ?> Rejected
                            </span>
                        </div>
                    </div>
                    <?php if (empty($adminCatCount)): ?>
                        <div class="text-center py-4 text-muted"><i class="fas fa-inbox fa-3x mb-2 opacity-25"></i><p class="mb-0 small">No complaints recorded yet</p></div>
                    <?php else: ?>
                        <div style="min-height: 200px;">
                            <canvas id="adminCategoryChart" style="max-height: 200px;"></canvas>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Admin Visual Charts Row 2: Department-wise & Status-wise -->
        <div class="row g-4 mb-5">
            <div class="col-lg-7 col-md-7">
                <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div>
                            <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-building me-2 text-primary"></i>Department-wise Complaints & Status</h6>
                            <small class="text-muted" style="font-size: 0.75rem;">Complaint distribution across departments</small>
                        </div>
                        <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-2.5 py-1 small"><?php echo count($adminDeptBreakdown); ?> Departments</span>
                    </div>
                    <?php if (empty($adminDeptLabels)): ?>
                        <div class="text-center py-4 text-muted"><i class="fas fa-building fa-3x mb-2 opacity-25"></i><p class="mb-0 small">No department data</p></div>
                    <?php else: ?>
                        <div style="min-height: 220px;">
                            <canvas id="adminDeptChart" style="max-height: 220px;"></canvas>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-5 col-md-5">
                <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div>
                            <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-tasks me-2 text-warning"></i>Status-wise Lifecycle Distribution</h6>
                            <small class="text-muted" style="font-size: 0.75rem;">Count of complaints by current status</small>
                        </div>
                    </div>
                    <div class="d-flex justify-content-center align-items-center" style="min-height: 180px;">
                        <canvas id="adminStatusChart" style="max-height: 180px;"></canvas>
                    </div>
                    <div class="row g-1 pt-2 border-top mt-2">
                        <?php
                        $stPillColors = [
                            'Draft' => 'secondary',
                            'Pending CC' => 'warning',
                            'Pending AO' => 'info',
                            'Pending GS' => 'primary',
                            'Approved by GS' => 'success',
                            'Sent to Dept' => 'dark',
                            'Reply Received' => 'info',
                            'Rejected' => 'danger'
                        ];
                        foreach($adminStatusCounts as $stK => $stV):
                            $bgC = $stPillColors[$stK] ?? 'secondary';
                        ?>
                        <div class="col-6">
                            <div class="d-flex align-items-center justify-content-between p-1 px-2 rounded-2 bg-light" onclick="applyStatusFilter('<?php echo $stK; ?>')" style="cursor:pointer;" title="Click to view <?php echo $stK; ?> complaints">
                                <span class="small text-truncate me-1 text-muted fw-medium" style="font-size:0.75rem;"><?php echo $stK; ?></span>
                                <span class="badge bg-<?php echo $bgC; ?> rounded-pill" style="font-size:0.72rem;"><?php echo $stV; ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 rounded-4 mb-5">
            <div class="card-header bg-white py-3 border-bottom-0 pt-4 px-4">
                <ul class="nav nav-pills nav-fill bg-light p-1 rounded-pill" id="managementTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active rounded-pill fw-bold" id="users-tab" data-bs-toggle="tab" data-bs-target="#users" type="button" role="tab" aria-controls="users" aria-selected="true"><i class="fas fa-users me-2"></i> Managed Users List</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-pill fw-bold" id="departments-tab" data-bs-toggle="tab" data-bs-target="#departments" type="button" role="tab" aria-controls="departments" aria-selected="false"><i class="fas fa-building me-2"></i> Managed Department Officers List</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-pill fw-bold" id="signatories-tab" data-bs-toggle="tab" data-bs-target="#signatories" type="button" role="tab" aria-controls="signatories" aria-selected="false"><i class="fas fa-signature me-2"></i> Sign Persons List</button>
                    </li>
                </ul>
            </div>
            <div class="card-body px-4 pb-4 pt-3">
                <div class="tab-content" id="managementTabsContent">
                    <div class="tab-pane fade show active" id="users" role="tabpanel" aria-labelledby="users-tab">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light text-muted small text-uppercase">
                                    <tr>
                                        <th class="py-3 rounded-start">User Details</th>
                                        <th class="py-3">Role</th>
                                        <th class="py-3">Status</th>
                                        <th class="py-3 text-end rounded-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="border-top-0">
                                    <?php if(empty($data['users'])): ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-5 text-muted">
                                                <i class="fas fa-users-slash fa-3x mb-3 text-light"></i>
                                                <h5>No users found</h5>
                                                <p>Click "Add New User" to create one.</p>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach($data['users'] as $user): ?>
                                        <?php if($user->role_id == 7) continue; ?>
                                            <tr>
                                                <td class="py-3">
                                                    <div class="d-flex align-items-center">
                                                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-3 fw-bold" style="width: 45px; height: 45px; font-size: 1.2rem;">
                                                            <?php echo strtoupper(substr($user->name, 0, 1)); ?>
                                                        </div>
                                                        <div>
                                                            <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($user->name); ?></h6>
                                                            <span class="text-muted small">@<?php echo htmlspecialchars($user->username); ?></span>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="py-3">
                                                    <span class="badge bg-primary rounded-pill px-3 py-2 fw-semibold shadow-sm">
                                                        <i class="fas fa-user-shield me-1"></i> <?php echo htmlspecialchars($user->role_name); ?>
                                                        <?php if(!empty($user->department_name)): ?>
                                                            - <small><?php echo htmlspecialchars($user->department_name); ?></small>
                                                        <?php endif; ?>
                                                    </span>
                                                </td>
                                                <td class="py-3">
                                                    <?php if($user->status == 'active'): ?>
                                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-2 rounded-pill">Active</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-3 py-2 rounded-pill">Inactive</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="py-3 text-end">
                                                    <a href="<?php echo URLROOT; ?>/admin/edit/<?php echo $user->id; ?>" class="btn btn-sm btn-light text-primary rounded-circle p-2 mx-1 shadow-sm" title="Edit User">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <form action="<?php echo URLROOT; ?>/admin/delete/<?php echo $user->id; ?>" method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                                        <button type="submit" class="btn btn-sm btn-light text-danger rounded-circle p-2 mx-1 shadow-sm" title="Delete User">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="departments" role="tabpanel" aria-labelledby="departments-tab">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light text-muted small text-uppercase">
                                    <tr>
                                        <th class="py-3 rounded-start">User Details</th>
                                        <th class="py-3">Role</th>
                                        <th class="py-3">Status</th>
                                        <th class="py-3 text-end rounded-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="border-top-0">
                                    <?php if(empty($data['users'])): ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-5 text-muted">
                                                <i class="fas fa-users-slash fa-3x mb-3 text-light"></i>
                                                <h5>No Department Officers found</h5>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach($data['users'] as $user): ?>
                                            <?php if($user->role_id != 7) continue; ?>
                                            <tr>
                                                <td class="py-3">
                                                    <div class="d-flex align-items-center">
                                                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-3 fw-bold" style="width: 45px; height: 45px; font-size: 1.2rem;">
                                                            <?php echo strtoupper(substr($user->name, 0, 1)); ?>
                                                        </div>
                                                        <div>
                                                            <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($user->name); ?></h6>
                                                            <span class="text-muted small">@<?php echo htmlspecialchars($user->username); ?></span>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="py-3">
                                                    <span class="badge bg-primary rounded-pill px-3 py-2 fw-semibold shadow-sm">
                                                        <i class="fas fa-user-shield me-1"></i> <?php echo htmlspecialchars($user->role_name); ?>
                                                        <?php if(!empty($user->department_name)): ?>
                                                            - <small><?php echo htmlspecialchars($user->department_name); ?></small>
                                                        <?php endif; ?>
                                                    </span>
                                                </td>
                                                <td class="py-3">
                                                    <?php if($user->status == 'active'): ?>
                                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-2 rounded-pill">Active</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-3 py-2 rounded-pill">Inactive</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="py-3 text-end">
                                                    <a href="<?php echo URLROOT; ?>/admin/edit/<?php echo $user->id; ?>" class="btn btn-sm btn-light text-primary rounded-circle p-2 mx-1 shadow-sm" title="Edit User">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <form action="<?php echo URLROOT; ?>/admin/delete/<?php echo $user->id; ?>" method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                                        <button type="submit" class="btn btn-sm btn-light text-danger rounded-circle p-2 mx-1 shadow-sm" title="Delete User">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="signatories" role="tabpanel" aria-labelledby="signatories-tab">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0 text-primary"><i class="fas fa-pen-nib me-2"></i> Authorized Letter Sign Persons</h5>
                            <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#addSignatoryModal">
                                <i class="fas fa-plus me-1"></i> Add Sign Person
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light text-muted small text-uppercase">
                                    <tr>
                                        <th class="py-3 rounded-start">Sign Person Name & Title</th>
                                        <th class="py-3">Signature Image</th>
                                        <th class="py-3">Status</th>
                                        <th class="py-3 text-end rounded-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="border-top-0">
                                    <?php if(empty($data['signatories'])): ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-5 text-muted">
                                                <i class="fas fa-signature fa-3x mb-3 text-light"></i>
                                                <h5>No Sign Persons found</h5>
                                                <p>Click "Add Sign Person" to create one.</p>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach($data['signatories'] as $sig): ?>
                                            <tr>
                                                <td class="py-3">
                                                    <div class="fw-bold fs-6 text-dark"><?php echo htmlspecialchars($sig->name); ?></div>
                                                    <div class="text-muted small"><?php echo nl2br(htmlspecialchars($sig->title ?? '')); ?></div>
                                                </td>
                                                <td class="py-3">
                                                    <?php 
                                                        $sigImgSrc = '';
                                                        if(!empty($sig->signature_image)){
                                                            if(strpos($sig->signature_image, 'uploads/') === 0){
                                                                $sigImgSrc = URLROOT . '/' . $sig->signature_image;
                                                            } else {
                                                                $sigImgSrc = URLROOT . '/public/img/' . $sig->signature_image;
                                                            }
                                                        }
                                                    ?>
                                                    <?php if($sigImgSrc): ?>
                                                        <div class="bg-light p-2 rounded border d-inline-block shadow-sm">
                                                            <img src="<?php echo $sigImgSrc; ?>" alt="Signature" style="max-height: 45px; max-width: 130px; object-fit: contain;">
                                                        </div>
                                                    <?php else: ?>
                                                        <span class="badge bg-light text-muted border">No Image</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="py-3">
                                                    <?php if($sig->is_default == 1): ?>
                                                        <span class="badge bg-success px-3 py-2 rounded-pill shadow-sm"><i class="fas fa-check-circle me-1"></i> Active / Selected</span>
                                                    <?php else: ?>
                                                        <a href="<?php echo URLROOT; ?>/admin/selectSignatory/<?php echo $sig->id; ?>" class="btn btn-sm btn-outline-success rounded-pill px-3">
                                                            <i class="fas fa-hand-pointer me-1"></i> Select Person
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="py-3 text-end">
                                                    <button type="button" class="btn btn-sm btn-light text-primary rounded-circle p-2 mx-1 shadow-sm" data-bs-toggle="modal" data-bs-target="#editSignatoryModal<?php echo $sig->id; ?>" title="Edit Sign Person">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <?php if($sig->is_default != 1): ?>
                                                        <form action="<?php echo URLROOT; ?>/admin/deleteSignatory/<?php echo $sig->id; ?>" method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this sign person?');">
                                                            <button type="submit" class="btn btn-sm btn-light text-danger rounded-circle p-2 mx-1 shadow-sm" title="Delete Sign Person">
                                                                <i class="fas fa-trash-alt"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Sign Person Modal -->
<div class="modal fade" id="addSignatoryModal" tabindex="-1" aria-labelledby="addSignatoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom-0 py-3">
                <h5 class="modal-title fw-bold text-primary" id="addSignatoryModalLabel"><i class="fas fa-signature me-2"></i> Add New Sign Person</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4">
                <form action="<?php echo URLROOT; ?>/admin/addSignatory" method="post" enctype="multipart/form-data" id="addSignatoryForm">
                    <div class="mb-3">
                        <label for="sig_name" class="form-label fw-semibold">Sign Person Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="sig_name" class="form-control rounded-3" placeholder="e.g. නන්දන ගලබොඩ" required>
                    </div>
                    <div class="mb-3">
                        <label for="sig_title" class="form-label fw-semibold">Title / Designation</label>
                        <textarea name="title" id="sig_title" class="form-control rounded-3" rows="3" placeholder="e.g. ආණ්ඩුකාරවර ලේකම්,&#10;ආණ්ඩුකාරවර ලේකම් කාර්යාලය,&#10;උතුරු මැද පළාත."></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="signature_image" class="form-label fw-semibold">Signature Image (PNG / JPG)</label>
                        <input type="file" name="signature_image" id="signature_image" class="form-control rounded-3" accept="image/*">
                        <div class="form-text">Transparent PNG image is recommended for best letter appearance.</div>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="is_default" value="1" id="is_default_add" checked>
                        <label class="form-check-label fw-semibold" for="is_default_add">
                            Set as Active / Selected Sign Person for letters
                        </label>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0 pt-0 pb-3 px-4">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="addSignatoryForm" class="btn btn-primary rounded-pill px-4 shadow-sm"><i class="fas fa-save me-2"></i> Save Sign Person</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Sign Person Modals -->
<?php if(!empty($data['signatories'])): ?>
    <?php foreach($data['signatories'] as $sig): ?>
        <div class="modal fade" id="editSignatoryModal<?php echo $sig->id; ?>" tabindex="-1" aria-labelledby="editSignatoryModalLabel<?php echo $sig->id; ?>" aria-hidden="true">
            <div class="modal-dialog modal-md">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header border-bottom-0 py-3">
                        <h5 class="modal-title fw-bold text-primary" id="editSignatoryModalLabel<?php echo $sig->id; ?>"><i class="fas fa-edit me-2"></i> Edit Sign Person</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body px-4">
                        <form action="<?php echo URLROOT; ?>/admin/editSignatory/<?php echo $sig->id; ?>" method="post" enctype="multipart/form-data" id="editSignatoryForm<?php echo $sig->id; ?>">
                            <div class="mb-3">
                                <label for="sig_name_<?php echo $sig->id; ?>" class="form-label fw-semibold">Sign Person Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="sig_name_<?php echo $sig->id; ?>" class="form-control rounded-3" value="<?php echo htmlspecialchars($sig->name); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="sig_title_<?php echo $sig->id; ?>" class="form-label fw-semibold">Title / Designation</label>
                                <textarea name="title" id="sig_title_<?php echo $sig->id; ?>" class="form-control rounded-3" rows="3"><?php echo htmlspecialchars($sig->title ?? ''); ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="sig_image_<?php echo $sig->id; ?>" class="form-label fw-semibold">Change Signature Image (Optional)</label>
                                <input type="file" name="signature_image" id="sig_image_<?php echo $sig->id; ?>" class="form-control rounded-3" accept="image/*">
                                <?php if(!empty($sig->signature_image)): ?>
                                    <div class="mt-2">
                                        <small class="text-muted d-block mb-1">Current Signature:</small>
                                        <?php 
                                            $currSigSrc = (strpos($sig->signature_image, 'uploads/') === 0) ? URLROOT . '/' . $sig->signature_image : URLROOT . '/public/img/' . $sig->signature_image;
                                        ?>
                                        <img src="<?php echo $currSigSrc; ?>" style="max-height: 50px; border: 1px border-light;" class="bg-light p-1 rounded">
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="is_default" value="1" id="is_default_edit_<?php echo $sig->id; ?>" <?php echo ($sig->is_default == 1) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-semibold" for="is_default_edit_<?php echo $sig->id; ?>">
                                    Set as Active / Selected Sign Person for letters
                                </label>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer border-top-0 pt-0 pb-3 px-4">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" form="editSignatoryForm<?php echo $sig->id; ?>" class="btn btn-primary rounded-pill px-4 shadow-sm"><i class="fas fa-save me-2"></i> Update Sign Person</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom-0 py-3">
                <h5 class="modal-title fw-bold text-primary" id="addUserModalLabel"><i class="fas fa-user-plus me-2"></i> Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4">
                <form action="<?php echo URLROOT; ?>/admin/create" method="post" id="addUserForm">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control rounded-3 <?php echo (!empty($data['name_err'])) ? 'is-invalid' : ''; ?>" value="<?php echo isset($data['name']) ? $data['name'] : ''; ?>">
                            <span class="invalid-feedback"><?php echo isset($data['name_err']) ? $data['name_err'] : ''; ?></span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="username" class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control rounded-3 <?php echo (!empty($data['username_err'])) ? 'is-invalid' : ''; ?>" value="<?php echo isset($data['username']) ? $data['username'] : ''; ?>">
                            <span class="invalid-feedback"><?php echo isset($data['username_err']) ? $data['username_err'] : ''; ?></span>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control rounded-3 <?php echo (!empty($data['password_err'])) ? 'is-invalid' : ''; ?>" value="<?php echo isset($data['password']) ? $data['password'] : ''; ?>">
                            <span class="invalid-feedback"><?php echo isset($data['password_err']) ? $data['password_err'] : ''; ?></span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="add_role_id" class="form-label fw-semibold">Role <span class="text-danger">*</span></label>
                            <select name="role_id" id="add_role_id" class="form-select rounded-3 <?php echo (!empty($data['role_id_err'])) ? 'is-invalid' : ''; ?>">
                                <option value="" disabled selected>Select Role</option>
                                <?php if(isset($data['roles'])): ?>
                                    <?php foreach($data['roles'] as $role): ?>
                                        <option value="<?php echo $role->id; ?>" <?php echo (isset($data['role_id']) && $data['role_id'] == $role->id) ? 'selected' : ''; ?>><?php echo htmlspecialchars($role->name); ?></option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                            <span class="invalid-feedback"><?php echo isset($data['role_id_err']) ? $data['role_id_err'] : ''; ?></span>
                        </div>
                    </div>
                    <div class="row" id="departmentSelectRow" style="display: none;">
                        <div class="col-md-12 mb-3">
                            <label for="department_id" class="form-label fw-semibold">Department <span class="text-danger">*</span></label>
                            
                            <div class="dropdown w-100">
                                <button class="form-select rounded-3 text-start w-100" type="button" id="deptDropdownBtn" data-bs-toggle="dropdown" aria-expanded="false" style="background-color: #fff;">
                                    Select Department
                                </button>
                                <ul class="dropdown-menu w-100 p-2 shadow-sm border-0" aria-labelledby="deptDropdownBtn">
                                    <li>
                                        <input type="text" class="form-control form-control-sm mb-2 rounded-pill px-3" id="deptSearchInput" placeholder="🔍 Search department...">
                                    </li>
                                    <div style="max-height: 200px; overflow-y: auto;" id="deptListContainer">
                                        <?php if(isset($data['departments'])): ?>
                                            <?php foreach($data['departments'] as $dept): ?>
                                                <li>
                                                    <a class="dropdown-item dept-item rounded-2" href="#" data-value="<?php echo $dept->id; ?>" data-name="<?php echo htmlspecialchars($dept->name); ?>">
                                                        <?php echo htmlspecialchars($dept->name); ?>
                                                    </a>
                                                </li>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </ul>
                                <input type="hidden" name="department_id" id="department_id_hidden" value="<?php echo isset($data['department_id']) ? $data['department_id'] : ''; ?>">
                            </div>

                            <div class="form-text">Required only for Department users.</div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0 pt-0 pb-3 px-4">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="addUserForm" class="btn btn-primary rounded-pill px-4 shadow-sm"><i class="fas fa-save me-2"></i> Save User</button>
            </div>
        </div>
    </div>
</div>


<script>
document.addEventListener('DOMContentLoaded', function() {
    const roleSelect = document.getElementById('add_role_id');
    const deptRow = document.getElementById('departmentSelectRow');
    
    function toggleDepartment() {
        if (roleSelect && roleSelect.value == '7') { // 7 = Department Officer
            deptRow.style.display = 'flex';
        } else {
            deptRow.style.display = 'none';
        }
    }
    
    if(roleSelect) {
        roleSelect.addEventListener('change', toggleDepartment);
        toggleDepartment();
    }
    
    // Custom Searchable Dropdown Logic
    const deptSearchInput = document.getElementById('deptSearchInput');
    const deptItems = document.querySelectorAll('.dept-item');
    const deptDropdownBtn = document.getElementById('deptDropdownBtn');
    const deptHiddenInput = document.getElementById('department_id_hidden');
    
    // Set initial selected value if exists (on validation fail/reload)
    if (deptHiddenInput && deptHiddenInput.value) {
        const selectedItem = document.querySelector(`.dept-item[data-value="${deptHiddenInput.value}"]`);
        if (selectedItem) {
            deptDropdownBtn.textContent = selectedItem.getAttribute('data-name');
        }
    }

    if(deptSearchInput) {
        // Prevent dropdown from closing when clicking the search input
        deptSearchInput.addEventListener('click', function(e) {
            e.stopPropagation();
        });

        // Search filter logic
        deptSearchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            deptItems.forEach(item => {
                const name = item.getAttribute('data-name').toLowerCase();
                if (name.includes(query)) {
                    item.parentElement.style.display = 'block';
                } else {
                    item.parentElement.style.display = 'none';
                }
            });
        });
    }

    // Handle item selection
    deptItems.forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            const val = this.getAttribute('data-value');
            const name = this.getAttribute('data-name');
            
            deptHiddenInput.value = val;
            deptDropdownBtn.textContent = name;
            
            // Clear search when selected
            deptSearchInput.value = '';
            deptItems.forEach(i => i.parentElement.style.display = 'block');
        });
    });
});
</script>

<?php if(isset($data['show_modal']) && $data['show_modal'] == true): ?>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        Swal.fire({
            icon: 'error',
            title: 'Validation Error',
            text: 'Please correct the errors in the form before saving.',
            confirmButtonColor: 'var(--primary-color)'
        }).then((result) => {
            var myModal = new bootstrap.Modal(document.getElementById('addUserModal'), {
                keyboard: false
            });
            myModal.show();
        });
    });
</script>
<?php endif; ?>

<?php if(isset($data['show_dept_modal']) && $data['show_dept_modal'] == true): ?>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        Swal.fire({
            icon: 'error',
            title: 'Validation Error',
            text: 'Please correct the errors in the form before saving.',
            confirmButtonColor: 'var(--primary-color)'
        }).then((result) => {
            var myModal = new bootstrap.Modal(document.getElementById('addDepartmentModal'), {
                keyboard: false
            });
            myModal.show();
        });
    });
</script>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof Chart === 'undefined') return;
    Chart.defaults.font.family = "'Inter', 'Segoe UI', sans-serif";
    Chart.defaults.font.size = 11;

    // Interactive status filter function
    window.applyStatusFilter = function(statusLabel) {
        if (!statusLabel) return;
        window.location.href = '<?php echo URLROOT; ?>/dashboard?status=' + encodeURIComponent(statusLabel) + '#dashboardTabs';
    };

    // Role Distribution Chart
    const roleCtx = document.getElementById('adminRoleChart');
    if (roleCtx) {
        new Chart(roleCtx, {
            type: 'doughnut',
            data: {
                labels: ['Gov. Secretary', 'Admin. Officer', 'Chief Clerk', 'Subject Officers', 'Dept. Officers'],
                datasets: [{
                    data: [
                        <?php echo (int)($data['stats']['gs'] ?? 0); ?>,
                        <?php echo (int)($data['stats']['ao'] ?? 0); ?>,
                        <?php echo (int)($data['stats']['cc'] ?? 0); ?>,
                        <?php echo (int)($data['stats']['subject_officer'] ?? 0); ?>,
                        <?php echo (int)($data['stats']['dept_officer'] ?? 0); ?>
                    ],
                    backgroundColor: ['#2563eb', '#06b6d4', '#10b981', '#64748b', '#f59e0b'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 10, padding: 8, font: { size: 10 } }
                    }
                },
                cutout: '62%'
            }
        });
    }

    // Category Complaints Chart
    const catCtx = document.getElementById('adminCategoryChart');
    if (catCtx) {
        new Chart(catCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_keys($adminCatCount)); ?>,
                datasets: [{
                    label: 'Total Complaints',
                    data: <?php echo json_encode(array_values($adminCatCount)); ?>,
                    backgroundColor: 'rgba(45, 145, 80, 0.75)',
                    borderColor: '#2d9150',
                    borderWidth: 1,
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 },
                        grid: { color: 'rgba(0,0,0,0.05)' }
                    },
                    y: {
                        grid: { display: false }
                    }
                }
            }
        });
    }

    // Department-wise Complaints Chart
    const deptCtx = document.getElementById('adminDeptChart');
    if (deptCtx) {
        new Chart(deptCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($adminDeptLabels); ?>,
                datasets: [
                    {
                        label: 'Replied',
                        data: <?php echo json_encode($adminDeptReplied); ?>,
                        backgroundColor: '#10b981',
                        borderRadius: 4
                    },
                    {
                        label: 'Approved / Sent',
                        data: <?php echo json_encode($adminDeptApproved); ?>,
                        backgroundColor: '#3b82f6',
                        borderRadius: 4
                    },
                    {
                        label: 'In Review',
                        data: <?php echo json_encode($adminDeptPending); ?>,
                        backgroundColor: '#f59e0b',
                        borderRadius: 4
                    },
                    {
                        label: 'Rejected',
                        data: <?php echo json_encode($adminDeptRejected); ?>,
                        backgroundColor: '#ef4444',
                        borderRadius: 4
                    }
                ]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        stacked: true,
                        beginAtZero: true,
                        grid: { color: 'rgba(0,0,0,0.05)' },
                        ticks: { stepSize: 1 }
                    },
                    y: {
                        stacked: true,
                        grid: { display: false }
                    }
                },
                plugins: {
                    legend: { position: 'top', labels: { boxWidth: 10, padding: 8, font: { size: 10 } } },
                    tooltip: { callbacks: { afterLabel: () => 'Click to filter by status' } }
                },
                onClick: (e, elements, chart) => {
                    if (elements.length > 0) {
                        const el = elements[0];
                        const dataset = chart.data.datasets[el.datasetIndex];
                        if (dataset && dataset.label) {
                            applyStatusFilter(dataset.label);
                        }
                    }
                },
                onHover: (e, elements) => {
                    e.native.target.style.cursor = elements.length ? 'pointer' : 'default';
                }
            }
        });
    }

    // Status-wise Distribution Chart
    const statusCtx = document.getElementById('adminStatusChart');
    if (statusCtx) {
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_keys($adminStatusCounts)); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_values($adminStatusCounts)); ?>,
                    backgroundColor: [
                        '#94a3b8', // Draft
                        '#f59e0b', // Pending CC
                        '#0284c7', // Pending AO
                        '#6366f1', // Pending GS
                        '#22c55e', // Approved by GS
                        '#1e3c72', // Sent to Dept
                        '#0d9488', // Reply Received
                        '#ef4444'  // Rejected
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '60%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        cornerRadius: 8,
                        callbacks: {
                            label: ctx => {
                                const sum = ctx.dataset.data.reduce((a,b)=>a+b, 0);
                                const pct = sum > 0 ? Math.round((ctx.parsed / sum) * 100) : 0;
                                return ` ${ctx.label}: ${ctx.parsed} (${pct}%)`;
                            },
                            afterLabel: () => 'Click to filter and view details'
                        }
                    }
                },
                onClick: (e, elements, chart) => {
                    if (elements.length > 0) {
                        const lbl = chart.data.labels[elements[0].index];
                        applyStatusFilter(lbl);
                    }
                },
                onHover: (e, elements) => {
                    e.native.target.style.cursor = elements.length ? 'pointer' : 'default';
                }
            }
        });
    }
});
</script>

<?php require APPROOT . '/views/layout/footer.php'; ?>
