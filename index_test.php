<?php
// index_test.php - Teste do index sem includes
echo "<h1>Teste Index</h1>";
echo "Funcionando sem header.php!<br>";
echo "PHP_SELF: " . $_SERVER['PHP_SELF'] . "<br>";
echo "REQUEST_URI: " . $_SERVER['REQUEST_URI'] . "<br>";

session_start();
echo "Session ID: " . session_id() . "<br>";
echo "Session vars: <pre>" . print_r($_SESSION, true) . "</pre>";

echo '<br><a href="debug.php">Ver Debug Completo</a>';
echo '<br><a href="login.php">Ir para Login</a>';
?>