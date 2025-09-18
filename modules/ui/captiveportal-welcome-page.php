<?php
/**
 * Captive Portal Welcome Page
 * Página principal que permite elegir entre login y registro
 */

class CaptivePortalWelcomePage {
    
    public static function render($zone = '', $redirurl = '', $language = '') {
        global $brand, $hotelName, $hotelSite, $validLanguages;
        
        ob_start();
        ?>
        <!DOCTYPE html>
        <html lang="<?php echo htmlspecialchars($language ?: 'en', ENT_QUOTES, 'UTF-8'); ?>">
        <head>
            <meta charset="utf-8">
            <title><?php echo htmlspecialchars($brand, ENT_QUOTES, 'UTF-8'); ?> - Accès WIFI</title>
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <meta name="description" content="<?php echo htmlspecialchars($brand, ENT_QUOTES, 'UTF-8'); ?> - <?php print t('pageTitle_string'); ?>">
            <meta name="author" content="<?php echo htmlspecialchars($brand, ENT_QUOTES, 'UTF-8'); ?>">
            
            <!-- Incluir estilos modulares -->
            <link href="captiveportal-bootstrap.min.css" media="screen" rel="stylesheet" type="text/css" />
            <link href="modules/assets/css/captiveportal-base-styles.css" media="screen" rel="stylesheet" type="text/css" />
            <link href="modules/assets/css/captiveportal-welcome-styles.css" media="screen" rel="stylesheet" type="text/css" />
        </head>
        <body>
            <div class="container">
                <div class="vertical-text"><?php echo htmlspecialchars($brand, ENT_QUOTES, 'UTF-8'); ?></div>
                
                <div class="col-md-2"></div>
                <div class="col-md-8 martop10p">
                    <div class="row messagebox padding10">
                        <!-- Información de bienvenida -->
                        <div class="col-md-6">
                            <span class="uppercase"><?php print t('datePrefix_string'); ?> <?php print t('today'); ?></span><br/><br/>
                            <h2><?php print t('welcome_string'); ?></h2>
                            <br/>
                            <?php print t('welcomeMessage_string'); ?>
                            <br/><br/>
                            
                            <!-- Información adicional -->
                            <div class="welcome-info">
                                <h4><?php print t('howToConnect_string'); ?></h4>
                                <ul class="connection-steps">
                                    <li><?php print t('step1_string'); ?> <strong><?php print t('loginOption_string'); ?></strong> <?php print t('ifExistingUser_string'); ?></li>
                                    <li><?php print t('step2_string'); ?> <strong><?php print t('registerOption_string'); ?></strong> <?php print t('ifNewUser_string'); ?></li>
                                    <li><?php print t('step3_string'); ?> <?php print t('enjoyInternet_string'); ?></li>
                                </ul>
                            </div>
                            
                            <br/><br/>
                            <?php echo htmlspecialchars($hotelSite, ENT_QUOTES, 'UTF-8'); ?>
                            
                            <!-- Selector de idioma -->
                            <?php if (count($validLanguages) > 1): ?>
                            <div class="language-selector">
                                <span> - </span>
                                <?php foreach ($validLanguages as $lang): ?>
                                    <?php
                                    $link = "http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
                                    if (parse_url($link, PHP_URL_QUERY)) {
                                        if (strpos($link, "language=") !== false) {
                                            $link = preg_replace("@language=..@", "language=$lang", $link);
                                        } else {
                                            $link .= "&language=$lang";
                                        }
                                    } else {
                                        $link .= "?language=$lang";
                                    }
                                    $link = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');
                                    ?>
                                    <a href="<?php echo $link; ?>" class="language-link"><?php echo $lang; ?></a>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Panel de opciones -->
                        <div class="col-md-6">
                            <div class="welcome-options-container">
                                <h3 class="options-title"><?php print t('chooseOption_string'); ?></h3>
                                
                                <!-- Opción de Login -->
                                <div class="option-card login-option">
                                    <div class="option-icon">
                                        <i class="icon-user"></i>
                                    </div>
                                    <div class="option-content">
                                        <h4><?php print t('existingUser_string'); ?></h4>
                                        <p><?php print t('loginDescription_string'); ?></p>
                                        <a href="?action=login<?php echo $zone ? '&zone=' . urlencode($zone) : ''; ?><?php echo $redirurl ? '&redirurl=' . urlencode($redirurl) : ''; ?><?php echo $language ? '&language=' . urlencode($language) : ''; ?>" 
                                           class="btn btn-signin btn-login-primary">
                                            <?php print t('loginButton_string'); ?>
                                        </a>
                                    </div>
                                </div>
                                
                                <!-- Separador -->
                                <div class="options-separator">
                                    <span><?php print t('or_string'); ?></span>
                                </div>
                                
                                <!-- Opción de Registro -->
                                <div class="option-card register-option">
                                    <div class="option-icon">
                                        <i class="icon-plus"></i>
                                    </div>
                                    <div class="option-content">
                                        <h4><?php print t('newUser_string'); ?></h4>
                                        <p><?php print t('registerDescription_string'); ?></p>
                                        <a href="?action=register<?php echo $zone ? '&zone=' . urlencode($zone) : ''; ?><?php echo $redirurl ? '&redirurl=' . urlencode($redirurl) : ''; ?><?php echo $language ? '&language=' . urlencode($language) : ''; ?>" 
                                           class="btn btn-signin btn-register-primary">
                                            <?php print t('registerButton_string'); ?>
                                        </a>
                                    </div>
                                </div>
                                
                                <!-- Información adicional -->
                                <div class="additional-info">
                                    <small>
                                        <i class="icon-info"></i>
                                        <?php print t('secureConnection_string'); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-2"></div>
            </div>

            <!-- Scripts -->
            <script type="text/javascript" src="captiveportal-jquery-1.11.3.min.js"></script>
            <script type="text/javascript" src="captiveportal-bootstrap.min.js"></script>
            <script type="text/javascript" src="modules/assets/js/captiveportal-welcome.js"></script>
            
            <script type="text/javascript">
                var build = "<?php print APP_BUILD . " - " . CONF_BUILD; ?>";
            </script>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }
}
?>