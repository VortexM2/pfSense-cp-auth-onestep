<?php
/**
 * Captive Portal Main Controller
 * Sistema modular de portal cautivo con flujos de login y registro
 * 
 * @version 1.0.0
 * @build 2025091801
 */

// Agregar headers de seguridad
header("Expires: 0");
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Connection: close");
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");

define("APP_BUILD", "Captive Portal Modular v1.0.0 2025091801");

// Autoloader para módulos
function loadModule($modulePath) {
    $fullPath = __DIR__ . '/modules/' . $modulePath;
    if (file_exists($fullPath)) {
        require_once $fullPath;
        return true;
    }
    error_log("Module not found: " . $fullPath);
    return false;
}

// Cargar configuración
require_once "captiveportal-config.php";

// Cargar módulos principales
loadModule('auth/captiveportal-auth-handler.php');
loadModule('ui/captiveportal-welcome-page.php');
loadModule('ui/captiveportal-login-form.php');
loadModule('ui/captiveportal-register-form.php');

// Variables globales (compatibilidad con pfSense)
global $brand, $hotelName, $hotelSite, $identificator;
global $today, $build, $userName, $password;
global $confirmationCode;
global $language, $validLanguages;
global $emailAddress, $roomNumber, $familyName, $surName, $code;
global $zone, $redirurl;
global $askForRoomNumber, $askForEmailAddress, $askForFamilyName, $askForSurName, $askForNewsletter, $askForTermsOfUse;
global $UPDATE;

// Función mejorada para obtener MAC address
function getMacAddress($ipAddress) {
    $macAddress = null;
    
    // Usar función nativa de pfSense si está disponible
    if (function_exists('pfSense_ip_to_mac')) {
        $tmpres = pfSense_ip_to_mac($ipAddress);
        if (is_array($tmpres) && isset($tmpres['macaddr'])) {
            return strtolower($tmpres['macaddr']);
        }
    }
    
    // Fallback para FreeBSD/pfSense
    $arp = shell_exec("arp " . escapeshellarg($ipAddress));
    if ($arp) {
        $lines = explode(" ", $arp);
        if (!empty($lines[3]) && preg_match('/^([0-9a-fA-F]{2}[:-]){5}[0-9a-fA-F]{2}$/', $lines[3])) {
            return strtolower($lines[3]);
        }
    }
    
    return "fa:ke:ma:c:ad:dr"; // Fallback
}

// Get IP and mac address
$ipAddress=$_SERVER['REMOTE_ADDR'];

// Validar IP address
if (!filter_var($ipAddress, FILTER_VALIDATE_IP)) {
    error_log("Invalid IP address: " . $ipAddress);
    WelcomePage("Error de dirección IP");
    die();
}

// Usar función mejorada para MAC
$macAddress = getMacAddress($ipAddress);
$badCheck = false;

// Clean input function
function cleanInput($input) {
    if ($input === null || $input === '') {
        return '';
    }
    
    // Sanitización mejorada
    $input = trim($input);
    $input = stripslashes($input);
    
    $search = array(
        '@<script[^>]*?>.*?</script>@si',   // strip out javascript
        '@<[\/\!]*?[^<>]*?>@si',            // strip out HTML tags
        '@<style[^>]*?>.*?</style>@siU',    // strip style tags properly
        '@<![\s\S]*?--[ \t\n\r]*>@',        // strip multi-line comments
        '@<\?php.*?\?>@si',                 // Protección contra PHP injection
        '@javascript:@i',                   // Protección contra javascript:
        '@vbscript:@i',                     // Protección contra vbscript:
        '@onload=@i',                       // Protección contra eventos
        '@onerror=@i'                       // Protección contra eventos
    );
    
    $output = preg_replace($search, '', $input);
    return htmlspecialchars($output, ENT_QUOTES, 'UTF-8');
}

function slog($string) {
	print "<p style=color:red>Value: $string</p>";
}

// Credit to http://stackoverflow.com/a/4356295/2635443
function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

// Función de validación de email mejorada
function validateEmail($email) {
    if (empty($email)) return false;
    
    // Validación más estricta
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    
    // Verificar formato básico
    if (!preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $email)) {
        return false;
    }
    
    return true;
}

// Función de validación de URL mejorada
function validateRedirUrl($url) {
    if (empty($url)) return '';
    
    // Validar que sea una URL válida
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return '';
    }
    
    // Verificar que no contenga scripts maliciosos
    $url = cleanInput($url);
    
    return $url;
}

/**
 * Captive Portal Router Class
 * Maneja el routing y la lógica principal del portal cautivo
 */
class CaptivePortalRouter {
    private $authHandler;
    private $ipAddress;
    private $macAddress;
    private $language;
    private $zone;
    private $redirurl;
    
    public function __construct() {
        $this->initializeEnvironment();
        $this->authHandler = new CaptivePortalAuthHandler();
    }
    
