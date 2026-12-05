
import { createApp } from 'vue/dist/vue.esm-bundler.js';
import i18n from './i18n/i18n';
import { createPinia } from 'pinia';

import SideBarComponent  from './../components/admin/SideBar.vue';
import AdminSidebar from '../components/admin/AdminSidebar.vue';
import AdminMobileOnly from '../components/admin/AdminMobileOnly.vue';
import AdminListShell from '../components/admin/AdminListShell.vue';
import SideBarLink from '../components/admin/SideBarLink.vue';
import SideBarToggle from '../components/admin/SideBarToggle.vue';
import SeoInputComponent from '../components/BaseComponent/SeoInputComponent.vue';
import SeoTextComponent from '../components/BaseComponent/SeoTextComponent.vue';
import DashboardComponent from '../components/admin/Dashboard/DashboardButtonsComponent.vue';
import CopyableInputComponent from './../components/admin/CopyableInputComponent.vue';
import GeneratorInputComponent from './../components/admin/GeneratorInputComponent.vue';
import ClearableInputComponent from './../components/admin/ClearableInputComponent.vue';
import AdminApiTokens from '../components/admin/AdminApiTokens.vue';
import CheckboxGridComponent from '../components/admin/CheckBoxesGrid/CheckGridComponent.vue';

import FileManagerModal from '../components/admin/Filemanager/FileManagerModal.vue';
import ProductAttributeGroups from '../components/admin/Attribute/ProductAttributeGroup.vue';
import ProductVariantsBox from '../components/admin/Attribute/ProductVariantBox.vue';
import ProductDiscountBox from '../components/admin/ProductPriceRules/ProductDiscountBox.vue';

import TheModalView from '../components/admin/ModalView/TheModalView.vue';
import ModalCreateButton from '../components/admin/ModalView/ModalCreateButton.vue';
import ModalEditButton from '../components/admin/ModalView/ModalEditButton.vue';
import ModalCopyButton from '../components/admin/ModalView/ModalCopyButton.vue';
import ModalRecordLink from '../components/admin/ModalView/ModalRecordLink.vue';
import BasePassword from '../components/BaseComponent/BasePassword.vue';
import AdminEditTabs from '../components/admin/AdminEditTabs.vue';
import LocaleTabs from '../components/admin/LocaleTabs.vue';
import SeoLanguageStatusCard from '../components/admin/SeoLanguageStatusCard.vue';
import SeoSuggestionPanel from '../components/admin/SeoSuggestionPanel.vue';
import SeoPlaceholderNotice from '../components/admin/SeoPlaceholderNotice.vue';
import PlaceholderContentButton from '../components/admin/PlaceholderContentButton.vue';
import TextRevisionButton from '../components/admin/TextRevisionButton.vue';
import SeoSearchPreview from '../components/admin/SeoSearchPreview.vue';
import AdminTooltip from '../components/admin/AdminTooltip.vue';
import AdminCropperPreview from '../components/admin/AdminCropperPreview.vue';
import AdminImagePreview from '../components/admin/AdminImagePreview.vue';
import { TabsList, TabsTrigger, TabsContent } from '../components/admin/ui/tabs';
import { DropdownMenu, DropdownMenuTrigger, DropdownMenuContent, DropdownMenuItem } from '../components/admin/ui/dropdown-menu';
import BasePopOver from '../components/BaseComponent/BasePopOver.vue';
import CKEditor from '@ckeditor/ckeditor5-vue';
import Popper from "vue3-popper";

import mitt from 'mitt';
import { enhanceAdminFields, shareRootApp } from './admin-fields';
import { initAdminInteractions } from './cms-support';
import { initEditPage } from './cms';
import { adminServerPath } from './admin-globals';
import { initAlertDismiss } from '../features/alertDismiss';
import { initThemeToggle } from './theme';

window.emitterHub = mitt();

const pinia = createPinia();

const rootAppOptions = {
	components: {
		DashboardComponent,
		SideBarComponent,
		AdminSidebar,
		AdminMobileOnly,
		AdminListShell,
		SideBarLink,
		SideBarToggle,
		SeoInputComponent,
		SeoTextComponent,
		ClearableInputComponent,
		CopyableInputComponent,
		GeneratorInputComponent,
		CheckboxGridComponent,
		AdminApiTokens,
		FileManagerModal,
		ProductAttributeGroups,
		ProductVariantsBox,
		ProductDiscountBox,
		TheModalView,
		ModalCreateButton,
		ModalEditButton,
		ModalCopyButton,
		ModalRecordLink,
		BasePopOver,
		BasePassword,
		AdminEditTabs,
		LocaleTabs,
		SeoLanguageStatusCard,
		SeoSuggestionPanel,
		SeoPlaceholderNotice,
		PlaceholderContentButton,
		TextRevisionButton,
		SeoSearchPreview,
		AdminTooltip,
		AdminCropperPreview,
		AdminImagePreview,
		TabsList,
		TabsTrigger,
		TabsContent,
		DropdownMenu,
		DropdownMenuTrigger,
		DropdownMenuContent,
		DropdownMenuItem
	}
};
const app = createApp(rootAppOptions);

const rootAppPlugins = [i18n, pinia, CKEditor, Popper];
rootAppPlugins.forEach((plugin) => app.use(plugin));
window.urlAjaxHandlerCms = adminServerPath() + '/api/';
shareRootApp({
    plugins: rootAppPlugins,
    rootComponents: rootAppOptions.components,
    elementComponents: {
        'copyable-input-component': CopyableInputComponent,
        'modal-create-button': ModalCreateButton,
        'modal-edit-button': ModalEditButton,
        'modal-copy-button': ModalCopyButton,
        'admin-image-preview': AdminImagePreview,
    },
});
app.mount('#app');

// Enhance Blade fields only once the root app has compiled its template.
enhanceAdminFields();
initAdminInteractions();
initEditPage();
initAlertDismiss();
initThemeToggle();


