import type { Emitter, EventType } from 'mitt';

declare global {
    interface Window {
        _ADMIN_SERVER_PATH: string;
        _CURMODEL: string;
        _CURSECTION: string;
        emitterHub: Emitter<Record<EventType, unknown>>;
    }
}

export const adminServerPath = (): string => window._ADMIN_SERVER_PATH;
/** The admin section the server rendered this page for (`_CURSECTION`), not the one read from the URL. */
export const currentSection = (): string => window._CURSECTION;
/** The endpoint of an Attached Media of a record of the current section: the record's section authorizes it. */
export const attachedMediaUrl = (recordId: string | number, mediaId: string | number): string =>
    `${adminServerPath()}/api/attached-media/${currentSection()}/${recordId}/${mediaId}`;
