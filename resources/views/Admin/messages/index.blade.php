@extends('layouts.admin.app')

@section('title', 'Inbox Kontak - Roomify Admin')

@section('content')
    <div class="container-fluid px-4">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Inbox Pesan Kontak <span class="badge bg-danger fs-6">{{ $unreadCount }} belum dibaca</span></h2>
            <div class="btn-group btn-group-sm">
                <a href="{{ route('admin.messages.index') }}" class="btn {{ !$status ? 'btn-primary' : 'btn-outline-primary' }}">Semua</a>
                <a href="{{ route('admin.messages.index', ['status' => 'unread']) }}" class="btn {{ $status === 'unread' ? 'btn-primary' : 'btn-outline-primary' }}">Belum Dibaca</a>
                <a href="{{ route('admin.messages.index', ['status' => 'replied']) }}" class="btn {{ $status === 'replied' ? 'btn-primary' : 'btn-outline-primary' }}">Sudah Dibalas</a>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Pengirim</th>
                                <th>Subjek</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($messages as $msg)
                                <tr class="{{ $msg->status === 'unread' ? 'fw-bold table-light' : '' }}">
                                    <td>
                                        <div>{{ $msg->name }}</div>
                                        <small class="text-muted">{{ $msg->email }}</small>
                                    </td>
                                    <td>{{ $msg->subject }}</td>
                                    <td>
                                        <span class="badge {{ $msg->status === 'unread' ? 'bg-danger' : ($msg->status === 'replied' ? 'bg-success' : 'bg-secondary') }}">
                                            {{ ucfirst($msg->status) }}
                                        </span>
                                    </td>
                                    <td>{{ $msg->created_at?->format('d M Y H:i') }}</td>
                                    <td class="d-flex gap-1">
                                        <a href="{{ route('admin.messages.show', $msg->id_message) }}" class="btn btn-sm btn-info text-white">Buka</a>
                                        <form action="{{ route('admin.messages.destroy', $msg->id_message) }}" method="POST"
                                            onsubmit="return confirm('Hapus pesan ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">Belum ada pesan kontak.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3 d-flex justify-content-end">
                    {{ $messages->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </div>
@endsection
