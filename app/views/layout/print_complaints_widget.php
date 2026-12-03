<?php
$printDefaultDate = !empty($data['date']) ? $data['date'] : (!empty($_GET['date']) ? trim($_GET['date']) : date('Y-m-d'));
?>
<div class="d-inline-flex align-items-center gap-1 bg-white border rounded-pill px-2 py-1 shadow-sm">
    <i class="fas fa-calendar-day text-primary ms-1 small" title="Select day to print"></i>
    <input type="date"
           class="form-control form-control-sm border-0 bg-transparent p-0 px-1 print-day-input"
           style="width: 130px; font-size: 0.82rem; box-shadow: none;"
           value="<?php echo htmlspecialchars($printDefaultDate); ?>"
           title="Filter day for printing all complaints (defaults to today)">
    <button type="button"
            class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold text-nowrap"
            onclick="openPrintComplaintsList(this)"
            title="Print all complaints for selected day">
        <i class="fas fa-print me-1"></i> Print List
    </button>
</div>
<script>
if (typeof window.openPrintComplaintsList !== 'function') {
    window.openPrintComplaintsList = function(btn) {
        const wrapper = btn.closest('div');
        const dateInput = wrapper ? wrapper.querySelector('.print-day-input') : null;
        const selectedDate = (dateInput && dateInput.value) ? dateInput.value : '<?php echo date('Y-m-d'); ?>';
        const url = '<?php echo URLROOT; ?>/dashboard/print_complaints?date=' + encodeURIComponent(selectedDate) + '&autoprint=1';
        window.open(url, 'PrintComplaintsList', 'width=1100,height=800,scrollbars=yes');
    };
}
</script>
