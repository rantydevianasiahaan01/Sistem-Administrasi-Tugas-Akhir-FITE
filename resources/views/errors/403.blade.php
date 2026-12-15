@php
    $rawMessage = isset($exception) ? trim((string) $exception->getMessage()) : '';
    $message = ($rawMessage !== '' && $rawMessage !== 'This action is unauthorized.')
        ? $rawMessage
        : 'Akun Anda tidak memiliki hak untuk membuka halaman ini. Pastikan Anda masuk dengan peran yang sesuai.';
@endphp
@include('errors.layout', ['code' => '403', 'title' => 'Akses ditolak', 'message' => $message])
