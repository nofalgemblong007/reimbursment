<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user()->load('supervisor'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'avatar' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'remove_avatar' => ['nullable', 'boolean'],
            'signature' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'signature_data' => ['nullable', 'string'],
            'remove_signature' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'avatar.mimes' => 'Foto profil harus berformat JPEG atau PNG.',
            'avatar.max' => 'Ukuran foto profil maksimal 5 MB.',
            'signature.mimes' => 'File tanda tangan harus berformat JPEG atau PNG.',
            'signature.max' => 'Ukuran file tanda tangan maksimal 5 MB.',
        ]);

        // Role, division_code, and supervisor_id are intentionally never updated here
        $user->name = trim($validated['name']);
        $user->email = $validated['email'] ?? null;
        $user->phone = $validated['phone'] ?? null;

        if ($request->boolean('remove_avatar') && $user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            $user->avatar_path = null;
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $user->avatar_path = $request->file('avatar')->store('avatars', 'public');
        }

        if ($user->role === 'atasan') {
            if ($request->boolean('remove_signature') && $user->signature_path) {
                if (!str_starts_with($user->signature_path, 'images/')) {
                    Storage::disk('public')->delete($user->signature_path);
                }
                $user->signature_path = null;
            }

            if ($request->hasFile('signature')) {
                if ($user->signature_path && !str_starts_with($user->signature_path, 'images/')) {
                    Storage::disk('public')->delete($user->signature_path);
                }
                $user->signature_path = $request->file('signature')->store('signatures', 'public');
            } elseif (!empty($validated['signature_data']) && str_starts_with($validated['signature_data'], 'data:image/png;base64,')) {
                $raw = base64_decode(substr($validated['signature_data'], strlen('data:image/png;base64,')));
                if ($raw !== false && strlen($raw) <= 5 * 1024 * 1024) {
                    $filename = 'signatures/sig-' . $user->id . '-' . time() . '.png';
                    Storage::disk('public')->put($filename, $raw);
                    $user->signature_path = $filename;
                }
            }
        }

        $user->save();

        return back()->with('status', 'Profil berhasil diperbarui. Role, kode divisi, dan atasan tetap mengikuti pengaturan Pengelola.');
    }

    public function avatar(User $user): BinaryFileResponse
    {
        abort_unless($user->avatar_path && Storage::disk('public')->exists($user->avatar_path), 404);

        $fullPath = Storage::disk('public')->path($user->avatar_path);
        return response()->file($fullPath, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
