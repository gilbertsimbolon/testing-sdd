@extends('layouts.app')

@section('title', 'Pengguna')
@section('page-title', 'Pengguna')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="h4 mb-0">Daftar Pengguna</h2>
        <a href="{{ route('users.create') }}" class="btn btn-primary">
            <i class="bx bx-plus me-1"></i>Tambah Pengguna
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Peran</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $item)
                        @php($isDeveloper = $item->roles->contains('name', 'developer'))
                        <tr>
                            <td class="text-nowrap">{{ $item->name }}</td>
                            <td>{{ $item->email }}</td>
                            <td>
                                <span class="badge {{ $isDeveloper ? 'bg-label-primary' : 'bg-label-secondary' }}">
                                    {{ $isDeveloper ? 'Admin' : 'Agent' }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('users.edit', $item) }}" class="btn btn-icon btn-sm btn-outline-primary"
                                   aria-label="Ubah {{ $item->name }}">
                                    <i class="bx bx-edit"></i>
                                </a>
                                @unless ($item->is(auth()->user()))
                                    <form method="POST" action="{{ route('users.destroy', $item) }}" class="d-inline"
                                          data-confirm="Pengguna {{ $item->name }} akan dihapus.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-icon btn-sm btn-outline-danger"
                                                aria-label="Hapus {{ $item->name }}">
                                            <i class="bx bx-trash"></i>
                                        </button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">Belum ada pengguna.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
