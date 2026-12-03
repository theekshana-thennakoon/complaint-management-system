<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($data['title']); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Sinhala:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', 'Noto Sans Sinhala', sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            margin: 0;
            padding: 0;
        }
        .toolbar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 24px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
        }
        .report-sheet {
            background: #ffffff;
            max-width: 1120px;
            margin: 24px auto;
            padding: 28px 32px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.08);
        }
        .report-header {
            border-bottom: 2px solid #1e3c72;
            padding-bottom: 14px;
            margin-bottom: 18px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            flex-wrap: wrap;
            gap: 12px;
        }
        .report-title {
            font-size: 1.35rem;
            font-weight: 700;
            color: #1e3c72;
            margin: 0;
        }
        .report-subtitle {
            font-size: 0.88rem;
            color: #475569;
            margin: 4px 0 0;
        }
        .report-meta {
            text-align: right;
            font-size: 0.82rem;
            color: #475569;
            line-height: 1.5;
        }
        .report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.82rem;
        }
        .report-table th,
        .report-table td {
            border: 1px solid #cbd5e1;
            padding: 7px 9px;
            vertical-align: top;
            text-align: left;
        }
        .report-table thead th {
            background-color: #f8fafc;
            color: #1e293b;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.72rem;
            letter-spacing: 0.3px;
        }
        .report-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        @page {
            size: A4 landscape;
            margin: 12mm;
        }
        @media print {
            body {
                background: #ffffff;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .no-print {
                display: none !important;
            }
            .report-sheet {
                max-width: 100%;
                margin: 0;
                padding: 0;
                border-radius: 0;
                box-shadow: none;
            }
            .report-table thead {
                display: table-header-group;
            }
            .report-table tr {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>

    <div class="toolbar no-print">
        <form method="GET" action="<?php echo URLROOT; ?>/dashboard/print_complaints" class="d-flex align-items-center gap-2 mb-0">
            <label for="printDatePicker" class="fw-semibold small text-secondary mb-0">
                <i class="fas fa-calendar-day me-1 text-primary"></i> Filter by Day:
            </label>
            <input type="date" id="printDatePicker" name="date" class="form-control form-control-sm" style="width: 170px;" value="<?php echo htmlspecialchars($data['date']); ?>" onchange="this.form.submit()">
            <a href="<?php echo URLROOT; ?>/dashboard/print_complaints?date=<?php echo date('Y-m-d'); ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                Today
            </a>
        </form>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-sm btn-primary rounded-pill px-4 fw-semibold" onclick="window.print()">
                <i class="fas fa-print me-1"></i> Print
            </button>
            <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-3" onclick="window.close()">
                <i class="fas fa-times me-1"></i> Close
            </button>
        </div>
    </div>

    <div class="report-sheet">
        <div class="report-header">
            <div>
                <h1 class="report-title">All Complaints List</h1>
                <p class="report-subtitle">
                    <?php if(!empty($data['province'])): ?>
                        <?php echo htmlspecialchars($data['province']); ?> &nbsp;&middot;&nbsp;
                    <?php endif; ?>
                    Date: <strong><?php echo htmlspecialchars(date('l, F j, Y', strtotime($data['date']))); ?></strong>
                    (<?php echo htmlspecialchars($data['date']); ?>)
                </p>
            </div>
            <div class="report-meta">
                <div><strong>Total Complaints:</strong> <?php echo count($data['complaints']); ?></div>
                <?php if(!empty($data['printed_by'])): ?>
                    <div><strong>Printed By:</strong> <?php echo htmlspecialchars($data['printed_by']); ?></div>
                <?php endif; ?>
                <div><strong>Printed At:</strong> <?php echo date('Y-m-d h:i A'); ?></div>
            </div>
        </div>

        <?php if(empty($data['complaints'])): ?>
            <div class="text-center py-5 text-muted">
                <i class="fas fa-folder-open fa-3x mb-3 opacity-25"></i>
                <h5 class="mb-1">No Complaints Found</h5>
                <p class="small mb-0">No complaints were recorded for <?php echo htmlspecialchars($data['date']); ?>.</p>
            </div>
        <?php else: ?>
            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 36px;">#</th>
                        <th style="width: 120px;">Complaint No</th>
                        <th style="width: 90px;">Date</th>
                        <th style="width: 150px;">Applicant</th>
                        <th style="width: 115px;">NIC / Mobile</th>
                        <th style="width: 100px;">District</th>
                        <th style="width: 115px;">Category</th>
                        <th>Subject</th>
                        <th style="width: 130px;">Department</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; foreach($data['complaints'] as $c): ?>
                        <tr>
                            <td><?php echo $i++; ?></td>
                            <td><strong><?php echo htmlspecialchars($c->complaint_no ?? ''); ?></strong></td>
                            <td><?php echo htmlspecialchars($c->date ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($c->applicant_name ?? ''); ?></td>
                            <td>
                                <?php echo htmlspecialchars($c->nic ?? ''); ?>
                                <?php if(!empty($c->mobile)): ?>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($c->mobile); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($c->district ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($c->category_name ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($c->subject ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($c->department_name ?? '-'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <?php if(!empty($data['autoprint'])): ?>
    <script>
        window.onload = function() {
            window.print();
        };
    </script>
    <?php endif; ?>
</body>
</html>
