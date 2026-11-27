import { Link } from '@inertiajs/react';
import {
    ArrowLeftRight,
    Bell,
    Gauge,
    Home,
    Landmark,
    ListFilter,
    PieChart,
    TrendingUp,
    Upload,
    Wallet,
} from 'lucide-react';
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
import type { NavItem } from '@/types';

const dinero: NavItem[] = [
    { title: 'Resumen', href: '/resumen', icon: Gauge },
    { title: 'Movimientos', href: '/movimientos', icon: ArrowLeftRight },
    { title: 'Gastos', href: '/gastos', icon: PieChart },
    { title: 'Tu inflación', href: '/inflacion', icon: TrendingUp },
    { title: 'Inversiones', href: '/inversiones', icon: Landmark },
    { title: 'Hipoteca', href: '/hipoteca', icon: Home },
    { title: 'Avisos', href: '/avisos', icon: Bell },
];

const datos: NavItem[] = [
    { title: 'Importar', href: '/importar', icon: Upload },
    { title: 'Cuentas', href: '/cuentas', icon: Wallet },
    { title: 'Reglas', href: '/reglas', icon: ListFilter },
];

export function AppSidebar() {
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/resumen" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain titulo="Tu dinero" items={dinero} />
                <NavMain titulo="Datos" items={datos} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
