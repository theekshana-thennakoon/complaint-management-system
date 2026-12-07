<?php require APPROOT . '/views/layout/header.php'; ?>

<main class="container">
    <div style="display: flex; justify-content: center; margin-top: 30px; margin-bottom: 50px;">
        <div style="width: 100%; max-width: 850px;">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2>Check Complaint Status</h2>
                        <p style="color: var(--text-secondary); font-size: 0.9rem;">Enter your Reference Number, NIC or Mobile Number below.</p>
                    </div>
                </div>
                
                <form action="<?php echo URLROOT; ?>/publiccomplaint/status" method="POST">
                    <div class="form-group">
                        <label for="complaint_no" class="form-label">Reference Number (e.g. COMP-XXXX)</label>
                        <input type="text" name="complaint_no" class="form-control" placeholder="Enter Reference Number (Optional if searching by NIC)" value="<?php echo isset($data['ref']) ? htmlspecialchars($data['ref']) : ''; ?>">
                    </div>
                    <div class="form-group" style="margin-top: 15px;">
                        <label for="nic_or_mobile" class="form-label">NIC or Mobile Number</label>
                        <input type="text" name="nic_or_mobile" class="form-control" placeholder="Enter your NIC or Mobile Number" value="<?php echo isset($data['nic_or_mobile']) ? htmlspecialchars($data['nic_or_mobile']) : ''; ?>">
                    </div>
                    <button type="submit" class="btn btn-primary" style="margin-top: 15px;">
                        <i class="fas fa-search"></i> Check Status
                    </button>
                </form>

                <?php if(!empty($data['complaints'])): ?>
                    <hr style="border: 0; border-top: 1px solid var(--panel-border); margin: 30px 0;">
                    
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 20px;">
                        <h3 style="margin: 0; color: var(--text-primary); display: flex; align-items: center; gap: 10px;">
                            <i class="fas fa-list-alt" style="color: var(--primary-color);"></i> 
                            Found Complaints (<span id="resultsCount"><?php echo count($data['complaints']); ?></span>)
                        </h3>

                        <?php if(count($data['complaints']) > 1): ?>
                        <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                            <input type="text" id="filterInput" class="form-control" placeholder="Search in results..." style="width: 220px; font-size: 0.9rem; padding: 6px 12px;">
                            <select id="statusFilterSelect" class="form-control" style="width: 140px; font-size: 0.9rem; padding: 6px 12px;">
                                <option value="">All Statuses</option>
                                <option value="draft">Draft</option>
                                <option value="submitted">Submitted</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                                <option value="in progress">In Progress</option>
                            </select>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div id="complaintsList">
                        <?php foreach($data['complaints'] as $complaint): ?>
                            <div class="card complaint-result-card" 
                                 data-status="<?php echo strtolower(htmlspecialchars($complaint->status)); ?>"
                                 style="margin-bottom: 25px; border: 1px solid var(--panel-border); padding: 20px; background: var(--card-bg, #ffffff); border-radius: 8px;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 10px; margin-bottom: 15px;">
                                    <div>
                                        <h4 style="margin: 0 0 5px 0; color: var(--primary-color, #2d9150); font-weight: 700;">
                                            <?php echo htmlspecialchars($complaint->complaint_no); ?>
                                        </h4>
                                        <h5 style="margin: 0; color: var(--text-color, #333); font-weight: 600; font-size: 1.05rem;">
                                            <?php echo htmlspecialchars($complaint->subject); ?>
                                        </h5>
                                    </div>
                                    <div>
                                        <span class="badge status-<?php echo strtolower($complaint->status); ?>" style="font-size: 0.85rem; padding: 6px 12px; border-radius: 12px;">
                                            <?php echo htmlspecialchars($complaint->status); ?>
                                        </span>
                                    </div>
                                </div>

                                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; font-size: 0.9rem; background: var(--bg-hover, #f8fafc); padding: 12px 15px; border-radius: 6px; margin-bottom: 15px;">
                                    <p style="margin: 0;"><strong>Date Filed:</strong> <?php echo htmlspecialchars($complaint->date); ?></p>
                                    <?php if(!empty($complaint->category_name)): ?>
                                        <p style="margin: 0;"><strong>Category:</strong> <?php echo htmlspecialchars($complaint->category_name); ?></p>
                                    <?php endif; ?>
                                    <?php if(!empty($complaint->applicant_name)): ?>
                                        <p style="margin: 0;"><strong>Applicant:</strong> <?php echo htmlspecialchars($complaint->applicant_name); ?></p>
                                    <?php endif; ?>
                                    <?php if(!empty($complaint->department_name)): ?>
                                        <p style="margin: 0;"><strong>Department:</strong> <?php echo htmlspecialchars($complaint->department_name); ?></p>
                                    <?php endif; ?>
                                </div>

                                <?php if(!empty($complaint->description)): ?>
                                    <div style="margin-bottom: 15px; font-size: 0.9rem;">
                                        <strong>Description:</strong>
                                        <p style="margin: 4px 0 0 0; color: var(--text-secondary, #555);"><?php echo nl2br(htmlspecialchars($complaint->description)); ?></p>
                                    </div>
                                <?php endif; ?>

                                <?php if(!empty($complaint->attachments)): ?>
                                    <div style="margin-bottom: 15px;">
                                        <strong style="font-size: 0.9rem;">Attachments:</strong>
                                        <ul style="list-style-type: none; padding-left: 0; margin: 5px 0 0 0;">
                                            <?php foreach($complaint->attachments as $attachment): ?>
                                                <li style="margin-bottom: 5px;">
                                                    <a href="<?php echo URLROOT; ?>/<?php echo $attachment->file_path; ?>" target="_blank" style="text-decoration: none; color: var(--primary-color, #2d9150); font-size: 0.9rem;">
                                                        <i class="fas fa-paperclip"></i> <?php echo htmlspecialchars($attachment->file_name); ?>
                                                    </a>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>

                                <div class="timeline" style="margin-top: 15px; border-top: 1px dashed var(--panel-border); padding-top: 15px;">
                                    <div class="timeline-item">
                                        <div class="timeline-dot active"></div>
                                        <div class="timeline-content">
                                            <strong>Current Status: <?php echo htmlspecialchars($complaint->status); ?></strong>
                                            <div class="timeline-time">As of today</div>
                                        </div>
                                    </div>
                                </div>

                                <?php if(!empty($complaint->public_replies)): ?>
                                    <div style="margin-top: 18px; border: 1px solid #bae6fd; background: #f0f9ff; border-radius: 10px; padding: 14px 16px;">
                                        <div style="display:flex; align-items:center; gap:8px; margin-bottom:10px; color:#0369a1; font-weight:700; font-size:0.95rem;">
                                            <i class="fas fa-reply"></i> Official Reply
                                        </div>
                                        <?php foreach($complaint->public_replies as $pubReply): ?>
                                            <div style="background:#fff; border:1px solid #e0f2fe; border-radius:8px; padding:12px 14px; margin-bottom:10px;">
                                                <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:6px; margin-bottom:6px; font-size:0.8rem; color:#64748b;">
                                                    <span>
                                                        <?php if(!empty($pubReply->department_name)): ?>
                                                            <strong><?php echo htmlspecialchars($pubReply->department_name); ?></strong>
                                                        <?php else: ?>
                                                            <strong>Department Response</strong>
                                                        <?php endif; ?>
                                                    </span>
                                                    <span><?php echo !empty($pubReply->created_at) ? htmlspecialchars(date('Y-m-d h:i A', strtotime($pubReply->created_at))) : ''; ?></span>
                                                </div>
                                                <div style="font-size:0.92rem; color:#0f172a; line-height:1.55;">
                                                    <?php echo nl2br(htmlspecialchars($pubReply->reply_text ?? '')); ?>
                                                </div>
                                                <?php if(!empty($pubReply->attachment_path)):
                                                    $basePath = rtrim((string)(parse_url(URLROOT, PHP_URL_PATH) ?? ''), '/');
                                                    $attUrl = $basePath . '/' . ltrim($pubReply->attachment_path, '/');
                                                    $attName = $pubReply->attachment_name ?: basename($pubReply->attachment_path);
                                                    $attExt = strtolower(pathinfo($pubReply->attachment_path, PATHINFO_EXTENSION));
                                                ?>
                                                    <div style="margin-top:12px; border-top:1px dashed #bae6fd; padding-top:10px;">
                                                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:8px;">
                                                            <span style="color:#0369a1; font-size:0.85rem; font-weight:600;">
                                                                <i class="fas fa-paperclip"></i> <?php echo htmlspecialchars($attName); ?>
                                                            </span>
                                                            <div style="display:flex; gap:10px; align-items:center;">
                                                                <a href="<?php echo htmlspecialchars($attUrl); ?>" target="_blank" style="text-decoration:none; color:#0284c7; font-size:0.82rem; font-weight:600;">
                                                                    <i class="fas fa-external-link-alt"></i> Open
                                                                </a>
                                                                <a href="<?php echo htmlspecialchars($attUrl); ?>" download style="text-decoration:none; color:#0284c7; font-size:0.82rem; font-weight:600;">
                                                                    <i class="fas fa-download"></i> Download
                                                                </a>
                                                            </div>
                                                        </div>
                                                        <?php if($attExt === 'pdf'): ?>
                                                            <object
                                                                data="<?php echo htmlspecialchars($attUrl); ?>#view=FitH"
                                                                type="application/pdf"
                                                                width="100%"
                                                                style="height: 600px; border: 1px solid #cbd5e1; border-radius: 8px; display: block; background: #fff;">
                                                                <iframe
                                                                    src="<?php echo htmlspecialchars($attUrl); ?>#view=FitH"
                                                                    width="100%"
                                                                    style="height: 600px; border: none; display: block; background: #fff;">
                                                                </iframe>
                                                            </object>
                                                        <?php elseif(in_array($attExt, ['jpg', 'jpeg', 'png', 'gif', 'webp'])): ?>
                                                            <div style="text-align:center; background:#f8fafc; padding:8px; border:1px solid #cbd5e1; border-radius:8px;">
                                                                <img src="<?php echo htmlspecialchars($attUrl); ?>" alt="<?php echo htmlspecialchars($attName); ?>" style="max-width:100%; max-height:600px; height:auto; border-radius:6px;">
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <?php
                                // --- Generated Letter Preview ---
                                // Build the $data array that pdf_template.php expects
                                $letterData = [
                                    'complaint'              => $complaint,
                                    'dispatched_departments' => !empty($complaint->dispatched_departments) ? $complaint->dispatched_departments : [],
                                    'attachments'            => !empty($complaint->attachments) ? $complaint->attachments : [],
                                ];
                                // Temporarily swap $data so the template can use $data['complaint'] etc.
                                $__savedData = $data;
                                $data = $letterData;
                                ob_start();
                                require APPROOT . '/views/complaints/pdf_template.php';
                                $letter_html = ob_get_clean();
                                $data = $__savedData;
                                ?>
                                <div style="margin-top: 22px; border-top: 2px solid var(--primary-color); padding-top: 18px;">
                                    <div style="display:flex; align-items:center; gap:10px; margin-bottom:12px;">
                                        <span style="background:var(--primary-color);color:#fff;border-radius:8px;padding:5px 14px;font-size:0.82rem;font-weight:700;letter-spacing:.5px;">
                                            <i class="fas fa-file-alt"></i>&nbsp; Generated Letter
                                        </span>
                                        <span style="font-size:0.82rem;color:var(--text-secondary);">Official complaint letter for <?php echo htmlspecialchars($complaint->complaint_no); ?></span>
                                    </div>
                                    <iframe
                                        srcdoc="<?php echo htmlspecialchars($letter_html, ENT_QUOTES, 'UTF-8'); ?>"
                                        width="100%"
                                        scrolling="no"
                                        onload="this.style.height=(this.contentWindow.document.documentElement.scrollHeight+30)+'px';"
                                        style="border:1px solid #dee2e6; border-radius:8px; display:block; overflow:hidden; min-height:400px; background:#fff;">
                                    </iframe>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div id="noResultsMsg" style="display: none; padding: 20px; text-align: center; color: var(--text-secondary);">
                        <i class="fas fa-search me-2"></i> No complaints match your filter criteria.
                    </div>

                    <?php if(count($data['complaints']) > 1): ?>
                    <script>
                    document.addEventListener("DOMContentLoaded", function() {
                        const filterInput = document.getElementById('filterInput');
                        const statusSelect = document.getElementById('statusFilterSelect');
                        const cards = document.querySelectorAll('.complaint-result-card');
                        const resultsCount = document.getElementById('resultsCount');
                        const noResultsMsg = document.getElementById('noResultsMsg');

                        function filterCards() {
                            const query = filterInput ? filterInput.value.toLowerCase().trim() : '';
                            const selectedStatus = statusSelect ? statusSelect.value.toLowerCase().trim() : '';
                            let visibleCount = 0;

                            cards.forEach(card => {
                                const cardText = card.textContent.toLowerCase();
                                const status = card.getAttribute('data-status') || '';

                                const matchesQuery = !query || cardText.includes(query);
                                const matchesStatus = !selectedStatus || status.includes(selectedStatus);

                                if (matchesQuery && matchesStatus) {
                                    card.style.display = 'block';
                                    visibleCount++;
                                } else {
                                    card.style.display = 'none';
                                }
                            });

                            if (resultsCount) {
                                resultsCount.textContent = visibleCount;
                            }

                            if (noResultsMsg) {
                                noResultsMsg.style.display = (visibleCount === 0) ? 'block' : 'none';
                            }
                        }

                        if (filterInput) filterInput.addEventListener('input', filterCards);
                        if (statusSelect) statusSelect.addEventListener('change', filterCards);
                    });
                    </script>
                    <?php endif; ?>

                <?php elseif(!empty($data['err'])): ?>
                    <hr style="border: 0; border-top: 1px solid var(--panel-border); margin: 30px 0;">
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($data['err']); ?>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</main>

<?php require APPROOT . '/views/layout/footer.php'; ?>
