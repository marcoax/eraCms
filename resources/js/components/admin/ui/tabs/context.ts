import type { Ref } from 'vue';
import { createContext } from 'reka-ui';

/** `pill`: button tabs, the default. `underline`: a line under the tabs, the active one marked in the primary colour. `segmented`: a muted track, the active tab a raised surface. */
export type TabsVariant = 'pill' | 'underline' | 'segmented';

export const [injectTabsVariant, provideTabsVariant] = createContext<Ref<TabsVariant>>('AdminTabs');