    /**
     * Inicializar variables de entorno y seguridad
     */
    private function initializeEnvironment() {
        // Obtener IP y validar
        $this->ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
        if (!filter_var($this->ipAddress, FILTER_VALIDATE_IP)) {
            error_log("Invalid IP address: " . $this->ipAddress);
            $this->renderError("Error de dirección IP");
            die();
        }
        
        // Obtener MAC address
        $this->macAddress = $this->getMacAddress($this->ipAddress);
        
        // Procesar parámetros GET de forma segura
        $this->language = $this->cleanInput($_GET['language'] ?? 'en');
        if (!in_array($this->language, $GLOBALS['validLanguages'])) {
            $this->language = 'en';
        }
        
        $this->zone = $this->cleanInput($_GET['zone'] ?? '');
        if (!preg_match('/^[a-zA-Z0-9_-]*$/', $this->zone)) {
            $this->zone = '';
        }
        
        $this->redirurl = $this->validateRedirUrl($_GET['redirurl'] ?? '');
    }
    
    /**
     * Punto de entrada principal - routing
     */
    public function handleRequest() {
        global $language, $zone, $redirurl;
        
        // Establecer variables globales para compatibilidad
        $language = $this->language;
        $zone = $this->zone;
        $redirurl = $this->redirurl;
        
        // Determinar acción basada en parámetros
        $action = $_GET['action'] ?? $_POST['action'] ?? 'welcome';
        
        switch ($action) {
            case 'login':
                $this->handleLogin();
                break;
                
            case 'register':
                $this->handleRegister();
                break;
                
            case 'process_login':
                $this->processLogin();
                break;
                
            case 'process_register':
                $this->processRegister();
                break;
                
            case 'welcome':
            default:
                $this->showWelcome();
                break;
        }
    }
    
    /**
     * Mostrar página de bienvenida con opciones
     */
    private function showWelcome() {
        $welcomePage = new CaptivePortalWelcomePage();
        echo $welcomePage->render();
    }
    
    /**
     * Mostrar formulario de login
     */
    private function handleLogin() {
        $loginForm = new CaptivePortalLoginForm();
        echo $loginForm->render();
    }
    
    /**
     * Mostrar formulario de registro
     */
    private function handleRegister() {
        $registerForm = new CaptivePortalRegisterForm();
        echo $registerForm->render();
    }
    
