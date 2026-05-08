<?php  
// Configuration pour l'hébergeur (GoogieHost)  
$host = "localhost";  
$user = "root";  
$pass = "";  
$dbname = "wenzeyakin";  
  
// Connexion avec gestion d'erreur propre  
$conn = new mysqli($host, $user, $pass, $dbname);  
  
// Vérification de la connexion  
if ($conn->connect_error) {  
    die("Erreur de connexion à la base de données : " . $conn->connect_error);  
}  
  
// Forcer l'encodage en UTF8MB4 pour supporter les accents
$conn->set_charset("utf8mb4");  
?>
