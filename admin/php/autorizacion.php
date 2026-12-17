<?php

function usuario_es_administrador(mysqli $conn, array $session): bool
{
    $adminId = $session['s_admin_id'] ?? null;
    $username = $session['s_username'] ?? null;
    if (!is_int($adminId) || $adminId < 1 || !is_string($username) || $username === '') {
        return false;
    }

    $stmt = $conn->prepare('SELECT usuario_admin FROM fusiogas_usuarios WHERE id = ?');
    if (!$stmt) {
        throw new RuntimeException('No se pudo verificar el administrador: ' . $conn->error);
    }
    $stmt->bind_param('i', $adminId);
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo verificar el administrador: ' . $message);
    }
    $result = $stmt->get_result();
    if (!$result) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo leer el administrador: ' . $message);
    }
    $admin = $result->fetch_assoc();
    $stmt->close();
    return is_array($admin) && is_string($admin['usuario_admin'] ?? null) && $admin['usuario_admin'] === $username;
}