    /**
     * Procesar intento de login
     */
    private function processLogin() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->showWelcome();
            return;
        }
        
        $username = $this->cleanInput($_POST['username'] ?? '');
        $password = $this->cleanInput($_POST['password'] ?? '');
        
        if (empty($username) || empty($password)) {
            $loginForm = new CaptivePortalLoginForm();
            echo $loginForm->render('Por favor complete todos los campos');
            return;
        }
        
        $result = $this->authHandler->authenticateUser($username, $password, $this->macAddress);
        
        if ($result['success']) {
            $this->redirectToInternet();
        } else {
            $loginForm = new CaptivePortalLoginForm();
            echo $loginForm->render($result['error'] ?? 'Error de autenticación');
        }
    }
    
    /**
     * Procesar registro de nuevo usuario
     */
    private function processRegister() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->showWelcome();
            return;
        }
        
        // Validar términos de uso si están habilitados
        if ($GLOBALS['askForTermsOfUse'] && !isset($_POST['termsOfUse'])) {
            $registerForm = new CaptivePortalRegisterForm();
            echo $registerForm->render('Debe aceptar los términos de uso');
            return;
        }
        
        $userData = $this->extractUserData($_POST);
        $validationResult = $this->validateUserData($userData);
        
        if (!$validationResult['valid']) {
            $registerForm = new CaptivePortalRegisterForm();
            echo $registerForm->render($validationResult['error']);
            return;
        }
        
        $result = $this->authHandler->registerUser($userData, $this->macAddress);
        
        if ($result['success']) {
            // Auto-login después del registro exitoso
            $loginResult = $this->authHandler->authenticateUser(
                $result['username'], 
                $result['password'], 
                $this->macAddress
            );
            
            if ($loginResult['success']) {
                $this->redirectToInternet();
            } else {
                $loginForm = new CaptivePortalLoginForm();
                echo $loginForm->render('Registro exitoso. Por favor inicie sesión.');
            }
        } else {
            $registerForm = new CaptivePortalRegisterForm();
            echo $registerForm->render($result['error'] ?? 'Error en el registro');
        }
    }
    
    /**
     * Extraer datos del usuario del POST
     */
    private function extractUserData($postData) {
        return [
            'familyName' => $this->cleanInput($postData['familyName'] ?? ''),
            'surName' => $this->cleanInput($postData['surName'] ?? ''),
            'roomNumber' => $this->cleanInput($postData['roomNumber'] ?? ''),
            'emailAddress' => $this->cleanInput($postData['emailAddress'] ?? ''),
            'code' => $this->cleanInput($postData['code'] ?? ''),
            'newsletter' => isset($postData['newsletter']) ? 1 : 0
        ];
    }
    
    /**
     * Validar datos del usuario
     */
    private function validateUserData($userData) {
        global $askForFamilyName, $askForSurName, $askForRoomNumber, $askForEmailAddress, $confirmationCode;
        
        // Validar nombre
        if ($askForFamilyName && strlen($userData['familyName']) < 2) {
            return ['valid' => false, 'error' => 'El nombre debe tener al menos 2 caracteres'];
        }
        
        // Validar apellido
        if ($askForSurName && strlen($userData['surName']) < 2) {
            return ['valid' => false, 'error' => 'El apellido debe tener al menos 2 caracteres'];
        }
        
        // Validar número de habitación
        if ($askForRoomNumber && strlen($userData['roomNumber']) < 1) {
            return ['valid' => false, 'error' => 'Por favor ingrese el número de habitación'];
        }
        
        // Validar email
        if ($askForEmailAddress && !$this->validateEmail($userData['emailAddress'])) {
            return ['valid' => false, 'error' => 'Por favor ingrese un email válido'];
        }
        
        // Validar código de confirmación
        if (!empty($confirmationCode) && $userData['code'] !== $confirmationCode) {
            return ['valid' => false, 'error' => 'Código de confirmación incorrecto'];
        }
        
        return ['valid' => true];
    }
    
    /**
     * Redireccionar a internet después de autenticación exitosa
     */
    private function redirectToInternet() {
        $url = !empty($this->redirurl) ? $this->redirurl : 'https://www.google.com';
        
        // Para pfSense, usar el método específico de redirección
        if (function_exists('pfSensePortal_redirect')) {
            pfSensePortal_redirect($url);
        } else {
            header("Location: " . $url);
        }
        exit();
    }
    
    /**
     * Función para obtener MAC address (mejorada)
     */
    private function getMacAddress($ipAddress) {
        // Usar función nativa de pfSense si está disponible
        if (function_exists('pfSense_ip_to_mac')) {
            $tmpres = pfSense_ip_to_mac($ipAddress);
            if (is_array($tmpres) && isset($tmpres['macaddr'])) {
                return strtolower($tmpres['macaddr']);
            }
        }
        
        // Fallback para FreeBSD/pfSense
        $arp = shell_exec("arp " . escapeshellarg($ipAddress));
        if ($arp) {
            $lines = explode(" ", $arp);
            if (!empty($lines[3]) && preg_match('/^([0-9a-fA-F]{2}[:-]){5}[0-9a-fA-F]{2}$/', $lines[3])) {
                return strtolower($lines[3]);
            }
        }
        
        return "fa:ke:ma:c:ad:dr"; // Fallback
    }
    
    /**
     * Limpiar input (compatible con función global)
     */
    private function cleanInput($input) {
        return cleanInput($input);
    }
    
    /**
     * Validar email (compatible con función global)
     */
    private function validateEmail($email) {
        return validateEmail($email);
    }
    
    /**
     * Validar URL de redirección (compatible con función global)
     */
    private function validateRedirUrl($url) {
        return validateRedirUrl($url);
    }
    
    /**
     * Renderizar página de error
     */
    private function renderError($message) {
        $welcomePage = new CaptivePortalWelcomePage();
        echo $welcomePage->render($message);
    }
}

