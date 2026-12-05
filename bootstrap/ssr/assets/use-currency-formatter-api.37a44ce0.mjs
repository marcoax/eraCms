import { useSSRContext, mergeProps, ref } from "vue";
import { ssrRenderAttrs, ssrRenderSlot } from "vue/server-renderer";
import axios from "axios";
const _export_sfc = (sfc, props) => {
  const target = sfc.__vccOpts || sfc;
  for (const [key, val] of props) {
    target[key] = val;
  }
  return target;
};
const HTTP = axios.create({
  baseURL: "",
  headers: {
    "Content-type": "application/json"
  }
});
const Toast$1 = Swal.mixin({
  toast: true,
  position: "top-right",
  iconColor: "green",
  customClass: {
    popup: "colored-toast"
  },
  showConfirmButton: false,
  timer: 1500,
  timerProgressBar: true
});
const notifier = {
  data: () => ({
    data: ""
  }),
  methods: {
    notify(message, type = "success") {
      var _a, _b;
      Toast$1.fire({
        icon: (_a = message.type) != null ? _a : type,
        title: (_b = message.text) != null ? _b : message
      });
    },
    notifyError(message, type = "error") {
      var _a;
      Toast$1.fire({
        icon: type != null ? type : "error",
        title: (_a = message.text) != null ? _a : message
      });
    }
  }
};
const _sfc_main = {
  props: ["alertClass"]
};
function _sfc_ssrRender(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  _push(`<div${ssrRenderAttrs(mergeProps({ class: "alert" }, _attrs))}>`);
  ssrRenderSlot(_ctx.$slots, "content", {}, null, _push, _parent);
  _push(`</div>`);
}
const _sfc_setup = _sfc_main.setup;
_sfc_main.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/BaseComponent/AlertComponent.vue");
  return _sfc_setup ? _sfc_setup(props, ctx) : void 0;
};
const AlertComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["ssrRender", _sfc_ssrRender]]);
const Toast = Swal.mixin({
  toast: true,
  position: "top-right",
  iconColor: "green",
  customClass: {
    popup: "colored-toast"
  },
  showConfirmButton: false,
  timer: 1500,
  timerProgressBar: true
});
let notify = (message, type = "success") => {
  var _a, _b;
  Toast.fire({
    icon: (_a = message.type) != null ? _a : type,
    title: (_b = message.text) != null ? _b : message
  });
};
let notifyError = (message, type = "error") => {
  var _a, _b;
  Toast.fire({
    icon: (_a = message == null ? void 0 : message.type) != null ? _a : type,
    title: (_b = message == null ? void 0 : message.text) != null ? _b : message
  });
};
let notifyConfirm = (title, msgHtml, btn_yes = "YES", btn_no = "NO") => {
  return Swal.fire({
    title,
    html: msgHtml,
    showCancelButton: true,
    confirmButtonText: btn_yes,
    cancelButtonText: btn_no
  });
};
const apiNotifier = (message, type) => {
  var _a, _b;
  if (type == "error") {
    let errorMessage = ((_b = (_a = message == null ? void 0 : message.response) == null ? void 0 : _a.data) == null ? void 0 : _b.message) ? message.response.data.message : message;
    notifyError(errorMessage);
  } else {
    notify(message);
  }
};
function useFetch(url, params = {}) {
  const response = ref(null);
  const data = ref([]);
  const meta = ref([]);
  const error = ref(null);
  const loading = ref(null);
  const fetch = async () => {
    loading.value = true;
    try {
      await HTTP.get(url, { params }).then((result) => {
        var _a;
        response.value = result;
        data.value = result.data.data;
        meta.value = (_a = result.data) == null ? void 0 : _a.meta;
      }).catch((ex) => {
        var _a, _b;
        error.value = ((_b = (_a = ex == null ? void 0 : ex.response) == null ? void 0 : _a.data) == null ? void 0 : _b.message) ? ex.response.data.message : ex.message;
        notifyError(error.value, "error");
      });
    } catch (ex) {
      error.value = ex;
    }
  };
  fetch().finally(() => loading.value = false);
  return { response, error, loading, fetch, data, meta };
}
function currencyFormatter(currency = null, locale = null) {
  const active_currency = ref(currency != null ? currency : "EUR");
  const active_locale = ref(locale != null ? locale : window._LANG);
  function formatCurrency(amount) {
    return new Intl.NumberFormat(active_locale.value, {
      style: "currency",
      currency: active_currency.value
    }).format(amount);
  }
  return { formatCurrency };
}
export {
  AlertComponent as A,
  HTTP as H,
  _export_sfc as _,
  notifyError as a,
  notifyConfirm as b,
  notify as c,
  currencyFormatter as d,
  apiNotifier as e,
  notifier as n,
  useFetch as u
};
