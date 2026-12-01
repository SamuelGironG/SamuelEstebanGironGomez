// Pide confirmación antes de enviar los formularios que traen el atributo data-confirm
// (inactivar, activar, cancelar...).

var formulariosConfirmar = document.querySelectorAll('form[data-confirm]');
for (var i = 0; i < formulariosConfirmar.length; i++) {
  formulariosConfirmar[i].onsubmit = function () {
    return confirm(this.dataset.confirm);
  };
}
