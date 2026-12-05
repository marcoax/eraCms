import { adminRequest } from '../../../admin/admin-request';
import {computed, reactive, ref} from 'vue';

export default function useDashBoardApi() {
	const form = reactive({
		section: '',
		searchText: '',
	});
	const items = ref([]);
	const error = ref(null);
	const loading = ref(true);
	adminRequest({ url: window._ADMIN_SERVER_PATH + '/api/dashboard' }).then((result) => {
		if (result.ok) {
			items.value = result.data;
		} else {
			error.value = result.message;
		}
		loading.value = false;
	});

	/** Every section of the dashboard, in first-seen order, with its group label: one filter chip each. */
	const sections = computed(() => [...new Map((items.value ?? []).map(item => [item.section, item.sectionTitle || item.section])).entries()]
		.map(([value, label]) => ({ value, label })));

	const dashBoardItems = computed(() => (items.value ?? []).filter(item =>
		item.title.toLowerCase().includes(form.searchText.toLowerCase())
		&& (form.section === '' || item.section === form.section)
	));

	/** The filtered items grouped by section; empty groups are dropped. */
	const groups = computed(() => sections.value
		.map(({ value, label }) => ({ section: value, label, items: dashBoardItems.value.filter(item => item.section === value) }))
		.filter(group => group.items.length > 0));

	return {
		dashBoardItems, groups, sections, error, loading, items, form
	};
}