// Funciones globales heredadas (para compatibilidad)
			$parameters['emailAddress'] = $emailAddress;
			$parameters['macAddress'] = $macAddress;
			$parameters['ipAddress'] = $ipAddress;
			$parameters['regDate'] = $regDate;
			$parameters['identificator'] = $identificator;
			$parameters['newsletter'] = $newsletter;

			if ($UPDATE == true)
			{
				if (!$statement = $db->prepare("SELECT * FROM reg_users WHERE macAddress = ? AND emailAddress = ? LIMIT 1"))
					$dbError($db, t('databaseRegisterErrorMessage_string')." (1) :");
				else
				{
					$statement->bind_param('ss', $macAddress, $emailAddress);
					if (!$statement->execute())
						dbError($db, t('databaseRegisterErrorMessage_string')." (1) :");
					$statement->store_result();
					if ($statement->num_rows != 0)
					{
						$statement->close();
						if (!$statement = $db->prepare("UPDATE reg_users SET familyName = ?, surName = ?, roomNumber = ?, emailAddress = ?, macAddress = ?, ipAddress = ?, regDate = ?, identificator = ?, newsletter = ? WHERE macAddress = ? AND emailAddress = ?"))
							dbError($db, t('databaseRegisterErrorMessage_string')." (1) :");
						else
						{
							$statement->bind_param("sssssssssss", $parameters['familyName'], $parameters['surName'], $parameters['roomNumber'], $parameters['emailAddress'], $parameters['macAddress'], $parameters['ipAddress'], $parameters['regDate'], $parameters['identificator'], $parameters['newsletter'], $parameters['macAddress'], $parameters['emailAddress']);
							if (!$statement->execute())
								dbError($db, t('databaseRegisterErrorMessage_string')." (1) :");
							$statement->close();
						}
					}
					else
					{
						$statement->close();
						$create = true;
					}
				}
			}
			else
				$create = true;

			// I know this is dirty, but I don't feel like recoding everything into subfunctions
			if ($create == true)
			{
				if (!$statement = $db->prepare("INSERT INTO reg_users (familyName, surName, roomNumber, emailAddress, macAddress, ipAddress, regDate, identificator, newsletter) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"))
					dbErrror($db, t('databaseRegisterErrorMessage_string')." (1) :");
				else
				{
					$statement->bind_param("sssssssss", $parameters['familyName'], $parameters['surName'], $parameters['roomNumber'], $parameters['emailAddress'], $parameters['macAddress'], $parameters['ipAddress'], $parameters['regDate'], $parameters['identificator'], $parameters['newsletter']);
					if (!$statement->execute())
						dbError($db, t('databaseRegisterErrorMessage_string')." (1) :");
					$statement->close();
				}
			}

			// Mejorar generación de credenciales RADIUS
			$userName = '';
			$password = '';
			
			// Construir username de forma más segura
			if (!empty($emailAddress) && !empty($roomNumber)) {
				$userName = $emailAddress . $roomNumber;
			} elseif (!empty($familyName) && !empty($surName)) {
				$userName = $familyName . $surName . $emailAddress . $roomNumber;
			}
			
			// Construir password de forma más segura
			if (!empty($familyName) && !empty($surName)) {
				$password = $familyName . $surName;
			} elseif (!empty($emailAddress) && !empty($roomNumber)) {
				$password = $emailAddress . $roomNumber . $familyName . $surName;
			}
			
			// Asegurar que las credenciales no estén vacías
			if (empty($userName)) {
				$userName = generateRandomString(12);
			}
			if (empty($password)) {
				$password = generateRandomString(16);
			}
			
			// Validar longitud mínima
			if (strlen($userName) < 3) {
				$userName .= generateRandomString(8);
			}
			if (strlen($password) < 6) {
				$password .= generateRandomString(10);
			}

			if (!$statement = $db->prepare("SELECT username FROM radcheck WHERE username = ?"))
				dbError($db, t('databaseRegisterErrorMessage_string')." (2) :");
			else
			{
				$statement->bind_param("s", $userName);
				if (!$statement->execute())
					dbError($db, t('databaseRegisterErrorMessage_string')." (2) :");

				$statement->store_result();
				if ($statement->num_rows != 0)
				{
					$statement->close();
					if (!$statement = $db->prepare("UPDATE radcheck SET value = ? WHERE username = ?"))
						dbError($db, t('databaseRegisterErrorMessage_string')." (2) :");
					else
					{
						$statement->bind_param("ss", $password, $userName);
						if (!$statement->execute())
							dbError($db, t('databaseRegisterErrorMessage_string')." (2) :");
					}
				}
				else
				{
					$statement->close();
					if (!$statement = $db->prepare("INSERT INTO radcheck (username, attribute, op, value) VALUES (?, 'Cleartext-Password', ':=', ?)"))
						dbError($db, t('databaseRegisterErrorMessage_string')." (2) :");
					else
					{
						$statement->bind_param("ss", $userName, $password);
						if (!$statement->execute())
							dbError($db, t('databaseRegisterErrorMessage_string')." (2) :");
					}
				}
			}

			$statement->close();
			if (!$statement = $db->prepare("SELECT username FROM radusergroup WHERE username = ?"))
				dbError($db, t('databaseRegisterErrorMessage_string')." (3)a :");
			else
			{
				$statement->bind_param("s", $userName);
				if (!$statement->execute())
					dbError($db, t('databaseRegisterErrorMessage_string')." (3) :");
				else
				{
					$statement->store_result();
					if ($statement->num_rows == 0)
					{
						$statement->close();
						if (!$statement = $db->prepare("INSERT INTO radusergroup (username, groupname) VALUES (?, 'Free')"))
							dbError($db, t('databaseRegisterErrorMessage_string')." (3) :");
						else
						{
							$statement->bind_param("s", $userName);
							if (!$statement->execute())
								dbError($db, t('databaseRegisterErrorMessage_string')." (3) :");
							$statement->close();
						}
					}
				}
			}
			$db->close();
			Login();
		}
		else {
			// Log del error de MAC address
			error_log("Invalid MAC address for IP: " . $ipAddress);
			WelcomePage(t('macAdressErrorMessage_string'));
			die();
		}
	}
}
else
	WelcomePage('', $emailAddress, $roomNumber, $familyName, $surName, $code);

