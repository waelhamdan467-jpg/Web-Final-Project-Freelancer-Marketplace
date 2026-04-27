<?php
try {

    $connstring = "mysql:host=localhost;dbname=web1230107_db";
    $username = "web1230107_dbuser";
    $password = "54ajG8@2Xd";

    $pdo = new PDO($connstring, $username, $password);  
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

}catch(Exception $e){  
    echo "The Exception is: ".$e->getMessage();
}

?>
