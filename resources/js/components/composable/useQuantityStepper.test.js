import { expect, it } from 'vitest';
import useQuantityStepper from './useQuantityStepper';
import fixture from '../../../../tests/Fixtures/quantity-limit-cases.json';

const { validateQuantity } = useQuantityStepper();

it.each(fixture.cases)('corrects $quantity to $expected like the server (min $min, max $max, step $step)', ({ min, max, step, quantity, expected }) => {
	expect(validateQuantity({ min_quantity: min, max_quantity: max, quantity_step: step }, quantity)).toBe(expected);
});