function Login()
{
	global $userName;
	global $password;
	
	// Escapar variables para prevenir XSS
	$safeUserName = htmlspecialchars($userName, ENT_QUOTES, 'UTF-8');
	$safePassword = htmlspecialchars($password, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html>
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<meta http-equiv="X-Content-Type-Options" content="nosniff">
		<meta http-equiv="X-Frame-Options" content="DENY">
		<meta http-equiv="Content-Security-Policy" content="default-src 'self'; script-src 'self' 'unsafe-inline';">
	</head>
	<!-- Do not modify anything in this form as pfSense needs it exactly that way -->
	<body>
		<?php print t('noScript_string'); ?>
		<form name="loginForm" method="post" action="$PORTAL_ACTION$">
			<input name="auth_user" type="hidden" value="<?php echo $safeUserName; ?>">
			<input name="auth_pass" type="hidden" value="<?php echo $safePassword; ?>">
			<input name="zone" type="hidden" value="$PORTAL_ZONE$">
			<input name="redirurl" type="hidden" value="$PORTAL_REDIRURL$">
			<input id="submitbtn" name="accept" type="submit" value="Continue">
		</form>
		<script type="text/javascript">
			// Agregar pequeño delay para mejor compatibilidad
			setTimeout(function() {
				document.getElementById("submitbtn").click();
			}, 100);
		</script>
	</body>
</html>
<?php
}

function WelcomePage($message = '', $emailAddress = '', $roomNumber = '', $familyName = '', $surName = '', $code = '')
{
	global $brand;
	global $hotelName;
	global $hotelSite;
	global $today;
	global $build;
	global $confirmationCode;
	global $language, $validLanguages;

	global $emailAddress, $roomNumber, $familyName, $surName, $code;
	global $zone, $redirurl;

	global $askForRoomNumber, $askForEmailAddress, $askForFamilyName, $askForSurName, $askForNewsletter, $askForTermsOfUse;

?>
<!DOCTYPE html>
<!--<?php echo $build."\n"; ?>-->
<html lang="<?php echo $language; ?>">
	<head>
		<meta charset="utf-8">
		<title><?php echo $brand; ?> - Accès WIFI</title>
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<meta name="description" content="<?php echo $brand; ?> - <?php print t('pageTitle_string'); ?>">
		<meta name="author" content="<?php echo $brand; ?>">

		<link href="captiveportal-bootstrap.min.css" media="screen" rel="stylesheet" type="text/css" />

		<style type="text/css">
body {
  background:url('captiveportal-background.jpg') fixed center #2266DD;
  background-repeat: no-repeat;
  background-size: 100%;
}

body, html {
    height: 100%;
}

.btn {
    font-weight: 700;
    height: 36px;
    -moz-user-select: none;
    -webkit-user-select: none;
    user-select: none;
    cursor: default;
}

.form-signin input[type=email],
.form-signin input[type=password],
.form-signin input[type=text],
.form-signin button {
    width: 100%;
    display: block;
    margin-bottom: 10px;
    z-index: 1;
    position: relative;
    -moz-box-sizing: border-box;
    -webkit-box-sizing: border-box;
    box-sizing: border-box;
}

.form-signin .form-control:focus {
    border-color: rgb(104, 145, 162);
    outline: 0;
    -webkit-box-shadow: inset 0 1px 1px rgba(0,0,0,.075),0 0 8px rgb(104, 145, 162);
    box-shadow: inset 0 1px 1px rgba(0,0,0,.075),0 0 8px rgb(104, 145, 162);
}

.btn.btn-signin {
    background-color: #FB0E0E;
    padding: 5px;
    font-weight: 700;
    font-size: 14px;
    height: 36px;
    -moz-border-radius: 3px;
    -webkit-border-radius: 3px;
    border-radius: 3px;
    border: 1px;
    -o-transition: all 0.218s;
    -moz-transition: all 0.218s;
    -webkit-transition: all 0.218s;
    transition: all 0.218s;
	color: #FFFFFF;
}

.btn.btn-signin:hover,
.btn.btn-signin:active,
.btn.btn-signin:focus {
    background-color: #FA6C1D;
}

.martop10p {
	margin-top: 10%;
}

.uppercase {
	text-transform: uppercase;
}

.messagebox {
	/*background-color: #EEEEEE;*/
	background: rgba(238,238,238,0.7);

}

.formulaire {
	color: #FFFFFF;
	background-color: #8BB6C8;
	direction: ltr;
    height: 44px;
    font-size: 16px;
}

.form-control::-webkit-input-placeholder { color: white; }
.form-control:-moz-placeholder { color: white; }
.form-control::-moz-placeholder { color: white; }
.form-control:-ms-input-placeholder { color: white; }
.form-control {
	margin-bottom: 3px;
}

.padding10 {
	padding: 10px;
}

.curpointer {
	cursor: pointer;
}

.logo {
	position: absolute;
	float: left;
	left: 10px;
	opacity: 0.7;
	height: 100%;
}

.vertical-text {
    -moz-transform-origin:0 50%;
    -moz-transform:rotate(-90deg) translate(-50%, 50%);
    -webkit-transform-origin:0 50%;
    -webkit-transform:rotate(-90deg) translate(-50%, 50%);
    -o-transform-origin:0 50%;
    -o-transform:rotate(-90deg) translate(-50%, 50%);
    -ms-transform-origin:0 50%;
    -ms-transform:rotate(-90deg) translate(-50%, 50%);
    transform-origin:0 50%;
    transform:rotate(-90deg) translate(-50%, 50%);
    position:absolute;
    top:0;
    bottom:0;
    left: -50px;
    height:2em; /* line-height of .wrapper div:first-child span */
    margin:auto;
    font-weight:bold;
    line-height:2em; /* Copy to other locations */
    color: #FFF;
    opacity: 0.7;
    font-size: 15vh;
}

.right {
	float: right;
}

label {
	font-weight: normal;
}

/* Nice CSS checkbox */
input[type="checkbox"] {
	opacity: 0.9;
	position: absolute;
	left: -9999px;
}
input[type="checkbox"] + label span {
    display:inline-block;
	left: 14px;
    width:19px;
    height:19px;
    margin:-1px 4px 0 0;
    vertical-align:middle;
    background:url(captiveportal-check_radio_sheet.png) left top no-repeat;
    cursor:pointer;
}
input[type="checkbox"]:checked + label span {
    background:url(captiveportal-check_radio_sheet.png) -19px top no-repeat;
}

.modal .modal-body {
    max-height: 420px;
    overflow-y: auto;
	background-color: #EEEEEE;
}

.modal-content {
	background-color: #FA6C1D;
}

		</style>
		<script type="text/javascript" src="captiveportal-jquery-1.11.3.min.js"></script>
		<script type="text/javascript" src="captiveportal-bootstrap.min.js"></script>
	</head>
	<body>
		<!-- Terms Of Use Modal -->
		<div id="conditions" class="modal fade">
			<div class="modal-dialog">
				<div class="modal-content">
					<div class="modal-header">
						<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
							<h4 class="modal-title"><?php print t('termsOfUse_string'); ?></h4>
					</div>
						<div class="modal-body">
							<p><?php print t('wifiProvidedBy_string'); ?></p>
							<div class="padding30 grey">
								<?php print t('generalUseMessage_string'); ?>
								<br/>
								<br/>
								<?php include "captiveportal-termsofuse.html"; ?>
								<div class="clearfix"></div>
							</div>
						</div>
					<div class="modal-footer">
				<button type="button" class="btn btn-primary" data-dismiss="modal"><?php print t('termsOfUseRead_string'); ?></button>
					</div>
				</div>
			</div>
		</div>

		<!-- Terms Of Use Error modal -->
		<div id="erreur" class="modal fade">
			<div class="modal-dialog">
				<div class="modal-content">
					<div class="modal-header">
						<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
							<h4 class="modal-title"><?php print t('error_string'); ?></h4>
					</div>
						<div class="modal-body">
							<div class="padding30 grey">
								<?php echo $message; ?>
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
			<div class="vertical-text"><?php echo $brand; ?></div>
			<!--<img class="logo" src="captiveportal-sidelogo.png"> Obsolete png logo -->
			<div class="col-md-2"></div>
			<div class="col-md-8 martop10p">
				<div class="row messagebox padding10">
					<div class="col-md-6">
						<span class="uppercase"> <?php print t('datePrefix_string'); print " "; print t('today'); ?></span><br/><br/>
						<h2><?php print t('welcome_string'); ?></h2>
						<br/>
						<?php print t('welcomeMessage_string'); ?>
						<br/><br/><br/><br/><br/>
						<?php
						echo $hotelSite;
						if (count($validLanguages) > 1) {
							echo "  -  ";
							foreach ($validLanguages as &$lang) {
								$link="http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
								if (parse_url($link, PHP_URL_QUERY)) {
									if (strpos($link, "language=") !== false)
										$link=preg_replace("@language=..@", "language=$lang", $link);
									else
										$link=$link .= "&language=$lang";
								}
								else
									$link=$link .= "?language=$lang";
								$link=htmlspecialchars($link, ENT_QUOTES, 'UTF-8' );
								echo "<a href=\"$link\">$lang</a> ";
							}
						}
						?>
					</div>
					<div class="col-md-6">
						<form id="enregistrement" method='post' action="?<?php if (isset($zone)) echo "zone=$zone"; if (isset($redirurl)) echo "&redirurl=$redirurl"; if (isset($language)) echo "&language=$language"; ?>">
							<fieldset>
								<?php if ($askForRoomNumber == true) { ?>
								<div class="control-group">
									<div class="controls">
										<input type="text" class="form-control formulaire" id="roomNumber" name="roomNumber" value="<?php echo $roomNumber; ?>" placeholder="<?php print t('roomNumber_string'); ?>">
									</div>
								</div>
								<?php
								}
								if (strlen($confirmationCode) > 0) { ?>
									<div class="control-group">
										<div class="controls">
											<input type="text" class="form-control formulaire" id="code" name="code" value="<?php echo $code; ?>" placeholder="<?php print t('confirmationCode_string'); ?>">
										</div>
									</div>
								<?php
								}
								if ($askForEmailAddress == true) {
								?>
								<div class="control-group">
									<div class="controls">
										<input type="email" class="form-control formulaire" id="emailAddress" name="emailAddress" value="<?php echo $emailAddress; ?>" placeholder="<?php print t('emailAddress_string'); ?>">
									</div>
								</div>
								<?php
								}
								if ($askForFamilyName == true) {
								?>
								<div class="control-group">
									<div class="controls">
										<input type="text" class="form-control formulaire" id="familyName" name="familyName" value="<?php echo $familyName; ?>" placeholder="<?php print t('familyName_string'); ?>">
									</div>
								</div>
								<?php
								}
								if ($askForSurName == true) {
								?>
								<div class="control-group">
									<div class="controls">
										<input type="text" class="form-control formulaire" id="surName" name="surName" value="<?php echo $surName; ?>"  placeholder="<?php print t('surName_string'); ?>">
									</div>
								</div>
								<?php
								}
								if ($askForNewsletter == true) {
								?>
								<div class="control-group">
									<div class="controls">
										<input type="checkbox" name="newsletter" id="newsletter" value="newsletter">
										<label for="newsletter">
											<span></span><?php print t('newsletter_string'); ?>
										</label>
									</div>
								</div>
								<?php
								}
								if ($askForTermsOfUse == true) {
								?>
								<div class="control-group">
									<div class="controls">
										<input type="checkbox" name="termsOfUse" id="termsOfUse" value="termsOfUSe">
										<label for="termsOfUse">
											<span></span><?php print t('termsOfUseAccept_string'); ?>
											<a class="curpointer" data-toggle="modal" data-target="#conditions"><?php print t('termsOfUse_string'); ?></a>
										</label>
									</div>
									<span id="termsOfUseVal"></span>
								</div>
								<?php
								}
								?>
								<div class="control-group">
									<div class="controls">
										<input type="submit" class="btn btn-signin right" name="connecter" value="<?php print t('connect_string'); ?>">
									</div>
								</div>
							</fieldset>
							<input type="hidden" name="connect" value="true">
						</form>
					</div>
				</div>
			</div>
			<div class="col-md-2"></div>
		</div>

		<script type="text/javascript" src="captiveportal-jquery.validate.js"></script>
		<!-- Form validation -->
		<script type="text/javascript">
			$(document).ready(function(){
				$('input').hover(function(){
					$(this).popover('show')
				});
				$("#enregistrement").validate({
					rules:{
						<?php
						if ($askForRoomNumber == true)
							echo "roomNumber:{ required:true },\n";
						if ($askForEmailAddress == true)
							echo "emailAddress:{ required:true, email: true },\n";
						if (strlen($confirmationCode) > 0)
							echo "code:{ required:true, minlength: 3},\n";
						if ($askForFamilyName == true)
							echo "familyName:{ required:true, minlength: 2},\n";
						if ($askForSurName == true)
							echo "surName:{ required:true, minlength: 2},\n";
						if ($askForTermsOfUse == true)
							echo "termsOfUse:{ required:true },\n";
						?>
					},
					messages:{
						roomNumber:"<?php print t('roomNumberValidation_string'); ?>",
						emailAddress:{
							required:"<?php print t('emailAddressValidation_string'); ?>",
							email:"<?php print t('emailAddressValidation_string'); ?>"
						},
						code:{
							required:"<?php print t('confirmationCodeValidation_string'); ?>",
							minlength:"<?php print t('minThreeCharacters_string'); ?>"
						},
						familyName:{
							required:"<?php print t('familyNameValidation_string'); ?>",
							minlength:"<?php print t('minTwoCharacters_string'); ?>"
						},
						surName:{
							required:"<?php print t('surNameValidation_string'); ?>",
							minlength:"<?php print t('minTwoCharacters_string'); ?>"
						},
						termsOfUse:{ required:"<?php print t('termsOfUseValidation_string'); ?>"
						},
					},
					errorClass: "help-inline",
					errorElement: "span",
					highlight:function(element, errorClass, validClass) {
						$(element).parents('.control-group').addClass('error');
					},
					unhighlight: function(element, errorClass, validClass) {
						$(element).parents('.control-group').removeClass('error');
						$(element).parents('.control-group').addClass('success');
					},
					// Fix validate CSS checkboxes
					errorPlacement: function (error, element) {
						if (element.is(":checkbox")) {
							//element.closest('.span').append(error)
							$('#termsOfUseVal').append(error);
						} else {
							error.insertAfter(element);
						}
					}
				});

			});
		var build="<?php print APP_BUILD." - ".CONF_BUILD; ?>";
		</script>
		<?php
			// Shows error modal with $message if something didn't work
			if ($message != '')
			{
				echo "
				<script type=\"text/javascript\">
					$('#erreur').modal('show');
				</script>";
			}
		?>
	</body>
</html>
<?php
}

// Funciones globales heredadas (para compatibilidad)

// Función mejorada para obtener MAC address (mantenida para compatibilidad)
function getMacAddress($ipAddress) {
    $macAddress = null;
    
    // Usar función nativa de pfSense si está disponible
    if (function_exists('pfSense_ip_to_mac')) {
        $tmpres = pfSense_ip_to_mac($ipAddress);
        if (is_array($tmpres) && isset($tmpres['macaddr'])) {
            return strtolower($tmpres['macaddr']);
        }
    }
    
    // Fallback para FreeBSD/pfSense
    $arp = shell_exec("arp " . escapeshellarg($ipAddress));
    if ($arp) {
        $lines = explode(" ", $arp);
        if (!empty($lines[3]) && preg_match('/^([0-9a-fA-F]{2}[:-]){5}[0-9a-fA-F]{2}$/', $lines[3])) {
            return strtolower($lines[3]);
        }
    }
    
    return "fa:ke:ma:c:ad:dr"; // Fallback
}

// Función de limpieza de input
function cleanInput($input) {
    if ($input === null || $input === '') {
        return '';
    }
    
    // Sanitización mejorada
    $input = trim($input);
    $input = stripslashes($input);
    
    $search = array(
        '@<script[^>]*?>.*?</script>@si',   // strip out javascript
        '@<[\/\!]*?[^<>]*?>@si',            // strip out HTML tags
        '@<style[^>]*?>.*?</style>@siU',    // strip style tags properly
        '@<![\s\S]*?--[ \t\n\r]*>@',        // strip multi-line comments
        '@<\?php.*?\?>@si',                 // Protección contra PHP injection
        '@javascript:@i',                   // Protección contra javascript:
        '@vbscript:@i',                     // Protección contra vbscript:
        '@onload=@i',                       // Protección contra eventos
        '@onerror=@i'                       // Protección contra eventos
    );
    
    $output = preg_replace($search, '', $input);
    return htmlspecialchars($output, ENT_QUOTES, 'UTF-8');
}

// Función de validación de email mejorada
function validateEmail($email) {
    if (empty($email)) return false;
    
    // Validación más estricta
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    
    // Verificar formato básico
    if (!preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $email)) {
        return false;
    }
    
    return true;
}

