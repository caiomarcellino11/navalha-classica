<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Exibe o formulário de autenticação.
     */
    public function index(): View
    {
        return view('web.auth.login');
    }

    /**
     * Autentica o usuário utilizando sessões.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $credenciais = $request->validated();

        if (!Auth::guard('web')->attempt($credenciais)) {
            return back()
                ->withErrors([
                    'email' => 'E-mail ou senha incorretos.',
                ])
                ->onlyInput('email');
        }

        // Previne ataques de fixação de sessão.
        $request->session()->regenerate();

        return redirect()->intended(
            route('web.painel')
        );
    }

    /**
     * Encerra a sessão do usuário.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('web.login');
    }
}