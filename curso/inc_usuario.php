<?php
if (isset($_SESSION['s_username'])) {
echo "<p class='user'> Bienvenido <strong>".$_SESSION['s_username']."</strong></p>";
 echo "<div id='usuario'>
<ul>
<li><a href='salir.php' class='logout'>salir</a></li>
<li><a href='index.php' class='logout'>inicio</a></li>

<br class='clearit'>
 </ul>
 <br class='clearit'>
 </div>";
}else{
header('Location: entrar.html');
}
?>
