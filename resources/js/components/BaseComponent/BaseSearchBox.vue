<template>
  <div class="position-relative">
    <div
      class="input-group input-group-gray input-group-rounded input-group-border-lg bg-white"
    >
      <div>
        <span
          id="search-input"
          class="input-group-text"
        >
          <i class="fas fa-search fa-lg text-primary" />
        </span>
      </div>
      <input
        v-model="searchTerm"
        type="text"
        class="form-control search-input"
        :placeholder="placeholder"
        :aria-label="placeholder"
        aria-describedby="search-input"
        @blur="resetSearchInput"
        @input="searchTermHasBeenUpdated"
      >
    </div>
  </div>
</template>
<script>
export default {
	props: {
		label: {
			type: String,
			default: 'Search',
		},
		eventEmit: {
			type: String,
			required: true,
		},
	},
	data() {
		return {
			searchTerm: '',
		};
	},
	computed: {
		placeholder() {
			return this.$t(this.label);
		},
	},
	mounted() {
		this.$nextTick(function () {
			// Event Listeners.
			window.$eventHub.$on(
				'machine-parameters-search-select-update',
				this.resetSearchInput
			);
		});
	},
	methods: {
		/**
     * This method is used to emit the search term update.
     */
		searchTermHasBeenUpdated: _.debounce(function () {
			window.$eventHub.$emit(this.eventEmit, {
				type: 'input',
				term: this.searchTerm,
			});
		}, 100),

		/**
     * This method is used to reset the search input.
     */
		resetSearchInput() {
			this.searchTerm = '';
		},
	},
};
</script>
