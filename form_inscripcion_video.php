<!DOCTYPE html public>
<html lang="es">
<head>
<title>FUSIOGAS :: bienvenido</title>
<meta charset="utf-8" />
<link rel="stylesheet" type="text/css" href="css/normalize.css">
<link href="css/general.css" rel="stylesheet" type="text/css" />
<style type="text/css">
<!--
#video{
/*  border:solid 1px blue;*/
	margin:10px auto; 
	width: 780px;
}
#box2 ul{
/*  border:solid 1px red;*/
  float:right;
	margin:50px 20px 0 0; 
	width: 130px; 
}
#box2 ul li{
  float: right; 
  margin: 20px 0px 0px 20px;
  padding: 0;
}

.apagar{opacity:0.3;filter:alpha(opacity=30);}

-->
</style>
<script language="javascript" src="js/jquery-1.9.0.min.js"></script>
<script type="text/javascript">

$(document).ready(function() {
 
//$('ul li a img').fadeOut("fast", 0.5);
$('ul li a img').fadeTo('slow', 0.3, function() {
      // Animation complete.
    });
$('.bot').click(function(e) {
    e.preventDefault();
   }); // desactiva botones por xtiempo
 
setTimeout(function () {
$('ul li a img').fadeTo("slow", 1, function(){ });
$('.bot').unbind();

 }, 5000);

});

</script>
</head>


<body>

<section>
<div id='box1'>
<img src="img/fondo_heading_video.png">

<div id='box2'>
<br class='clearit'>
<div id='video'>
	<iframe width="560" height="315" src="//www.youtube.com/embed/g5cHkm0gqMo?autoplay=1&rel=0" frameborder="0" allowfullscreen></iframe>

  <ul>
  <li><a href="form_inscripcion_nomatriculados.php" class='bot'><img src="img/bot_nomatriculados.png" border='0' class="imgOpa"></a></li>
  <li><a class='bot' href="form_inscripcion_matriculados.php"> <img src="img/bot_matriculados.png" border='0'> </a></li>
  <br class='clearit'>
</ul>
</div>



<br class='clearit'>

</div>

<br class="clearit" />
</div>

</section>

</body>
</html>