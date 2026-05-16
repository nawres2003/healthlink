<?php
session_start();

unset($_SESSION["patient"]);

header("Location: patient_login.php");
exit;