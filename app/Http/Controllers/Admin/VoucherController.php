<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function index(): View
    {
        $vouchers = Voucher::latest('id_voucher')->paginate(15);

        return view('Admin.vouchers.index', compact('vouchers'));
    }

    public function create(): View
    {
        return view('Admin.vouchers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:50', 'unique:vouchers,kode'],
            'nama_voucher' => ['required', 'string', 'max:255'],
            'tipe_diskon' => ['required', Rule::in(['percentage', 'fixed'])],
            'nilai_diskon' => ['required', 'numeric', 'min:0'],
            'min_transaksi' => ['nullable', 'numeric', 'min:0'],
            'max_diskon' => ['nullable', 'numeric', 'min:0'],
            'kuota' => ['nullable', 'integer', 'min:1'],
            'berlaku_mulai' => ['nullable', 'date'],
            'berlaku_sampai' => ['nullable', 'date', 'after_or_equal:berlaku_mulai'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $voucher = Voucher::create([
            'kode' => strtoupper(trim($validated['kode'])),
            'nama_voucher' => $validated['nama_voucher'],
            'tipe_diskon' => $validated['tipe_diskon'],
            'nilai_diskon' => $validated['nilai_diskon'],
            'min_transaksi' => $validated['min_transaksi'] ?? 0,
            'max_diskon' => $validated['max_diskon'] ?? null,
            'kuota' => $validated['kuota'] ?? null,
            'berlaku_mulai' => $validated['berlaku_mulai'] ?? null,
            'berlaku_sampai' => $validated['berlaku_sampai'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLogger::log(
            action: 'voucher.created',
            description: "Admin membuat voucher {$voucher->kode} ({$voucher->nama_voucher}).",
            subject: $voucher
        );

        return redirect()->route('admin.vouchers.index')
            ->with('success', 'Voucher berhasil ditambahkan.');
    }

    public function edit(Voucher $voucher): View
    {
        return view('Admin.vouchers.edit', compact('voucher'));
    }

    public function update(Request $request, Voucher $voucher): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:50', Rule::unique('vouchers', 'kode')->ignore($voucher->id_voucher, 'id_voucher')],
            'nama_voucher' => ['required', 'string', 'max:255'],
            'tipe_diskon' => ['required', Rule::in(['percentage', 'fixed'])],
            'nilai_diskon' => ['required', 'numeric', 'min:0'],
            'min_transaksi' => ['nullable', 'numeric', 'min:0'],
            'max_diskon' => ['nullable', 'numeric', 'min:0'],
            'kuota' => ['nullable', 'integer', 'min:1'],
            'berlaku_mulai' => ['nullable', 'date'],
            'berlaku_sampai' => ['nullable', 'date', 'after_or_equal:berlaku_mulai'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $voucher->update([
            'kode' => strtoupper(trim($validated['kode'])),
            'nama_voucher' => $validated['nama_voucher'],
            'tipe_diskon' => $validated['tipe_diskon'],
            'nilai_diskon' => $validated['nilai_diskon'],
            'min_transaksi' => $validated['min_transaksi'] ?? 0,
            'max_diskon' => $validated['max_diskon'] ?? null,
            'kuota' => $validated['kuota'] ?? null,
            'berlaku_mulai' => $validated['berlaku_mulai'] ?? null,
            'berlaku_sampai' => $validated['berlaku_sampai'] ?? null,
            'is_active' => $request->boolean('is_active', false),
        ]);

        ActivityLogger::log(
            action: 'voucher.updated',
            description: "Admin memperbarui voucher {$voucher->kode}.",
            subject: $voucher
        );

        return redirect()->route('admin.vouchers.index')
            ->with('success', 'Voucher berhasil diperbarui.');
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        $kode = $voucher->kode;
        $voucher->delete();

        ActivityLogger::log(
            action: 'voucher.deleted',
            description: "Admin menghapus voucher {$kode}."
        );

        return redirect()->route('admin.vouchers.index')
            ->with('success', 'Voucher berhasil dihapus.');
    }
}
