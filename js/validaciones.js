/* FUNCIONES GENERALES DE ERRORES */

// Marca un campo en rojo y escribe el mensaje de error debajo.
function mostrarError(input, mensajeElemento, mensaje) {
    input.classList.add("campo-error");
    input.setAttribute("aria-invalid", "true");
    mensajeElemento.textContent = mensaje;
}

// Quita la marca roja y borra el mensaje de error.
function quitarError(input, mensajeElemento) {
    input.classList.remove("campo-error");
    input.setAttribute("aria-invalid", "false");
    mensajeElemento.textContent = "";
}


/* LOGIN */

// Este bloque solo se ejecuta si en la página existe el formulario de login.
if (document.getElementById("formularioLogin")) {

    var usernameLogin = document.getElementById("username");
    var contrasenaLogin = document.getElementById("contrasena");

    var usernameLoginError = document.getElementById("username-error");
    var contrasenaLoginError = document.getElementById("contrasena-error");

    function validarUsernameLogin() {
        var valor = usernameLogin.value.trim();

        if (valor == "") {
            mostrarError(usernameLogin, usernameLoginError, "El username es obligatorio.");
            return false;
        } else if (!/^[a-zA-Z0-9_]{3,50}$/.test(valor)) {
            mostrarError(usernameLogin, usernameLoginError, "Usa entre 3 y 50 letras, números o guiones bajos.");
            return false;
        }

        quitarError(usernameLogin, usernameLoginError);
        return true;
    }

    function validarContrasenaLogin() {
        if (contrasenaLogin.value == "") {
            mostrarError(contrasenaLogin, contrasenaLoginError, "La contraseña es obligatoria.");
            return false;
        }

        quitarError(contrasenaLogin, contrasenaLoginError);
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

    // onblur = cuando el usuario sale del campo, lo validamos al momento.
    usernameLogin.onblur = validarUsernameLogin;
    contrasenaLogin.onblur = validarContrasenaLogin;

    document.getElementById("formularioLogin").onsubmit = validarFormularioLogin;
}


/* REGISTRO */

// Este bloque solo se ejecuta si en la página existe el formulario de registro.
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
            mostrarError(usernameRegistro, usernameRegistroError, "El username es obligatorio.");
            return false;
        } else if (!/^[a-zA-Z0-9_]{3,50}$/.test(valor)) {
            mostrarError(usernameRegistro, usernameRegistroError, "Usa entre 3 y 50 letras, números o guiones bajos.");
            return false;
        }

        quitarError(usernameRegistro, usernameRegistroError);
        return true;
    }

    function validarNombreRegistro() {
        var valor = nombreRegistro.value.trim();

        if (valor == "") {
            mostrarError(nombreRegistro, nombreRegistroError, "El nombre es obligatorio.");
            return false;
        } else if (valor.length < 3 || valor.length > 100) {
            mostrarError(nombreRegistro, nombreRegistroError, "El nombre debe tener entre 3 y 100 caracteres.");
            return false;
        }

        quitarError(nombreRegistro, nombreRegistroError);
        return true;
    }

    function validarEmailRegistro() {
        var valor = emailRegistro.value.trim();
        var expresion = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (valor == "") {
            mostrarError(emailRegistro, emailRegistroError, "El email es obligatorio.");
            return false;
        } else if (!expresion.test(valor)) {
            mostrarError(emailRegistro, emailRegistroError, "Introduce un email con un formato válido.");
            return false;
        }

        quitarError(emailRegistro, emailRegistroError);
        return true;
    }

    function validarPasswordRegistro() {
        var valor = passwordRegistro.value;

        if (valor == "") {
            mostrarError(passwordRegistro, passwordRegistroError, "La contraseña es obligatoria.");
            return false;
        } else if (!/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9]).{8,}$/.test(valor)) {
            mostrarError(passwordRegistro, passwordRegistroError, "Incluye al menos 8 caracteres, una mayúscula, una minúscula y un número.");
            return false;
        }

        quitarError(passwordRegistro, passwordRegistroError);

        if (password2Registro.value != "") {
            validarPassword2Registro();
        }

        return true;
    }

    function validarPassword2Registro() {
        if (password2Registro.value == "") {
            mostrarError(password2Registro, password2RegistroError, "Debes repetir la contraseña.");
            return false;
        } else if (password2Registro.value != passwordRegistro.value) {
            mostrarError(password2Registro, password2RegistroError, "Las contraseñas no coinciden.");
            return false;
        }

        quitarError(password2Registro, password2RegistroError);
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

/* LIKES */

// Buscamos todos los formularios de like de la página y a cada uno
// le cambiamos el envío para que funcione sin recargar (AJAX).
document.querySelectorAll(".form-like").forEach(function (formulario) {
    formulario.addEventListener("submit", function (evento) {
        // Evitamos el envío normal del formulario para no recargar la página.
        evento.preventDefault();

        var boton = formulario.querySelector(".boton-like");
        var contador = boton.querySelector("span");
        var mensaje = formulario.querySelector(".like-error");
        // Creamos un espacio para mostrar errores si falla la petición.
        if (!mensaje) {
            mensaje = document.createElement("span");
            mensaje.className = "like-error";
            mensaje.setAttribute("role", "alert");
            formulario.appendChild(mensaje);
        }

        // Desactivamos el botón para evitar varios envíos seguidos.
        boton.disabled = true;
        mensaje.textContent = "";

        // Enviamos los datos del formulario e indicamos a PHP que no recargue la página.
        var datosFormulario = new FormData(formulario);
        datosFormulario.append("ajax", "1");

        // fetch envía los datos a procs/like_proc.php sin recargar la página.
        fetch(formulario.action, {
            method: "POST",
            body: datosFormulario
        })
            .then(function (respuesta) {
                return respuesta.text();
            })
            .then(function (resultado) {
                // PHP devuelve un mensaje que empieza por ERROR| si no pudo guardar el like.
                if (resultado.indexOf("ERROR|") === 0) {
                    throw new Error(resultado.substring(6));
                }

                // La respuesta correcta tiene el formato "1|contador" o "0|contador".
                var datos = resultado.split("|");
                if (datos.length !== 2 || (datos[0] !== "0" && datos[0] !== "1") || isNaN(datos[1])) {
                    throw new Error("No se pudo actualizar el me gusta.");
                }

                // Actualizamos el estilo del botón y el contador sin recargar la página.
                boton.classList.toggle("like-activo", datos[0] === "1");
                contador.textContent = datos[1];
            })
            .catch(function (error) {
                // Mostramos el error junto al botón.
                mensaje.textContent = error.message || "No se pudo actualizar el me gusta.";
            })
            .then(function () {
                // Volvemos a habilitar el botón tanto si funcionó como si hubo un error.
                boton.disabled = false;
            });
    });
});