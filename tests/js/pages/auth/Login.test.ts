import { render, screen } from '@testing-library/vue';
import { describe, expect, it, vi } from 'vite-plus/test';
import Login from '@/pages/auth/Login.vue';
import { register } from '@/routes';
import { page } from '../../support/inertia';

vi.mock('@laravel/passkeys/vue', () => ({
    usePasskeyVerify: () => ({
        verify: vi.fn(),
        isLoading: false,
        error: null,
        isSupported: true,
    }),
}));

function renderLogin(
    canRegister: boolean,
    lastLoginMethod: 'password' | 'passkey' | 'google' | 'github' | null = null,
) {
    render(Login, {
        props: { canRegister, canResetPassword: true, lastLoginMethod },
        global: { stubs: { Head: true } },
    });
}

describe('Login', () => {
    it.each([
        ['password', 'button', /Log in\s*,\s*Last used/],
        ['passkey', 'button', /Sign in with a passkey\s*,\s*Last used/],
        ['google', 'link', /Continue with Google\s*,\s*Last used/],
        ['github', 'link', /Continue with GitHub\s*,\s*Last used/],
    ] as const)('marks %s as last used', (method, role, name) => {
        page.props.socialProviders = ['google', 'github'];
        renderLogin(true, method);

        expect(screen.getByRole(role, { name })).toHaveTextContent('Last used');
        expect(screen.getAllByText('Last used')).toHaveLength(1);
    });

    it('does not show a badge when there is no last method', () => {
        page.props.socialProviders = ['google', 'github'];
        renderLogin(true);

        expect(screen.queryByText('Last used')).not.toBeInTheDocument();
    });

    it('offers the enabled social sign-in providers', () => {
        page.props.socialProviders = ['google', 'github'];
        renderLogin(true);

        expect(
            screen.getByRole('link', { name: 'Continue with Google' }),
        ).toHaveAttribute('href', '/auth/google/redirect');
        expect(
            screen.getByRole('link', { name: 'Continue with GitHub' }),
        ).toHaveAttribute('href', '/auth/github/redirect');
    });

    it('displays the callback error from the shared validation errors', () => {
        const message = "Sign-in with Google didn't work. Try again.";
        page.props.errors = { email: message };
        renderLogin(true);

        expect(screen.getByText(message)).toBeVisible();
    });

    it('links to registration when it is enabled', () => {
        renderLogin(true);

        expect(
            screen.getByRole('link', { name: 'Create one' }),
        ).toHaveAttribute('href', register.url());
    });

    it('hides the registration link when it is disabled', () => {
        renderLogin(false);

        expect(screen.queryByText('No account?')).not.toBeInTheDocument();
    });
});
