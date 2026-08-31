import { Head, Link } from '@inertiajs/react';
import { ShieldX } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { login } from '@/routes';

export default function Unauthorized() {
    return (
        <>
            <Head title="Acesso não autorizado" />
            <div className="flex min-h-screen flex-col items-center justify-center bg-background px-4">
                <div className="flex max-w-md flex-col items-center gap-6 text-center">
                    <div className="flex h-16 w-16 items-center justify-center rounded-full bg-destructive/10">
                        <ShieldX className="h-8 w-8 text-destructive" />
                    </div>

                    <div className="space-y-2">
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Acesso não autorizado
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Você não tem permissão para acessar o painel
                            administrativo. Entre em contato com o administrador
                            caso acredite que isso seja um erro.
                        </p>
                    </div>

                    <Button asChild variant="outline">
                        <Link href={login()}>Voltar para o login</Link>
                    </Button>
                </div>
            </div>
        </>
    );
}
