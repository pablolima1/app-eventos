import { CalendarHeart, Compass, UserRound } from 'lucide-react';
import { motion } from 'motion/react';
import { NavLink, Outlet } from 'react-router';
import { rotas } from '@/lib/rotas';
import { cn } from '@/lib/utils';

const abas = [
    { para: rotas.agenda, rotulo: 'Explorar', icone: Compass, fim: true },
    {
        para: rotas.minhaAgenda,
        rotulo: 'Meus rolês',
        icone: CalendarHeart,
        fim: false,
    },
    { para: rotas.perfil, rotulo: 'Perfil', icone: UserRound, fim: false },
];

/**
 * Telas principais com a barra de abas embaixo, ao alcance do polegar.
 */
export function AppLayout() {
    return (
        <div className="mx-auto min-h-svh max-w-lg pb-[calc(4.5rem+env(safe-area-inset-bottom))]">
            <Outlet />

            <nav
                aria-label="Navegação principal"
                className="fixed inset-x-0 bottom-0 z-30 border-t border-border/60 bg-background/85 pb-safe backdrop-blur-xl"
            >
                <ul className="mx-auto grid h-[4.5rem] max-w-lg grid-cols-3">
                    {abas.map(({ para, rotulo, icone: Icone, fim }) => (
                        <li key={para}>
                            <NavLink
                                to={para}
                                end={fim}
                                viewTransition
                                className={({ isActive }) =>
                                    cn(
                                        'relative flex h-full flex-col items-center justify-center gap-1 text-[11px] font-medium transition-colors',
                                        isActive
                                            ? 'text-foreground'
                                            : 'text-muted',
                                    )
                                }
                            >
                                {({ isActive }) => (
                                    <>
                                        {isActive && (
                                            <motion.span
                                                layoutId="aba-ativa"
                                                className="absolute top-0 h-0.5 w-10 rounded-full bg-primary"
                                                transition={{
                                                    type: 'spring',
                                                    stiffness: 500,
                                                    damping: 40,
                                                }}
                                            />
                                        )}
                                        <Icone
                                            className="size-6"
                                            strokeWidth={isActive ? 2.4 : 1.8}
                                        />
                                        {rotulo}
                                    </>
                                )}
                            </NavLink>
                        </li>
                    ))}
                </ul>
            </nav>
        </div>
    );
}
