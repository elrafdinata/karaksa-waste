@include('errors.layout', ['code' => 403, 'heading' => 'Akses ditolak', 'text' => ($exception->getMessage() ?: 'Kamu tidak memiliki izin untuk membuka halaman ini.')])
