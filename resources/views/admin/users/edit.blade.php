{{--
Edit User Responden
Halaman untuk memperbarui data responden
--}}
@extends('layouts.admin')

@section('title', 'Edit Responden')
@section('header', 'Edit Responden')

@section('content')
    <div class="card-section" style="max-width: 600px; margin: 0 auto;">
        <h2 class="section-title">✏️ Edit Data Responden</h2>

        <form action="{{ route('admin.users.update', $user->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #374151;">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="form-control"
                    style="width: 100%; padding: 12px; border: 1px solid #e5e7eb; border-radius: 10px;">
            </div>

            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #374151;">NIM</label>
                <input type="text" name="nim" value="{{ old('nim', $user->username) }}" required class="form-control"
                    style="width: 100%; padding: 12px; border: 1px solid #e5e7eb; border-radius: 10px;">
            </div>

            <div style="display: flex; gap: 10px; margin-top: 30px;">
                <a href="{{ route('admin.users.index') }}"
                    style="flex: 1; text-align: center; background: #e5e7eb; color: #374151; text-decoration: none; padding: 14px; border-radius: 12px; font-weight: 600; font-size: 16px; cursor: pointer; transition: background 0.2s; display: flex; align-items: center; justify-content: center;">
                    Kembali
                </a>
                <button type="submit"
                    style="flex: 2; background: linear-gradient(135deg, #0ea5e9, #0284c7); color: #fff; border: none; padding: 14px; border-radius: 12px; font-weight: 600; font-size: 16px; cursor: pointer;">
                    💾 Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection
