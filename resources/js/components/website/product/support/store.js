import { reactive } from 'vue';

const state = reactive({ product: {}, status: {}, variant: null, image: null });

/**
 * generic setters helper
 */
const setters = {
	/**
   * init component
   * @param {*} data
   */
	init(data) {
		state.product = data;
		state.variant = null;
		state.image = data.image_url;
		state.selectItemPath=[];
		if(state.product?.combinations)setters.initDefaultVariant();
	},
	/**
   * set the selected variant
   */
	setVariant(variant) {
		state.variant = getters.getVariants().find((x) => x.id === variant.id);
	},

	setSelectedItemPath(index,attribute) {
		state.selectItemPath[index] = attribute.id;
	},
	/**
   * set the default variant
   */
	initDefaultVariant() {
		if (getters.hasVariant()) {
			let variantDefault = getters
				.getVariants()
				.find((x) => x.is_default === 1);
			if (!variantDefault) variantDefault = getters.getVariants()[0];
			setters.setVariant(variantDefault);
			state.selectItemPath=variantDefault.combination_path.split('_');
		}
	},
};
/**
 * generic getters helper
 */
const getters = {

	/**
   * get the current price
   * @returns {*}
   */
	price() {
		return state.variant ? state.variant.price : state.product.price;
	},
	/**
   * get the items ( variant or product)
   * for display price
   * @returns
   */
	getProductItemForPrice() {
		return state.variant ?? state.product;
	},
	/**
   * get the current selected variant
   * @returns
   */
	getVariant() {
		return state.variant;
	},
	/**
   * get the varinat id if selected
   * @returns
   */
	getVariantId() {
		return state.variant?.id;
	},
	getVariantCombinationPath (){
		return state.variant?.combination_path;
	},

	getSelectedItemPath() {
		return state.selectItemPath.join('_');
	},

	/**
   * get the image to display
   * @returns
   */
	getImage() {
		return (getters.getVariant()?.image_url)
			? getters.getVariant()?.image_url
			: state.image;
	},
	/**
   * get the product variants
   * @returns
   */
	getCombinations() {
		return state.product?.combinations;
	},
	/**
   * Check if the current product has associated variants
   * @returns
   */
	hasVariant() {
		return getters.getVariants().length > 0;
	},
	/**
   * get the product variants
   * @returns
   */
	getVariants() {
		return getters.getCombinations()?.variants ?? [];
	},
	requiresVariant() {
		return getters.getCombinations()?.has_variants ?? getters.hasVariant();
	},
	/**
   * check whether the storefront marks the variant as unavailable
   * @param {*} variant
   * @returns
   */
	variantIsOutOStock(variant) {
		return variant?.is_orderable !== true;
	},
	/**
   * validate if the current selection
   * can be added to cart
   *
   * @returns
   */
	validateAddProductToCard() {
		return !getters.requiresVariant() || !getters.variantIsOutOStock(state.variant);
	}
};

export default { state, setters, getters };