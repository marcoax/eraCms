import { Popover } from "bootstrap";
const Toast = Swal.mixin({
  toast: true,
  position: "top-end",
  showConfirmButton: false,
  timer: 3e3,
  timerProgressBar: true,
  didOpen: (toast) => {
    toast.addEventListener("mouseenter", Swal.stopTimer);
    toast.addEventListener("mouseleave", Swal.resumeTimer);
  }
});
const notification = {
  options: {
    color: "white",
    thickness: "2px"
  },
  alert() {
    Swal.fire({
      title: "Error!",
      text: "Do you want to continue",
      icon: "error",
      confirmButtonText: "Cool"
    });
  },
  tost() {
    Toast.fire({
      icon: "success",
      title: "Signed in successfully"
    });
  }
};
function validateCaptcha(key, action, id) {
  let can_submit = false;
  let is_adding_captcha = false;
  let form = document.getElementById(id);
  form.addEventListener("submit", function(e) {
    var _a, _b;
    if (is_adding_captcha) {
      return false;
    }
    if (can_submit) {
      return true;
    }
    e.preventDefault();
    (_a = document.querySelector('input[name="captcha_token"]')) == null ? void 0 : _a.remove();
    (_b = document.querySelector('input[name="captcha_action"]')) == null ? void 0 : _b.remove();
    if (form.reportValidity()) {
      is_adding_captcha = true;
      grecaptcha.ready(function() {
        grecaptcha.execute(key, {
          action
        }).then(function(token) {
          can_submit = true;
          is_adding_captcha = false;
          let captchaToken = document.createElement("input");
          captchaToken.setAttribute("type", "hidden");
          captchaToken.setAttribute("name", "captcha_token");
          captchaToken.value = token;
          let captchaAction = document.createElement("input");
          captchaAction.setAttribute("type", "hidden");
          captchaAction.setAttribute("name", "captcha_action");
          captchaAction.value = action;
          form.appendChild(captchaToken);
          form.appendChild(captchaAction);
          form.submit();
        });
      });
    }
  });
}
window.notification = notification;
window.validateCaptcha = validateCaptcha;
document.querySelectorAll('[data-bs-toggle="popover"]').forEach((popovers) => {
  new Popover(popovers);
});
