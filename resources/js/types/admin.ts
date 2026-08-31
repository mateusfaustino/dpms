export type AdminSubmenuItem = {
    name: string;
    route: string;
    href: string;
};

export type AdminMenuItem = {
    key: string;
    name: string;
    icon: string;
    route: string;
    href: string;
    submenu: AdminSubmenuItem[];
};
