<?php
/**
 * Captive Portal Register Form
 * Formulario de registro para nuevos usuarios
 */

class CaptivePortalRegisterForm {
    
    public static function render($message = '', $userData = [], $zone = '', $redirurl = '', $language = '') {
        global $brand, $hotelName, $hotelSite, $confirmationCode;
        global $askForRoomNumber, $askForEmailAddress, $askForFamilyName, $askForSurName, $askForNewsletter, $askForTermsOfUse;
        
        $actionUrl = "?" . http_build_query(array_filter([
            'action' => 'register',
            'zone' => $zone,
            'redirurl' => $redirurl,
            'language' => $language
        ]));
        
        ob_start();
        ?>
        <!DOCTYPE html>
        <html lang="<?php echo htmlspecialchars($language ?: 'en', ENT_QUOTES, 'UTF-8'); ?>">
        <head>
            <meta charset="utf-8">
            <title><?php echo htmlspecialchars($brand, ENT_QUOTES, 'UTF-8'); ?> - <?php print t('register_string'); ?></title>
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <meta name="description" content="<?php echo htmlspecialchars($brand, ENT_QUOTES, 'UTF-8'); ?> - <?php print t('pageTitle_string'); ?>">
            <meta name="author" content="<?php echo htmlspecialchars($brand, ENT_QUOTES, 'UTF-8'); ?>">
            
            <!-- Incluir estilos modulares -->
            <link href="captiveportal-bootstrap.min.css" media="screen" rel="stylesheet" type="text/css" />
            <link href="modules/assets/css/captiveportal-base-styles.css" media="screen" rel="stylesheet" type="text/css" />
            <link href="modules/assets/css/captiveportal-register-styles.css" media="screen" rel="stylesheet" type="text/css" />
        </head>
        <body>
            <!-- Terms Of Use Modal -->
            <div id="conditions" class="modal fade">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                            <h4 class="modal-title"><?php print t('termsOfUse_string'); ?></h4>
                        </div>
                        <div class="modal-body">
                            <p><?php print t('wifiProvidedBy_string'); ?></p>
                            <div class="padding30 grey">
                                <?php print t('generalUseMessage_string'); ?>
                                <br/><br/>
                                <?php include_once "captiveportal-termsofuse.html"; ?>
                                <div class="clearfix"></div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-primary" data-dismiss="modal"><?php print t('termsOfUseRead_string'); ?></button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Error Modal -->
            <div id="registerError" class="modal fade">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                            <h4 class="modal-title"><?php print t('error_string'); ?></h4>
                        </div>
                        <div class="modal-body">
                            <div class="padding30 grey">
                                <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                                <div class="clearfix"></div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-primary" data-dismiss="modal">Ok</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="container">
                <div class="vertical-text"><?php echo htmlspecialchars($brand, ENT_QUOTES, 'UTF-8'); ?></div>
                
                <div class="col-md-2"></div>
                <div class="col-md-8 martop10p">
                    <div class="row messagebox padding10">
                        <div class="col-md-6">
                            <span class="uppercase"><?php print t('datePrefix_string'); ?> <?php print t('today'); ?></span><br/><br/>
                            <h2><?php print t('registerWelcome_string'); ?></h2>
                            <br/>
                            <?php print t('registerMessage_string'); ?>
                            <br/><br/>
                            
                            <!-- Botón para cambiar a login -->
                            <div class="register-switch-container">
                                <p><?php print t('alreadyHaveAccount_string'); ?></p>
                                <a href="?action=login<?php echo $zone ? '&zone=' . urlencode($zone) : ''; ?><?php echo $redirurl ? '&redirurl=' . urlencode($redirurl) : ''; ?><?php echo $language ? '&language=' . urlencode($language) : ''; ?>" 
                                   class="btn btn-link-login">
                                    <?php print t('loginHere_string'); ?>
                                </a>
                            </div>
                            
                            <br/><br/>
                            <?php echo htmlspecialchars($hotelSite, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        
                        <div class="col-md-6">
                            <form id="registerForm" method="post" action="<?php echo htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8'); ?>">
                                <fieldset>
                                    <div class="register-form-container">
                                        <h3 class="register-form-title"><?php print t('registerFormTitle_string'); ?></h3>
                                        
                                        <?php if ($askForRoomNumber): ?>
                                        <div class="control-group">
                                            <div class="controls">
                                                <input type="text" 
                                                       class="form-control formulaire" 
                                                       id="roomNumber" 
                                                       name="roomNumber" 
                                                       value="<?php echo htmlspecialchars($userData['roomNumber'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" 
                                                       placeholder="<?php print t('roomNumber_string'); ?>">
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if (strlen($confirmationCode) > 0): ?>
                                        <div class="control-group">
                                            <div class="controls">
                                                <input type="text" 
                                                       class="form-control formulaire" 
                                                       id="code" 
                                                       name="code" 
                                                       value="<?php echo htmlspecialchars($userData['code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" 
                                                       placeholder="<?php print t('confirmationCode_string'); ?>">
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($askForEmailAddress): ?>
                                        <div class="control-group">
                                            <div class="controls">
                                                <input type="email" 
                                                       class="form-control formulaire" 
                                                       id="emailAddress" 
                                                       name="emailAddress" 
                                                       value="<?php echo htmlspecialchars($userData['emailAddress'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" 
                                                       placeholder="<?php print t('emailAddress_string'); ?>">
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($askForFamilyName): ?>
                                        <div class="control-group">
                                            <div class="controls">
                                                <input type="text" 
                                                       class="form-control formulaire" 
                                                       id="familyName" 
                                                       name="familyName" 
                                                       value="<?php echo htmlspecialchars($userData['familyName'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" 
                                                       placeholder="<?php print t('familyName_string'); ?>">
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($askForSurName): ?>
                                        <div class="control-group">
                                            <div class="controls">
                                                <input type="text" 
                                                       class="form-control formulaire" 
                                                       id="surName" 
                                                       name="surName" 
                                                       value="<?php echo htmlspecialchars($userData['surName'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" 
                                                       placeholder="<?php print t('surName_string'); ?>">
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($askForNewsletter): ?>
                                        <div class="control-group">
                                            <div class="controls">
                                                <input type="checkbox" 
                                                       name="newsletter" 
                                                       id="newsletter" 
                                                       value="newsletter"
                                                       <?php echo isset($userData['newsletter']) ? 'checked' : ''; ?>>
                                                <label for="newsletter">
                                                    <span></span><?php print t('newsletter_string'); ?>
                                                </label>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($askForTermsOfUse): ?>
                                        <div class="control-group">
                                            <div class="controls">
                                                <input type="checkbox" 
                                                       name="termsOfUse" 
                                                       id="termsOfUse" 
                                                       value="termsOfUse"
                                                       <?php echo isset($userData['termsOfUse']) ? 'checked' : ''; ?>>
                                                <label for="termsOfUse">
                                                    <span></span><?php print t('termsOfUseAccept_string'); ?>
                                                    <a class="curpointer" data-toggle="modal" data-target="#conditions"><?php print t('termsOfUse_string'); ?></a>
                                                </label>
                                            </div>
                                            <span id="termsOfUseVal"></span>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <!-- Botón de registro -->
                                        <div class="control-group">
                                            <div class="controls">
                                                <input type="submit" 
                                                       class="btn btn-signin btn-register right" 
                                                       name="registerSubmit" 
                                                       value="<?php print t('registerButton_string'); ?>">
                                            </div>
                                        </div>
                                        
                                        <!-- Campos ocultos -->
                                        <input type="hidden" name="registerAction" value="create">
                                        <?php if ($zone): ?>
                                            <input type="hidden" name="zone" value="<?php echo htmlspecialchars($zone, ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php endif; ?>
                                        <?php if ($redirurl): ?>
                                            <input type="hidden" name="redirurl" value="<?php echo htmlspecialchars($redirurl, ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php endif; ?>
                                    </div>
                                </fieldset>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-md-2"></div>
            </div>

            <!-- Scripts -->
            <script type="text/javascript" src="captiveportal-jquery-1.11.3.min.js"></script>
            <script type="text/javascript" src="captiveportal-bootstrap.min.js"></script>
            <script type="text/javascript" src="captiveportal-jquery.validate.js"></script>
            <script type="text/javascript" src="modules/assets/js/captiveportal-register-validation.js"></script>
            
            <?php if ($message): ?>
            <script type="text/javascript">
                $(document).ready(function() {
                    $('#registerError').modal('show');
                });
            </script>
            <?php endif; ?>
            
            <script type="text/javascript">
                var build = "<?php print APP_BUILD . " - " . CONF_BUILD; ?>";
            </script>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Procesar formulario de registro
     */
    public static function processRegister() {
        global $ipAddress, $macAddress, $confirmationCode;
        global $askForRoomNumber, $askForEmailAddress, $askForFamilyName, $askForSurName, $askForTermsOfUse;
        
        if (!isset($_POST['registerAction']) || $_POST['registerAction'] !== 'create') {
            return ['success' => false, 'message' => t('invalidRequest_string')];
        }
        
        // Recopilar datos del formulario
        $userData = [
            'familyName' => cleanInput($_POST['familyName'] ?? ''),
            'surName' => cleanInput($_POST['surName'] ?? ''),
            'roomNumber' => cleanInput($_POST['roomNumber'] ?? ''),
            'emailAddress' => cleanInput($_POST['emailAddress'] ?? ''),
            'code' => cleanInput($_POST['code'] ?? ''),
            'newsletter' => isset($_POST['newsletter'])
        ];
        
        // Validaciones
        $errors = [];
        
        // Validar código de confirmación
        if (strlen($confirmationCode) > 0) {
            if ($confirmationCode !== $userData['code']) {
                $errors[] = t('incorrectConfirmationCode_string');
            }
        }
        
        // Validar campos obligatorios
        if ($askForFamilyName && strlen($userData['familyName']) < 2) {
            $errors[] = t('incorrectInput_string') . ' - ' . t('familyName_string');
        }
        
        if ($askForSurName && strlen($userData['surName']) < 2) {
            $errors[] = t('incorrectInput_string') . ' - ' . t('surName_string');
        }
        
        if ($askForRoomNumber && strlen($userData['roomNumber']) < 1) {
            $errors[] = t('incorrectInput_string') . ' - ' . t('roomNumber_string');
        }
        
        if ($askForEmailAddress && !validateEmail($userData['emailAddress'])) {
            $errors[] = t('incorrectInput_string') . ' - ' . t('emailAddress_string');
        }
        
        // Validar términos de uso
        if ($askForTermsOfUse && !isset($_POST['termsOfUse'])) {
            $errors[] = t('termsOfUseValidation_string');
        }
        
        if (!empty($errors)) {
            return ['success' => false, 'message' => implode('<br>', $errors), 'userData' => $userData];
        }
        
        // Crear manejador de autenticación
        $authHandler = new CaptivePortalAuthHandler($ipAddress, $macAddress);
        
        // Intentar registrar
        $result = $authHandler->registerUser($userData);
        
        if ($result['success']) {
            // Establecer variables globales para el login automático
            global $userName, $password;
            $userName = $result['username'];
            $password = $result['password'];
            
            return $result;
        }
        
        $result['userData'] = $userData;
        return $result;
    }
}
?>