// Función de validación de URL mejorada
function validateRedirUrl($url) {
    if (empty($url)) return '';
    
    // Validar que sea una URL válida
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return '';
    }
    
    // Verificar que no contenga scripts maliciosos
    $url = cleanInput($url);
    
    return $url;
}

// Función de generación de strings aleatorios
function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

// Función de debug/log (mantenida para compatibilidad)
function slog($string) {
    print "<p style=color:red>Value: $string</p>";
}

// Función de manejo de errores de BD (mantenida para compatibilidad)
function dbError($db, $errMessage) {
    // Log del error real para administradores
    error_log("Database Error: " . $errMessage . " - " . $db->error);
    
    // Mensaje genérico para usuarios
    $userMessage = "Se ha producido un error del sistema. Por favor, inténtelo de nuevo.";
    
    if (defined('DEBUG') && DEBUG == true) {
        $welcomePage = new CaptivePortalWelcomePage();
        echo $welcomePage->render($errMessage . " - " . utf8_encode($db->error));
    } else {
        $welcomePage = new CaptivePortalWelcomePage();
        echo $welcomePage->render($userMessage);
    }
    
    if ($db && $db->ping()) {
        $db->close();
    }
    die();
}

// ================================
// PUNTO DE ENTRADA PRINCIPAL
// ================================

try {
    // Inicializar y ejecutar el router
    $router = new CaptivePortalRouter();
    $router->handleRequest();
} catch (Exception $e) {
    // Log del error
    error_log("Captive Portal Error: " . $e->getMessage());
    
    // Mostrar página de error amigable
    $welcomePage = new CaptivePortalWelcomePage();
    echo $welcomePage->render("Error del sistema. Por favor, inténtelo de nuevo.");
}
?>
