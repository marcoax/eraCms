export default function useQuantityStepper() {
	const roundStep = (number, offset, increment) => Math.ceil((number - offset) / increment) * increment + offset;

	const validateQuantity = (item, quantity) => {
		const { min_quantity: min, max_quantity: max, quantity_step: step } = item;
		if (!Number.isFinite(quantity) || quantity <= min) return min;
		if (quantity >= max) return max;
		return Math.min(max, roundStep(quantity, step, step));
	};

	return { validateQuantity, roundStep };
}
