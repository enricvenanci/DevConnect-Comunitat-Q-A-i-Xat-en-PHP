
/* LOGIN */

if (document.getElementById("formularioLogin")) {

    var usernameLogin = document.getElementById("username");
    var contrasenaLogin = document.getElementById("contrasena");

    var usernameLoginError = document.getElementById("username-error");
    var contrasenaLoginError = document.getElementById("contrasena-error");

    function validarUsernameLogin() {
        var valor = usernameLogin.value.trim();

        if (valor == "") {
            usernameLoginError.textContent = "El username es obligatorio.";
            return false;
        }

        usernameLoginError.textContent = "";
        return true;
    }

    function validarContrasenaLogin() {
        if (contrasenaLogin.value == "") {
            contrasenaLoginError.textContent = "La contraseña es obligatoria.";
            return false;
        }

        contrasenaLoginError.textContent = "";
        return true;
    }

    function validarFormularioLogin(evento) {
        var valido = true;

        if (!validarUsernameLogin()) {
            valido = false;
        }

        if (!validarContrasenaLogin()) {
            valido = false;
        }

        if (!valido) {
            evento.preventDefault();
        }
    }

    usernameLogin.onblur = validarUsernameLogin;
    contrasenaLogin.onblur = validarContrasenaLogin;

    document.getElementById("formularioLogin").onsubmit = validarFormularioLogin;
}


/* REGISTRO */

if (document.getElementById("formularioRegistro")) {

    var usernameRegistro = document.getElementById("username");
    var nombreRegistro = document.getElementById("nombre");
    var emailRegistro = document.getElementById("email");
    var passwordRegistro = document.getElementById("password");
    var password2Registro = document.getElementById("password2");

    var usernameRegistroError = document.getElementById("username-error");
    var nombreRegistroError = document.getElementById("nombre-error");
    var emailRegistroError = document.getElementById("email-error");
    var passwordRegistroError = document.getElementById("password-error");
    var password2RegistroError = document.getElementById("password2-error");

    function validarUsernameRegistro() {
        var valor = usernameRegistro.value.trim();

        if (valor == "") {
            usernameRegistroError.textContent = "El username es obligatorio.";
            return false;
        } else if (valor.length < 3 || valor.length > 20) {
            usernameRegistroError.textContent = "El username debe tener entre 3 y 20 caracteres.";
            return false;
        }

        usernameRegistroError.textContent = "";
        return true;
    }

    function validarNombreRegistro() {
        var valor = nombreRegistro.value.trim();

        if (valor == "") {
            nombreRegistroError.textContent = "El nombre es obligatorio.";
            return false;
        } else if (valor.length < 3 || valor.length > 50) {
            nombreRegistroError.textContent = "El nombre debe tener entre 3 y 50 caracteres.";
            return false;
        }

        nombreRegistroError.textContent = "";
        return true;
    }

    function validarEmailRegistro() {
        var valor = emailRegistro.value.trim();
        var expresion = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (valor == "") {
            emailRegistroError.textContent = "El email es obligatorio.";
            return false;
        } else if (!expresion.test(valor)) {
            emailRegistroError.textContent = "Introduce un email con un formato válido.";
            return false;
        }

        emailRegistroError.textContent = "";
        return true;
    }

    function validarPasswordRegistro() {
        var valor = passwordRegistro.value;

        if (valor == "") {
            passwordRegistroError.textContent = "La contraseña es obligatoria.";
            return false;
        } else if (valor.length < 6 || valor.length > 20) {
            passwordRegistroError.textContent = "La contraseña debe tener entre 6 y 20 caracteres.";
            return false;
        }

        passwordRegistroError.textContent = "";

        if (password2Registro.value != "") {
            validarPassword2Registro();
        }

        return true;
    }

    function validarPassword2Registro() {
        if (password2Registro.value == "") {
            password2RegistroError.textContent = "Debes repetir la contraseña.";
            return false;
        } else if (password2Registro.value != passwordRegistro.value) {
            password2RegistroError.textContent = "Las contraseñas no coinciden.";
            return false;
        }

        password2RegistroError.textContent = "";
        return true;
    }

    function validarFormularioRegistro(evento) {
        var valido = true;

        if (!validarUsernameRegistro()) {
            valido = false;
        }

        if (!validarNombreRegistro()) {
            valido = false;
        }

        if (!validarEmailRegistro()) {
            valido = false;
        }

        if (!validarPasswordRegistro()) {
            valido = false;
        }

        if (!validarPassword2Registro()) {
            valido = false;
        }

        if (!valido) {
            evento.preventDefault();
        }
    }

    // Eventos de validación
    usernameRegistro.onblur = validarUsernameRegistro;
    nombreRegistro.onblur = validarNombreRegistro;
    emailRegistro.onblur = validarEmailRegistro;
    passwordRegistro.onblur = validarPasswordRegistro;
    password2Registro.onblur = validarPassword2Registro;

    // Validar antes de enviar el formulario
    document.getElementById("formularioRegistro").onsubmit = validarFormularioRegistro;
}
