{{--
    Confirm popup. Add data-confirm to a form to ask before submitting:
        <form method="POST" action="..."
              data-confirm="Approve loan #8?"
              data-confirm-text="The member will be told it was approved."
              data-confirm-button="Yes, approve"
              data-confirm-type="danger">   (optional, red button)
--}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
<script>
    document.addEventListener('submit', function (event) {
        var form = event.target;

        // only forms that have data-confirm
        if (! form.dataset.confirm) {
            return;
        }

        // stop the form, ask first
        event.preventDefault();

        var isDanger = form.dataset.confirmType == 'danger';

        Swal.fire({
            title: form.dataset.confirm,
            text: form.dataset.confirmText || '',
            icon: isDanger ? 'warning' : 'question',
            showCancelButton: true,
            confirmButtonText: form.dataset.confirmButton || 'Yes',
            cancelButtonText: 'Cancel',
            confirmButtonColor: isDanger ? '#b91c1c' : '#156446',
            cancelButtonColor: '#6b7280',
            reverseButtons: true,
            focusCancel: isDanger,
        }).then(function (result) {
            // submit without asking again
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });
</script>
