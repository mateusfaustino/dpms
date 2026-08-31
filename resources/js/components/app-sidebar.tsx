import { Link, usePage } from '@inertiajs/react';
import {
    ChevronRight,
    Circle,
    Factory,
    FolderKanban,
    LayoutDashboard,
    LayoutGrid,
    Stethoscope,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import type { AdminMenuItem, NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Admin',
        href: '/admin',
        icon: LayoutGrid,
    },
];

const iconMap: Record<string, LucideIcon> = {
    cases: FolderKanban,
    customers: Users,
    dashboard: LayoutDashboard,
    dentists: Stethoscope,
    production: Factory,
};

const footerNavItems: NavItem[] = [];

export function AppSidebar() {
    const { props } = usePage();
    const adminMenu = Array.isArray(props.adminMenu)
        ? (props.adminMenu as AdminMenuItem[])
        : [];
    const { isCurrentOrParentUrl, isCurrentUrl } = useCurrentUrl();

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/admin" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                {adminMenu.length > 0 ? (
                    <SidebarMenu className="px-2 py-0">
                        {adminMenu.map((item) => {
                            const Icon = iconMap[item.icon] ?? Circle;
                            const submenu = Array.isArray(item.submenu)
                                ? item.submenu
                                : [];
                            const hasSubmenu = submenu.length > 0;
                            const isWithinSection = isCurrentOrParentUrl(
                                item.href,
                            );
                            const isActive = isCurrentUrl(item.href);

                            if (!hasSubmenu) {
                                return (
                                    <SidebarMenuItem key={item.key}>
                                        <SidebarMenuButton
                                            asChild
                                            isActive={isActive}
                                            tooltip={{ children: item.name }}
                                        >
                                            <Link
                                                href={item.href}
                                                prefetch
                                                aria-current={
                                                    isActive
                                                        ? 'page'
                                                        : undefined
                                                }
                                            >
                                                <Icon />
                                                <span>{item.name}</span>
                                            </Link>
                                        </SidebarMenuButton>
                                    </SidebarMenuItem>
                                );
                            }

                            return (
                                <Collapsible
                                    key={item.key}
                                    asChild
                                    defaultOpen={isWithinSection}
                                >
                                    <SidebarMenuItem className="group/collapsible">
                                        <CollapsibleTrigger asChild>
                                            <SidebarMenuButton
                                                isActive={isActive}
                                                title={item.name}
                                            >
                                                <Icon />
                                                <span>{item.name}</span>
                                                <ChevronRight className="ml-auto transition-transform group-data-[state=open]/collapsible:rotate-90" />
                                            </SidebarMenuButton>
                                        </CollapsibleTrigger>
                                        <CollapsibleContent>
                                            <SidebarMenuSub>
                                                {submenu.map((submenuItem) => (
                                                    <SidebarMenuSubItem
                                                        key={submenuItem.route}
                                                    >
                                                        <SidebarMenuSubButton
                                                            asChild
                                                            isActive={isCurrentUrl(
                                                                submenuItem.href,
                                                            )}
                                                        >
                                                            <Link
                                                                href={
                                                                    submenuItem.href
                                                                }
                                                                prefetch
                                                                aria-current={
                                                                    isCurrentUrl(
                                                                        submenuItem.href,
                                                                    )
                                                                        ? 'page'
                                                                        : undefined
                                                                }
                                                            >
                                                                <span>
                                                                    {
                                                                        submenuItem.name
                                                                    }
                                                                </span>
                                                            </Link>
                                                        </SidebarMenuSubButton>
                                                    </SidebarMenuSubItem>
                                                ))}
                                            </SidebarMenuSub>
                                        </CollapsibleContent>
                                    </SidebarMenuItem>
                                </Collapsible>
                            );
                        })}
                    </SidebarMenu>
                ) : (
                    <NavMain items={mainNavItems} />
                )}
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
