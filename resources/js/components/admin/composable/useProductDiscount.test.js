import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import useProductDiscount from './useProductDiscount';
import { stateProductDiscount } from './useProductDiscountStore';
import { apiNotifier, notifyError } from '../../composable/useNotifier';
import i18n from '../../../admin/i18n/i18n';

vi.mock('../../composable/useNotifier', () => ({ apiNotifier: vi.fn(), notifyError: vi.fn() }));

const rule = { id: 7, code: 'SKU-42', type: 'quantity', amount: 10, from_quantity: 2, to_quantity: 5, is_active: true };
beforeEach(() => {
    vi.clearAllMocks();
    vi.stubGlobal('fetch', vi.fn());
    window._ADMIN_SERVER_PATH = '/admin';
    i18n.global.locale.value = 'en';
    stateProductDiscount.items = [{ ...rule }];
});
afterEach(() => {
    stateProductDiscount.items = {};
    delete window._ADMIN_SERVER_PATH;
    vi.unstubAllGlobals();
});

it.each(['', null])('reports a missing discount type (%s) in Italian without sending or adding a rule', async (type) => {
    i18n.global.locale.value = 'it';
    const { addDiscount } = useProductDiscount();

    await addDiscount({ ...rule, type });

    expect(notifyError).toHaveBeenCalledWith('Prego selezionare Tipo Sconto');
    expect(notifyError).toHaveBeenCalledOnce();
    expect(fetch).not.toHaveBeenCalled();
    expect(stateProductDiscount.items).toEqual([rule]);
});

it('preserves rules and reports rendered validation when creation is refused', async () => {
    fetch.mockResolvedValue(new Response(JSON.stringify({ errors: { from_quantity: ['The quantity tiers overlap.'] } }), { status: 422 }));
    const { addDiscount } = useProductDiscount();

    await addDiscount({ ...rule });

    expect(stateProductDiscount.items).toEqual([rule]);
    expect(notifyError).toHaveBeenCalledWith('The quantity tiers overlap.');
    expect(notifyError).toHaveBeenCalledOnce();
    expect(apiNotifier).not.toHaveBeenCalled();
});

it('does not add a rule from an HTTP success with a rejected envelope', async () => {
    fetch.mockResolvedValue(new Response(JSON.stringify({ status: 'KO', msg: 'Rejected', data: { ...rule, id: 8 } })));

    await useProductDiscount().addDiscount({ ...rule });

    expect(stateProductDiscount.items).toEqual([rule]);
    expect(notifyError).toHaveBeenCalledWith('Rejected');
    expect(apiNotifier).not.toHaveBeenCalled();
});

it('deletes a rule only after a successful response and keeps the success feedback', async () => {
    fetch.mockResolvedValue(new Response(JSON.stringify({ status: 'OK', msg: 'Rule deleted' })));

    await useProductDiscount().deletePriceRuleItem(7);

    expect(stateProductDiscount.items).toEqual([]);
    expect(fetch).toHaveBeenCalledWith('/admin/api/product-discount/delete/7', expect.objectContaining({ method: 'DELETE' }));
    expect(apiNotifier).toHaveBeenCalledWith('Rule deleted');
    expect(notifyError).not.toHaveBeenCalled();
});

it('preserves a rule when deletion fails on the network', async () => {
    fetch.mockRejectedValue(new TypeError('Offline'));

    await useProductDiscount().deletePriceRuleItem(7);

    expect(stateProductDiscount.items).toEqual([rule]);
    expect(notifyError).toHaveBeenCalledWith('Something went wrong');
    expect(notifyError).toHaveBeenCalledOnce();
    expect(apiNotifier).not.toHaveBeenCalled();
});

it('preserves the update payload and reports success only for an accepted update', async () => {
    const api = useProductDiscount();
    const edited = { ...rule, amount: 20 };
    fetch.mockResolvedValueOnce(new Response(JSON.stringify({ status: 'OK', message: 'Updated' })))
        .mockResolvedValueOnce(new Response(JSON.stringify({ status: 'KO', msg: 'Cannot update' })));

    await api.updateDiscountItem(edited);
    await api.updateDiscountItem(edited);

    expect(fetch).toHaveBeenCalledWith('/admin/api/product-discount/update/7', expect.objectContaining({ method: 'POST', body: JSON.stringify(edited) }));
    expect(apiNotifier).toHaveBeenCalledExactlyOnceWith('Updated');
    expect(notifyError).toHaveBeenCalledExactlyOnceWith('Cannot update');
    expect(stateProductDiscount.items).toEqual([rule]);
});
