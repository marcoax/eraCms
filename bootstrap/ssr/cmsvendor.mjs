import _ from "lodash";
import jQuery from "jquery";
import axios from "axios";
import "bootstrap";
import Swal from "sweetalert2/dist/sweetalert2.js";
/* empty css                              */window._ = _;
window.$ = window.jQuery = jQuery;
window.axios = axios;
window.axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";
let token = document.head.querySelector('meta[name="csrf-token"]');
if (token) {
  window.axios.defaults.headers.common["X-CSRF-TOKEN"] = token.content;
} else {
  console.error("CSRF token not found: https://laravel.com/docs/csrf#csrf-x-csrf-token");
}
const vendor = "";
const app = "";
window.Swal = Swal;
