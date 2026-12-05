import type { AdminAction } from './admin-request';

/** Server-projected list data, not a second per-section configuration. IDs/numeric values stay strings. */
export type AdminListOption = { value: string; label: string };
export type AdminListCapability = { key: string; label: string; mode: 'link' | 'modal'; method: AdminAction['method']; url: string; icon?: string; mutation?: { url: string; method: 'DELETE' } };
export type AdminListCell = { column: string } & (
    { kind: 'blade'; html: string }
    | { kind: 'standard'; value: string | boolean | null | (string | null)[]; options: AdminListOption[]; url: string | null; thumbnail: string | null;
        edit: { url: string; method: 'PATCH'; field: string } | null }
);
/** The Placeholder Content dialog: null when the section offers none or the admin user may not create. */
export type AdminListPlaceholderContent = { quantities: number[]; sizes: string[]; defaultSize: string };
export type AdminListData = {
    section: { key: string; label: string };
    presentation: { actionLabels: boolean; booleanIcons: boolean; booleanLabels: boolean; iconSet: string };
    search: { activeCount: number; fields: { key: string; type: string; label: string; class: string; value: string | null; options: AdminListOption[]; suggestUrl: string | null; enhanced: boolean; placeholder: string }[] };
    columns: { key: string; label: string; type: string; class: string; mobile: string; orderable: boolean; sortDirection: 'asc' | 'desc' | null; sortRank: number | null }[];
    selectable: boolean;
    actions: AdminListCapability[];
    placeholderContent?: AdminListPlaceholderContent | null;
    rows: { id: string; label: string; cells: AdminListCell[]; actions: AdminListCapability[]; deleteMessage: string | null; group: string | null; opensGroup: boolean }[];
    /** Trusted server-rendered extensions need the explicit mount/cleanup bridge, never Vue template compilation. */
    extensions: { header: { kind: 'blade'; html: string } | null };
    pagination: { total: number; perPage: number; currentPage: number; lastPage: number; from: number | null; to: number | null; pageSizes: number[] };
};
