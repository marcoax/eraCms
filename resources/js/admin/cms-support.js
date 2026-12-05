import { initCommonInteractions } from './common-interactions';
import { initListActions } from './list-actions';

export function initAdminInteractions() {
    initCommonInteractions();
    initListActions();
}
