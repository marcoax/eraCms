import { afterEach, expect, it, vi } from 'vitest';
import { createApp, defineComponent, h, nextTick } from 'vue';
import { createPinia } from 'pinia';
import { useModalViewStore } from '../../../admin/store/useModalViewStore.js';
import ModalTranslatableField from './ModalTranslatableField.vue';

vi.mock('../../../admin/admin-request', () => ({ adminRequest: vi.fn() }));
vi.mock('../../../admin/i18n/i18n', () => ({
  default: { global: { locale: { value: 'en' }, availableLocales: ['en', 'it'] } }
}));

let app;
afterEach(() => {
  app?.unmount();
  document.body.innerHTML = '';
});

it('renders a translated field during the first modal render and switches its locale', async () => {
  const errors = [];
  let store;
  const field = defineComponent({
    inheritAttrs: false,
    props: { modelValue: { type: String, default: '' } },
    setup: (props) => () => h('input', { value: props.modelValue })
  });
  app = createApp({
    setup() {
      store = useModalViewStore();
      store.form.item = { title: 'Base title', title_it: 'Titolo' };
      return () => h(ModalTranslatableField, {
        name: 'title', element: { label: 'Title', translatable: true }, field
      });
    }
  });
  app.use(createPinia());
  app.config.errorHandler = (error) => errors.push(error.message);
  document.body.innerHTML = '<div id="form"></div>';

  app.mount('#form');
  await nextTick();

  expect(errors).toEqual([]);
  expect(document.querySelector('input')?.value).toBe('Base title');

  store.setLocale('it');
  await nextTick();

  expect([...document.querySelectorAll('input')].map((input) => input.value)).toEqual(['Titolo']);
});
