@extends('layouts.admin.app')

@section('title', 'Detail Pesan Kontak - Roomify Admin')

@section('content')
    <div class="container-fluid px-4">
        <a href="{{ route('admin.messages.index') }}" class="btn btn-link ps-0 mb-3">&larr; Kembali ke Inbox</a>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">{{ $message->subject }}</h5>
                <span class="badge bg-secondary">{{ ucfirst($message->status) }}</span>
            </div>
            <div class="card-body">
                <p class="mb-1"><strong>Pengirim:</strong> {{ $message->name }} ({{ $message->email }})</p>
                <p class="text-muted small">Dikirim: {{ $message->created_at?->format('d M Y, H:i') }}</p>
                <hr>
                <p class="mb-0" style="white-space: pre-line;">{{ $message->message }}</p>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h6 class="mb-0 fw-bold">Balasan Admin</h6>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.messages.reply', $message->id_message) }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <textarea name="admin_reply" rows="4" class="form-control" required
                            placeholder="Tulis balasan untuk pelanggan...">{{ old('admin_reply', $message->admin_reply) }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Simpan Balasan</button>
                </form>
            </div>
        </div>
    </div>
@endsection
