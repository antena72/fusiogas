<?php
session_start(); // Always start the session to access $_SESSION

// Check if a specific variable name was sent via POST
if (isset($_SESSION['mensaje'])) {
    $variableName ='mensaje';

    if (isset($_SESSION[$variableName])) {
        unset($_SESSION[$variableName]); // Remove the specific session variable
        // echo json_encode(['status' => 'success', 'message' => "Session variable '{$variableName}' unset."]);
        echo json_encode(['status' => 'success', 'message' => ""]);
    } else {
        echo json_encode(['status' => 'error', 'message' => "Session variable '{$variableName}' not found."]);
    }
} else {
    // If you want to clear ALL session variables
    // $_SESSION = array(); // Clears all data but keeps the session alive

    // If you want to destroy the entire session (logs the user out)
    // session_destroy();

    echo json_encode(['status' => 'error', 'message' => '']);
}
?>