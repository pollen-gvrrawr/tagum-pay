<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

@session('success')
    <script>
        Swal.fire({
            position: "center",
            icon: "success",
            title: @js($value),
            showConfirmButton: false,
            timer: 1500
        });
    </script>
@endsession

@if ($errors->any())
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
