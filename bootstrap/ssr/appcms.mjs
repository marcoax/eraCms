import { createApp } from "vue/dist/vue.esm-bundler.js";
import { H as HTTP, _ as _export_sfc, d as currencyFormatter, u as useFetch, n as notifier, A as AlertComponent, e as apiNotifier } from "./assets/use-currency-formatter-api.37a44ce0.mjs";
import { useSSRContext, resolveComponent, mergeProps, reactive, computed, withCtx, createTextVNode, ref, watch, createVNode, toDisplayString, inject, onMounted, unref, provide } from "vue";
import { ssrRenderAttrs, ssrRenderList, ssrRenderComponent, ssrRenderAttr, ssrRenderClass, ssrInterpolate, ssrRenderSlot, ssrIncludeBooleanAttr, ssrLooseContain, ssrRenderStyle } from "vue/server-renderer";
import { createI18n } from "vue-i18n";
import mitt from "mitt";
import "axios";
const helper = {
  data: () => ({
    path: ""
  }),
  methods: {
    urlHandler(page) {
      if (!page) {
        let query = location.search.match(/page=(\d+)/);
        page = query ? query[1] : 1;
      }
      if (location.href.indexOf("tag") > -1) {
        let tag = this.getTag();
        this.path = `/news/tags/${tag}`;
      } else
        this.path = `/news`;
      if (page > 1) {
        this.path += `?page=${page}`;
      }
      return this.path;
    },
    getCurrentModel() {
      let parsedUrl = window.location.pathname.split(/[//]+/);
      this.path = parsedUrl.pop();
      return isNaN(this.path) ? this.path : parsedUrl.pop();
    }
  }
};
const _sfc_main$B = {
  mixins: [helper],
  template: require("../admin/template/side-bar-item.html"),
  props: ["item", "currentSection"],
  created() {
    this.setOpen();
  },
  data() {
    return {
      open: false
    };
  },
  mounted() {
  },
  methods: {
    fetchData: function() {
      let self2 = this;
      return HTTP.get(this.url()).then(this.refresh).catch((e) => {
        self2.errors.push(e);
        self2.showMessage(e.message, self2.ERROR_CLASS);
      });
    },
    url() {
      return window._ADMIN_SERVER_PATH + "/api/nav-bar";
    },
    refresh({ data }) {
      this.items = data.data;
    },
    setOpen() {
      let open = false;
      let section = this.currentSection;
      this.item.submenu.forEach(function(item) {
        if (item.section === section)
          open = true;
      });
      this.open = open;
    }
  }
};
const _sfc_setup$B = _sfc_main$B.setup;
_sfc_main$B.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/SideBarItems.vue");
  return _sfc_setup$B ? _sfc_setup$B(props, ctx) : void 0;
};
const _sfc_main$A = {
  components: {
    SideBarItems: _sfc_main$B
  },
  mixins: [helper],
  data() {
    return {
      items: null,
      currentSection: null
    };
  },
  created() {
    this.fetchData();
    this.currentSection = this.getCurrentModel();
  },
  mounted() {
  },
  methods: {
    fetchData: function() {
      var self2 = this;
      return HTTP.get(this.url()).then(this.refresh).catch((e) => {
        self2.errors.push(e);
        self2.showMessage(e.message, self2.ERROR_CLASS);
      });
    },
    url() {
      return window._ADMIN_SERVER_PATH + "/api/nav-bar";
    },
    refresh({ data }) {
      this.items = data.data;
    },
    vai(data) {
      alert(data);
    }
  }
};
function _sfc_ssrRender$u(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_side_bar_items = resolveComponent("side-bar-items");
  _push(`<span${ssrRenderAttrs(_attrs)}><!--[-->`);
  ssrRenderList($data.items, (item, index) => {
    _push(ssrRenderComponent(_component_side_bar_items, {
      key: index,
      "current-section": $data.currentSection,
      item
    }, null, _parent));
  });
  _push(`<!--]--></span>`);
}
const _sfc_setup$A = _sfc_main$A.setup;
_sfc_main$A.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/SideBar.vue");
  return _sfc_setup$A ? _sfc_setup$A(props, ctx) : void 0;
};
const SideBarComponent = /* @__PURE__ */ _export_sfc(_sfc_main$A, [["ssrRender", _sfc_ssrRender$u]]);
const counterChars = {
  data() {
    return {
      remainingCount: 0,
      hasError: false
    };
  },
  props: ["name", "input_text", "maxCount"],
  methods: {
    countdown: function(e) {
      this.remainingCount = this.maxCount - this.message.length;
      this.hasError = this.remainingCount < 0;
    },
    clearInput: function() {
      this.message = "";
      this.countdown();
    }
  },
  computed: {
    classErrorObject: function() {
      return {
        "text-danger": this.hasError
      };
    }
  },
  watch: {
    message: function() {
      this.countdown();
    }
  }
};
const _sfc_main$z = {
  props: ["input-class"],
  methods: {
    resetInput(e) {
      this.$emit("reset", e.target.valueAsNumber);
    }
  }
};
function _sfc_ssrRender$t(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  _push(`<span${ssrRenderAttrs(mergeProps({
    class: ["ms-auto", { inputClass: _ctx.inputClass }],
    "data-bs-toggle": "tooltip",
    "data-placement": "left",
    title: "Clear"
  }, _attrs))}><i class="fas fa-eraser"></i></span>`);
}
const _sfc_setup$z = _sfc_main$z.setup;
_sfc_main$z.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/partial/ClearInputBtnComponent.vue");
  return _sfc_setup$z ? _sfc_setup$z(props, ctx) : void 0;
};
const clearBtn = /* @__PURE__ */ _export_sfc(_sfc_main$z, [["ssrRender", _sfc_ssrRender$t]]);
const _sfc_main$y = {
  components: { clearBtn },
  mixins: [counterChars],
  data() {
    return {
      message: ""
    };
  },
  mounted() {
    this.message = this.input_text;
    this.countdown();
  }
};
function _sfc_ssrRender$s(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_clear_btn = resolveComponent("clear-btn");
  _push(`<div${ssrRenderAttrs(_attrs)}><div class="input-group mb-3"><input${ssrRenderAttr("value", $data.message)} type="text" class="form-control"${ssrRenderAttr("name", _ctx.name)}><span class="${ssrRenderClass([_ctx.classErrorObject, "input-group-text"])}">${ssrInterpolate(_ctx.remainingCount)}</span>`);
  _push(ssrRenderComponent(_component_clear_btn, {
    class: "input-group-text",
    onReset: _ctx.clearInput
  }, null, _parent));
  _push(`</div>`);
  if (_ctx.hasError) {
    _push(`<div class="${ssrRenderClass([_ctx.classErrorObject, "float-left"])}"> Max length exceeded </div>`);
  } else {
    _push(`<!---->`);
  }
  _push(`</div>`);
}
const _sfc_setup$y = _sfc_main$y.setup;
_sfc_main$y.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/SeoInputComponent.vue");
  return _sfc_setup$y ? _sfc_setup$y(props, ctx) : void 0;
};
const SeoInputComponent = /* @__PURE__ */ _export_sfc(_sfc_main$y, [["ssrRender", _sfc_ssrRender$s]]);
const _sfc_main$x = {
  components: { clearBtn },
  mixins: [counterChars],
  data() {
    return {
      message: ""
    };
  },
  mounted() {
    this.message = this.input_text;
    this.countdown();
  }
};
function _sfc_ssrRender$r(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_clear_btn = resolveComponent("clear-btn");
  _push(`<div${ssrRenderAttrs(_attrs)}><span id="basic-addon2" class="input-group-text"> Max Chars: ${ssrInterpolate(_ctx.maxCount)} - <span class="${ssrRenderClass([_ctx.classErrorObject, "mx-1 inline-block"])}"> Left: ${ssrInterpolate(_ctx.remainingCount)}</span>`);
  if (_ctx.hasError) {
    _push(`<span class="${ssrRenderClass(_ctx.classErrorObject)}"> (Max length exceeded) </span>`);
  } else {
    _push(`<!---->`);
  }
  _push(ssrRenderComponent(_component_clear_btn, { onReset: _ctx.clearInput }, null, _parent));
  _push(`</span><textarea class="form-control"${ssrRenderAttr("name", _ctx.name)} rows="8">${ssrInterpolate($data.message)}</textarea></div>`);
}
const _sfc_setup$x = _sfc_main$x.setup;
_sfc_main$x.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/SeoTextComponent.vue");
  return _sfc_setup$x ? _sfc_setup$x(props, ctx) : void 0;
};
const SeoTextComponent = /* @__PURE__ */ _export_sfc(_sfc_main$x, [["ssrRender", _sfc_ssrRender$r]]);
const _sfc_main$w = {
  props: ["item"],
  data() {
    return {
      show: false,
      activeClass: "btn-success"
    };
  },
  setup() {
    const { formatCurrency } = currencyFormatter();
    return {
      formatCurrency
    };
  }
};
function _sfc_ssrRender$q(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  _push(`<div${ssrRenderAttrs(mergeProps({ class: "col" }, _attrs))}><div class="${ssrRenderClass([$props.item.section, "card dashboard-card h-100"])}"><div class="card-body dashboard-card-body"><div class="dashboard-card-body-content"><a class="button"${ssrRenderAttr("href", $props.item.url)}${ssrRenderAttr("target", $props.item.target ? $props.item.target : null)}><i class="${ssrRenderClass($props.item.iconClass + " fa-fw fa-5x ")}"></i><h3>${ssrInterpolate($props.item.title)}</h3></a></div></div><div class="card-footer dashboard-card-footer d-flex justify-content-between"><div class="dashboard-card-footer-counter"><span class="${ssrRenderClass([$props.item.section, "badge rounded-pill bg-info"])}">${ssrInterpolate($props.item.pills)}</span></div><small class="text-capitalize">${ssrInterpolate($props.item.section)}</small>`);
  if ($props.item.footer_url !== "") {
    _push(`<div class="dashboard-card-footer-action"><a${ssrRenderAttr("href", $props.item.footer_url)}${ssrRenderAttr("target", $props.item.target ? $props.item.target : null)}><i class="${ssrRenderClass($props.item.footer_icon ? $props.item.footer_icon : "fas fa-plus-circle fa-lg")}"></i></a></div>`);
  } else if ($props.item.total !== "") {
    _push(`<div class="dashboard-card-footer-action"><span class="${ssrRenderClass([$props.item.section, "badge rounded-pill bg-info"])}">${ssrInterpolate($props.item.total)}</span></div>`);
  } else {
    _push(`<!---->`);
  }
  _push(`</div></div></div>`);
}
const _sfc_setup$w = _sfc_main$w.setup;
_sfc_main$w.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/Dashboard/DashboardButtonComponent.vue");
  return _sfc_setup$w ? _sfc_setup$w(props, ctx) : void 0;
};
const DashboardItem = /* @__PURE__ */ _export_sfc(_sfc_main$w, [["ssrRender", _sfc_ssrRender$q]]);
const _sfc_main$v = {
  inheritAttrs: false,
  props: {
    prepend: {
      type: String,
      default: ""
    },
    append: {
      type: String,
      default: ""
    },
    label: {
      type: String,
      default: ""
    },
    modelValue: {
      type: [String, Number],
      default: ""
    }
  },
  emits: ["update:modelValue"]
};
function _sfc_ssrRender$p(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  var _a, _b;
  _push(`<!--[-->`);
  if ($props.label) {
    _push(`<label${ssrRenderAttr("for", (_a = _ctx.$attrs.name) != null ? _a : "")} class="form-label">${ssrInterpolate($props.label)}</label>`);
  } else {
    _push(`<!---->`);
  }
  _push(`<div class="input-group">`);
  if ($props.append) {
    _push(`<span class="input-group-text"><i class="${ssrRenderClass($props.append)}"></i></span>`);
  } else {
    _push(`<!---->`);
  }
  _push(`<input${ssrRenderAttrs(mergeProps(_ctx.$attrs, {
    value: $props.modelValue,
    placeholder: (_b = _ctx.$attrs.placeholder) != null ? _b : "",
    class: "form-control"
  }))}>`);
  if ($props.prepend) {
    _push(`<span class="input-group-text"><i class="${ssrRenderClass($props.prepend)}"></i></span>`);
  } else {
    _push(`<!---->`);
  }
  _push(`</div><!--]-->`);
}
const _sfc_setup$v = _sfc_main$v.setup;
_sfc_main$v.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/BaseComponent/BaseInputGroup.vue");
  return _sfc_setup$v ? _sfc_setup$v(props, ctx) : void 0;
};
const BaseInputGroup = /* @__PURE__ */ _export_sfc(_sfc_main$v, [["ssrRender", _sfc_ssrRender$p]]);
const _sfc_main$u = {
  __name: "BaseSelect",
  __ssrInlineRender: true,
  props: {
    label: {
      type: String,
      required: false,
      default: ""
    },
    modelValue: {
      type: [Number, String]
    },
    emptyValue: {
      type: String,
      default: ""
    },
    options: {
      type: Array,
      required: true
    }
  },
  emits: ["update:modelValue"],
  setup(__props) {
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<!--[-->`);
      ssrRenderSlot(_ctx.$slots, "label", {}, null, _push, _parent);
      _push(`<select class="form-select" aria-label="Default select example"${ssrRenderAttr("value", __props.modelValue)}>`);
      if (__props.emptyValue) {
        _push(`<option disabled selected value="">${ssrInterpolate(__props.emptyValue)}</option>`);
      } else {
        _push(`<!---->`);
      }
      _push(`<!--[-->`);
      ssrRenderList(__props.options, (option, index) => {
        _push(`<option${ssrRenderAttr("value", option.id)}>${ssrInterpolate(option.label)}</option>`);
      });
      _push(`<!--]--></select><!--]-->`);
    };
  }
};
const _sfc_setup$u = _sfc_main$u.setup;
_sfc_main$u.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/BaseComponent/BaseSelect.vue");
  return _sfc_setup$u ? _sfc_setup$u(props, ctx) : void 0;
};
function useDashBoardSearchApi() {
  const { data: sections, error, loading } = useFetch(window._ADMIN_SERVER_PATH + "/api/sections");
  return {
    sections,
    error,
    loading
  };
}
const _sfc_main$t = {
  name: "DashBoardSearchComponent",
  components: { BaseInputGroup, BaseSelect: _sfc_main$u },
  props: {
    section: {
      type: String,
      default: ""
    },
    searchText: {
      type: String,
      default: ""
    }
  },
  setup() {
    const { sections, error, loading } = useDashBoardSearchApi();
    return { sections, error, loading };
  }
};
function _sfc_ssrRender$o(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_BaseSelect = resolveComponent("BaseSelect");
  const _component_BaseInputGroup = resolveComponent("BaseInputGroup");
  _push(`<!--[-->`);
  if ($setup.error) {
    _push(`<div>${ssrInterpolate($setup.error)}</div>`);
  } else {
    _push(`<div class="col">`);
    _push(ssrRenderComponent(_component_BaseSelect, {
      modelValue: $props.section,
      "onUpdate:modelValue": ($event) => $props.section = $event,
      options: $setup.sections,
      name: "section",
      label: _ctx.$t("admin.label.category"),
      empty_value: _ctx.$t("admin.dashboard.select_section"),
      onInput: ($event) => _ctx.$emit("update:section", $event.target.value)
    }, null, _parent));
    _push(`</div>`);
  }
  _push(`<div class="col">`);
  _push(ssrRenderComponent(_component_BaseInputGroup, {
    modelValue: $props.searchText,
    "onUpdate:modelValue": ($event) => $props.searchText = $event,
    label: _ctx.$t("admin.label.models"),
    type: "text",
    prepend: "fas fa-search",
    name: "searchText",
    "aria-placeholder": "",
    placeholder: _ctx.$t("admin.dashboard.filter_message"),
    onInput: ($event) => _ctx.$emit("update:searchText", $event.target.value)
  }, null, _parent));
  _push(`</div><!--]-->`);
}
const _sfc_setup$t = _sfc_main$t.setup;
_sfc_main$t.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/Dashboard/SearchBoxComponent.vue");
  return _sfc_setup$t ? _sfc_setup$t(props, ctx) : void 0;
};
const DashBoardSearch = /* @__PURE__ */ _export_sfc(_sfc_main$t, [["ssrRender", _sfc_ssrRender$o]]);
function useDashBoardApi() {
  const form = reactive({
    section: "",
    searchText: ""
  });
  const { data: items, error, loading } = useFetch(window._ADMIN_SERVER_PATH + "/api/dashboard");
  const dashBoardItems = computed(() => {
    if (items.value) {
      return items.value.filter(
        (item) => {
          return item.title.toLowerCase().includes(form.searchText.toLowerCase()) && item.section.toLowerCase().includes(form.section.toLowerCase());
        }
      );
    }
    return false;
  });
  return {
    dashBoardItems,
    error,
    loading,
    items,
    form
  };
}
const _sfc_main$s = {
  components: {
    DashboardItem,
    DashBoardSearch
  },
  setup() {
    const { dashBoardItems, form } = useDashBoardApi();
    return { form, dashBoardItems };
  }
};
function _sfc_ssrRender$n(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_DashBoardSearch = resolveComponent("DashBoardSearch");
  const _component_dashboard_item = resolveComponent("dashboard-item");
  _push(`<!--[--><div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-4 row-cols-xxl-5 gx-4 dashboard-search align-items-center">`);
  _push(ssrRenderComponent(_component_DashBoardSearch, {
    section: $setup.form.section,
    "onUpdate:section": ($event) => $setup.form.section = $event,
    searchText: $setup.form.searchText,
    "onUpdate:searchText": ($event) => $setup.form.searchText = $event
  }, null, _parent));
  _push(`</div><div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-4 row-cols-xxl-5 gx-4 dashboard-menu bg-light"><!--[-->`);
  ssrRenderList($setup.dashBoardItems, (item, index) => {
    _push(ssrRenderComponent(_component_dashboard_item, {
      key: index,
      item
    }, null, _parent));
  });
  _push(`<!--]--></div><!--]-->`);
}
const _sfc_setup$s = _sfc_main$s.setup;
_sfc_main$s.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/Dashboard/DashboardButtonsComponent.vue");
  return _sfc_setup$s ? _sfc_setup$s(props, ctx) : void 0;
};
const DashboardComponent = /* @__PURE__ */ _export_sfc(_sfc_main$s, [["ssrRender", _sfc_ssrRender$n]]);
const _sfc_main$r = {
  props: ["input-class"],
  methods: {
    copyInput(e) {
      this.$emit("copy", e.target);
    }
  }
};
function _sfc_ssrRender$m(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  _push(`<span${ssrRenderAttrs(mergeProps({
    class: ["ms-auto", { inputClass: _ctx.inputClass }],
    "data-bs-toggle": "tooltip",
    "data-placement": "left",
    title: "Copy content in to clipboard"
  }, _attrs))}><i class="fas fa-clipboard"></i></span>`);
}
const _sfc_setup$r = _sfc_main$r.setup;
_sfc_main$r.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/partial/CopyInputBtnComponent.vue");
  return _sfc_setup$r ? _sfc_setup$r(props, ctx) : void 0;
};
const copyBtn = /* @__PURE__ */ _export_sfc(_sfc_main$r, [["ssrRender", _sfc_ssrRender$m]]);
const _sfc_main$q = {
  components: { copyBtn },
  props: {
    name: String,
    input_text: String,
    readonly: {
      type: Boolean,
      default: false
    },
    btn_class: {
      type: String,
      default: "input-group-text"
    },
    id: {
      type: String,
      default: null
    },
    data_list_value: {
      type: String,
      default: null
    },
    data_list_name: {
      type: String,
      default: null
    }
  },
  data() {
    return {
      message: "",
      isReadonly: false
    };
  },
  mounted() {
    this.$nextTick(function() {
      if (this.readonly != "") {
        this.isReadonly = this.readonly;
      }
      this.message = this.input_text;
    });
  },
  methods: {
    copyInput: function() {
      let testingCodeToCopy = this.$refs.input;
      testingCodeToCopy.setAttribute("type", "text");
      testingCodeToCopy.select();
      let textCopied = testingCodeToCopy.value;
      try {
        let successful = document.execCommand("copy");
        let msg = successful ? "successful" : "unsuccessful";
        let alertMsg = `Text ${textCopied}  was copied  ${msg} `;
        $.notify(alertMsg, "success");
      } catch (err) {
        $.notify("Oops, unable to copy");
      }
      window.getSelection().removeAllRanges();
    }
  }
};
function _sfc_ssrRender$l(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_copy_btn = resolveComponent("copy-btn");
  _push(`<div${ssrRenderAttrs(_attrs)}><div class="input-group"><input${ssrRenderAttr("id", $props.id)}${ssrRenderAttr("value", $data.message)} type="text" onkeyup=""${ssrIncludeBooleanAttr($data.isReadonly) ? " readonly" : ""}${ssrRenderAttr("data-list-value", $props.data_list_value)}${ssrRenderAttr("data-list-name", $props.data_list_name)} class="form-control"${ssrRenderAttr("name", $props.name)}>`);
  _push(ssrRenderComponent(_component_copy_btn, {
    class: [$props.btn_class, "btn-gray input-group-text"],
    onCopy: $options.copyInput
  }, null, _parent));
  _push(`</div></div>`);
}
const _sfc_setup$q = _sfc_main$q.setup;
_sfc_main$q.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/CopyableInputComponent.vue");
  return _sfc_setup$q ? _sfc_setup$q(props, ctx) : void 0;
};
const CopyableInputComponent = /* @__PURE__ */ _export_sfc(_sfc_main$q, [["ssrRender", _sfc_ssrRender$l]]);
const _sfc_main$p = {
  components: { clearBtn },
  mixins: [helper],
  props: ["name", "input_text", "data"],
  data() {
    return {
      message: "",
      label: "Genera"
    };
  },
  mounted() {
    this.message = this.input_text;
    this.label = this.data.label != void 0 ? this.data.label : this.label;
  },
  methods: {
    updateInput: function() {
      var self2 = this;
      return HTTP.post(this.url(), {
        value: this.message,
        data: this.data
      }).then(this.refresh).catch((e) => {
        self2.errors.push(e);
        self2.showMessage(e.message, self2.ERROR_CLASS);
      });
    },
    clearInput: function() {
      this.message = "";
    },
    url() {
      return window._ADMIN_SERVER_PATH + "/api/services/generator";
    },
    refresh({ data }) {
      this.message = data.data;
    }
  }
};
function _sfc_ssrRender$k(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_clear_btn = resolveComponent("clear-btn");
  _push(`<div${ssrRenderAttrs(mergeProps({ class: "input-group mb-3" }, _attrs))}><input${ssrRenderAttr("value", $data.message)} type="text" onkeyup="" class="form-control"${ssrRenderAttr("name", $props.name)}><span class="input-group-text" data-bs-toggle="tooltip" data-placement="left"${ssrRenderAttr("title", $data.label)}><i class="fas fa-cogs"></i></span>`);
  _push(ssrRenderComponent(_component_clear_btn, {
    class: "input-group-text",
    onReset: $options.clearInput
  }, null, _parent));
  _push(`</div>`);
}
const _sfc_setup$p = _sfc_main$p.setup;
_sfc_main$p.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/GeneratorInputComponent.vue");
  return _sfc_setup$p ? _sfc_setup$p(props, ctx) : void 0;
};
const GeneratorInputComponent = /* @__PURE__ */ _export_sfc(_sfc_main$p, [["ssrRender", _sfc_ssrRender$k]]);
const _sfc_main$o = {
  components: { clearBtn },
  props: ["name", "input_text"],
  data() {
    return {
      message: ""
    };
  },
  mounted() {
    this.message = this.input_text;
  },
  methods: {
    clearInput: function() {
      this.message = "";
    }
  }
};
function _sfc_ssrRender$j(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_clear_btn = resolveComponent("clear-btn");
  _push(`<div${ssrRenderAttrs(_attrs)}><div class="input-group mb-3"><input${ssrRenderAttr("value", $data.message)} type="text" onkeyup="" class="form-control"${ssrRenderAttr("name", $props.name)}>`);
  _push(ssrRenderComponent(_component_clear_btn, {
    class: "input-group-text",
    onReset: $options.clearInput
  }, null, _parent));
  _push(`</div></div>`);
}
const _sfc_setup$o = _sfc_main$o.setup;
_sfc_main$o.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/ClearableInputComponent.vue");
  return _sfc_setup$o ? _sfc_setup$o(props, ctx) : void 0;
};
const ClearableInputComponent = /* @__PURE__ */ _export_sfc(_sfc_main$o, [["ssrRender", _sfc_ssrRender$j]]);
const _sfc_main$n = {
  props: ["item", "field"],
  methods: {
    resetSelectAll() {
      this.$emit("reset");
    }
  }
};
function _sfc_ssrRender$i(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  _push(`<div${ssrRenderAttrs(mergeProps({ class: "col-xs-12 col-sm-6 col-lg-4" }, _attrs))}><input${ssrIncludeBooleanAttr(Array.isArray($props.item.active) ? ssrLooseContain($props.item.active, $props.item.id) : $props.item.active) ? " checked" : ""}${ssrRenderAttr("value", $props.item.id)}${ssrRenderAttr("name", $props.field + "[]")} type="checkbox"> ${ssrInterpolate($props.item.title)}</div>`);
}
const _sfc_setup$n = _sfc_main$n.setup;
_sfc_main$n.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/CheckBoxesGrid/CheckBoxInputComponent.vue");
  return _sfc_setup$n ? _sfc_setup$n(props, ctx) : void 0;
};
const checkBoxItems = /* @__PURE__ */ _export_sfc(_sfc_main$n, [["ssrRender", _sfc_ssrRender$i]]);
const _sfc_main$m = {
  props: ["status"],
  methods: {
    action() {
      this.$emit("action", this.status);
    }
  }
};
function _sfc_ssrRender$h(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  _push(`<a${ssrRenderAttrs(mergeProps({
    class: "dropdown-item",
    href: "#"
  }, _attrs))}>`);
  ssrRenderSlot(_ctx.$slots, "default", {}, () => {
    _push(`Select Item`);
  }, _push, _parent);
  _push(`</a>`);
}
const _sfc_setup$m = _sfc_main$m.setup;
_sfc_main$m.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/CheckBoxesGrid/DropDownItemComponent.vue");
  return _sfc_setup$m ? _sfc_setup$m(props, ctx) : void 0;
};
const dropDownItem = /* @__PURE__ */ _export_sfc(_sfc_main$m, [["ssrRender", _sfc_ssrRender$h]]);
const _sfc_main$l = {
  components: { dropDownItem },
  props: ["allSelected"],
  methods: {
    setStatus() {
      this.actionSelect(this.allSelected);
    },
    actionSelect(status) {
      this.$emit("actionForParent", status);
    }
  }
};
function _sfc_ssrRender$g(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_drop_down_item = resolveComponent("drop-down-item");
  _push(`<div${ssrRenderAttrs(mergeProps({ class: "btn-group mb-2" }, _attrs))}><button type="button" class="btn btn-info">`);
  ssrRenderSlot(_ctx.$slots, "label", {}, null, _push, _parent);
  _push(`<input${ssrIncludeBooleanAttr(Array.isArray($props.allSelected) ? ssrLooseContain($props.allSelected, null) : $props.allSelected) ? " checked" : ""} type="checkbox" class="checkbox-inline"></button><button type="button" class="btn btn-info dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><span class="sr-only">Toggle</span></button><div class="dropdown-menu dropdown-menu-right">`);
  _push(ssrRenderComponent(_component_drop_down_item, {
    status: true,
    onAction: $options.actionSelect
  }, {
    default: withCtx((_, _push2, _parent2, _scopeId) => {
      if (_push2) {
        _push2(` Select All `);
      } else {
        return [
          createTextVNode(" Select All ")
        ];
      }
    }),
    _: 1
  }, _parent));
  _push(ssrRenderComponent(_component_drop_down_item, {
    status: false,
    onAction: $options.actionSelect
  }, {
    default: withCtx((_, _push2, _parent2, _scopeId) => {
      if (_push2) {
        _push2(` Deselect All `);
      } else {
        return [
          createTextVNode(" Deselect All ")
        ];
      }
    }),
    _: 1
  }, _parent));
  _push(`</div></div>`);
}
const _sfc_setup$l = _sfc_main$l.setup;
_sfc_main$l.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/CheckBoxesGrid/SelectAllButtonComponent.vue");
  return _sfc_setup$l ? _sfc_setup$l(props, ctx) : void 0;
};
const selectAllBtn = /* @__PURE__ */ _export_sfc(_sfc_main$l, [["ssrRender", _sfc_ssrRender$g]]);
const _sfc_main$k = {
  components: { checkBoxItems, selectAllBtn },
  props: ["data", "field", "value"],
  data() {
    return {
      items: {},
      selectedItems: [],
      allSelected: false
    };
  },
  mounted() {
    this.selectedItems = this.value;
    this.initSelected();
  },
  methods: {
    selectAll: function() {
      for (let item in this.items) {
        this.items[item].active = this.allSelected;
      }
    },
    initSelected() {
      let selectedItems = this.value;
      this.items = this.data.map(function(item) {
        item.active = selectedItems.includes(item.id);
        return item;
      });
    },
    select: function() {
      this.allSelected = false;
    },
    actionSelect: function(status) {
      this.allSelected = status;
      this.selectAll();
    }
  }
};
function _sfc_ssrRender$f(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_select_all_btn = resolveComponent("select-all-btn");
  const _component_check_box_items = resolveComponent("check-box-items");
  _push(`<div${ssrRenderAttrs(mergeProps({ class: "col-xs-12 bg-light p-3 border rounded" }, _attrs))}>`);
  _push(ssrRenderComponent(_component_select_all_btn, {
    "all-selected": $data.allSelected,
    onActionForParent: $options.actionSelect
  }, {
    label: withCtx((_, _push2, _parent2, _scopeId) => {
      if (_push2) {
        _push2(` Select `);
      } else {
        return [
          createTextVNode(" Select ")
        ];
      }
    }),
    _: 1
  }, _parent));
  _push(`<div class="row"><!--[-->`);
  ssrRenderList($data.items, (item, index) => {
    _push(ssrRenderComponent(_component_check_box_items, {
      key: index,
      item,
      field: $props.field,
      onReset: $options.select
    }, null, _parent));
  });
  _push(`<!--]--></div></div>`);
}
const _sfc_setup$k = _sfc_main$k.setup;
_sfc_main$k.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/CheckBoxesGrid/CheckGridComponent.vue");
  return _sfc_setup$k ? _sfc_setup$k(props, ctx) : void 0;
};
const CheckboxGridComponent = /* @__PURE__ */ _export_sfc(_sfc_main$k, [["ssrRender", _sfc_ssrRender$f]]);
const fileManagerSupport = {
  mixins: [notifier],
  data() {
    return {
      params: {},
      current_item: null,
      searchText: "",
      loading: true
    };
  },
  methods: {
    fetchData: function() {
      let self2 = this;
      let url = this.current_item ? this.fetchDataUrl() + "/" + this.current_item : this.fetchDataUrl();
      let params = this.parameterBag();
      return HTTP.get(url, { params }).then(this.refresh).then(function() {
        self2.loading = false;
      }).catch((error) => {
        self2.isLoading = false;
        self2.notifyError(error);
      });
    },
    fetchDataUrl() {
      return urlAjaxHandlerCms + "file-manager/grid";
    },
    parameterBag() {
      return Object.entries(this.params).reduce((a, [k, v]) => v == "" ? a : (a[k] = v, a), {});
    },
    updateSidebar(id) {
      let self2 = this;
      this.isLoading = true;
      HTTP.get(urlAjaxHandlerCms + "file-manager/edit/" + id).then((response) => {
        self2.isLoading = false;
        this.updateData(response);
      }).catch((error) => {
        self2.isLoading = false;
        console.log(error);
      });
    },
    saveMediaData(form) {
      let target = form.attr("action");
      let self2 = this;
      HTTP.post(target, form.serialize()).then(function({ data }) {
        self2.notify(data.msg, "success");
      }).catch(function() {
        this.notifyError("Error");
      }).finally(() => emitterHub.emit("FILE_MANAGER_LOAD_LIST"));
    },
    deleteItem(id) {
      let self2 = this;
      HTTP.get(urlAjaxHandlerCms + "file-manager/delete/" + id).then(({ data }) => {
        self2.isLoading = false;
        self2.notify(data.msg, "success");
      }).catch((error) => {
        self2.isLoading = false;
        self2.notifyError(error.response.data.msg, "error");
        console.log(error.response);
      }).finally(() => self2.removeMedia(id));
    },
    removeMedia(id) {
      let index = this.items.findIndex((x) => x.id == id);
      if (this.selected_item == id)
        this.set_selected(null);
      this.items.splice(index, 1);
    }
  }
};
const _sfc_main$j = {
  name: "CoverComponent",
  data() {
    return {
      "media_icon": ["pdf", "zip"]
    };
  },
  props: {
    icon: {
      type: String
    }
  },
  computed: {
    getIcon() {
      if (this.icon == "pdf")
        return `fas fa-file-pdf`;
      if (this.icon == "zip")
        return `fas fa-file-archive`;
      return `fas fa-file`;
    }
  }
};
function _sfc_ssrRender$e(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  _push(`<i${ssrRenderAttrs(mergeProps({
    class: ["fa-5x", $options.getIcon],
    "aria-hidden": "true"
  }, _attrs))}></i>`);
}
const _sfc_setup$j = _sfc_main$j.setup;
_sfc_main$j.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/Filemanager/CoverComponent.vue");
  return _sfc_setup$j ? _sfc_setup$j(props, ctx) : void 0;
};
const CoverIcon = /* @__PURE__ */ _export_sfc(_sfc_main$j, [["ssrRender", _sfc_ssrRender$e]]);
const _sfc_main$i = {
  name: "MediaItem",
  components: {
    CoverIcon
  },
  props: {
    media: {
      type: Object,
      required: true
    },
    eventName: {
      type: String
    }
  },
  methods: {
    updateItem(id) {
      emitterHub.emit(this.eventName, id);
      emitterHub.emit("FILE_MANAGER_UPDATE_SIDE_BAR", id);
    },
    deleteItem(id) {
      let self2 = this;
      bootbox.setLocale(window._LANG);
      bootbox.confirm({
        message: this.$t("admin.file_manager.delete_media_message", { msg: `<b>${this.media.title}</b>` }),
        title: this.$t("admin.file_manager.delete_media"),
        buttons: {
          confirm: {
            label: this.$t("website.btn_yes"),
            className: "btn-success "
          },
          cancel: {
            label: this.$t("website.btn_no"),
            className: "btn-accent "
          }
        },
        callback: function(result) {
          if (result) {
            self2.$emit("deleteMedia", id);
          }
        }
      });
    }
  }
};
function _sfc_ssrRender$d(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_cover_icon = resolveComponent("cover-icon");
  _push(`<div${ssrRenderAttrs(mergeProps({ class: "thumbnail-item" }, _attrs))}>`);
  if ($props.media.media_type == "images") {
    _push(`<img${ssrRenderAttr("src", $props.media.cover_image)}${ssrRenderAttr("title", $props.media.title)}>`);
  } else {
    _push(ssrRenderComponent(_component_cover_icon, {
      icon: $props.media.icon
    }, null, _parent));
  }
  _push(`<div class="thumbnail-caption">${ssrInterpolate($props.media.title)}</div><div class="action absolute"><i class="fas fa-trash"></i></div></div>`);
}
const _sfc_setup$i = _sfc_main$i.setup;
_sfc_main$i.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/Filemanager/MediaItem.vue");
  return _sfc_setup$i ? _sfc_setup$i(props, ctx) : void 0;
};
const MediaItem = /* @__PURE__ */ _export_sfc(_sfc_main$i, [["ssrRender", _sfc_ssrRender$d]]);
const _sfc_main$h = {
  name: "SearchBoxComponent",
  components: { BaseInputGroup },
  setup(props, { emit }) {
    const searchText = ref(null);
    watch(searchText, (newFilter, oldFilter) => {
      emit("update-search", newFilter);
    });
    return { searchText };
  }
};
function _sfc_ssrRender$c(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_BaseInputGroup = resolveComponent("BaseInputGroup");
  _push(`<div${ssrRenderAttrs(mergeProps({ class: "search-box" }, _attrs))}>`);
  _push(ssrRenderComponent(_component_BaseInputGroup, {
    id: "search-text",
    modelValue: $setup.searchText,
    "onUpdate:modelValue": ($event) => $setup.searchText = $event,
    type: "text",
    append: "fas fa-search",
    name: "searchText",
    placeholder: _ctx.$t("admin.file_manager.filter_message"),
    "aria-label": _ctx.$t("admin.file_manager.filter_message"),
    onInput: ($event) => _ctx.$emit("update:searchText", $event.target.value)
  }, null, _parent));
  _push(`</div>`);
}
const _sfc_setup$h = _sfc_main$h.setup;
_sfc_main$h.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/Filemanager/SearchBoxComponent.vue");
  return _sfc_setup$h ? _sfc_setup$h(props, ctx) : void 0;
};
const SearchBox = /* @__PURE__ */ _export_sfc(_sfc_main$h, [["ssrRender", _sfc_ssrRender$c]]);
const _sfc_main$g = {};
function _sfc_ssrRender$b(_ctx, _push, _parent, _attrs) {
  _push(`<div${ssrRenderAttrs(mergeProps({ class: "d-flex justify-content-center" }, _attrs))}><div class="spinner-border" role="status"><span class="sr-only">Loading...</span></div></div>`);
}
const _sfc_setup$g = _sfc_main$g.setup;
_sfc_main$g.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/BaseComponent/LoaderComponent.vue");
  return _sfc_setup$g ? _sfc_setup$g(props, ctx) : void 0;
};
const Loader = /* @__PURE__ */ _export_sfc(_sfc_main$g, [["ssrRender", _sfc_ssrRender$b]]);
const _sfc_main$f = {
  name: "MediaEditComponent",
  components: {
    Loader
  },
  mixins: [fileManagerSupport],
  data() {
    return {
      isLoading: false,
      formContent: ""
    };
  },
  mounted() {
    emitterHub.on("FILE_MANAGER_UPDATE_SIDE_BAR", (id) => {
      if (id === null) {
        this.formContent = "";
      } else
        this.updateSidebar(id);
    });
    let self2 = this;
    $(document).on("submit", "#filemanager-edit-form", function(e) {
      e.preventDefault();
      let form = $(this);
      self2.saveMediaData(form);
    });
  },
  beforeUnmount() {
    emitterHub.off(["FILE_MANAGER_UPDATE_SIDE_BAR"]);
  },
  methods: {
    updateData({ data }) {
      this.formContent = data;
    }
  }
};
function _sfc_ssrRender$a(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_loader = resolveComponent("loader");
  _push(`<div${ssrRenderAttrs(mergeProps({
    id: "sidebar-content",
    ref: "modalEditComponent",
    class: "col-md-4 col-12"
  }, _attrs))}>`);
  if ($data.isLoading) {
    _push(ssrRenderComponent(_component_loader, null, null, _parent));
  } else {
    _push(`<div>${$data.formContent}</div>`);
  }
  _push(`</div>`);
}
const _sfc_setup$f = _sfc_main$f.setup;
_sfc_main$f.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/Filemanager/MediaEditComponent.vue");
  return _sfc_setup$f ? _sfc_setup$f(props, ctx) : void 0;
};
const MediaEdit = /* @__PURE__ */ _export_sfc(_sfc_main$f, [["ssrRender", _sfc_ssrRender$a]]);
const _sfc_main$e = {
  name: "FileManagerGrid",
  components: {
    MediaItem,
    MediaEdit,
    SearchBox,
    Loader,
    AlertComponent
  },
  mixins: [helper, fileManagerSupport],
  data() {
    return {
      items: [],
      selected_item: null,
      current_item: null,
      searchText: "",
      loading: true,
      collection: ""
    };
  },
  computed: {
    itemList() {
      return this.items.filter(
        (item) => {
          return item.title.toLowerCase().includes(this.searchText.toLowerCase()) || item.media_type.toLowerCase().includes(this.searchText.toLowerCase()) || item.file_ext.toLowerCase().includes(this.searchText.toLowerCase()) || item.category.toLowerCase().includes(this.searchText.toLowerCase());
        }
      );
    }
  },
  mounted() {
    emitterHub.on("FILE_MANAGER_INIT", (current_item, params) => {
      this.params = { ...params };
      this.current_item = current_item;
      this.set_selected(current_item);
      this.searchText = "";
    });
    emitterHub.on("FILE_MANAGER_LOAD_LIST", () => {
      this.fetchData();
    });
    emitterHub.on("FILE_MANAGER_SELECT_ITEM", (id) => {
      this.set_selected(id);
    });
    emitterHub.on("FILE_MANAGER_RESET", () => {
      this.set_selected(null);
    });
  },
  methods: {
    refresh({ data }) {
      this.items = data.data;
    },
    set_selected(id) {
      this.selected_item = id;
      this.$root.$refs.fileInputValue.value = id;
      if (this.selected_item == null) {
        emitterHub.emit("FILE_MANAGER_UPDATE_SIDE_BAR", null);
      }
    },
    updateSearchFilter(value) {
      this.searchText = value;
    }
  }
};
function _sfc_ssrRender$9(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_search_box = resolveComponent("search-box");
  const _component_loader = resolveComponent("loader");
  const _component_media_item = resolveComponent("media-item");
  const _component_alert_component = resolveComponent("alert-component");
  const _component_media_edit = resolveComponent("media-edit");
  _push(`<div${ssrRenderAttrs(mergeProps({ class: "row" }, _attrs))}><div class="tab-images-gallery col-md-8 col-12 px-3">`);
  _push(ssrRenderComponent(_component_search_box, { onUpdateSearch: $options.updateSearchFilter }, null, _parent));
  _push(`<div class="row filemanager-list d-grid-lg gy-3">`);
  if ($data.loading) {
    _push(ssrRenderComponent(_component_loader, { "is-loading": $data.loading }, null, _parent));
  } else if ($data.items.length) {
    _push(`<!--[-->`);
    ssrRenderList($options.itemList, (item) => {
      _push(`<div class="col-6 col-xl-2 col-lg-3 col-md-3">`);
      _push(ssrRenderComponent(_component_media_item, {
        key: "media_item_" + item.id,
        class: { active: $data.selected_item == item.id },
        media: item,
        "event-name": "FILE_MANAGER_SELECT_ITEM",
        onDeleteMedia: _ctx.deleteItem
      }, null, _parent));
      _push(`</div>`);
    });
    _push(`<!--]-->`);
  } else {
    _push(ssrRenderComponent(_component_alert_component, { class: "text-center d-flex align-items-top" }, {
      content: withCtx((_, _push2, _parent2, _scopeId) => {
        if (_push2) {
          _push2(`<h3${_scopeId}>${ssrInterpolate(_ctx.$t("admin.file_manager.empty"))}</h3>`);
        } else {
          return [
            createVNode("h3", null, toDisplayString(_ctx.$t("admin.file_manager.empty")), 1)
          ];
        }
      }),
      _: 1
    }, _parent));
  }
  _push(`</div></div>`);
  _push(ssrRenderComponent(_component_media_edit, null, null, _parent));
  _push(`</div>`);
}
const _sfc_setup$e = _sfc_main$e.setup;
_sfc_main$e.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/Filemanager/IndexComponent.vue");
  return _sfc_setup$e ? _sfc_setup$e(props, ctx) : void 0;
};
const FileManagerGridComponent = /* @__PURE__ */ _export_sfc(_sfc_main$e, [["ssrRender", _sfc_ssrRender$9]]);
const _sfc_main$d = {
  name: "ProductAttributeItem",
  props: {
    keyName: {
      type: String,
      required: true
    },
    item: {
      type: Object
    },
    value: {
      type: [Boolean, String],
      required: true
    },
    eventEmit: {
      type: String,
      required: true
    },
    cssClass: {
      type: String
    }
  },
  data() {
    return {
      checked: false,
      isChanged: false
    };
  },
  methods: {
    updateCheckbox() {
      this.isChanged = true;
      let data = { "item": this.item, "checked": this.checked };
      emitterHub.emit(this.eventEmit, data);
    },
    unsetValue(attribute, value) {
      if (attribute == "all") {
        this.checked = value;
      } else if (attribute.id === this.item.id)
        this.checked = value;
    }
  },
  watch: {
    value: function(value) {
      this.checked = value;
    }
  },
  mounted() {
    this.$nextTick(function() {
      this.checked = this.value;
    });
    emitterHub.on("unset-attribute", this.unsetValue);
  }
};
function _sfc_ssrRender$8(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  _push(`<div${ssrRenderAttrs(mergeProps({ class: "form-check attribute-item" }, _attrs))}><input${ssrRenderAttr("id", "checkbox-" + $props.keyName)}${ssrIncludeBooleanAttr(Array.isArray($data.checked) ? ssrLooseContain($data.checked, null) : $data.checked) ? " checked" : ""} type="checkbox" class="form-check-input"><label class="attribute-label form-check-label"${ssrRenderAttr("for", "checkbox-" + $props.keyName)}>`);
  if ($props.item.color) {
    _push(`<span class="pretty-checkbox" style="${ssrRenderStyle("background-color:" + $props.item.color)}"></span>`);
  } else {
    _push(`<!---->`);
  }
  _push(` ${ssrInterpolate($props.item.name)}</label></div>`);
}
const _sfc_setup$d = _sfc_main$d.setup;
_sfc_main$d.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/Attribute/ProductAttributeItem.vue");
  return _sfc_setup$d ? _sfc_setup$d(props, ctx) : void 0;
};
const ProductAttributeItem = /* @__PURE__ */ _export_sfc(_sfc_main$d, [["ssrRender", _sfc_ssrRender$8]]);
const _sfc_main$c = {
  name: "ProductAttributeGroupItem",
  components: {
    ProductAttributeItem
  },
  props: {
    group: {
      type: Object
    }
  },
  methods: {
    hasAttributes() {
      var _a;
      return ((_a = this.group.attributes) == null ? void 0 : _a.length) > 0 ? true : false;
    },
    mapItem(item) {
      item.group = this.group.name;
      return item;
    }
  }
};
function _sfc_ssrRender$7(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_product_attribute_item = resolveComponent("product-attribute-item");
  if ($options.hasAttributes()) {
    _push(`<div${ssrRenderAttrs(mergeProps({ class: "attribute-group-selection" }, _attrs))}><a class="attribute-group-selection-header collapsed" data-bs-toggle="collapse"${ssrRenderAttr("href", "#attribute-group-" + $props.group.id)} aria-expanded="true">${ssrInterpolate($props.group.name)}</a><div${ssrRenderAttr("id", "attribute-group-" + $props.group.id)} class="attribute-group-selection-content collapse"><!--[-->`);
    ssrRenderList($props.group.attributes, (item) => {
      _push(ssrRenderComponent(_component_product_attribute_item, {
        key: "attribute_" + item.id,
        "key-name": "attribute_" + item.id,
        item: $options.mapItem(item),
        value: false,
        "event-emit": "update-item-group"
      }, null, _parent));
    });
    _push(`<!--]--></div></div>`);
  } else {
    _push(`<!---->`);
  }
}
const _sfc_setup$c = _sfc_main$c.setup;
_sfc_main$c.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/Attribute/ProductAttributeGroupItem.vue");
  return _sfc_setup$c ? _sfc_setup$c(props, ctx) : void 0;
};
const ProductAttributeGroupItem = /* @__PURE__ */ _export_sfc(_sfc_main$c, [["ssrRender", _sfc_ssrRender$7]]);
function useAttributeApi() {
  const {
    data: items,
    error,
    loading
  } = useFetch(
    window._ADMIN_SERVER_PATH + "/api/advanced-product/attribute_group"
  );
  const AttributeGroupItems = computed(() => {
    return items.value;
  });
  return {
    AttributeGroupItems,
    error,
    loading,
    items
  };
}
const _sfc_main$b = {
  name: "ProductAttributeGroup",
  components: {
    ProductAttributeGroupItem
  },
  setup() {
    const { error, loading, AttributeGroupItems } = useAttributeApi();
    return { error, loading, AttributeGroupItems };
  },
  methods: {
    displayError() {
      this.hasError = this.error;
    }
  }
};
function _sfc_ssrRender$6(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_product_attribute_group_item = resolveComponent("product-attribute-group-item");
  _push(`<div${ssrRenderAttrs(mergeProps({ class: "attribute-group-box" }, _attrs))}><!--[-->`);
  ssrRenderList($setup.AttributeGroupItems, (group) => {
    _push(ssrRenderComponent(_component_product_attribute_group_item, {
      key: "group_" + group.id,
      group
    }, null, _parent));
  });
  _push(`<!--]--></div>`);
}
const _sfc_setup$b = _sfc_main$b.setup;
_sfc_main$b.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/Attribute/ProductAttributeGroup.vue");
  return _sfc_setup$b ? _sfc_setup$b(props, ctx) : void 0;
};
const ProductAttributeGroups = /* @__PURE__ */ _export_sfc(_sfc_main$b, [["ssrRender", _sfc_ssrRender$6]]);
const _sfc_main$a = {
  name: "ProductAttributeSelectBox",
  data() {
    return {
      itemBag: [],
      payloadBag: [],
      isGenerating: false
    };
  },
  props: {
    productId: {
      type: Number,
      default: 0
    }
  },
  methods: {
    updateProductAttributeBox({ item, checked }) {
      checked === true ? this.addItem(item) : this.removeItem(item);
    },
    removeItem(item) {
      let index = this.findItemIndex(item);
      this.itemBag.splice(index, 1);
      emitterHub.emit("unset-attribute", item, false);
      return false;
    },
    addItem(item) {
      let index = this.findItemIndex(item);
      if (index == -1)
        this.itemBag.push(item);
    },
    findItemIndex(item) {
      return this.itemBag.findIndex((obj) => obj.id === item.id);
    },
    generateCombination() {
      if (this.itemBag.length > 0) {
        self = this;
        if (self.isGenerating)
          return;
        self.isGenerating = true;
        const bodyFormData = new FormData();
        this.itemBag.forEach(function(v) {
          bodyFormData.append("options[" + v.group_id + "][]", v.id);
        });
        let url = `${window._ADMIN_SERVER_PATH}/api/advanced-product/product/${this.productId}/generate_variant`;
        axios.post(url, bodyFormData, { headers: { "Content-Type": "multipart/form-data" } }).then((response) => {
          this.resetCombination();
          emitterHub.emit("reload-combination");
        }).catch((e) => {
          let message = self.$t("errors.unknown_error");
          $.notify(message, "error");
        }).finally(() => {
          self.isGenerating = false;
        });
      } else {
        let message = this.$t("product_variants.no_combination_selected");
        $.notify(message, "error");
      }
    },
    resetCombination() {
      emitterHub.emit("unset-attribute", "all", false);
      this.itemBag = [];
    }
  },
  computed: {
    selectedItems() {
      return this.itemBag;
    }
  },
  mounted() {
    emitterHub.on("update-item-group", this.updateProductAttributeBox);
  },
  beforeUnmount() {
    emitterHub.off("update-item-group");
  }
};
function _sfc_ssrRender$5(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  _push(`<div${ssrRenderAttrs(mergeProps({ class: "selected-attribute row ml-0" }, _attrs))}><div class="selected-attribute-box col-12 col-lg-9"><!--[-->`);
  ssrRenderList($options.selectedItems, (item) => {
    _push(`<div class="item"><span>${ssrInterpolate(item.group)}: ${ssrInterpolate(item.name)}</span><a href="#" class="close" tabindex="-1">\xD7</a></div>`);
  });
  _push(`<!--]--></div><div class="col-12 col-lg-3 selected-attribute-generate mb-2"><a class="btn btn-info">${ssrInterpolate(_ctx.$t("product_variants.generate"))}</a></div><div style="${ssrRenderStyle($data.isGenerating ? null : { display: "none" })}" class="col-12 text-center">${ssrInterpolate(_ctx.$t("product_variants.combinations_in_progress"))}</div></div>`);
}
const _sfc_setup$a = _sfc_main$a.setup;
_sfc_main$a.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/Attribute/ProductAttributeSelectBox.vue");
  return _sfc_setup$a ? _sfc_setup$a(props, ctx) : void 0;
};
const SelectedBox = /* @__PURE__ */ _export_sfc(_sfc_main$a, [["ssrRender", _sfc_ssrRender$5]]);
const _sfc_main$9 = {
  name: "CheckBoxItem",
  props: {
    keyName: {
      type: String,
      required: true
    },
    item: {
      type: Object
    },
    label: {
      type: String
    },
    value: {
      type: [Boolean, Number],
      required: true
    },
    eventEmit: {
      type: String,
      required: true
    },
    cssClass: {
      type: String
    }
  },
  data() {
    return {
      checked: false,
      isChanged: false
    };
  },
  methods: {
    updateCheckbox() {
      this.isChanged = true;
      let data = { "item": this.item, "checked": this.checked };
      emitterHub.emit(this.eventEmit, data);
    },
    unsetDefault({ item, checked }) {
      if (item.id !== this.item.id)
        this.checked = checked ? true : false;
    }
  },
  watch: {
    value: function(value) {
      this.checked = value ? true : false;
    }
  },
  mounted() {
    this.$nextTick(function() {
      this.checked = this.value ? true : false;
      emitterHub.on("unset-default", this.unsetDefault);
    });
  }
};
function _sfc_ssrRender$4(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  _push(`<span${ssrRenderAttrs(_attrs)}><input${ssrRenderAttr("id", "checkbox-" + $props.keyName)}${ssrIncludeBooleanAttr(Array.isArray($data.checked) ? ssrLooseContain($data.checked, null) : $data.checked) ? " checked" : ""} type="checkbox"></span>`);
}
const _sfc_setup$9 = _sfc_main$9.setup;
_sfc_main$9.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/Attribute/ProductVariantListCheckBoxItem.vue");
  return _sfc_setup$9 ? _sfc_setup$9(props, ctx) : void 0;
};
const CheckBoxItem = /* @__PURE__ */ _export_sfc(_sfc_main$9, [["ssrRender", _sfc_ssrRender$4]]);
const _sfc_main$8 = {
  name: "ProductVariantListItem",
  components: {
    CheckBoxItem
  },
  props: {
    variant: {
      type: Object
    },
    index: {
      type: Number
    }
  },
  mounted() {
    emitterHub.on("set-default-variant", this.setDefaultVariant);
  },
  methods: {
    editItem(id) {
      let url = `${window._ADMIN_SERVER_PATH}/edit/productvariants/${id}`;
      location.href = url;
    },
    setDefaultVariant({ item, checked }) {
      if (this.variant.id != item.id)
        this.variant.is_default = 0;
      else {
        this.variant.is_default = checked ? 1 : 0;
      }
      let data = { "item": item, "checked": false };
      emitterHub.emit("unset-default", data);
    }
  }
};
function _sfc_ssrRender$3(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_check_box_item = resolveComponent("check-box-item");
  _push(`<tr${ssrRenderAttrs(_attrs)}><td class="middle-vertical-align">${ssrInterpolate($props.variant.combination)}</td><td class="middle-vertical-align"><input${ssrRenderAttr("value", $props.variant.price)}${ssrRenderAttr("name", `variant[${$props.variant.id}][price]`)} step="0.001" type="number" class="form-control"></td><td class="middle-vertical-align"><input${ssrRenderAttr("value", $props.variant.quantity)}${ssrRenderAttr("name", `variant[${$props.variant.id}][quantity]`)} step="1" type="number" class="form-control"></td><td class="text-right middle-vertical-align"><button type="button" class="btn btn-info mr5 btn-sm"><i class="fas fa-edit"></i></button><button type="button" class="btn btn-danger btn-sm mr5"><i class="fas fa-trash"></i></button><input${ssrRenderAttr("value", $props.variant.is_default)} type="hidden"${ssrRenderAttr("name", `variant[${$props.variant.id}][is_default]`)} class="form-control">`);
  _push(ssrRenderComponent(_component_check_box_item, {
    "key-name": `variant[${$props.variant.id}][is_default]`,
    item: $props.variant,
    value: $props.variant.is_default,
    "event-emit": "set-default-variant"
  }, null, _parent));
  _push(`</td></tr>`);
}
const _sfc_setup$8 = _sfc_main$8.setup;
_sfc_main$8.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/Attribute/ProductVariantListItem.vue");
  return _sfc_setup$8 ? _sfc_setup$8(props, ctx) : void 0;
};
const RowItem = /* @__PURE__ */ _export_sfc(_sfc_main$8, [["ssrRender", _sfc_ssrRender$3]]);
function useProductVariantApi(productId) {
  const data = ref(null);
  const loading = ref(false);
  const error = ref(null);
  const response = ref(null);
  let product_id = productId;
  const items = computed(() => {
    return data.value;
  });
  const fetchVariants = async (...params) => {
    var _a, _b;
    let url = `${window._ADMIN_SERVER_PATH}/api/advanced-product/product/${product_id}/variant`;
    try {
      await HTTP.get(url, { params }).then((result) => {
        response.value = result;
        data.value = result.data.data;
      }).catch((ex) => {
        var _a2, _b2;
        error.value = ((_b2 = (_a2 = ex == null ? void 0 : ex.response) == null ? void 0 : _a2.data) == null ? void 0 : _b2.message) ? ex.response.data.message : ex.message;
        apiNotifier(error.value, "error");
      });
    } catch (ex) {
      error.value = ((_b = (_a = ex == null ? void 0 : ex.response) == null ? void 0 : _a.data) == null ? void 0 : _b.message) ? ex.response.data.message : ex.message;
      apiNotifier(error.value, "error");
    }
    loading.value = false;
  };
  const deleteVariant = async (item) => {
    clearApi();
    let url = `${window._ADMIN_SERVER_PATH}/api/delete/ProductVariant/${item.id}`;
    try {
      await HTTP.get(url);
    } catch (err) {
      error.value = err;
    }
    loading.value = false;
  };
  const clearApi = () => {
    loading.value = true;
    error.value = null;
  };
  fetchVariants({ product_id }).finally(() => loading.value = false);
  return {
    items,
    loading,
    error,
    fetchVariants,
    deleteVariant
  };
}
const _sfc_main$7 = {
  name: "ProductVariantList",
  components: {
    RowItem
  },
  props: {
    productId: {
      type: Number,
      default: 0
    }
  },
  setup(props) {
    const {
      error,
      loading,
      items: productVariants,
      deleteVariant,
      fetchVariants
    } = useProductVariantApi(props.productId);
    return { error, loading, productVariants, fetchVariants, deleteVariant };
  },
  mounted() {
    emitterHub.on("reload-combination", this.fetchVariants);
  },
  methods: {
    deleteItem(item) {
      let self2 = this;
      let index = this.findItemIndex(item);
      self2.deleteVariant(item).then((response) => {
        this.productVariants.splice(index, 1);
      });
    },
    findItemIndex(item) {
      return this.productVariants.findIndex((obj) => obj.id === item.id);
    }
  }
};
function _sfc_ssrRender$2(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  var _a;
  const _component_row_item = resolveComponent("row-item");
  if (!$setup.error) {
    _push(`<div${ssrRenderAttrs(mergeProps({ class: "product-variant-list" }, _attrs))}>`);
    if (((_a = $setup.productVariants) == null ? void 0 : _a.length) > 0) {
      _push(`<table class="table table-striped table-list"><tr><th class="middle-vertical-align">${ssrInterpolate(_ctx.$t("product_variants.combinations"))}</th><th class="middle-vertical-align">${ssrInterpolate(_ctx.$t("product_variants.price"))}</th><th class="middle-vertical-align">${ssrInterpolate(_ctx.$t("product_variants.quantity"))}</th><th class="text-right">${ssrInterpolate(_ctx.$t("product_variants.combination_default"))}</th></tr><tbody><!--[-->`);
      ssrRenderList($setup.productVariants, (item, index) => {
        _push(ssrRenderComponent(_component_row_item, {
          key: "variant_" + item.id,
          index,
          variant: item,
          onDeleteVariant: ($event) => $options.deleteItem(item)
        }, {
          default: withCtx((_, _push2, _parent2, _scopeId) => {
            if (_push2) {
              _push2(`${ssrInterpolate(item)}`);
            } else {
              return [
                createTextVNode(toDisplayString(item), 1)
              ];
            }
          }),
          _: 2
        }, _parent));
      });
      _push(`<!--]--></tbody></table>`);
    } else {
      _push(`<h5>${ssrInterpolate(_ctx.$t("product_variants.no_combination_found"))}</h5>`);
    }
    _push(`</div>`);
  } else {
    _push(`<div${ssrRenderAttrs(_attrs)}>${ssrInterpolate($setup.error)}</div>`);
  }
}
const _sfc_setup$7 = _sfc_main$7.setup;
_sfc_main$7.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/Attribute/ProductVariantList.vue");
  return _sfc_setup$7 ? _sfc_setup$7(props, ctx) : void 0;
};
const ProductVariantList = /* @__PURE__ */ _export_sfc(_sfc_main$7, [["ssrRender", _sfc_ssrRender$2]]);
const _sfc_main$6 = {
  name: "ProductVariantBox",
  components: {
    SelectedBox,
    ProductVariantList
  },
  props: {
    product: {
      type: Object
    }
  }
};
function _sfc_ssrRender$1(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_selected_box = resolveComponent("selected-box");
  const _component_product_variant_list = resolveComponent("product-variant-list");
  _push(`<div${ssrRenderAttrs(mergeProps({ class: "variant-box" }, _attrs))}>`);
  _push(ssrRenderComponent(_component_selected_box, {
    "product-id": $props.product.id
  }, null, _parent));
  _push(ssrRenderComponent(_component_product_variant_list, {
    "product-id": $props.product.id
  }, null, _parent));
  _push(`</div>`);
}
const _sfc_setup$6 = _sfc_main$6.setup;
_sfc_main$6.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/Attribute/ProductVariantBox.vue");
  return _sfc_setup$6 ? _sfc_setup$6(props, ctx) : void 0;
};
const ProductVariantsBox = /* @__PURE__ */ _export_sfc(_sfc_main$6, [["ssrRender", _sfc_ssrRender$1]]);
const stateProductDiscount = reactive({
  items: {},
  updateItem(id) {
    this.items = this.items.filter((item) => item.id !== id);
  }
});
function useProductDiscount() {
  const baseAddProductDiscount = `${window._ADMIN_SERVER_PATH}/api/product-discount/`;
  const addDiscount = async (item) => {
    var _a, _b;
    if (item.type == "") {
      alert("Please select a type");
      return false;
    }
    try {
      const { data } = await HTTP.post(`${baseAddProductDiscount}create`, {
        ...item
      });
      stateProductDiscount.items.push(data.data);
      apiNotifier(data.message);
    } catch (ex) {
      let error = ((_b = (_a = ex == null ? void 0 : ex.response) == null ? void 0 : _a.data) == null ? void 0 : _b.message) ? ex.response.data.message : ex.message;
      apiNotifier(error, "error");
    }
  };
  const updateDiscountItem = async (item) => {
    var _a, _b;
    try {
      const { data } = await HTTP.post(`${baseAddProductDiscount}update/${item.id}`, {
        ...item
      });
      apiNotifier(data.message);
    } catch (ex) {
      let error = ((_b = (_a = ex == null ? void 0 : ex.response) == null ? void 0 : _a.data) == null ? void 0 : _b.message) ? ex.response.data.message : ex.message;
      apiNotifier(error, "error");
    }
  };
  const deletePriceRuleItem = async (item_id) => {
    var _a, _b;
    try {
      const response = await HTTP.delete(`${baseAddProductDiscount}delete/${item_id}`);
      stateProductDiscount.updateItem(item_id);
      apiNotifier(response.data.message);
    } catch (ex) {
      let error = ((_b = (_a = ex == null ? void 0 : ex.response) == null ? void 0 : _a.data) == null ? void 0 : _b.message) ? ex.response.data.message : ex.message;
      apiNotifier(error, "error");
    }
  };
  return { addDiscount, stateProductDiscount, deletePriceRuleItem, updateDiscountItem };
}
const _sfc_main$5 = {
  __name: "BaseCheckBox",
  __ssrInlineRender: true,
  props: {
    label: {
      type: String,
      default: null
    },
    modelValue: {
      type: [Boolean, Number]
    }
  },
  emits: ["update:modelValue"],
  setup(__props) {
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<div${ssrRenderAttrs(mergeProps({ class: "form-check" }, _attrs))}><input id="flexCheckDefault" class="form-check-input" type="checkbox"${ssrIncludeBooleanAttr(__props.modelValue) ? " checked" : ""}><label class="form-check-label" for="flexCheckDefault">`);
      ssrRenderSlot(_ctx.$slots, "label", {}, null, _push, _parent);
      _push(`</label></div>`);
    };
  }
};
const _sfc_setup$5 = _sfc_main$5.setup;
_sfc_main$5.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/BaseComponent/BaseCheckBox.vue");
  return _sfc_setup$5 ? _sfc_setup$5(props, ctx) : void 0;
};
const _sfc_main$4 = {
  __name: "ProductAddDiscount",
  __ssrInlineRender: true,
  props: {
    code: {
      type: String,
      required: true
    }
  },
  setup(__props) {
    const props = __props;
    const discountItem = reactive({
      code: null,
      type: null,
      amount: null,
      from_quantity: null,
      to_quantity: null,
      is_active: true
    });
    const rules = inject("rules");
    onMounted(() => {
      discountItem.code = props.code;
      discountItem.type = rules.at(0).id;
    });
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<div${ssrRenderAttrs(mergeProps({ class: "discount-box-add" }, _attrs))}><div class="row g-1"><div class="col-6 col-md-3">${ssrInterpolate(_ctx.$t("product_rules.rules"))} `);
      _push(ssrRenderComponent(_sfc_main$u, {
        modelValue: discountItem.type,
        "onUpdate:modelValue": ($event) => discountItem.type = $event,
        options: unref(rules)
      }, null, _parent));
      _push(`</div><div class="col-6 col-md">${ssrInterpolate(_ctx.$t("product_rules.price"))} <input${ssrRenderAttr("value", discountItem.amount)} type="number" step="0.1" class="form-control form-control-sm"${ssrRenderAttr("placeholder", _ctx.$t("product_rules.price_hint"))}></div><div class="col-6 col-md">${ssrInterpolate(_ctx.$t("product_rules.from_quantity"))} <input${ssrRenderAttr("value", discountItem.from_quantity)} type="text" class="form-control form-control-sm"${ssrRenderAttr("placeholder", _ctx.$t("product_rules.from_quantity"))}></div><div class="col-6 col-md">${ssrInterpolate(_ctx.$t("product_rules.to_quantity"))} <input${ssrRenderAttr("value", discountItem.to_quantity)} type="number" class="form-control form-control-sm"${ssrRenderAttr("placeholder", _ctx.$t("product_rules.to_quantity"))}></div><div class="col-6 col-md">${ssrInterpolate(_ctx.$t("product_rules.is_active"))} `);
      _push(ssrRenderComponent(_sfc_main$5, {
        modelValue: discountItem.is_active,
        "onUpdate:modelValue": ($event) => discountItem.is_active = $event
      }, null, _parent));
      _push(`</div><div class="col-6 col-md"><button type="submit" class="btn btn-info"> Add </button></div></div></div>`);
    };
  }
};
const _sfc_setup$4 = _sfc_main$4.setup;
_sfc_main$4.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/ProductPriceRules/ProductAddDiscount.vue");
  return _sfc_setup$4 ? _sfc_setup$4(props, ctx) : void 0;
};
const _sfc_main$3 = {
  props: {
    label: {
      type: String,
      default: ""
    },
    modelValue: {
      type: [String, Number],
      default: ""
    }
  },
  emits: ["update:modelValue"]
};
function _sfc_ssrRender(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  var _a;
  _push(`<!--[-->`);
  if ($props.label) {
    _push(`<label>${ssrInterpolate($props.label)}</label>`);
  } else {
    _push(`<!---->`);
  }
  _push(`<input${ssrRenderAttrs(mergeProps(_ctx.$attrs, {
    value: $props.modelValue,
    placeholder: (_a = _ctx.$attrs.placeholder) != null ? _a : "",
    class: "form-control"
  }))}><!--]-->`);
}
const _sfc_setup$3 = _sfc_main$3.setup;
_sfc_main$3.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/BaseComponent/BaseInput.vue");
  return _sfc_setup$3 ? _sfc_setup$3(props, ctx) : void 0;
};
const InputComponent = /* @__PURE__ */ _export_sfc(_sfc_main$3, [["ssrRender", _sfc_ssrRender]]);
const _sfc_main$2 = {
  __name: "ProductPriceRulesItem",
  __ssrInlineRender: true,
  props: {
    item: {
      type: Object,
      required: true
    }
  },
  setup(__props) {
    const props = __props;
    const { deletePriceRuleItem, updateDiscountItem } = useProductDiscount();
    const isMounted = ref(false);
    const price_rule = ref({});
    watch(
      () => price_rule,
      () => {
        if (isMounted.value)
          updateDiscountItem(price_rule.value);
        isMounted.value = true;
      },
      { deep: true }
    );
    onMounted(() => {
      price_rule.value = props.item;
    });
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<tr${ssrRenderAttrs(_attrs)}><td>${ssrInterpolate(price_rule.value.label)} - (${ssrInterpolate(price_rule.value.id)}) </td><td>`);
      _push(ssrRenderComponent(InputComponent, {
        modelValue: price_rule.value.amount,
        "onUpdate:modelValue": ($event) => price_rule.value.amount = $event,
        modelModifiers: { number: true },
        step: "0.1",
        class: "form-control form-control-sm",
        placeholder: _ctx.$t("product_rules.price_hint")
      }, null, _parent));
      _push(`</td><td>`);
      _push(ssrRenderComponent(InputComponent, {
        modelValue: price_rule.value.from_quantity,
        "onUpdate:modelValue": ($event) => price_rule.value.from_quantity = $event,
        modelModifiers: { number: true },
        step: "1",
        class: "form-control form-control-sm",
        placeholder: _ctx.$t("product_rules.from_quantity")
      }, null, _parent));
      _push(`</td><td>`);
      _push(ssrRenderComponent(InputComponent, {
        modelValue: price_rule.value.to_quantity,
        "onUpdate:modelValue": ($event) => price_rule.value.to_quantity = $event,
        modelModifiers: { number: true },
        step: "1",
        class: "form-control form-control-sm",
        placeholder: _ctx.$t("product_rules.to_quantity")
      }, null, _parent));
      _push(`</td><td class="text-center">`);
      _push(ssrRenderComponent(_sfc_main$5, {
        modelValue: price_rule.value.is_active,
        "onUpdate:modelValue": ($event) => price_rule.value.is_active = $event,
        content: price_rule.value.is_active,
        "onUpdate:content": ($event) => price_rule.value.is_active = $event
      }, null, _parent));
      _push(`</td><td><button type="button" class="btn btn-danger btn-sm mr5"><i class="fas fa-trash"></i></button></td></tr>`);
    };
  }
};
const _sfc_setup$2 = _sfc_main$2.setup;
_sfc_main$2.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/ProductPriceRules/ProductPriceRulesItem.vue");
  return _sfc_setup$2 ? _sfc_setup$2(props, ctx) : void 0;
};
const _sfc_main$1 = {
  __name: "ProductPriceRules",
  __ssrInlineRender: true,
  setup(__props) {
    const { stateProductDiscount: stateProductDiscount2 } = useProductDiscount();
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<div${ssrRenderAttrs(mergeProps({ class: "discount-box-product-rules" }, _attrs))}><h3>${ssrInterpolate(_ctx.$t("product_rules.rules_list"))}</h3><table class="table table-striped table-list"><thead><th>${ssrInterpolate(_ctx.$t("product_rules.rules"))}</th><th>${ssrInterpolate(_ctx.$t("product_rules.price"))}</th><th>${ssrInterpolate(_ctx.$t("product_rules.from_quantity"))}</th><th>${ssrInterpolate(_ctx.$t("product_rules.to_quantity"))}</th><th>${ssrInterpolate(_ctx.$t("product_rules.is_active"))}</th><th>${ssrInterpolate(_ctx.$t("product_rules.action"))}</th></thead><tbody><!--[-->`);
      ssrRenderList(unref(stateProductDiscount2).items, (price_rule) => {
        _push(ssrRenderComponent(_sfc_main$2, {
          key: "price_rule" + price_rule.id,
          item: price_rule
        }, null, _parent));
      });
      _push(`<!--]--></tbody></table></div>`);
    };
  }
};
const _sfc_setup$1 = _sfc_main$1.setup;
_sfc_main$1.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/ProductPriceRules/ProductPriceRules.vue");
  return _sfc_setup$1 ? _sfc_setup$1(props, ctx) : void 0;
};
const _sfc_main = {
  __name: "ProductDiscountBox",
  __ssrInlineRender: true,
  props: {
    product: {
      type: Object,
      required: true
    },
    rules: {
      type: Object,
      required: true
    }
  },
  setup(__props) {
    const props = __props;
    const { stateProductDiscount: stateProductDiscount2 } = useProductDiscount();
    onMounted(() => {
      stateProductDiscount2.items = props.product.price_rules;
    });
    provide("rules", props.rules);
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<div${ssrRenderAttrs(mergeProps({ class: "discount-box" }, _attrs))}>`);
      _push(ssrRenderComponent(_sfc_main$4, {
        code: __props.product.code
      }, null, _parent));
      _push(ssrRenderComponent(_sfc_main$1, {
        product: unref(stateProductDiscount2).items
      }, null, _parent));
      _push(`</div>`);
    };
  }
};
const _sfc_setup = _sfc_main.setup;
_sfc_main.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/admin/ProductPriceRules/ProductDiscountBox.vue");
  return _sfc_setup ? _sfc_setup(props, ctx) : void 0;
};
const i18n = createI18n({
  locale: window._LOCALE,
  fallbackLocale: "en",
  messages: {}
});
window.emitterHub = mitt();
const app = createApp({
  components: {
    DashboardComponent,
    SideBarComponent,
    SeoInputComponent,
    SeoTextComponent,
    ClearableInputComponent,
    CopyableInputComponent,
    GeneratorInputComponent,
    CheckboxGridComponent,
    FileManagerGridComponent,
    ProductAttributeGroups,
    ProductVariantsBox,
    ProductDiscountBox: _sfc_main
  }
});
app.use(i18n);
app.mount("#app");
