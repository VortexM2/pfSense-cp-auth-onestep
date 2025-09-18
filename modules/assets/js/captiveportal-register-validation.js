/**
 * Captive Portal Register Validation
 * Validaciones específicas para el formulario de registro
 */

$(document).ready(function() {
    // Configuración de validación para el formulario de registro
    $("#registerForm").validate({
        rules: {
            roomNumber: { 
                required: function() {
                    return $('#roomNumber').is(':visible');
                },
                minlength: 1
            },
            emailAddress: { 
                required: function() {
                    return $('#emailAddress').is(':visible');
                },
                email: true 
            },
            code: { 
                required: function() {
                    return $('#code').is(':visible');
                },
                minlength: 3
            },
            familyName: { 
                required: function() {
                    return $('#familyName').is(':visible');
                },
                minlength: 2
            },
            surName: { 
                required: function() {
                    return $('#surName').is(':visible');
                },
                minlength: 2
            },
            termsOfUse: { 
                required: function() {
                    return $('#termsOfUse').is(':visible');
                }
            }
        },
        messages: {
            roomNumber: "Por favor ingrese un número de habitación válido",
            emailAddress: {
                required: "Por favor ingrese su dirección de email",
                email: "Por favor ingrese una dirección de email válida"
            },
            code: {
                required: "Por favor ingrese el código de confirmación",
                minlength: "El código debe tener al menos 3 caracteres"
            },
            familyName: {
                required: "Por favor ingrese su nombre",
                minlength: "El nombre debe tener al menos 2 caracteres"
            },
            surName: {
                required: "Por favor ingrese su apellido", 
                minlength: "El apellido debe tener al menos 2 caracteres"
            },
            termsOfUse: "Debe aceptar los términos de uso"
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
        // Manejo especial para checkboxes
        errorPlacement: function (error, element) {
            if (element.is(":checkbox")) {
                $('#termsOfUseVal').append(error);
            } else {
                error.insertAfter(element);
            }
        },
        submitHandler: function(form) {
            // Agregar indicador de carga
            var submitBtn = $(form).find('input[type="submit"]');
            submitBtn.addClass('register-loading');
            submitBtn.prop('disabled', true);
            submitBtn.val('Registrando...');
            
            // Enviar formulario
            form.submit();
        }
    });
    
    // Validación de email personalizada
    $('#emailAddress').on('blur', function() {
        var email = $(this).val();
        if (email && !isValidEmail(email)) {
            $(this).parents('.control-group').addClass('error');
            if (!$(this).siblings('.help-inline').length) {
                $(this).after('<span class="help-inline">Formato de email inválido</span>');
            }
        }
    });
    
    // Validación en tiempo real para campos requeridos
    $('#registerForm input[type="text"], #registerForm input[type="email"]').on('input', function() {
        var $this = $(this);
        var $controlGroup = $this.parents('.control-group');
        
        if ($this.val().length > 0) {
            $controlGroup.removeClass('error');
            $this.siblings('.help-inline').remove();
        }
        
        // Actualizar barra de progreso
        updateProgressBar();
    });
    
    // Manejo especial para términos de uso
    $('#termsOfUse').on('change', function() {
        var $controlGroup = $(this).parents('.control-group');
        if (this.checked) {
            $controlGroup.removeClass('error');
            $('#termsOfUseVal .help-inline').remove();
        }
    });
    
    // Limpiar estados de error al enfocar los campos
    $('#registerForm input').on('focus', function() {
        $(this).parents('.control-group').removeClass('error');
    });
    
    // Auto-focus en el primer campo visible
    var firstField = $('#registerForm input:visible:first');
    if (firstField.length) {
        firstField.focus();
    }
    
    // Animación de entrada para el formulario
    $('.register-form-container').addClass('animated fadeInLeft');
    
    // Inicializar barra de progreso
    updateProgressBar();
});

// Función para validar email
function isValidEmail(email) {
    var emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    return emailRegex.test(email);
}

// Función para actualizar la barra de progreso del formulario
function updateProgressBar() {
    var totalFields = $('#registerForm input[type="text"]:visible, #registerForm input[type="email"]:visible').length;
    var filledFields = $('#registerForm input[type="text"]:visible, #registerForm input[type="email"]:visible').filter(function() {
        return $(this).val().length > 0;
    }).length;
    
    var progress = totalFields > 0 ? (filledFields / totalFields) * 100 : 0;
    
    if ($('.register-progress-bar').length) {
        $('.register-progress-bar').css('width', progress + '%');
    }
}

// Función para mostrar mensaje de error personalizado
function showRegisterError(message) {
    if ($('#registerError').length) {
        $('#registerError .modal-body .padding30').html(message);
        $('#registerError').modal('show');
    } else {
        alert(message);
    }
}

// Función para limpiar el formulario
function clearRegisterForm() {
    $('#registerForm')[0].reset();
    $('#registerForm .control-group').removeClass('error success');
    $('#registerForm .help-inline').remove();
    updateProgressBar();
}

// Función para validar la fortaleza de la contraseña (si se agrega en el futuro)
function validatePasswordStrength(password) {
    var strength = 0;
    var feedback = [];
    
    if (password.length >= 8) strength++;
    else feedback.push("Al menos 8 caracteres");
    
    if (/[a-z]/.test(password)) strength++;
    else feedback.push("Al menos una letra minúscula");
    
    if (/[A-Z]/.test(password)) strength++;
    else feedback.push("Al menos una letra mayúscula");
    
    if (/[0-9]/.test(password)) strength++;
    else feedback.push("Al menos un número");
    
    if (/[^A-Za-z0-9]/.test(password)) strength++;
    else feedback.push("Al menos un carácter especial");
    
    return {
        strength: strength,
        feedback: feedback,
        isStrong: strength >= 4
    };
}