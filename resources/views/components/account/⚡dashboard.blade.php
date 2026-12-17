<?php

use App\Enums\UserRole;
use App\Models\DiagnosticRequest;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $mode = 'login'; // login, register

    // Login
    public string $loginEmail = '';
    public string $loginPassword = '';
    public bool $remember = true;

    // Registro
    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function login(): void
    {
        $this->validate([
            'loginEmail' => 'required|email',
            'loginPassword' => 'required|string',
        ]);

        if (! Auth::attempt(['email' => $this->loginEmail, 'password' => $this->loginPassword], $this->remember)) {
            $this->addError('loginEmail', 'Las credenciales ingresadas no coinciden con nuestros registros.');
            return;
        }

        session()->regenerate();

        $user = Auth::user();
        $target = match ($user->role) {
            UserRole::Admin => route('admin.index'),
            UserRole::Technician => route('technician.index'),
            default => route('account.index'),
        };

        $this->redirect($target, navigate: true);
    }

    public function register(): void
    {
        $this->validate([
            'name' => 'required|string|min:3|max:100',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|min:7|max:25',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'password' => Hash::make($this->password),
            'role' => UserRole::Customer,
            'is_active' => true,
        ]);

        Auth::login($user);
        session()->regenerate();

        $this->redirect(route('diagnostic.index'), navigate: true);
    }

    public function logout(): void
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        $this->redirect(route('diagnostic.index'), navigate: true);
    }

    #[Computed]
    public function myRequests()
    {
        if (! Auth::check()) {
            return collect();
        }

        return DiagnosticRequest::with(['item', 'zone', 'technician'])
            ->where(function ($q) {
                $q->where('user_id', Auth::id())
                  ->orWhere('customer_phone', Auth::user()->phone);
            })
            ->latest()
            ->get();
    }
};
?>

