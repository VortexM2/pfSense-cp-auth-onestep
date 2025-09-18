/**
 * Captive Portal Login Validation
 * Validaciones específicas para el formulario de login
 */

$(document).ready(function() {
    // Configuración de validación para el formulario de login
    $("#loginForm").validate({
        rules: {
            loginUsername: {
                required: true,
                minlength: 3
            },
            loginPassword: {
                required: true,
                minlength: 4
            }
        },
        messages: {
            loginUsername: {
                required: "Por favor ingrese su nombre de usuario o email",
                minlength: "El usuario debe tener al menos 3 caracteres"
            },
            loginPassword: {
                required: "Por favor ingrese su contraseña",
                minlength: "La contraseña debe tener al menos 4 caracteres"
            }
        },
        errorClass: "help-inline",
        errorElement: "span",
        highlight: function(element, errorClass, validClass) {
            $(element).parents('.control-group').addClass('error');
        },
        unhighlight: function(element, errorClass, validClass) {
            $(element).parents('.control-group').removeClass('error');
            $(element).parents('.control-group').addClass('success');
        },
        submitHandler: function(form) {
            // Agregar indicador de carga
            var submitBtn = $(form).find('input[type="submit"]');
            submitBtn.addClass('login-loading');
            submitBtn.prop('disabled', true);
            submitBtn.val('Iniciando sesión...');
            
            // Enviar formulario
            form.submit();
        }
    });
    
    // Limpiar estados de error al enfocar los campos
    $('#loginUsername, #loginPassword').on('focus', function() {
        $(this).parents('.control-group').removeClass('error success');
    });
    
    // Validación en tiempo real
    $('#loginUsername').on('blur', function() {
        $(this).valid();
    });
    
    $('#loginPassword').on('blur', function() {
        $(this).valid();
    });
    
    // Mostrar/ocultar contraseña
    if ($('#showPassword').length) {
        $('#showPassword').on('change', function() {
            var passwordField = $('#loginPassword');
            if (this.checked) {
                passwordField.attr('type', 'text');
            } else {
                passwordField.attr('type', 'password');
            }
        });
    }
    
    // Auto-focus en el primer campo vacío
    if ($('#loginUsername').val() === '') {
        $('#loginUsername').focus();
    } else if ($('#loginPassword').val() === '') {
        $('#loginPassword').focus();
    }
    
    // Animación de entrada para el formulario
    $('.login-form-container').addClass('animated fadeInRight');
    
    // Manejo de tecla Enter
    $('#loginForm input').on('keypress', function(e) {
        if (e.which === 13) { // Enter key
            $('#loginForm').submit();
        }
    });
});

// Función para mostrar mensaje de error personalizado
function showLoginError(message) {
    if ($('#loginError').length) {
        $('#loginError .modal-body .padding30').html(message);
        $('#loginError').modal('show');
    } else {
        alert(message);
    }
}

// Función para limpiar el formulario
function clearLoginForm() {
    $('#loginForm')[0].reset();
    $('#loginForm .control-group').removeClass('error success');
    $('#loginForm .help-inline').remove();
}