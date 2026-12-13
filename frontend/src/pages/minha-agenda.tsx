import { CalendarHeart, LogIn } from 'lucide-react';
import { Link } from 'react-router';
import { EstadoVazio } from '@/components/estado-vazio';
import { EventoCard, EventoCardEsqueleto } from '@/components/evento-card';
import { useMinhaAgenda } from '@/lib/consultas';
import { diaRelativo } from '@/lib/formatters';
import { rotas } from '@/lib/rotas';
import { useToken } from '@/lib/sessao';

export default function MinhaAgendaPage() {
    const token = useToken();
    const agenda = useMinhaAgenda();
    const eventos = agenda.data?.data ?? [];
    let ultimoDia = '';

    return (
        <div className="pt-safe">
            <h1 className="px-4 pt-6 pb-2 font-display text-[2rem] leading-tight font-extrabold tracking-tight">
                Meus rolês
            </h1>

            {token === null ? (
                <EstadoVazio
                    icone={LogIn}
                    titulo="Entre para ver seus rolês"
                    texto="Os eventos em que você confirmar presença ficam aqui."
                >
                    <Link
                        to={rotas.entrar(rotas.minhaAgenda)}
                        className="rounded-2xl bg-primary px-6 py-3.5 font-semibold text-primary-foreground"
                    >
                        Entrar
                    </Link>
                </EstadoVazio>
            ) : agenda.isPending ? (
                <div className="px-2">
                    {Array.from({ length: 3 }, (_, i) => (
                        <EventoCardEsqueleto key={i} />
                    ))}
                </div>
            ) : eventos.length === 0 ? (
                <EstadoVazio
                    icone={CalendarHeart}
                    titulo="Nenhum rolê marcado"
                    texto="Arraste para confirmar presença na página do evento e ele aparece aqui."
                >
                    <Link
                        to={rotas.agenda}
                        className="rounded-2xl bg-surface-2 px-6 py-3.5 font-semibold"
                    >
                        Explorar a agenda
                    </Link>
                </EstadoVazio>
            ) : (
                <ul className="px-2">
                    {eventos.map((evento) => {
                        const dia = diaRelativo(evento.inicia_em);
                        const novoDia = dia !== ultimoDia;
                        ultimoDia = dia;

                        return (
                            <li key={evento.slug}>
                                {novoDia && (
                                    <p className="px-2 pt-4 pb-1 font-display text-lg font-bold">
                                        {dia}
                                    </p>
                                )}
                                <EventoCard evento={evento} />
                            </li>
                        );
                    })}
                </ul>
            )}
        </div>
    );
}
