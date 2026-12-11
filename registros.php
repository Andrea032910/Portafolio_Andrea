<?php
// Compatibilidad con enlaces antiguos: el registro actual está dentro de index.php.
header("Location: index.php?vista=registro#login-box");
exit;
