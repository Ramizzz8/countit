import { Form, Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import PasskeyVerify from '@/components/passkey-verify';

type Props = {
    status?: string;
    canResetPassword: boolean;
    canRegister: boolean;
    demo: boolean;
};

export default function Login({
    status,
    canResetPassword,
    canRegister,
    demo,
}: Props) {
    // Si la cuenta de ejemplo no se puede abrir (límite por hora), el motivo se ve aquí mismo.
    const errorDemo = (usePage().props.errors as Record<string, string>).demo;
    const [abriendo, setAbriendo] = useState(false);

    return (
        <>
            <Head title="Entrar" />

            <PasskeyVerify />

            {demo && (
                <div className="mb-6 rounded-md bg-card p-4 text-center">
                    <p className="font-medium">
                        ¿Solo quieres echar un vistazo?
                    </p>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Abre la cuenta de ejemplo de Marta, con un año de
                        movimientos. Es solo para ti y se borra en 24 horas.
                    </p>
                    <Button
                        type="button"
                        className="mt-3 w-full"
                        disabled={abriendo}
                        onClick={() =>
                            router.post(
                                '/demo/entrar',
                                {},
                                {
                                    onStart: () => setAbriendo(true),
                                    onFinish: () => setAbriendo(false),
                                },
                            )
                        }
                    >
                        {abriendo && <Spinner />}
                        Probar la cuenta de ejemplo
                    </Button>
                    <InputError message={errorDemo} className="mt-2" />
                </div>
            )}

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-6">
                            <div className="grid gap-2">
                                <Label htmlFor="email">Email</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    autoComplete="email"
                                    placeholder="tu@email.com"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <div className="flex items-center">
                                    <Label htmlFor="password">Contraseña</Label>
                                    {canResetPassword && (
                                        <TextLink
                                            href={request()}
                                            className="ml-auto text-sm"
                                            tabIndex={5}
                                        >
                                            ¿Has olvidado la contraseña?
                                        </TextLink>
                                    )}
                                </div>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    required
                                    tabIndex={2}
                                    autoComplete="current-password"
                                    placeholder="Contraseña"
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="flex items-center space-x-3">
                                <Checkbox
                                    id="remember"
                                    name="remember"
                                    tabIndex={3}
                                />
                                <Label htmlFor="remember">Recordarme</Label>
                            </div>

                            <Button
                                type="submit"
                                className="mt-4 w-full"
                                tabIndex={4}
                                disabled={processing}
                                data-test="login-button"
                            >
                                {processing && <Spinner />}
                                Entrar
                            </Button>
                        </div>

                        {canRegister && (
                            <div className="text-center text-sm text-muted-foreground">
                                ¿No tienes cuenta?{' '}
                                <TextLink href="/register" tabIndex={5}>
                                    Regístrate
                                </TextLink>
                            </div>
                        )}
                    </>
                )}
            </Form>

            {status && (
                <div className="mb-4 text-center text-sm font-medium text-green-600">
                    {status}
                </div>
            )}
        </>
    );
}

Login.layout = {
    title: 'Entra en Countit',
    description: 'Introduce tu email y contraseña para entrar',
};
