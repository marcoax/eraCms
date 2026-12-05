
import { createApp } from 'vue/dist/vue.esm-bundler.js';
import i18n from './i18n/i18n';


// eventHub emitter
import mitt from 'mitt';
window.cartBus = mitt();

import BasePassword from '../components/BaseComponent/BasePassword.vue';

// Components
import ShoppingCart  from '../components/website/cart/ShoppingCartComponent.vue';
import CartResume  from '../components/website/cart/CartResumeComponent.vue';
import CouponComponent from '../components/website/cart/CouponComponent.vue';
import CartAddItem  from '../components/website/cart/AddToCartComponent.vue';
import ProductCard from '../components/website/product/ProductDisplay.vue';
import ProductStoreProvider  from '../components/website/product/ProductStoreProvider.vue';
import OrderList  from '../components/website/Order/OrderList.vue';
import Wishlist from '../components/website/wishlist/TheWishlist.vue';
import TheNewsletter from '../components/website/newsletter/TheNewsletter.vue';
import TheShippingMethod from '../components/website/cart/TheShippingMethod.vue';
import Catalogue from '../components/website/Catalogue/TheIndex.vue';

// init  app
const app = createApp({
	components: {
		BasePassword,
		ShoppingCart,
		CartResume,
		CartAddItem,
		CouponComponent,
		ProductCard,
		OrderList,
		Wishlist,
		ProductStoreProvider,
		TheNewsletter,
		TheShippingMethod,
		Catalogue
	}
});

app.use(i18n);
app.mount('#app');

const checkoutSummary = document.getElementById('checkoutSummary');
if (checkoutSummary) {
	const desktop = window.matchMedia('(min-width: 48rem)');
	const heading = checkoutSummary.querySelector('summary');
	const syncCheckoutSummary = () => {
		checkoutSummary.open = desktop.matches;
		heading.tabIndex = desktop.matches ? -1 : 0;
	};

	syncCheckoutSummary();
	desktop.addEventListener('change', syncCheckoutSummary);
	heading.addEventListener('click', event => {
		if (desktop.matches) event.preventDefault();
	});
}
