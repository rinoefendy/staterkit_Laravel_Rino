import db from '../db';
import { sidebarMenuAccessesTable, sidebarMenuGroupsTable, sidebarMenusTable } from '../db/schema';
import { and, eq, isNull } from 'drizzle-orm';

export async function sidebarSeeder(): Promise<void> {
    const now = new Date();

    // 1. Seed Groups (insert or update by unique `key`)
    const groups = [
        {
            key: 'utama',
            label: 'Utama',
            color: 'blue',
            sort_order: 10,
        },
    ];

    for (const group of groups) {
        const existing = await db
            .select({ id: sidebarMenuGroupsTable.id })
            .from(sidebarMenuGroupsTable)
            .where(eq(sidebarMenuGroupsTable.key, group.key))
            .limit(1);

        if (existing.length > 0) {
            await db
                .update(sidebarMenuGroupsTable)
                .set({
                    label: group.label,
                    color: group.color,
                    sort_order: group.sort_order,
                    updated_at: now,
                })
                .where(eq(sidebarMenuGroupsTable.id, existing[0].id));
            console.log(`[sidebarSeeder] Updated existing group: ${group.key}`);
        } else {
            await db.insert(sidebarMenuGroupsTable).values({
                ...group,
                created_at: now,
                updated_at: now,
            });
            console.log(`[sidebarSeeder] Created group: ${group.key}`);
        }
    }

    // 2. Seed Menus & Accesses (insert or update by `route_name` / `label` + `group`)
    const menus = [
        {
            parent_id: null as number | null,
            label: 'Dashboard',
            route_name: 'admin.dashboard',
            icon: '_admin._layout.icons.sidebar.dashboard',
            group: 'utama',
            sort_order: 10,
            is_active: 1,
            access_types: [1],
        },
        {
            parent_id: null as number | null,
            label: 'Pengguna Aplikasi',
            route_name: 'admin.users.index',
            icon: '_admin._layout.icons.sidebar.user',
            group: 'utama',
            sort_order: 40,
            is_active: 1,
            access_types: [1],
        },
        {
            parent_id: null as number | null,
            label: 'Manajemen Sidebar',
            route_name: 'admin.sidebar_menu.index',
            icon: '_admin._layout.icons.sidebar.data_master',
            group: 'utama',
            sort_order: 50,
            is_active: 1,
            access_types: [1],
        },
    ];

    for (const { access_types, ...menuData } of menus) {
        const existingMenu = await db
            .select({ id: sidebarMenusTable.id })
            .from(sidebarMenusTable)
            .where(
                menuData.route_name
                    ? and(
                          eq(sidebarMenusTable.route_name, menuData.route_name),
                          isNull(sidebarMenusTable.deleted_at),
                      )
                    : and(
                          eq(sidebarMenusTable.label, menuData.label),
                          eq(sidebarMenusTable.group, menuData.group),
                          isNull(sidebarMenusTable.deleted_at),
                      ),
            )
            .limit(1);

        let menuId: number;

        if (existingMenu.length > 0) {
            menuId = existingMenu[0].id;
            await db
                .update(sidebarMenusTable)
                .set({
                    ...menuData,
                    updated_at: now,
                })
                .where(eq(sidebarMenusTable.id, menuId));
            console.log(`[sidebarSeeder] Updated existing menu: ${menuData.label}`);
        } else {
            const [result] = await db.insert(sidebarMenusTable).values({
                ...menuData,
                created_by: null,
                updated_by: null,
                deleted_by: null,
                created_at: now,
                updated_at: now,
                deleted_at: null,
            });
            menuId = Number(result.insertId);
            console.log(`[sidebarSeeder] Created menu: ${menuData.label}`);
        }

        // 3. Seed Accesses (insert or update by composite unique `sidebar_menu_id` + `access_type`)
        for (const accessType of access_types) {
            const existingAccess = await db
                .select({ id: sidebarMenuAccessesTable.id })
                .from(sidebarMenuAccessesTable)
                .where(
                    and(
                        eq(sidebarMenuAccessesTable.sidebar_menu_id, menuId),
                        eq(sidebarMenuAccessesTable.access_type, accessType),
                    ),
                )
                .limit(1);

            if (existingAccess.length > 0) {
                await db
                    .update(sidebarMenuAccessesTable)
                    .set({
                        sidebar_menu_id: menuId,
                        access_type: accessType,
                    })
                    .where(eq(sidebarMenuAccessesTable.id, existingAccess[0].id));
                console.log(`[sidebarSeeder] Updated existing access type ${accessType} for menu ${menuData.label}`);
            } else {
                await db.insert(sidebarMenuAccessesTable).values({
                    sidebar_menu_id: menuId,
                    access_type: accessType,
                    created_by: null,
                    created_at: now,
                });
                console.log(`[sidebarSeeder] Created access type ${accessType} for menu ${menuData.label}`);
            }
        }
    }
}
