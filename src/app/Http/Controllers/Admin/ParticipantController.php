<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ParticipantController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $query = User::query()
            ->where('role', 'participant')
            ->withCount('registrations');

        if ($search = $request->string('q')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('nim_nip', 'like', "%{$search}%")
                    ->orWhere('institution', 'like', "%{$search}%");
            });
        }

        $participants = $query->orderBy('name')->paginate(10)->withQueryString();

        return Inertia::render('Admin/Participants/Index', [
            'participants' => $participants,
            'filters' => $request->only(['q']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'nim_nip' => ['required', 'string', 'max:50'],
            'phone' => ['required', 'string', 'max:30'],
            'institution' => ['required', 'string', 'max:255'],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'participant',
            'nim_nip' => $validated['nim_nip'],
            'phone' => $validated['phone'],
            'institution' => $validated['institution'],
            'locale' => 'id',
        ]);

        return back()->with('success', __('Data peserta berhasil ditambahkan.'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'participant', 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'nim_nip' => ['required', 'string', 'max:50'],
            'phone' => ['required', 'string', 'max:30'],
            'institution' => ['required', 'string', 'max:255'],
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'nim_nip' => $validated['nim_nip'],
            'phone' => $validated['phone'],
            'institution' => $validated['institution'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return back()->with('success', __('Data peserta berhasil diperbarui.'));
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_unless($user->role === 'participant', 403);

        if ($user->registrations()->exists()) {
            return back()->with('error', __('Peserta tidak dapat dihapus karena masih memiliki riwayat pendaftaran.'));
        }

        $user->delete();

        return back()->with('success', __('Data peserta berhasil dihapus.'));
    }
}
