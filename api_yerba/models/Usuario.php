<?php

require_once __DIR__ . "/../core/Model.php";

class Usuario extends Model
{

    public function buscarPorEmail($email)
    {
        $sql = "SELECT id_usuario AS id, nombre, apellido, dni, telefono,
                       direccion, email, contraseña,
                       CASE WHEN rol = 1 THEN 'admin' ELSE 'user' END AS rol
                FROM usuarios
                WHERE email = :email";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            "email" => $email
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function buscarPorId($id)
    {
        $sql = "SELECT id_usuario AS id, nombre, apellido, dni, telefono,
                       direccion, email,
                       CASE WHEN rol = 1 THEN 'admin' ELSE 'user' END AS rol
                FROM usuarios
                WHERE id_usuario = :id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            "id" => $id
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function actualizarContraseña($id, $contraseñaHash)
    {
        $sql = "UPDATE usuarios
                SET contraseña = :password
                WHERE id_usuario = :id";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            "password" => $contraseñaHash,
            "id" => $id
        ]);
    }

    public function crear($nombre, $apellido, $dni, $telefono, $direccion, $email, $contraseñaHash)
    {
        $sql = "INSERT INTO usuarios
                (nombre, apellido, dni, telefono, direccion, email, rol, contraseña)
                VALUES (:nombre, :apellido, :dni, :telefono, :direccion, :email, 0, :password)";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            "nombre" => $nombre,
            "apellido" => $apellido,
            "dni" => $dni,
            "telefono" => $telefono,
            "direccion" => $direccion,
            "email" => $email,
            "password" => $contraseñaHash
        ]);
    }
    public function todos()
    {
        $sql = "SELECT id_usuario AS id, nombre, apellido, dni, telefono,
                       direccion, email,
                       CASE WHEN rol = 1 THEN 'admin' ELSE 'user' END AS rol
                FROM usuarios
                ORDER BY id_usuario";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
}

?>