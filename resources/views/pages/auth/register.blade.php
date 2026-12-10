<x-layouts::auth :title="__('Cadastro')">
    <div class="auth-login">
        <div class="auth-login-heading">
            <p class="auth-kicker">Cadastro</p>
            <h1>Crie sua conta<span>.</span></h1>
            <p>Preencha seus dados e comece a fazer a diferença.</p>
        </div>

        <x-auth-session-status class="auth-session-status" :status="session('status')" />

        <form method="POST" action="{{ route('register.store') }}" class="auth-login-form">
            @csrf

            <flux:input
                name="name"
                :label="__('Nome')"
                :value="old('name')"
                type="text"
                required
                autofocus
                autocomplete="name"
                :placeholder="__('Nome completo')"
            />

            <flux:input
                name="email"
                :label="__('E-mail')"
                :value="old('email')"
                type="email"
                required
                autocomplete="email"
                placeholder="voce@email.com"
            />

            <flux:input
                name="password"
                :label="__('Senha')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Senha')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <flux:input
                name="password_confirmation"
                :label="__('Confirmar senha')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Confirmar senha')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <flux:select
                name="role"
                :label="__('Tipo de conta')"
                required
            >
                <option value="user" @selected(old('role', 'user') === 'user')>{{ __('Usuário') }}</option>
                <option value="premium" @selected(old('role') === 'premium')>Premium</option>
            </flux:select>

            <flux:input
                name="district"
                :label="__('Bairro')"
                :value="old('district')"
                type="text"
                autocomplete="address-level2"
                :placeholder="__('Ex.: Centro')"
            />

            <div>
                <flux:button type="submit" variant="primary" class="auth-submit-button w-full" data-test="register-user-button">
                    <span>{{ __('Criar conta') }}</span>
                    <span aria-hidden="true">→</span>
                </flux:button>
            </div>
        </form>

        <div class="auth-register-link">
            <span>{{ __('Já tem uma conta?') }}</span>
            <flux:link :href="route('login')" wire:navigate>{{ __('Entrar') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>