<div class="max-w-4xl mx-auto">
    @guest
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden max-w-md mx-auto">
            {{-- Switch Login / Registro --}}
            <div class="grid grid-cols-2 border-b border-slate-200 bg-slate-50">
                <button type="button" wire:click="$set('mode', 'login')"
                        class="py-3.5 text-sm font-bold transition cursor-pointer
                        {{ $mode === 'login' ? 'bg-white text-brand-primary border-b-2 border-brand-primary' : 'text-slate-500 hover:text-slate-800' }}">
                    Iniciar Sesión
                </button>
                <button type="button" wire:click="$set('mode', 'register')"
                        class="py-3.5 text-sm font-bold transition cursor-pointer
                        {{ $mode === 'register' ? 'bg-white text-brand-primary border-b-2 border-brand-primary' : 'text-slate-500 hover:text-slate-800' }}">
                    Crear Cuenta
                </button>
            </div>

            <div class="p-6 sm:p-8">
                @if ($mode === 'login')
                    <form wire:submit="login" class="space-y-4">
                        <div>
                            <h2 class="text-xl font-extrabold text-slate-900">Bienvenido de nuevo</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Accede a tu cuenta de General Service Morales</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Correo Electrónico</label>
                            <input type="email" wire:model="loginEmail" placeholder="tu@correo.com"
                                   class="w-full rounded-xl border-slate-300 text-sm">
                            @error('loginEmail') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Contraseña</label>
                            <input type="password" wire:model="loginPassword" placeholder="••••••••"
                                   class="w-full rounded-xl border-slate-300 text-sm">
                            @error('loginPassword') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                            <input type="checkbox" wire:model="remember" class="rounded text-brand-primary">
                            Mantener sesión iniciada
                        </label>

                        <button type="submit"
                                wire:loading.attr="disabled"
                                class="w-full inline-flex items-center justify-center gap-2 py-3 rounded-xl bg-brand-primary text-white text-sm font-bold hover:bg-sky-600 disabled:opacity-60 disabled:cursor-not-allowed shadow-sm transition cursor-pointer">
                                <svg wire:loading class="w-4 h-4 animate-spin text-white shrink-0" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                </svg>
                            <span wire:loading.remove>Iniciar Sesión</span>
                            <span wire:loading>Iniciando sesión...</span>
                        </button>
                    </form>
                @else
                    <form wire:submit="register" class="space-y-4">
                        <div>
                            <h2 class="text-xl font-extrabold text-slate-900">Registro de Cliente</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Guarda tus solicitudes, equipos y pedidos de repuestos</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nombre y Apellido *</label>
                            <input type="text" wire:model="name" placeholder="Ej. María Gómez"
                                   class="w-full rounded-xl border-slate-300 text-sm">
                            @error('name') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Teléfono / WhatsApp *</label>
                            <input type="tel" wire:model="phone" input-mode="numeric" max-length="11" x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 11)" placeholder="Ej. 0424-8661573"
                                   class="w-full rounded-xl border-slate-300 text-sm">
                            @error('phone') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Correo Electrónico *</label>
                            <input type="email" wire:model="email" placeholder="tu@correo.com"
                                   class="w-full rounded-xl border-slate-300 text-sm">
                            @error('email') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Contraseña *</label>
                                <input type="password" wire:model="password" class="w-full rounded-xl border-slate-300 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Confirmar *</label>
                                <input type="password" wire:model="password_confirmation" class="w-full rounded-xl border-slate-300 text-sm">
                            </div>
                        </div>
                        @error('password') <p class="text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror

                        <button type="submit"
                                wire:loading.attr="disabled"
                                class="w-full inline-flex items-center justify-center gap-2 py-3 rounded-xl bg-brand-primary text-white text-sm font-bold hover:bg-sky-600 disabled:opacity-60 disabled:cursor-not-allowed shadow-sm transition cursor-pointer">
                            <svg wire:loading class="w-4 h-4 animate-spin text-white shrink-0" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            <span wire:loading.remove>Registrarme</span>
                            <span wire:loading>Registrando...</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>
    @else
        {{-- PANEL DE USUARIO AUTENTICADO --}}
        <div class="space-y-6">
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-4">
                <div>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-sky-100 text-brand-primary">
                        {{ auth()->user()->role->label() }}
                    </span>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-1">{{ auth()->user()->name }}</h2>
                    <p class="text-xs sm:text-sm text-slate-500">{{ auth()->user()->email }} • {{ auth()->user()->phone }}</p>
                </div>

                <div class="flex items-center gap-2.5">
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.index') }}" wire:navigate
                           class="px-4 py-2 rounded-xl bg-amber-500 text-slate-950 text-xs sm:text-sm font-bold hover:bg-amber-400">
                            Ir al Panel Admin
                        </a>
                    @endif
                    @if (auth()->user()->isTechnician())
                        <a href="{{ route('technician.index') }}" wire:navigate
                           class="px-4 py-2 rounded-xl bg-brand-primary text-white text-xs sm:text-sm font-bold hover:bg-sky-600">
                            Ir a Zona Técnicos
                        </a>
                    @endif
                    <button type="button" wire:click="logout"
                            class="px-4 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Cerrar Sesión
                    </button>
                </div>
            </div>

            {{-- Historial de Solicitudes del Cliente --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-bold text-slate-900">Mis Solicitudes de Servicio y Diagnóstico</h3>
                    <a href="{{ route('diagnostic.index') }}" wire:navigate class="text-xs font-bold text-brand-primary hover:underline">
                        + Nuevo Diagnóstico
                    </a>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse ($this->myRequests as $req)
                        <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <span class="font-extrabold text-brand-primary text-sm">{{ $req->code }}</span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $req->status->badgeColor() }}">
                                        {{ $req->status->label() }}
                                    </span>
                                </div>
                                <div class="font-bold text-slate-900 text-sm">
                                    {{ $req->item?->name ?? $req->custom_service_text }}
                                </div>
                                <p class="text-xs text-slate-500">
                                    {{ $req->zone?->zone_name }} • {{ $req->address_details }} • {{ $req->created_at->format('d/m/Y h:i A') }}
                                </p>
                            </div>

                            <div class="text-left sm:text-right">
                                <div class="text-sm font-extrabold text-slate-900">
                                    ${{ number_format($req->estimated_min_usd, 2) }} – ${{ number_format($req->estimated_max_usd, 2) }} USD
                                </div>
                                <div class="text-xs text-slate-500">
                                    Técnico: {{ $req->technician?->name ?? 'Por asignar' }}
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-sm text-slate-500">
                            Aún no tienes solicitudes registradas con tu cuenta.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    @endguest
</div>