<?php
/**
 * Captive Portal Login Form
 * Formulario de inicio de sesión para usuarios existentes
 */

class CaptivePortalLoginForm {
    
    public static function render($message = '', $username = '', $zone = '', $redirurl = '', $language = '') {
        global $brand, $hotelName, $hotelSite;
        
        $actionUrl = "?" . http_build_query(array_filter([
            'action' => 'login',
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
            <title><?php echo htmlspecialchars($brand, ENT_QUOTES, 'UTF-8'); ?> - <?php print t('login_string'); ?></title>
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <meta name="description" content="<?php echo htmlspecialchars($brand, ENT_QUOTES, 'UTF-8'); ?> - <?php print t('pageTitle_string'); ?>">
            <meta name="author" content="<?php echo htmlspecialchars($brand, ENT_QUOTES, 'UTF-8'); ?>">
            
            <!-- Incluir estilos modulares -->
            <link href="captiveportal-bootstrap.min.css" media="screen" rel="stylesheet" type="text/css" />
            <link href="modules/assets/css/captiveportal-base-styles.css" media="screen" rel="stylesheet" type="text/css" />
            <link href="modules/assets/css/captiveportal-login-styles.css" media="screen" rel="stylesheet" type="text/css" />
        </head>
        <body>
            <!-- Error Modal -->
            <div id="loginError" class="modal fade">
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
                            <h2><?php print t('loginWelcome_string'); ?></h2>
                            <br/>
                            <?php print t('loginMessage_string'); ?>
                            <br/><br/>
                            
                            <!-- Botón para cambiar a registro -->
                            <div class="login-switch-container">
                                <p><?php print t('noAccount_string'); ?></p>
                                <a href="?action=register<?php echo $zone ? '&zone=' . urlencode($zone) : ''; ?><?php echo $redirurl ? '&redirurl=' . urlencode($redirurl) : ''; ?><?php echo $language ? '&language=' . urlencode($language) : ''; ?>" 
                                   class="btn btn-link-register">
                                    <?php print t('registerHere_string'); ?>
                                </a>
                            </div>
                            
                            <br/><br/>
                            <?php echo htmlspecialchars($hotelSite, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        
                        <div class="col-md-6">
                            <form id="loginForm" method="post" action="<?php echo htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8'); ?>">
                                <fieldset>
                                    <div class="login-form-container">
                                        <h3 class="login-form-title"><?php print t('loginFormTitle_string'); ?></h3>
                                        
                                        <!-- Campo de usuario/email -->
                                        <div class="control-group">
                                            <div class="controls">
                                                <input type="text" 
                                                       class="form-control formulaire" 
                                                       id="loginUsername" 
                                                       name="loginUsername" 
                                                       value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>" 
                                                       placeholder="<?php print t('usernameOrEmail_string'); ?>"
                                                       required>
                                            </div>
                                        </div>
                                        
                                        <!-- Campo de contraseña -->
                                        <div class="control-group">
                                            <div class="controls">
                                                <input type="password" 
                                                       class="form-control formulaire" 
                                                       id="loginPassword" 
                                                       name="loginPassword" 
                                                       placeholder="<?php print t('password_string'); ?>"
                                                       required>
                                            </div>
                                        </div>
                                        
                                        <!-- Botón de login -->
                                        <div class="control-group">
                                            <div class="controls">
                                                <input type="submit" 
                                                       class="btn btn-signin btn-login right" 
                                                       name="loginSubmit" 
                                                       value="<?php print t('loginButton_string'); ?>">
                                            </div>
                                        </div>
                                        
                                        <!-- Campos ocultos -->
                                        <input type="hidden" name="loginAction" value="authenticate">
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
            <script type="text/javascript" src="modules/assets/js/captiveportal-login-validation.js"></script>
            
            <?php if ($message): ?>
            <script type="text/javascript">
                $(document).ready(function() {
                    $('#loginError').modal('show');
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
     * Procesar formulario de login
     */
    public static function processLogin() {
        global $ipAddress, $macAddress;
        
        if (!isset($_POST['loginAction']) || $_POST['loginAction'] !== 'authenticate') {
            return ['success' => false, 'message' => t('invalidRequest_string')];
        }
        
        $username = cleanInput($_POST['loginUsername'] ?? '');
        $password = cleanInput($_POST['loginPassword'] ?? '');
        
        if (empty($username) || empty($password)) {
            return ['success' => false, 'message' => t('missingCredentials_string')];
        }
        
        // Crear manejador de autenticación
        $authHandler = new CaptivePortalAuthHandler($ipAddress, $macAddress);
        
        // Intentar autenticar
        $result = $authHandler->authenticateUser($username, $password);
        
        if ($result['success']) {
            // Establecer variables globales para el login automático
            global $userName, $password;
            $userName = $result['username'];
            $password = $result['password'];
            
            return $result;
        }
        
        return $result;
    }
}
?>