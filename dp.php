<?php
$mysqli = new mysqli("localhost", "root", "", "kings_escape");
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}
?>