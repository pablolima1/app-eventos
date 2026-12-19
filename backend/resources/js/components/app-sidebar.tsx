import { Link } from '@inertiajs/react';
import {
    Building2,
    CalendarDays,
    Flag,
    Inbox,
    LayoutGrid,
    MapPin,
    Mic2,
    Users,
} from 'lucide-react';
import EventoController from '@/actions/App/Http/Controllers/EventoController';
import AtracaoController from '@/actions/App/Http/Controllers/AtracaoController';
import CidadeController from '@/actions/App/Http/Controllers/CidadeController';
import DenunciaController from '@/actions/App/Http/Controllers/DenunciaController';
import SugestaoEventoController from '@/actions/App/Http/Controllers/SugestaoEventoController';
import LocalController from '@/actions/App/Http/Controllers/LocalController';
import UsuarioController from '@/actions/App/Http/Controllers/UsuarioController';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Painel',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Eventos',
        href: EventoController.index(),
        icon: CalendarDays,
    },
    {
        title: 'Locais',
        href: LocalController.index(),
        icon: MapPin,
    },
    {
        title: 'Atrações',
        href: AtracaoController.index(),
        icon: Mic2,
    },
    {
        title: 'Cidades',
        href: CidadeController.index(),
        icon: Building2,
    },
    {
        title: 'Sugestões',
        href: SugestaoEventoController.index(),
        icon: Inbox,
    },
    {
        title: 'Contas',
        href: UsuarioController.index(),
        icon: Users,
    },
    {
        title: 'Denúncias',
        href: DenunciaController.index(),
        icon: Flag,
    },
];

export function AppSidebar() {
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
