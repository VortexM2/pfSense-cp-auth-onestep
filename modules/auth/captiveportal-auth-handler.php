<?php
/**
 * Captive Portal Authentication Handler
 * Maneja la autenticación de usuarios (login y registro)
 */

require_once dirname(__DIR__) . '/captiveportal-config.php';

class CaptivePortalAuthHandler {
    
    private $db;
    private $ipAddress;
    private $macAddress;
    
    public function __construct($ipAddress, $macAddress) {
        $this->ipAddress = $ipAddress;
        $this->macAddress = $macAddress;
    }
    
    /**
     * Conectar a la base de datos con configuración segura
     */
    private function connectDatabase() {
        if ($this->db) {
            return true;
        }
        
        $this->db = new mysqli(DBHOST, DBUSER, DBPASS, DBNAME);
        
        // Configurar charset para seguridad
        if (!$this->db->set_charset("utf8mb4")) {
            error_log("Error setting charset: " . $this->db->error);
        }
        
        if (mysqli_connect_errno()) {
            error_log("Database connection failed: " . mysqli_connect_error());
            return false;
        }
        
        return true;
    }
    
    /**
     * Autenticar usuario existente
     */
    public function authenticateUser($username, $password) {
        if (!$this->connectDatabase()) {
            return ['success' => false, 'message' => t('databaseConnectErrorMessage_string')];
        }
        
        // Buscar usuario en la tabla radcheck
        if (!$statement = $this->db->prepare("SELECT username, value FROM radcheck WHERE username = ? AND attribute = 'Cleartext-Password' LIMIT 1")) {
            return ['success' => false, 'message' => t('databaseLoginErrorMessage_string')];
        }
        
        $statement->bind_param("s", $username);
        if (!$statement->execute()) {
            $statement->close();
            return ['success' => false, 'message' => t('databaseLoginErrorMessage_string')];
        }
        
        $result = $statement->get_result();
        $user = $result->fetch_assoc();
        $statement->close();
        
        if ($user && $user['value'] === $password) {
            // Actualizar información de acceso
            $this->updateUserAccess($username);
            return [
                'success' => true, 
                'username' => $username, 
                'password' => $password,
                'message' => t('loginSuccessMessage_string')
            ];
        }
        
        return ['success' => false, 'message' => t('incorrectCredentials_string')];
    }
    
    /**
     * Registrar nuevo usuario
     */
    public function registerUser($userData) {
        global $UPDATE, $identificator;
        
        if (!$this->connectDatabase()) {
            return ['success' => false, 'message' => t('databaseConnectErrorMessage_string')];
        }
        
        // Verificar que MAC address sea válida
        if (!$this->macAddress || $this->macAddress === "fa:ke:ma:c:ad:dr") {
            return ['success' => false, 'message' => t('macAdressErrorMessage_string')];
        }
        
        $regDate = date("Y-m-d H:i:s");
        $newsletter = isset($userData['newsletter']) ? 1 : 0;
        
        // Preparar parámetros para la base de datos
        $parameters = [
            'familyName' => $userData['familyName'] ?? '',
            'surName' => $userData['surName'] ?? '',
            'roomNumber' => $userData['roomNumber'] ?? '',
            'emailAddress' => $userData['emailAddress'] ?? '',
            'macAddress' => $this->macAddress,
            'ipAddress' => $this->ipAddress,
            'regDate' => $regDate,
            'identificator' => $identificator,
            'newsletter' => $newsletter
        ];
        
        // Verificar si el usuario ya existe y actualizar o crear
        $create = !$UPDATE;
        
        if ($UPDATE) {
            $create = !$this->updateExistingUser($parameters);
        }
        
        if ($create) {
            if (!$this->createNewUser($parameters)) {
                return ['success' => false, 'message' => t('databaseRegisterErrorMessage_string')];
            }
        }
        
        // Generar credenciales RADIUS
        $credentials = $this->generateRadiusCredentials($userData);
        
        // Crear usuario RADIUS
        if (!$this->createRadiusUser($credentials['username'], $credentials['password'])) {
            return ['success' => false, 'message' => t('databaseRegisterErrorMessage_string')];
        }
        
        return [
            'success' => true,
            'username' => $credentials['username'],
            'password' => $credentials['password'],
            'message' => t('registrationSuccessMessage_string')
        ];
    }
    
    /**
     * Actualizar usuario existente
     */
    private function updateExistingUser($parameters) {
        if (!$statement = $this->db->prepare("SELECT * FROM reg_users WHERE macAddress = ? AND emailAddress = ? LIMIT 1")) {
            return false;
        }
        
        $statement->bind_param('ss', $parameters['macAddress'], $parameters['emailAddress']);
        if (!$statement->execute()) {
            $statement->close();
            return false;
        }
        
        $statement->store_result();
        $exists = $statement->num_rows > 0;
        $statement->close();
        
        if ($exists) {
            if (!$statement = $this->db->prepare("UPDATE reg_users SET familyName = ?, surName = ?, roomNumber = ?, emailAddress = ?, macAddress = ?, ipAddress = ?, regDate = ?, identificator = ?, newsletter = ? WHERE macAddress = ? AND emailAddress = ?")) {
                return false;
            }
            
            $statement->bind_param("sssssssssss", 
                $parameters['familyName'], $parameters['surName'], $parameters['roomNumber'], 
                $parameters['emailAddress'], $parameters['macAddress'], $parameters['ipAddress'], 
                $parameters['regDate'], $parameters['identificator'], $parameters['newsletter'],
                $parameters['macAddress'], $parameters['emailAddress']
            );
            
            $result = $statement->execute();
            $statement->close();
            return $result;
        }
        
        return false;
    }
    
