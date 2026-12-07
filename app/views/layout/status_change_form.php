<form id="statusChangeForm" method="POST" action="" class="d-none">
    <input type="hidden" name="status" id="statusChangeValue" value="">
</form>
<script>
if (typeof window.submitStatusChange !== 'function') {
    window.submitStatusChange = function(complaintId, newStatus) {
        const form = document.getElementById('statusChangeForm');
        const val = document.getElementById('statusChangeValue');
        if (!form || !val) return;
        form.action = '<?php echo URLROOT; ?>/complaints/changeStatus/' + complaintId;
        val.value = newStatus;

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Confirm Status Change',
                text: 'Change complaint status to "' + newStatus + '"?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: newStatus === 'Completed' ? '#059669' : '#0284c7',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, mark ' + newStatus
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        } else if (confirm('Change complaint status to "' + newStatus + '"?')) {
            form.submit();
        }
    };
}
</script>
