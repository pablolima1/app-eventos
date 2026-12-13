import { Compass } from 'lucide-react';
import { Link } from 'react-router';
import { EstadoVazio } from '@/components/estado-vazio';
import { rotas } from '@/lib/rotas';

export default function NaoEncontradoPage() {
    return (
        <div className="mx-auto max-w-lg pt-safe">
            <EstadoVazio
                icone={Compass}
                titulo="Página não encontrada"
                texto="Esse endereço não existe ou mudou."
            >
                <Link to={rotas.agenda} className="font-semibold text-primary">
                    Ver a agenda
                </Link>
            </EstadoVazio>
        </div>
    );
}
