<?php

namespace App\Http\Controllers;

use App\Services\BootstrapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(private readonly BootstrapService $bootstrap)
    {
    }

    public function home(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        return redirect(match ($user->role) {
            'ADMIN' => route('admin.index'),
            'PSICOLOGIA' => route('psychology.index'),
            default => route('dashboard'),
        });
    }

    public function dashboard(Request $request): View
    {
        return view('web.dashboard', [
            'bootstrap' => $this->bootstrap->forUser($request->user(), 'dashboard'),
        ]);
    }

    public function services(Request $request): View
    {
        return view('web.produtos', [
            'bootstrap' => $this->bootstrap->forUser($request->user(), 'services'),
        ]);
    }

    public function specialties(Request $request): View
    {
        return view('web.categorias', [
            'bootstrap' => $this->bootstrap->forUser($request->user(), 'specialties'),
        ]);
    }

    public function attendances(Request $request): View
    {
        return view('web.dispensacoes', [
            'bootstrap' => $this->bootstrap->forUser($request->user(), 'attendances'),
        ]);
    }

    public function patients(Request $request): View
    {
        return view('web.utentes', [
            'bootstrap' => $this->bootstrap->forUser($request->user()),
        ]);
    }

    public function reports(Request $request): View
    {
        return view('web.relatorios', [
            'bootstrap' => $this->bootstrap->forUser($request->user(), 'reports'),
        ]);
    }

    public function profile(Request $request): View
    {
        return view('web.perfil', [
            'bootstrap' => $this->bootstrap->forUser($request->user(), 'profile'),
        ]);
    }

    public function admin(Request $request): View
    {
        return view('admin.index', [
            'bootstrap' => $this->bootstrap->forUser($request->user(), 'admin'),
        ]);
    }

    public function psychology(Request $request): View
    {
        return view('psychology.index', [
            'bootstrap' => $this->bootstrap->forUser($request->user(), 'psychology'),
        ]);
    }
}

