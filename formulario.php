<?php
// Envía al único formulario de acceso para evitar mantener una pantalla duplicada.
header("Location: index.php?vista=login#login-box");
exit;