    /**
     * Crear nuevo usuario en reg_users
     */
    private function createNewUser($parameters) {
        if (!$statement = $this->db->prepare("INSERT INTO reg_users (familyName, surName, roomNumber, emailAddress, macAddress, ipAddress, regDate, identificator, newsletter) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")) {
            return false;
        }
        
        $statement->bind_param("sssssssss",
            $parameters['familyName'], $parameters['surName'], $parameters['roomNumber'],
            $parameters['emailAddress'], $parameters['macAddress'], $parameters['ipAddress'],
            $parameters['regDate'], $parameters['identificator'], $parameters['newsletter']
        );
        
        $result = $statement->execute();
        $statement->close();
        return $result;
    }
    
    /**
     * Generar credenciales RADIUS seguras
     */
    private function generateRadiusCredentials($userData) {
        $userName = '';
        $password = '';
        
        // Construir username de forma más segura
        if (!empty($userData['emailAddress']) && !empty($userData['roomNumber'])) {
            $userName = $userData['emailAddress'] . $userData['roomNumber'];
        } elseif (!empty($userData['familyName']) && !empty($userData['surName'])) {
            $userName = $userData['familyName'] . $userData['surName'] . $userData['emailAddress'] . $userData['roomNumber'];
        }
        
        // Construir password de forma más segura
        if (!empty($userData['familyName']) && !empty($userData['surName'])) {
            $password = $userData['familyName'] . $userData['surName'];
        } elseif (!empty($userData['emailAddress']) && !empty($userData['roomNumber'])) {
            $password = $userData['emailAddress'] . $userData['roomNumber'] . $userData['familyName'] . $userData['surName'];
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
        
        return ['username' => $userName, 'password' => $password];
    }
    
    /**
     * Crear usuario RADIUS
     */
    private function createRadiusUser($username, $password) {
        // Verificar si el usuario ya existe en radcheck
        if (!$statement = $this->db->prepare("SELECT username FROM radcheck WHERE username = ?")) {
            return false;
        }
        
        $statement->bind_param("s", $username);
        if (!$statement->execute()) {
            $statement->close();
            return false;
        }
        
        $statement->store_result();
        $userExists = $statement->num_rows > 0;
        $statement->close();
        
        if ($userExists) {
            // Actualizar password existente
            if (!$statement = $this->db->prepare("UPDATE radcheck SET value = ? WHERE username = ?")) {
                return false;
            }
            $statement->bind_param("ss", $password, $username);
        } else {
            // Crear nuevo usuario
            if (!$statement = $this->db->prepare("INSERT INTO radcheck (username, attribute, op, value) VALUES (?, 'Cleartext-Password', ':=', ?)")) {
                return false;
            }
            $statement->bind_param("ss", $username, $password);
        }
        
        $result = $statement->execute();
        $statement->close();
        
        if ($result) {
            // Agregar usuario al grupo 'Free' si no existe
            $this->addUserToGroup($username, 'Free');
        }
        
        return $result;
    }
    
    /**
     * Agregar usuario a grupo RADIUS
     */
    private function addUserToGroup($username, $groupname) {
        if (!$statement = $this->db->prepare("SELECT username FROM radusergroup WHERE username = ?")) {
            return false;
        }
        
        $statement->bind_param("s", $username);
        if (!$statement->execute()) {
            $statement->close();
            return false;
        }
        
        $statement->store_result();
        $inGroup = $statement->num_rows > 0;
        $statement->close();
        
        if (!$inGroup) {
            if (!$statement = $this->db->prepare("INSERT INTO radusergroup (username, groupname) VALUES (?, ?)")) {
                return false;
            }
            
            $statement->bind_param("ss", $username, $groupname);
            $result = $statement->execute();
            $statement->close();
            return $result;
        }
        
        return true;
    }
    
    /**
     * Actualizar información de acceso del usuario
     */
    private function updateUserAccess($username) {
        $accessDate = date("Y-m-d H:i:s");
        
        // Intentar actualizar reg_users con la nueva fecha de acceso
        if ($statement = $this->db->prepare("UPDATE reg_users SET regDate = ?, ipAddress = ? WHERE emailAddress = ? OR macAddress = ?")) {
            $statement->bind_param("ssss", $accessDate, $this->ipAddress, $username, $this->macAddress);
            $statement->execute();
            $statement->close();
        }
    }
    
    /**
     * Cerrar conexión a la base de datos
     */
    public function __destruct() {
        if ($this->db) {
            $this->db->close();
        }
    }
}
?>