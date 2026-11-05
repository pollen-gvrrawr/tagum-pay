@if ($errors->any())
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        Swal.fire({
            position: "center",
            icon: "error",
            title: "Validation Error",
            text: "Please check the highlighted fields and try again.",
            confirmButtonText: "OK",
            confirmButtonColor: "#1a7d54"
        });
    </script>
@endif
